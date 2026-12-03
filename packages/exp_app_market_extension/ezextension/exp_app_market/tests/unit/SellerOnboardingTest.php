<?php
/**
 * The seller's way in without staff steps and the parts around it: the default tax rules of the seller's country (EU
 * consumers by OSS and EU businesses by reverse charge in one set of rules), the VIES check of EU VAT ids with its
 * fail-open policy, the signed single-use invite, Stripe Connect (the connected account, the onboarding link, the
 * verified state from Stripe's answer), the store backing while the profile is incomplete, and the safe long text.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class SellerOnboardingTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expAppMarket::$settings = expAppMarketTestSettings();
        expAppMarket::$now = 1764720000; // 2025-12-03
        $GLOBALS['expmkt_stored'] = array();
    }

    protected function tearDown(): void
    {
        expAppMarketHttp::$transport = null;
        expAppMarket::$now = null;
    }

    private function seller( array $values = array() )
    {
        return new expAppMarketSeller( $values + array( 'id' => 1, 'store' => 'exponential', 'user_id' => 0, 'state' => 'active',
                                                        'legal_name' => 'Example Network', 'address' => '', 'country' => '', 'email' => '',
                                                        'support_email' => '', 'payout_method' => '', 'payout_account' => '', 'payout_verified' => 0,
                                                        'terms_accepted' => 0, 'partner_level' => '', 'partner_until' => 0, 'partner_waived' => 1,
                                                        'commission_override' => 0, 'commission_set' => 1, 'provisional' => 0, 'tax_rules' => '',
                                                        'invite_hash' => '', 'invite_expires' => 0, 'stripe_state' => '' ) );
    }

    private function tax( expAppMarketSeller $seller, $country, $vatId = '' )
    {
        return expAppMarketTax::apply( 9900, $seller->taxRules(), $country, $vatId );
    }

    public function testDefaultRulesOfAGermanSeller()
    {
        $seller = $this->seller( array( 'country' => 'DE' ) );
        // German consumer and German business: domestic VAT, no reverse charge at home
        $this->assertSame( array( 'net' => 9900, 'tax' => 1881, 'gross' => 11781, 'rate' => 1900, 'label' => 'VAT' ), $this->tax( $seller, 'DE' ) );
        $this->assertSame( 1881, $this->tax( $seller, 'DE', 'DE143454214' )['tax'] );
        // Austrian business: reverse charge; Austrian consumer: Austrian VAT (OSS)
        $this->assertSame( array( 'net' => 9900, 'tax' => 0, 'gross' => 9900, 'rate' => 0, 'label' => 'Reverse charge' ), $this->tax( $seller, 'AT', 'ATU12345678' ) );
        $this->assertSame( 1980, $this->tax( $seller, 'AT' )['tax'] );
        $this->assertSame( 2000, $this->tax( $seller, 'AT' )['rate'] );
        // a Finnish consumer: 25.5 %
        $this->assertSame( 2525, $this->tax( $seller, 'FI' )['tax'] );
        // outside the EU: no tax
        $this->assertSame( 0, $this->tax( $seller, 'US' )['tax'] );
        $this->assertSame( 0, $this->tax( $seller, 'CH', 'CHE-123.456.789' )['tax'] );
    }

    public function testDefaultRulesWithoutACountryAndOutsideTheEU()
    {
        // no country yet: EU consumers OSS, EU businesses reverse charge, everyone else nothing (never 0 for every buyer)
        $none = $this->seller();
        $this->assertSame( 1881, $this->tax( $none, 'DE' )['tax'] );
        $this->assertSame( 0, $this->tax( $none, 'DE', 'DE143454214' )['tax'] );
        $this->assertSame( 0, $this->tax( $none, 'US' )['tax'] );
        // a seller in the United States: non-Union OSS for EU consumers, reverse charge for EU businesses, no US rule
        $us = $this->seller( array( 'country' => 'US' ) );
        $this->assertSame( 2079, $this->tax( $us, 'NL' )['tax'] );
        $this->assertSame( 0, $this->tax( $us, 'NL', 'NL123456789B01' )['tax'] );
        $this->assertSame( 0, $this->tax( $us, 'US' )['tax'] );
        $this->assertArrayNotHasKey( 'US', expAppMarketTax::defaultRules( 'US' ) );
    }

    public function testRulesKeepOwnRulesAndFollowTheCountryWhenTheyAreTheDefaults()
    {
        $seller = $this->seller( array( 'country' => 'DE' ) );
        $seller->refreshDefaultTaxRules();
        $this->assertTrue( $seller->taxRulesAuto() );
        $seller->setAttribute( 'country', 'AT' );
        $seller->refreshDefaultTaxRules();
        $this->assertSame( 1980, $this->tax( $seller, 'AT', 'ATU12345678' )['tax'], 'an Austrian seller charges Austrian VAT at home' );
        $own = $this->seller( array( 'country' => 'DE', 'tax_rules' => '{"*":{"rate":7,"label":"own"}}' ) );
        $own->refreshDefaultTaxRules();
        $this->assertFalse( $own->taxRulesAuto() );
        $this->assertSame( 'own', $this->tax( $own, 'AT' )['label'] );
        // both kinds of EU rule in one key, with a staff override of a rate
        expAppMarket::$settings['Tax'] = array( 'StandardRate' => array( 'FR' => '21' ) );
        $this->assertSame( 2079, $this->tax( $seller, 'FR' )['tax'], 'a French consumer at the overridden rate' );
    }

    public function testParseRulesTakesOneRuleOrAList()
    {
        $rules = expAppMarketTax::parseRules( '{"_auto":1,"EU":[{"rate":0,"label":"RC","business_only":true},{"rate":"buyer","label":"VAT"}],"*":{"rate":0},"XX":[{"rate":"x"}]}' );
        $this->assertSame( array( 'EU', '*' ), array_keys( $rules ) );
        $this->assertCount( 2, $rules['EU'] );
        $this->assertSame( 'buyer', $rules['EU'][1]['rate'] );
        $this->assertTrue( expAppMarketTax::isAuto( '' ) );
        $this->assertFalse( expAppMarketTax::isAuto( '{"*":{"rate":0}}' ) );
    }

    public function testViesAnswersAndTheFailOpenPolicy()
    {
        $calls = 0;
        expAppMarketHttp::$transport = function ( $method, $url ) use ( &$calls )
        {
            $calls++;
            if ( strpos( $url, '/ms/DE/vat/143454214' ) !== false )
                return array( 200, array(), '{"isValid":true,"userError":"VALID"}' );
            if ( strpos( $url, '/ms/AT/vat/U00000000' ) !== false )
                return array( 200, array(), '{"isValid":false,"userError":"INVALID"}' );
            if ( strpos( $url, '/ms/EL/' ) !== false )
                return array( 200, array(), '{"isValid":false,"userError":"MS_UNAVAILABLE"}' );
            return array( 503, array(), 'down' );
        };
        $this->assertSame( array( 'DE', '143454214' ), expAppMarketVies::split( 'de 143 454 214', 'DE' ) );
        $this->assertSame( array( 'EL', '123456789' ), expAppMarketVies::split( '123456789', 'GR' ) );
        $this->assertNull( expAppMarketVies::split( 'ATU1', 'AT' ) );
        $this->assertNull( expAppMarketVies::split( 'FR12345678901', 'DE' ), 'a French id for a German buyer' );

        $ok = expAppMarketVies::check( 'DE143454214', 'DE' );
        $this->assertSame( array( 'valid', true, 'DE143454214' ), array( $ok['state'], $ok['business'], $ok['id'] ) );
        $bad = expAppMarketVies::check( 'ATU00000000', 'AT' );
        $this->assertSame( array( 'invalid', false ), array( $bad['state'], $bad['business'] ) );
        $this->assertStringContainsString( 'VIES', $bad['message'] );
        $this->assertSame( 'malformed', expAppMarketVies::check( 'nonsense!', 'AT' )['state'] );
        // VIES or the member state down: accepted as a business (fail-open), unless switched off
        $down = expAppMarketVies::check( 'EL123456789', 'GR' );
        $this->assertSame( array( 'unchecked', true ), array( $down['state'], $down['business'] ) );
        $this->assertSame( 'unchecked', expAppMarketVies::check( 'FR12345678901', 'FR' )['state'] );
        expAppMarket::$settings['Vies'] = array( 'FailOpen' => 'disabled' );
        $refused = expAppMarketVies::check( 'FR12345678901', 'FR' );
        $this->assertSame( array( 'unchecked', false ), array( $refused['state'], $refused['business'] ) );
        // outside the EU and no id: no call
        $before = $calls;
        $this->assertTrue( expAppMarketVies::check( 'CHE-123.456.789', 'CH' )['business'] );
        $this->assertFalse( expAppMarketVies::check( '', 'DE' )['business'] );
        $this->assertSame( $before, $calls );
        // the label says when the id was not confirmed
        expAppMarket::$settings['Vies'] = array();
        $tax = expAppMarketCheckout::taxFor( 9900, $this->seller( array( 'country' => 'DE' ) ), 'GR', $down );
        $this->assertSame( 0, $tax['tax'] );
        $this->assertStringContainsString( 'not yet confirmed', $tax['label'] );
    }

    public function testInviteIsSignedSingleUseAndExpiring()
    {
        $secret = 'test-signing-secret';
        $token = 'abcdefghijklmnopqrstuvwx';
        $expires = expAppMarket::$now + 14 * 86400;
        $seller = $this->seller( array( 'invite_hash' => hash( 'sha256', $token ), 'invite_expires' => $expires ) );
        $sig = expAppMarketInvite::signature( 1, $expires, $token, $secret );
        $this->assertSame( 'market/invite/1/' . $expires . '/' . $token . '/' . $sig, expAppMarketInvite::path( 1, $expires, $token, $secret ) );
        $this->assertSame( '', expAppMarketInvite::check( $seller, $expires, $token, $sig, $secret ) );
        $this->assertStringContainsString( 'not valid', expAppMarketInvite::check( $seller, $expires, $token, str_repeat( '0', 64 ), $secret ) );
        $this->assertStringContainsString( 'not valid', expAppMarketInvite::check( $seller, $expires + 1, $token, $sig, $secret ), 'a changed expiry' );
        $this->assertStringContainsString( 'expired', expAppMarketInvite::check( $seller, $expires, $token, $sig, $secret, $expires + 1 ) );
        $replaced = $this->seller( array( 'invite_hash' => hash( 'sha256', 'another-token-of-24-chars' ), 'invite_expires' => $expires ) );
        $this->assertStringContainsString( 'replaced', expAppMarketInvite::check( $replaced, $expires, $token, $sig, $secret ) );
        $taken = $this->seller( array( 'user_id' => 77, 'invite_hash' => '', 'invite_expires' => 0 ) );
        $this->assertStringContainsString( 'used already', expAppMarketInvite::check( $taken, $expires, $token, $sig, $secret ) );
        $this->assertStringContainsString( 'not valid', expAppMarketInvite::check( null, $expires, $token, $sig, $secret ) );
    }

    public function testStripeConnectAccountLinkAndStatus()
    {
        $posted = array();
        expAppMarketHttp::$transport = expAppMarketTestTransport( array(
            'GET /v1/account' => function ( $url ) { return strpos( $url, '/v1/accounts/' ) !== false
                ? array( 200, array(), json_encode( array( 'id' => 'acct_1X', 'payouts_enabled' => true, 'details_submitted' => true, 'capabilities' => array( 'transfers' => 'active' ) ) ) )
                : array( 200, array(), json_encode( array( 'id' => 'acct_platform', 'country' => 'US' ) ) ); },
            'POST /v1/accounts' => function ( $url, $body ) use ( &$posted ) { parse_str( $body, $posted ); return array( 200, array(), '{"id":"acct_1X"}' ); },
            'POST /v1/account_links' => array( 'url' => 'https://connect.stripe.test/setup/e/acct_1X/abc' ),
        ) );
        $stripe = expAppMarketPaymentProvider::get( 'stripe' );
        $seller = $this->seller( array( 'country' => 'DE', 'email' => 'sales@example.com', 'user_id' => 42 ) );
        $this->assertSame( 'acct_1X', $stripe->connectAccount( $seller ) );
        $this->assertSame( 'express', $posted['type'] );
        $this->assertSame( 'DE', $posted['country'] );
        $this->assertSame( 'true', $posted['capabilities']['transfers']['requested'] );
        $this->assertSame( 'recipient', $posted['tos_acceptance']['service_agreement'], 'cross-border payouts from a US platform' );
        $this->assertSame( array( 'stripe', 'acct_1X', 0, 'incomplete' ), array( $seller->attribute( 'payout_method' ), $seller->attribute( 'payout_account' ),
                                                                                $seller->attribute( 'payout_verified' ), $seller->attribute( 'stripe_state' ) ) );
        // a second press reuses the account
        $this->assertSame( 'acct_1X', $stripe->connectAccount( $seller ) );
        $this->assertSame( 'https://connect.stripe.test/setup/e/acct_1X/abc', $stripe->onboardingLink( 'acct_1X', 'https://s/re', 'https://s/back' ) );
        $status = $stripe->connectStatus( 'acct_1X' );
        $this->assertSame( 'verified', $status['state'] );
        $seller->applyStripeStatus( $status );
        $this->assertSame( expAppMarket::$now, $seller->attribute( 'payout_verified' ) );
        // Stripe stops payouts: no longer verified
        $seller->applyStripeStatus( expAppMarketStripe::statusOf( array( 'id' => 'acct_1X', 'payouts_enabled' => false, 'details_submitted' => true,
                                                                          'requirements' => array( 'disabled_reason' => 'rejected.fraud' ) ) ) );
        $this->assertSame( array( 0, 'restricted' ), array( $seller->attribute( 'payout_verified' ), $seller->attribute( 'stripe_state' ) ) );
        $this->assertSame( 'pending', expAppMarketStripe::statusOf( array( 'details_submitted' => true, 'requirements' => array( 'disabled_reason' => 'requirements.pending_verification' ) ) )['state'] );
        $this->assertSame( 'incomplete', expAppMarketStripe::statusOf( array() )['state'] );
        // no country yet: no account
        $this->expectException( expAppMarketException::class );
        $stripe->connectAccount( $this->seller() );
    }

    public function testStripeWithoutAKeyIsNotOffered()
    {
        expAppMarket::$settings['SecretValues']['stripe_key'] = '';
        $this->assertFalse( expAppMarketPaymentProvider::get( 'stripe' )->isConfigured() );
        $this->assertArrayNotHasKey( 'stripe', expAppMarketPaymentProvider::usableList() );
        $this->assertArrayHasKey( 'paypal', expAppMarketPaymentProvider::usableList() );
    }

    public function testStoreBackingSellsWhileOnlyTheOwnersPartsAreOpen()
    {
        $seller = $this->seller();
        $this->assertFalse( $seller->canSell() );
        $seller->setAttribute( 'provisional', expAppMarket::$now );
        $this->assertTrue( $seller->canSell() );
        $this->assertContains( 'a verified payout account', $seller->missing() );
        // the store's support until the seller gives one
        expAppMarket::$settings['Market']['SupportEmail'] = 'support@store.example';
        $this->assertSame( 'support@store.example', $seller->supportAddress() );
        $seller->setAttribute( 'support_email', 'help@seller.example' );
        $this->assertSame( 'help@seller.example', $seller->supportAddress() );
        // what the store requires itself still counts
        $this->assertFalse( $this->seller( array( 'provisional' => 1, 'legal_name' => '' ) )->canSell() );
        $this->assertFalse( $this->seller( array( 'provisional' => 1, 'state' => 'pending' ) )->canSell() );
        $this->assertFalse( $this->seller( array( 'provisional' => 1, 'partner_waived' => 0 ) )->canSell() );
    }

    public function testLongTextIsSafeHtml()
    {
        $html = expAppMarketText::html( "Intro with **bold** and `code`.\n\n- one\n  continued\n- <b>two</b>\n\n## Head\n\n<script>alert(1)</script>" );
        $this->assertSame( "<p>Intro with <strong>bold</strong> and <code>code</code>.</p>\n<ul><li>one continued</li><li>&lt;b&gt;two&lt;/b&gt;</li></ul>\n<h3>Head</h3>\n<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>", $html );
        $this->assertSame( '', expAppMarketText::html( "  \n " ) );
    }
}
