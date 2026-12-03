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
 *
 * Set by store staff only, for one seller (the admin's seller list or ./console ext:exp_app_market:seller commission|
 * waive-partner), each change recorded in the market's event record:
 *   - an own commission (commission_override in basis points, in force while commission_set holds the time it was set):
 *     it comes before the rate of the partner level, 0 included (a seller the store takes nothing from);
 *   - a waived partner requirement (partner_waived holds the time): the seller sells without a partner subscription,
 *     and the daily partner check does not hide the seller's apps.
 * A seller record may wait for its owner's account (user_id 0, at most one per store) until staff hand it over, or
 * until the owner opens the invite link staff made for it (expAppMarketInvite: signed, single use, expiring), which
 * creates or signs in the account and hands the record to it without a staff step.
 *
 * Store backing (provisional holds the time staff set it): while the owner has not completed the profile, the seller's
 * listed apps stay on sale; what is still open is the owner's part (address and country, the payout account, the
 * seller agreement, the owner's account). Sales are recorded to the seller as usual and payouts wait until the payout
 * account is verified (expAppMarketPayout::pay() refuses before); the app page shows the store's support address until
 * the seller gives one. Everything else (state active, a legal name, the partner requirement) still applies.
 *
 * Payouts through Stripe Connect: the seller connects a Stripe account from the profile (Stripe's hosted onboarding,
 * expAppMarketStripe::connect...), and the payout account counts as verified when Stripe reports the connected account
 * can be paid out (stripe_state "verified"); no staff step.
 */
class expAppMarketSeller extends expAppMarketObject
{
    /** What the owner completes; a store-backed (provisional) seller sells while only these are open */
    const OWNER_PARTS = array( 'address and country', 'a verified payout account', 'the seller agreement', 'the owner\'s account' );

    public static function definition()
    {
        return self::tableDefinition( 'expmkt_seller', __CLASS__, array( 'function_attributes' => array(
            'can_sell' => 'canSell', 'missing' => 'missing', 'partner_active' => 'partnerActive', 'score_data_list' => 'scoreData',
            'tax_rule_list' => 'taxRules', 'level_name' => 'levelName', 'has_own_commission' => 'hasOwnCommission',
            'commission_percent' => 'commissionPercent', 'partner_is_waived' => 'partnerWaived', 'is_provisional' => 'isProvisional',
            'support_address' => 'supportAddress', 'has_own_support' => 'hasOwnSupport', 'tax_rules_auto' => 'taxRulesAuto',
            'invite_open' => 'inviteOpen' ) ) );
    }

    /** @return bool whether store staff back the seller's sales while the owner completes the profile */
    public function isProvisional()
    {
        return (int) $this->attribute( 'provisional' ) > 0;
    }

    /** Store backing on (true) or off; staff only, recorded in the event record. */
    public function setProvisional( $on, $staffUserID, $note = '' )
    {
        $was = $this->isProvisional();
        $this->setAttribute( 'provisional', $on ? ( (int) $this->attribute( 'provisional' ) ?: expAppMarket::now() ) : 0 );
        $this->save();
        if ( $was !== (bool) $on )
            expAppMarketEvent::add( 'seller_provisional', array( 'seller_id' => (int) $this->attribute( 'id' ), 'user_id' => (int) $staffUserID,
                                                                 'data' => mb_substr( ( $on ? 'store backing on' : 'store backing off' ) . ( trim( (string) $note ) !== '' ? ': ' . trim( (string) $note ) : '' ), 0, 1000 ) ) );
        return $this;
    }

    /** @return bool whether the seller gave an own support address */
    public function hasOwnSupport()
    {
        return filter_var( trim( (string) $this->attribute( 'support_email' ) ), FILTER_VALIDATE_EMAIL ) !== false;
    }

    /** @return string the support address buyers see: the seller's own, until then the store's */
    public function supportAddress()
    {
        return $this->hasOwnSupport() ? trim( (string) $this->attribute( 'support_email' ) ) : expAppMarket::supportEmail();
    }

    /** @return bool whether the seller's tax rules are the store's defaults for the seller's country */
    public function taxRulesAuto()
    {
        return expAppMarketTax::isAuto( (string) $this->attribute( 'tax_rules' ) );
    }

    /** @return bool whether an invite link of this seller is open (made, not used, not expired) */
    public function inviteOpen()
    {
        return (string) $this->attribute( 'invite_hash' ) !== '' && (int) $this->attribute( 'invite_expires' ) >= expAppMarket::now();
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
        if ( !$this->partnerActive() && !$this->partnerWaived() )
            $missing[] = 'an active ' . ( expAppMarket::partnerProgram() === '7x' ? '7x Partner' : 'Exponential Partner' ) . ' subscription';
        if ( !(int) $this->attribute( 'user_id' ) )
            $missing[] = 'the owner\'s account';
        return $missing;
    }

    /** @return bool whether store staff waived the partner subscription for this seller */
    public function partnerWaived()
    {
        return (int) $this->attribute( 'partner_waived' ) > 0;
    }

    /** @return bool whether store staff set an own commission for this seller */
    public function hasOwnCommission()
    {
        return (int) $this->attribute( 'commission_set' ) > 0;
    }

    /** @return string the commission in force as a percent ("0", "12.5", "15") */
    public function commissionPercent()
    {
        return rtrim( rtrim( number_format( $this->commissionRate() / 100, 2, '.', '' ), '0' ), '.' );
    }

    /**
     * Sets or removes (null) the seller's own commission; staff only, recorded in the event record.
     * @param string|float|null $percent 0 to 100, up to two decimals; null: the partner level's rate again
     */
    public function setOwnCommission( $percent, $staffUserID, $note = '' )
    {
        $before = $this->hasOwnCommission() ? $this->commissionPercent() . ' %' : 'level rate';
        if ( $percent === null || $percent === '' )
        {
            $this->setAttribute( 'commission_override', 0 );
            $this->setAttribute( 'commission_set', 0 );
        }
        else
        {
            if ( !is_numeric( $percent ) || (float) $percent < 0 || (float) $percent > 100 )
                throw new expAppMarketException( 'A commission is a percent from 0 to 100.' );
            $this->setAttribute( 'commission_override', (int) round( (float) $percent * 100 ) );
            $this->setAttribute( 'commission_set', expAppMarket::now() );
        }
        $after = $this->hasOwnCommission() ? $this->commissionPercent() . ' %' : 'level rate';
        $this->save();
        expAppMarketEvent::add( 'seller_commission', array( 'seller_id' => (int) $this->attribute( 'id' ), 'user_id' => (int) $staffUserID,
                                                             'data' => mb_substr( "$before -> $after" . ( trim( (string) $note ) !== '' ? ': ' . trim( (string) $note ) : '' ), 0, 1000 ) ) );
        return $this;
    }

    /** Waives the partner requirement (true) or ends the waiver (false); staff only, recorded in the event record. */
    public function setPartnerWaived( $waived, $staffUserID, $note = '' )
    {
        $was = $this->partnerWaived();
        $this->setAttribute( 'partner_waived', $waived ? ( (int) $this->attribute( 'partner_waived' ) ?: expAppMarket::now() ) : 0 );
        $this->save();
        if ( $was !== (bool) $waived )
            expAppMarketEvent::add( 'seller_partner_waiver', array( 'seller_id' => (int) $this->attribute( 'id' ), 'user_id' => (int) $staffUserID,
                                                                    'data' => mb_substr( ( $waived ? 'waived' : 'required again' ) . ( trim( (string) $note ) !== '' ? ': ' . trim( (string) $note ) : '' ), 0, 1000 ) ) );
        return $this;
    }

    public function canSell()
    {
        if ( $this->attribute( 'state' ) !== 'active' )
            return false;
        $missing = $this->missing();
        if ( !$missing )
            return true;
        // store backing: only the owner's own parts may still be open
        return $this->isProvisional() && !array_diff( $missing, self::OWNER_PARTS );
    }

    /**
     * @return array the tax rules (expAppMarketTax::parseRules): the seller's own, or without any the store's defaults
     *               for the seller's country (EU consumers their VAT by OSS, EU businesses reverse charge)
     */
    public function taxRules()
    {
        $own = expAppMarketTax::parseRules( (string) $this->attribute( 'tax_rules' ) );
        return $own ?: expAppMarketTax::parseRules( expAppMarketTax::defaultRules( (string) $this->attribute( 'country' ) ) );
    }

    /** Sets the store's default tax rules for the seller's country when the seller has none or has the defaults. */
    public function refreshDefaultTaxRules()
    {
        if ( $this->taxRulesAuto() )
            $this->setJSON( 'tax_rules', expAppMarketTax::defaultRules( (string) $this->attribute( 'country' ) ) );
        return $this;
    }

    /**
     * Takes the state of the seller's Stripe connected account (expAppMarketStripe::connectStatus()): the payout
     * account is verified while Stripe can pay it out, and no longer when Stripe stops it.
     */
    public function applyStripeStatus( array $status )
    {
        $was = (int) $this->attribute( 'payout_verified' );
        $this->setAttribute( 'payout_method', 'stripe' );
        $this->setAttribute( 'payout_account', (string) $status['account'] );
        $this->setAttribute( 'stripe_state', (string) $status['state'] );
        $this->setAttribute( 'stripe_checked', expAppMarket::now() );
        $this->setAttribute( 'payout_verified', $status['state'] === 'verified' ? ( $was ?: expAppMarket::now() ) : 0 );
        $this->save();
        if ( (bool) $was !== ( $status['state'] === 'verified' ) )
            expAppMarketEvent::add( 'seller_payout_account', array( 'seller_id' => (int) $this->attribute( 'id' ),
                                                                    'data' => 'Stripe ' . $status['account'] . ': ' . $status['state'] ) );
        return $this;
    }

    /** @return int commission in basis points: the seller's own (set by staff) or the rate of the seller's level */
    public function commissionRate()
    {
        if ( $this->hasOwnCommission() )
            return max( 0, min( 10000, (int) $this->attribute( 'commission_override' ) ) );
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
