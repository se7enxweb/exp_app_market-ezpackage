<?php
/**
 * File containing the expAppMarketPayout class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * A seller's payout for one month and currency (table expmkt_payout), computed from the purchases and refunds of the
 * month (expAppMarketSplit: fees first, then the commission, the rest and the tax to the seller):
 *
 *   gross, fees, tax, commission   sums of the month's paid purchases
 *   refunds                        what the seller gives back for refunds completed in the month (their share)
 *   net                            sum(seller_net) - refunds
 *   holdback                       HoldbackPercent (10) of net, held until held_until (HoldbackDays, 30, after the month)
 *   released                       holdbacks of earlier payouts whose time has come (those payouts become settled)
 *   payable                        net - holdback + released (never below 0; a negative month carries over)
 *
 * States: open (the month is running), ready (computed, commission invoice made), paid, settled (paid and its holdback
 * released). A payout is paid through the seller's method, PayPal or Stripe (decision 16).
 */
class expAppMarketPayout extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_payout', __CLASS__ );
    }

    /** @return int[] start and end (exclusive) of a period key YYYY-MM */
    public static function periodRange( $periodKey )
    {
        if ( !preg_match( '/^(\d{4})-(\d{2})$/', (string) $periodKey, $m ) )
            throw new expAppMarketException( 'A period is YYYY-MM.' );
        $start = gmmktime( 0, 0, 0, (int) $m[2], 1, (int) $m[1] );
        return array( $start, gmmktime( 0, 0, 0, (int) $m[2] + 1, 1, (int) $m[1] ) );
    }

    /**
     * The pure computation of a payout from its purchases and refunds (also used by the tests).
     * @param array[] $purchases rows with gross, fee, tax, commission, seller_net
     * @param array[] $refunds rows with seller_back
     * @return array gross, fees, tax, commission, refunds, net, holdback, released, payable, carry
     */
    public static function compute( array $purchases, array $refunds, $holdbackPercent, $released = 0, $carry = 0 )
    {
        $sum = array( 'gross' => 0, 'fees' => 0, 'tax' => 0, 'commission' => 0, 'net' => 0 );
        foreach ( $purchases as $p )
        {
            $sum['gross'] += (int) $p['gross'];
            $sum['fees'] += (int) $p['fee'];
            $sum['tax'] += (int) $p['tax'];
            $sum['commission'] += (int) $p['commission'];
            $sum['net'] += (int) $p['seller_net'];
        }
        $back = 0;
        foreach ( $refunds as $r )
            $back += (int) $r['seller_back'];
        $net = $sum['net'] - $back + (int) $carry;
        $hold = expAppMarketSplit::holdback( $net, $holdbackPercent );
        $payable = $net - $hold['holdback'] + (int) $released;
        return array_merge( $sum, array( 'refunds' => $back, 'net' => $net, 'holdback' => $hold['holdback'], 'released' => (int) $released,
                             'payable' => max( 0, $payable ), 'carry' => min( 0, $payable ) ) );
    }

    /**
     * Computes the payouts of a month for every seller (idempotent until paid).
     * @return expAppMarketPayout[]
     */
    public static function run( $periodKey )
    {
        list( $start, $end ) = self::periodRange( $periodKey );
        $db = eZDB::instance();
        $store = $db->escapeString( expAppMarket::store() );
        $rows = $db->arrayQuery( "SELECT DISTINCT seller_id, currency FROM expmkt_purchase WHERE store = '$store' AND paid >= $start AND paid < $end" );
        $refundRows = $db->arrayQuery( "SELECT DISTINCT p.seller_id, p.currency FROM expmkt_refund r, expmkt_purchase p WHERE r.purchase_id = p.id AND p.store = '$store'"
                                       . " AND r.state = 'refunded' AND r.modified >= $start AND r.modified < $end" );
        $pairs = array();
        foreach ( array_merge( (array) $rows, (array) $refundRows ) as $row )
            $pairs[(int) $row['seller_id'] . ':' . $row['currency']] = array( (int) $row['seller_id'], (string) $row['currency'] );
        $out = array();
        foreach ( $pairs as list( $sellerID, $currency ) )
        {
            $seller = expAppMarketSeller::fetch( $sellerID );
            if ( !$seller )
                continue;
            $payout = self::fetchOne( array( 'seller_id' => $sellerID, 'period_key' => $periodKey, 'currency' => $currency ) );
            if ( $payout && in_array( $payout->attribute( 'state' ), array( 'paid', 'settled' ), true ) )
            {
                $out[] = $payout;
                continue;
            }
            $cur = $db->escapeString( $currency );
            $purchases = $db->arrayQuery( "SELECT gross, fee, tax, commission, seller_net FROM expmkt_purchase WHERE seller_id = $sellerID AND currency = '$cur'"
                                          . " AND paid >= $start AND paid < $end AND state IN ('paid', 'refunded')" );
            $refunds = array();
            foreach ( (array) $db->arrayQuery( "SELECT r.amount, p.gross, p.fee, p.tax, p.commission, p.seller_net FROM expmkt_refund r, expmkt_purchase p"
                                               . " WHERE r.purchase_id = p.id AND p.seller_id = $sellerID AND p.currency = '$cur' AND r.state = 'refunded'"
                                               . " AND r.modified >= $start AND r.modified < $end" ) as $r )
            {
                $back = expAppMarketSplit::refund( array( 'gross' => (int) $r['gross'], 'commission' => (int) $r['commission'] ), (int) $r['amount'] );
                // the seller gives back their share; the fee of the original payment stays lost to the seller
                $refunds[] = array( 'seller_back' => $back['seller_back'] );
            }
            $now = expAppMarket::now();
            $released = 0;
            $settle = array();
            foreach ( self::fetchWhere( array( 'seller_id' => $sellerID, 'currency' => $currency, 'state' => 'paid',
                                                'held_until' => array( '<=', $now ) ), null, 0, 100 ) as $old )
            {
                if ( $old->attribute( 'period_key' ) === $periodKey )
                    continue;
                $released += (int) $old->attribute( 'holdback' );
                $settle[] = $old;
            }
            $c = self::compute( (array) $purchases, $refunds, $seller->holdbackPercent(), $released );
            if ( !$payout )
                $payout = new self( array( 'store' => expAppMarket::store(), 'seller_id' => $sellerID, 'period_key' => $periodKey, 'currency' => $currency ) );
            foreach ( array( 'gross', 'fees', 'tax', 'commission', 'refunds', 'net', 'holdback', 'released', 'payable' ) as $field )
                $payout->setAttribute( $field, $c[$field] );
            $payout->setAttribute( 'held_until', $end + expAppMarket::holdbackDays() * 86400 );
            $payout->setAttribute( 'method', (string) $seller->attribute( 'payout_method' ) );
            $payout->setAttribute( 'state', $end > $now ? 'open' : 'ready' );
            $payout->save();
            if ( $payout->attribute( 'state' ) === 'ready' && !(int) $payout->attribute( 'commission_inv' ) && $c['commission'] > 0 )
            {
                $invoice = expAppMarketInvoice::forCommission( $payout, $seller );
                $payout->setAttribute( 'commission_inv', (int) $invoice->attribute( 'id' ) );
                $payout->save();
            }
            foreach ( $settle as $old )
            {
                $old->setAttribute( 'state', 'settled' );
                $old->save();
            }
            $out[] = $payout;
        }
        return $out;
    }

    /** Pays a ready payout through the seller's method. */
    public function pay()
    {
        if ( $this->attribute( 'state' ) !== 'ready' )
            throw new expAppMarketException( 'Only a ready payout can be paid.', 409 );
        $seller = expAppMarketSeller::fetch( (int) $this->attribute( 'seller_id' ) );
        if ( !$seller || !(int) $seller->attribute( 'payout_verified' ) )
            throw new expAppMarketException( 'The seller has no verified payout account.', 409 );
        $ref = 'none';
        if ( (int) $this->attribute( 'payable' ) > 0 )
            $ref = expAppMarketPaymentProvider::get( (string) $seller->attribute( 'payout_method' ) )->payout(
                (string) $seller->attribute( 'payout_account' ), (int) $this->attribute( 'payable' ), (string) $this->attribute( 'currency' ),
                expAppMarket::storeName() . ' payout ' . $this->attribute( 'period_key' ) );
        $this->setAttribute( 'provider_ref', $ref );
        $this->setAttribute( 'state', 'paid' );
        $this->setAttribute( 'paid', expAppMarket::now() );
        $this->save();
        return $this;
    }
}

/**
 * A review (table expmkt_review). Two kinds, kept apart (decision 15): verified (the author holds a license of the
 * app that was paid and not refunded) and community (any signed-in user). One review per user, app and kind; a new
 * submission replaces the text and goes back to moderation. Both kinds are moderated; the seller can reply.
 */
class expAppMarketReview extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_review', __CLASS__ );
    }

    /** @return bool whether the user bought the app (a paid purchase that was not refunded in full) */
    public static function isVerifiedBuyer( $appID, $userID )
    {
        return (bool) expAppMarketPurchase::fetchOne( array( 'app_id' => (int) $appID, 'buyer_id' => (int) $userID, 'state' => 'paid' ) );
    }

    public static function submit( expAppMarketApp $app, $userID, $rating, $title, $body, $version = '' )
    {
        if ( !(int) $userID )
            throw new expAppMarketException( 'Sign in to write a review.', 403 );
        $rating = (int) $rating;
        if ( $rating < 1 || $rating > 5 )
            throw new expAppMarketException( 'Rate from 1 to 5 stars.' );
        if ( trim( (string) $body ) === '' )
            throw new expAppMarketException( 'Write a few words.' );
        $kind = self::isVerifiedBuyer( (int) $app->attribute( 'id' ), $userID ) ? 'verified' : 'community';
        $review = self::fetchOne( array( 'app_id' => (int) $app->attribute( 'id' ), 'user_id' => (int) $userID, 'kind' => $kind ) )
               ?: new self( array( 'app_id' => (int) $app->attribute( 'id' ), 'user_id' => (int) $userID, 'kind' => $kind ) );
        $review->setAttribute( 'rating', $rating );
        $review->setAttribute( 'title', mb_substr( trim( (string) $title ), 0, 255 ) );
        $review->setAttribute( 'body', mb_substr( trim( (string) $body ), 0, 10000 ) );
        $review->setAttribute( 'version', mb_substr( (string) $version, 0, 64 ) );
        $review->setAttribute( 'state', 'pending' );
        $review->save();
        return $review;
    }

    public function moderate( $staffUserID, $approve )
    {
        $this->setAttribute( 'state', $approve ? 'approved' : 'rejected' );
        $this->setAttribute( 'moderated_by', (int) $staffUserID );
        $this->save();
        $app = expAppMarketApp::fetch( (int) $this->attribute( 'app_id' ) );
        $seller = $app ? $app->seller() : null;
        if ( $seller && $this->attribute( 'kind' ) === 'verified' )
            $seller->refreshScore();
    }

    public function reply( $sellerUserID, $text )
    {
        $app = expAppMarketApp::fetch( (int) $this->attribute( 'app_id' ) );
        $seller = $app ? $app->seller() : null;
        if ( !$seller || (int) $seller->attribute( 'user_id' ) !== (int) $sellerUserID )
            throw new expAppMarketException( 'Only the seller of the app can reply.', 403 );
        $this->setAttribute( 'reply', mb_substr( trim( (string) $text ), 0, 5000 ) );
        $this->setAttribute( 'replied', expAppMarket::now() );
        $this->save();
    }

    /** @return expAppMarketReview[] approved reviews of one kind */
    public static function approved( $appID, $kind, $limit = 20 )
    {
        return self::fetchWhere( array( 'app_id' => (int) $appID, 'kind' => (string) $kind, 'state' => 'approved' ), array( 'created' => 'desc' ), 0, $limit );
    }
}
