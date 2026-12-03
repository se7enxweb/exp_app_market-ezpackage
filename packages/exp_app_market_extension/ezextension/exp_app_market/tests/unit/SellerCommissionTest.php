<?php
/**
 * A seller's own commission and the waived partner requirement, both set by store staff: the own rate comes before
 * the level's rate (0 included), the split and refunds follow it, the checkout preview shows it, each change is
 * recorded, and a seller with the waiver sells without a partner subscription.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class SellerCommissionTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expAppMarket::$settings = expAppMarketTestSettings();
        $GLOBALS['expmkt_stored'] = array();
    }

    protected function tearDown(): void
    {
        expAppMarketHttp::$transport = null;
    }

    private function seller( array $values = array() )
    {
        return new expAppMarketSeller( $values + array( 'id' => 5, 'store' => 'exponential', 'user_id' => 42, 'state' => 'active',
                                                        'legal_name' => 'Example Seller', 'address' => 'Street 1', 'country' => 'DE',
                                                        'payout_verified' => 1, 'terms_accepted' => 1, 'partner_level' => '', 'partner_until' => 0,
                                                        'commission_override' => 0, 'commission_set' => 0, 'partner_waived' => 0 ) );
    }

    private function events( $type )
    {
        $out = array();
        foreach ( $GLOBALS['expmkt_stored'] as list( $class, $values ) )
            if ( $class === 'expAppMarketEvent' && $values['type'] === $type )
                $out[] = $values;
        return $out;
    }

    public function testLevelRateWithoutAnOwnCommission()
    {
        $this->assertSame( 1500, $this->seller()->commissionRate() );
        $this->assertSame( 1000, $this->seller( array( 'partner_level' => 'platinum', 'partner_until' => time() + 86400 ) )->commissionRate() );
        $this->assertFalse( $this->seller()->hasOwnCommission() );
        $this->assertSame( '15', $this->seller()->commissionPercent() );
    }

    public function testOwnCommissionComesBeforeTheLevelZeroIncluded()
    {
        $seller = $this->seller( array( 'partner_level' => 'platinum', 'partner_until' => time() + 86400 ) );
        $seller->setOwnCommission( '0', 14, 'EXP MCP: 100 % to the seller' );
        $this->assertTrue( $seller->hasOwnCommission() );
        $this->assertSame( 0, $seller->commissionRate() );
        $this->assertSame( '0', $seller->commissionPercent() );
        $seller->setOwnCommission( '12.5', 14 );
        $this->assertSame( 1250, $seller->commissionRate() );
        $this->assertSame( '12.5', $seller->commissionPercent() );
        $seller->setOwnCommission( null, 14 );
        $this->assertFalse( $seller->hasOwnCommission() );
        $this->assertSame( 1000, $seller->commissionRate() );
        $log = $this->events( 'seller_commission' );
        $this->assertCount( 3, $log );
        $this->assertSame( 'level rate -> 0 %: EXP MCP: 100 % to the seller', $log[0]['data'] );
        $this->assertSame( 14, $log[0]['user_id'] );
        $this->assertSame( 5, $log[0]['seller_id'] );
        $this->assertSame( '12.5 % -> level rate', $log[2]['data'] );
    }

    public function testOwnCommissionIsAPercentFrom0To100()
    {
        foreach ( array( '-1', '101', 'none' ) as $bad )
        {
            try
            {
                $this->seller()->setOwnCommission( $bad, 14 );
                $this->fail( "accepted $bad" );
            }
            catch ( expAppMarketException $e )
            {
                $this->assertStringContainsString( '0 to 100', $e->getMessage() );
            }
        }
        $this->assertSame( array(), $this->events( 'seller_commission' ) );
    }

    public function testZeroCommissionSplitAndRefunds()
    {
        $seller = $this->seller();
        $seller->setOwnCommission( 0, 14 );
        // USD 99.00 a year, US buyer (no tax), Stripe's fee 2.9 % + 0.30 = 3.17: the seller gets the whole base
        $s = expAppMarketSplit::compute( 9900, 317, 0, $seller->commissionRate() );
        $this->assertSame( 0, $s['commission'] );
        $this->assertSame( 9583, $s['base'] );
        $this->assertSame( 9583, $s['seller_net'] );
        // German buyer, 19 % USt.: the tax goes to the seller too
        $de = expAppMarketSplit::compute( 11781, 372, 1881, $seller->commissionRate() );
        $this->assertSame( 0, $de['commission'] );
        $this->assertSame( 11781 - 372, $de['seller_net'] );
        // refunds: nothing comes back from the store, the seller returns the whole amount
        $this->assertSame( array( 'refund' => 9900, 'commission_back' => 0, 'seller_back' => 9900 ), expAppMarketSplit::refund( $s, 9900 ) );
        $this->assertSame( array( 'refund' => 4950, 'commission_back' => 0, 'seller_back' => 4950 ), expAppMarketSplit::refund( $s, 4950 ) );
        // the month's payout: no commission, so no commission invoice
        $p = expAppMarketPayout::compute( array( $s ), array(), 10 );
        $this->assertSame( 0, $p['commission'] );
        $this->assertSame( 9583, $p['net'] );
    }

    public function testPartnerWaiverLetsTheSellerSellWithoutASubscription()
    {
        $seller = $this->seller();
        $this->assertSame( array( 'an active Exponential Partner subscription' ), $seller->missing() );
        $seller->setPartnerWaived( true, 14, 'owner decision' );
        $this->assertTrue( $seller->partnerWaived() );
        $this->assertSame( array(), $seller->missing() );
        $this->assertTrue( $seller->canSell() );
        // waiving again changes nothing and records nothing
        $seller->setPartnerWaived( true, 14 );
        $this->assertCount( 1, $this->events( 'seller_partner_waiver' ) );
        $seller->setPartnerWaived( false, 14 );
        $this->assertFalse( $seller->canSell() );
        $log = $this->events( 'seller_partner_waiver' );
        $this->assertSame( array( 'waived: owner decision', 'required again' ), array_column( $log, 'data' ) );
    }

    public function testASellerWaitingForItsOwnerCannotSell()
    {
        $seller = $this->seller( array( 'user_id' => 0, 'partner_waived' => time() ) );
        $this->assertSame( array( 'the owner\'s account' ), $seller->missing() );
        $this->assertFalse( $seller->canSell() );
    }

    public function testCheckoutPreviewShowsTheSplitAndTheTaxLines()
    {
        // VIES confirms the VAT ids of this test (no network in the tests)
        expAppMarketHttp::$transport = function () { return array( 200, array(), '{"isValid":true,"userError":"VALID"}' ); };
        $seller = $this->seller( array( 'tax_rules' => json_encode( array( 'DE' => array( 'rate' => 19, 'label' => 'USt.' ),
                                                                         'EU' => array( 'rate' => 0, 'label' => 'Reverse charge', 'business_only' => true ),
                                                                         '*' => array( 'rate' => 0, 'label' => '' ) ) ) ) );
        $seller->setOwnCommission( 0, 14 );
        $app = new expAppMarketApp( array( 'store' => 'exponential', 'seller_id' => 5, 'package_name' => 'vendor/app', 'state' => 'draft',
                                           'pricing_model' => 'subscription', 'billing_interval' => 'year', 'price' => 9900, 'currency' => 'USD' ) );
        $us = expAppMarketCheckout::preview( $app, $seller, array( 'country' => 'US' ) );
        $this->assertSame( array( 9900, 0, 9900, 317, 0, 9583 ), array( $us['price'], $us['tax'], $us['gross'], $us['fee'], $us['commission'], $us['seller_net'] ) );
        $this->assertTrue( $us['recurring'] );
        $this->assertSame( 'year', $us['interval'] );
        // a German business buyer of a German seller pays German VAT (no reverse charge inside one country)
        $de = expAppMarketCheckout::preview( $app, $seller, array( 'country' => 'DE', 'vat_id' => 'DE123456789' ) );
        $this->assertSame( array( 1881, 'USt.', 1900, 11781 ), array( $de['tax'], $de['tax_label'], $de['tax_rate'], $de['gross'] ) );
        $this->assertSame( 0, $de['commission'] );
        $this->assertSame( $de['gross'], $de['fee'] + $de['commission'] + $de['seller_net'] );
        $this->assertSame( 1881, $de['seller_tax_share'] );
        // another EU country with a VAT id: reverse charge
        $at = expAppMarketCheckout::preview( $app, $seller, array( 'country' => 'AT', 'vat_id' => 'ATU12345678', 'fee' => 0 ) );
        $this->assertSame( array( 0, 'Reverse charge', 9900, 0, 9900 ), array( $at['tax'], $at['tax_label'], $at['gross'], $at['fee'], $at['seller_net'] ) );
        // with the store's commission the preview shows it
        $seller->setOwnCommission( null, 14 );
        $us15 = expAppMarketCheckout::preview( $app, $seller, array( 'country' => 'US' ) );
        $this->assertSame( 1437, $us15['commission'] );
    }

    public function testTheNewColumnsAreInTheSchemaAndTheUpgradeFiles()
    {
        $fields = expAppMarketSchema::definition()['expmkt_seller']['fields'];
        foreach ( array( 'commission_override', 'commission_set', 'partner_waived' ) as $field )
        {
            $this->assertArrayHasKey( $field, $fields );
            foreach ( array( 'mysql', 'postgresql', 'sqlite', 'oracle' ) as $engine )
                $this->assertMatchesRegularExpression( '/ALTER TABLE expmkt_seller ADD (COLUMN )?' . $field . ' /i',
                                                       (string) file_get_contents( dirname( __DIR__, 2 ) . "/sql/$engine/upgrade.sql" ), "$engine upgrade adds $field" );
        }
    }
}
