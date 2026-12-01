<?php
/**
 * File containing the expAppMarketSeller class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * A seller of one store (table expmkt_seller). Who may sell (owner decision 5): a legal name and address, a verified
 * payout account, the seller terms accepted, and an active partner level of the store's program (Exponential Partner
 * on exponential.earth, 7x Partner on se7enx.com). States: pending (not complete or not approved), active, suspended
 * (partner status under review), delisted (strikes).
 *
 * Partner subscription ended (follow-up 10): no new sales at once; the apps are hidden after PartnerGraceDays (30);
 * existing buyers keep their licenses, updates and guarantees.
 */
class expAppMarketSeller extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_seller', __CLASS__, array( 'function_attributes' => array(
            'can_sell' => 'canSell', 'missing' => 'missing', 'partner_active' => 'partnerActive', 'score_data_list' => 'scoreData',
            'tax_rule_list' => 'taxRules', 'level_name' => 'levelName' ) ) );
    }

    /** @return expAppMarketSeller|null */
    public static function fetchByUser( $userID, $store = null )
    {
        return self::fetchOne( array( 'store' => $store ?? expAppMarket::store(), 'user_id' => (int) $userID ) );
    }

    /** @return expAppMarketSeller a new pending seller for a user (not stored) */
    public static function create( $userID, array $values = array() )
    {
        $seller = new self( array( 'store' => expAppMarket::store(), 'user_id' => (int) $userID, 'state' => 'pending',
                                   'invoice_prefix' => 'S' . (int) $userID ) + $values );
        return $seller;
    }

    public function partnerActive()
    {
        return (string) $this->attribute( 'partner_level' ) !== '' && (int) $this->attribute( 'partner_until' ) >= expAppMarket::now();
    }

    public function levelName()
    {
        return expAppMarketPartner::levelName( (string) $this->attribute( 'partner_level' ) );
    }

    /** @return string[] what keeps the seller from selling */
    public function missing()
    {
        $missing = array();
        if ( trim( (string) $this->attribute( 'legal_name' ) ) === '' )
            $missing[] = 'legal name';
        if ( trim( (string) $this->attribute( 'address' ) ) === '' || !preg_match( '/^[A-Z]{2}$/', (string) $this->attribute( 'country' ) ) )
            $missing[] = 'address and country';
        if ( !(int) $this->attribute( 'payout_verified' ) )
            $missing[] = 'a verified payout account';
        if ( !(int) $this->attribute( 'terms_accepted' ) )
            $missing[] = 'the seller agreement';
        if ( !$this->partnerActive() )
            $missing[] = 'an active ' . ( expAppMarket::partnerProgram() === '7x' ? '7x Partner' : 'Exponential Partner' ) . ' subscription';
        return $missing;
    }

    public function canSell()
    {
        return $this->attribute( 'state' ) === 'active' && !$this->missing();
    }

    /** @return array the tax rules (expAppMarketTax::parseRules) */
    public function taxRules()
    {
        return expAppMarketTax::parseRules( (string) $this->attribute( 'tax_rules' ) );
    }

    /** @return int commission in basis points for this seller's level */
    public function commissionRate()
    {
        return expAppMarket::commissionRate( $this->partnerActive() ? (string) $this->attribute( 'partner_level' ) : '' );
    }

    public function holdbackPercent()
    {
        $own = (int) $this->attribute( 'holdback_percent' );
        return $own > 0 ? $own : expAppMarket::holdbackPercent();
    }

    /** @return string the next invoice number in the seller's own series: <prefix>-<year>-<00001> (stored) */
    public function nextInvoiceNumber()
    {
        $db = eZDB::instance();
        $id = (int) $this->attribute( 'id' );
        $db->begin();
        $db->query( "UPDATE expmkt_seller SET invoice_seq = invoice_seq + 1 WHERE id = $id" );
        $rows = $db->arrayQuery( "SELECT invoice_seq FROM expmkt_seller WHERE id = $id" );
        $db->commit();
        $seq = (int) ( $rows[0]['invoice_seq'] ?? 0 );
        $this->setAttribute( 'invoice_seq', $seq );
        $prefix = preg_replace( '/[^A-Z0-9]/', '', strtoupper( (string) $this->attribute( 'invoice_prefix' ) ) ) ?: 'S' . $id;
        return $prefix . '-' . gmdate( 'Y', expAppMarket::now() ) . '-' . str_pad( (string) $seq, 5, '0', STR_PAD_LEFT );
    }

    public function scoreData()
    {
        return $this->json( 'score_data' );
    }

    /** Recomputes the public seller score from the record (expAppMarketScore) and stores it. */
    public function refreshScore()
    {
        $id = (int) $this->attribute( 'id' );
        $db = eZDB::instance();
        $sales = (int) ( $db->arrayQuery( "SELECT COUNT(*) AS n FROM expmkt_purchase WHERE seller_id = $id AND paid > 0" )[0]['n'] ?? 0 );
        $refunds = (int) ( $db->arrayQuery( "SELECT COUNT(*) AS n FROM expmkt_purchase WHERE seller_id = $id AND refunded > 0" )[0]['n'] ?? 0 );
        $ratings = $db->arrayQuery( "SELECT r.rating FROM expmkt_review r, expmkt_app a WHERE r.app_id = a.id AND a.seller_id = $id AND r.state = 'approved' AND r.kind = 'verified'" );
        $ratingList = array_map( function ( $row ) { return (int) $row['rating']; }, (array) $ratings );
        $responses = $db->arrayQuery( "SELECT decided - created AS took FROM expmkt_refund WHERE seller_id = $id AND decided > 0 AND decided_by > 0" );
        $hours = array_map( function ( $row ) { return max( 0, (int) $row['took'] ) / 3600; }, (array) $responses );
        $strikes = (int) $this->attribute( 'strikes' );
        $score = expAppMarketScore::compute( array( 'sales' => $sales, 'refunds' => $refunds, 'ratings' => $ratingList,
                                                    'response_hours' => $hours, 'strikes' => $strikes ) );
        $this->setAttribute( 'score', $score['score'] );
        $this->setJSON( 'score_data', $score );
        $this->save();
        return $score;
    }

    /** Adds a strike; at StrikesToDelist active strikes the seller and every app of the seller are delisted. */
    public function addStrike( $reasonType, $note, $appID = 0, $by = 0 )
    {
        $strike = new expAppMarketStrike( array( 'seller_id' => (int) $this->attribute( 'id' ), 'app_id' => (int) $appID,
                                                 'reason_type' => (string) $reasonType, 'note' => mb_substr( (string) $note, 0, 1000 ),
                                                 'created_by' => (int) $by, 'expires' => expAppMarket::now() + 365 * 86400 ) );
        $strike->save();
        $active = expAppMarketStrike::activeCount( (int) $this->attribute( 'id' ) );
        $this->setAttribute( 'strikes', $active );
        $delisted = false;
        if ( $active >= expAppMarket::strikesToDelist() )
        {
            $this->setAttribute( 'state', 'delisted' );
            foreach ( expAppMarketApp::fetchWhere( array( 'seller_id' => (int) $this->attribute( 'id' ) ), null, 0, 1000 ) as $app )
                $app->delist( 'The seller reached ' . $active . ' strikes.' );
            $delisted = true;
        }
        $this->save();
        expAppMarketEvent::add( 'strike', array( 'seller_id' => (int) $this->attribute( 'id' ), 'app_id' => (int) $appID,
                                                 'data' => $reasonType . ( $delisted ? ' (delisted)' : '' ) ) );
        return $delisted;
    }
}
