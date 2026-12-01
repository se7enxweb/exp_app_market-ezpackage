<?php
/**
 * File containing the expAppMarketRefund class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * A refund request (table expmkt_refund) and its rules:
 *
 * - Within the money-back days (14) any reason is enough (money_back). After them, a refund is a guarantee claim:
 *   not_as_described, incompatible (with the stated versions), security (a missed fix deadline) or escrow.
 * - Every request goes to the seller first; the seller has SellerRefundDays (3) to approve or refuse. A request the
 *   seller has not answered by then, and a refused request the buyer escalates, goes to the store (escalated), which
 *   decides from the ticket record; its decision is final (follow-ups 19, 20).
 * - An approved refund is paid back the way it was paid: card or PayPal to the payer, crypto in the same coin and for
 *   the amount paid (the operator sends it and records the transaction, which is checked on the chain).
 * - A full refund revokes the license (no more updates or support); the installed GPL code keeps running.
 *
 * States: requested, approved (pending payment, crypto), refused, escalated, refunded, denied (by the store), failed.
 */
class expAppMarketRefund extends expAppMarketObject
{
    const GUARANTEE_REASONS = array( 'not_as_described', 'incompatible', 'security', 'escrow' );
    const REASONS = array( 'money_back', 'not_as_described', 'incompatible', 'security', 'escrow' );

    public static function definition()
    {
        return self::tableDefinition( 'expmkt_refund', __CLASS__, array( 'function_attributes' => array( 'purchase' => 'purchase' ) ) );
    }

    public function purchase()
    {
        return expAppMarketPurchase::fetch( (int) $this->attribute( 'purchase_id' ) );
    }

    /** @return string '' when the reason is allowed for a purchase paid at $paid, else why not (pure) */
    public static function reasonProblem( $reasonType, $paid, $now = null )
    {
        $now = $now ?? expAppMarket::now();
        if ( !in_array( $reasonType, self::REASONS, true ) )
            return 'Choose a reason.';
        $withinMoneyBack = $now <= (int) $paid + expAppMarket::moneyBackDays() * 86400;
        if ( $reasonType === 'money_back' && !$withinMoneyBack )
            return 'The ' . expAppMarket::moneyBackDays() . ' days of the money-back guarantee are over; a guarantee claim (not as described, incompatible, security) is still possible.';
        return '';
    }

    /** Opens a request by the buyer. */
    public static function request( expAppMarketPurchase $purchase, $buyerID, $reasonType, $reason, $address = '' )
    {
        if ( (int) $purchase->attribute( 'buyer_id' ) !== (int) $buyerID )
            throw new expAppMarketException( 'This is not your purchase.', 403 );
        if ( !$purchase->refundable() )
            throw new expAppMarketException( 'This purchase cannot be refunded (already refunded, or a request is open).', 409 );
        $problem = self::reasonProblem( (string) $reasonType, (int) $purchase->attribute( 'paid' ) );
        if ( $problem !== '' )
            throw new expAppMarketException( $problem );
        if ( trim( (string) $reason ) === '' )
            throw new expAppMarketException( 'Tell the seller what went wrong.' );
        $now = expAppMarket::now();
        $refund = new self( array(
            'purchase_id' => (int) $purchase->attribute( 'id' ), 'buyer_id' => (int) $buyerID, 'seller_id' => (int) $purchase->attribute( 'seller_id' ),
            'reason_type' => (string) $reasonType, 'reason' => mb_substr( trim( (string) $reason ), 0, 1000 ), 'state' => 'requested',
            'amount' => (int) $purchase->attribute( 'gross' ) - (int) $purchase->attribute( 'refunded_amount' ),
            'refund_address' => expAppMarketTronPay::validAddress( $address ) ? (string) $address : (string) $purchase->attribute( 'coin_address' ),
            'created' => $now, 'seller_due' => $now + expAppMarket::sellerRefundDays() * 86400,
        ) );
        $refund->save();
        $ticket = expAppMarketSupport::refundTicket( $refund, $purchase );
        if ( $ticket )
        {
            $refund->setAttribute( 'ticket_id', $ticket );
            $refund->save();
        }
        expAppMarketSupport::notifySeller( $purchase, 'Refund request for purchase ' . (int) $purchase->attribute( 'id' ),
            "A buyer asks for a refund (" . $reasonType . "):\n\n" . $refund->attribute( 'reason' ) . "\n\nPlease answer within "
            . expAppMarket::sellerRefundDays() . " days in your seller dashboard: " . expAppMarket::url( 'market/seller/refunds' )
            . "\nAfter that the store decides." );
        expAppMarketEvent::add( 'refund_request', array( 'ref_id' => (int) $refund->attribute( 'id' ), 'seller_id' => (int) $purchase->attribute( 'seller_id' ),
                                                         'app_id' => (int) $purchase->attribute( 'app_id' ), 'data' => $reasonType ) );
        return $refund;
    }

    /** The seller approves or refuses a request still in their days. */
    public function sellerDecision( $sellerUserID, $approve, $note = '' )
    {
        $seller = expAppMarketSeller::fetch( (int) $this->attribute( 'seller_id' ) );
        if ( !$seller || (int) $seller->attribute( 'user_id' ) !== (int) $sellerUserID )
            throw new expAppMarketException( 'This request is not for you.', 403 );
        if ( $this->attribute( 'state' ) !== 'requested' )
            throw new expAppMarketException( 'This request is no longer with the seller.', 409 );
        $this->setAttribute( 'decided', expAppMarket::now() );
        $this->setAttribute( 'decided_by', (int) $sellerUserID );
        $this->setAttribute( 'decision_note', mb_substr( (string) $note, 0, 1000 ) );
        if ( !$approve )
        {
            $this->setAttribute( 'state', 'refused' );
            $this->save();
            expAppMarketSupport::notifyBuyer( (int) $this->attribute( 'buyer_id' ), 'Your refund request',
                "The seller refused your refund request: $note\n\nYou can ask the store to decide from your account: " . expAppMarket::url( 'market/account' ) );
            return $this;
        }
        $this->setAttribute( 'state', 'approved' );
        $this->save();
        return $this->execute();
    }

    /** The buyer asks the store to decide a refused request. */
    public function escalate( $buyerID )
    {
        if ( (int) $this->attribute( 'buyer_id' ) !== (int) $buyerID || !in_array( $this->attribute( 'state' ), array( 'refused', 'requested' ), true ) )
            throw new expAppMarketException( 'This request cannot go to the store.', 409 );
        $this->setAttribute( 'state', 'escalated' );
        $this->save();
        expAppMarketSupport::staffTicket( 'appmarket-refund-' . (int) $this->attribute( 'id' ), 'Refund to decide: request ' . (int) $this->attribute( 'id' ),
                                          'The buyer asks the store to decide refund request ' . (int) $this->attribute( 'id' ) . ' (purchase ' . (int) $this->attribute( 'purchase_id' ) . ').' );
        return $this;
    }

    /** The store's final decision on an escalated request. */
    public function storeDecision( $staffUserID, $approve, $note )
    {
        if ( $this->attribute( 'state' ) !== 'escalated' )
            throw new expAppMarketException( 'Only escalated requests are decided by the store.', 409 );
        $this->setAttribute( 'decided', expAppMarket::now() );
        $this->setAttribute( 'decided_by', -(int) $staffUserID );
        $this->setAttribute( 'decision_note', mb_substr( 'Store decision: ' . (string) $note, 0, 1000 ) );
        if ( !$approve )
        {
            $this->setAttribute( 'state', 'denied' );
            $this->save();
            expAppMarketSupport::notifyBuyer( (int) $this->attribute( 'buyer_id' ), 'The store\'s decision on your refund request',
                                              "The store decided not to refund: $note\nThis decision is final." );
            return $this;
        }
        $this->setAttribute( 'state', 'approved' );
        $this->save();
        $purchase = $this->purchase();
        $result = $this->execute();
        // an upheld claim against the seller is a strike (a money-back refund is not)
        if ( $purchase && in_array( $this->attribute( 'reason_type' ), self::GUARANTEE_REASONS, true ) )
        {
            $seller = expAppMarketSeller::fetch( (int) $purchase->attribute( 'seller_id' ) );
            if ( $seller )
                $seller->addStrike( 'dispute', 'Upheld refund claim ' . (int) $this->attribute( 'id' ) . ': ' . $this->attribute( 'reason_type' ),
                                    (int) $purchase->attribute( 'app_id' ), (int) $staffUserID );
        }
        return $result;
    }

    /** Requests past the seller's days go to the store (the timer runs this). @return int how many */
    public static function escalateDue()
    {
        $n = 0;
        foreach ( self::fetchWhere( array( 'state' => 'requested', 'seller_due' => array( '<', expAppMarket::now() ) ), null, 0, 1000 ) as $refund )
        {
            $refund->setAttribute( 'state', 'escalated' );
            $refund->setAttribute( 'decision_note', 'The seller did not answer within ' . expAppMarket::sellerRefundDays() . ' days; the store decides.' );
            $refund->save();
            expAppMarketSupport::staffTicket( 'appmarket-refund-' . (int) $refund->attribute( 'id' ), 'Refund to decide: request ' . (int) $refund->attribute( 'id' ),
                                              'The seller did not answer refund request ' . (int) $refund->attribute( 'id' ) . ' in time.' );
            $n++;
        }
        return $n;
    }

    /** Pays an approved refund back through the provider; a full refund revokes the license. */
    public function execute()
    {
        $purchase = $this->purchase();
        if ( !$purchase )
            throw new expAppMarketException( 'The purchase is gone.', 404 );
        $provider = expAppMarketPaymentProvider::get( (string) $purchase->attribute( 'provider' ) );
        try
        {
            $result = $provider->refund( $purchase->toArray(), (int) $this->attribute( 'amount' ),
                                         array( 'payment_ref' => (string) $purchase->attribute( 'payment_ref' ),
                                                'address' => (string) $this->attribute( 'refund_address' ),
                                                'sale' => (string) $purchase->attribute( 'provider_sub' ) !== '' && $purchase->attribute( 'provider' ) === 'paypal' ) );
        }
        catch ( expAppMarketException $e )
        {
            $this->setAttribute( 'state', 'failed' );
            $this->setAttribute( 'decision_note', mb_substr( $this->attribute( 'decision_note' ) . ' Refund failed: ' . $e->getMessage(), 0, 1000 ) );
            $this->save();
            throw $e;
        }
        $this->setAttribute( 'provider_ref', (string) $result['ref'] );
        if ( isset( $result['coin_amount'] ) )
            $this->setAttribute( 'coin_amount', (string) $result['coin_amount'] );
        if ( $result['state'] === 'pending' )
        {
            $this->save();
            expAppMarketSupport::staffTicket( 'appmarket-refund-send-' . (int) $this->attribute( 'id' ), 'Crypto refund to send: request ' . (int) $this->attribute( 'id' ),
                                              (string) $result['instruction'] );
            return $this;
        }
        if ( $result['state'] !== 'refunded' )
        {
            $this->setAttribute( 'state', 'failed' );
            $this->save();
            return $this;
        }
        return $this->completed();
    }

    /** Records the transaction of a crypto refund the operator sent, after checking it on the chain. */
    public function recordSent( $txid )
    {
        $purchase = $this->purchase();
        if ( $this->attribute( 'state' ) !== 'approved' || !$purchase || $purchase->attribute( 'provider' ) !== 'tron' )
            throw new expAppMarketException( 'This refund does not wait for a crypto transfer.', 409 );
        $tron = expAppMarketPaymentProvider::get( 'tron' );
        if ( !$tron->verifyRefund( $txid, (string) $this->attribute( 'refund_address' ), (string) $this->attribute( 'coin_amount' ), (int) $this->attribute( 'decided' ) ) )
            throw new expAppMarketException( 'The transaction is not on the chain yet, or it does not match the refund (address and amount).', 409 );
        $this->setAttribute( 'provider_ref', (string) $txid );
        return $this->completed();
    }

    protected function completed()
    {
        $purchase = $this->purchase();
        $this->setAttribute( 'state', 'refunded' );
        $this->save();
        $refunded = (int) $purchase->attribute( 'refunded_amount' ) + (int) $this->attribute( 'amount' );
        $purchase->setAttribute( 'refunded_amount', $refunded );
        $purchase->setAttribute( 'refunded', expAppMarket::now() );
        if ( $refunded >= (int) $purchase->attribute( 'gross' ) )
        {
            $purchase->setAttribute( 'state', 'refunded' );
            $license = $purchase->license();
            if ( $license )
            {
                if ( (string) $license->attribute( 'provider_sub' ) !== '' )
                {
                    try
                    {
                        expAppMarketPaymentProvider::get( (string) $license->attribute( 'provider' ) )->cancelSubscription( (string) $license->attribute( 'provider_sub' ) );
                    }
                    catch ( expAppMarketException $e )
                    {
                        eZDebug::writeWarning( 'exp_app_market: the subscription of a refunded purchase was not cancelled: ' . $e->getMessage(), __METHOD__ );
                    }
                }
                $license->revoke( 'Refunded (request ' . (int) $this->attribute( 'id' ) . ')' );
            }
        }
        $purchase->save();
        expAppMarketEvent::add( 'refunded', array( 'ref_id' => (int) $purchase->attribute( 'id' ), 'seller_id' => (int) $purchase->attribute( 'seller_id' ),
                                                   'app_id' => (int) $purchase->attribute( 'app_id' ), 'data' => (string) $this->attribute( 'amount' ) ) );
        expAppMarketSupport::notifyBuyer( (int) $this->attribute( 'buyer_id' ), 'Your refund',
            'Your refund of ' . expAppMarketMoney::format( (int) $this->attribute( 'amount' ), (string) $purchase->attribute( 'currency' ) )
            . ' is on its way back to how you paid. The license is revoked; the code you installed keeps running.' );
        $seller = expAppMarketSeller::fetch( (int) $purchase->attribute( 'seller_id' ) );
        if ( $seller )
            $seller->refreshScore();
        return $this;
    }
}
