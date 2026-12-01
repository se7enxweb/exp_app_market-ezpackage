<?php
/**
 * The seller's tax rules per country, the pricing models and promotions, and the store's minimums for an app.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class TaxPricingTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expAppMarket::$settings = expAppMarketTestSettings();
        expAppMarket::$now = 1800000000;
    }

    protected function tearDown(): void
    {
        expAppMarket::$now = null;
    }

    public function testTaxRules()
    {
        $rules = expAppMarketTax::parseRules( '{"DE":{"rate":19,"label":"USt."},"EU":{"rate":0,"label":"Reverse charge","business_only":true},"CH":{"rate":8.1,"label":"MWST","inclusive":true},"*":{"rate":0},"XX1":{"rate":5},"FR":{"rate":"abc"}}' );
        $this->assertSame( array( 'DE', 'EU', 'CH', '*' ), array_keys( $rules ) );
        $this->assertSame( array( 'net' => 9900, 'tax' => 1881, 'gross' => 11781, 'rate' => 1900, 'label' => 'USt.' ), expAppMarketTax::apply( 9900, $rules, 'DE' ) );
        // a business in another EU country: reverse charge; a consumer there: no rule but "*"
        $this->assertSame( 'Reverse charge', expAppMarketTax::apply( 9900, $rules, 'AT', 'ATU12345678' )['label'] );
        $this->assertSame( 0, expAppMarketTax::apply( 9900, $rules, 'AT' )['tax'] );
        $ch = expAppMarketTax::apply( 10810, $rules, 'CH' );
        $this->assertSame( 10810, $ch['gross'] );
        $this->assertSame( 810, $ch['tax'] );
        $this->assertSame( 0, expAppMarketTax::apply( 9900, array(), 'US' )['tax'] );
    }

    protected function app( array $more = array() )
    {
        return $more + array( 'pricing_model' => 'one_time', 'price' => 9900, 'currency' => 'USD', 'billing_interval' => '', 'warranty_days' => 90,
                              'security_days' => 14, 'support_hours' => 48, 'support_channel' => 'tickets', 'upgrade_policy' => 'free',
                              'compat' => '{"exponential":"6.0","php":"8.1-8.5"}' );
    }

    public function testQuoteModels()
    {
        $this->assertSame( 9900, expAppMarketPricing::quote( $this->app() )['price'] );
        $sub = expAppMarketPricing::quote( $this->app( array( 'pricing_model' => 'subscription', 'billing_interval' => 'year', 'trial_days' => 14 ) ) );
        $this->assertTrue( $sub['recurring'] );
        $this->assertSame( 'year', $sub['interval'] );
        $this->assertSame( 14, $sub['trial_days'] );
        $tiers = $this->app( array( 'pricing_model' => 'tiers', 'tiers' => '[{"id":"std","name":"Standard","price":4900},{"id":"pro","name":"Pro","price":19900,"sites":0}]' ) );
        $this->assertSame( 19900, expAppMarketPricing::quote( $tiers, array( 'tier' => 'pro' ) )['price'] );
        $this->expectException( expAppMarketException::class );
        expAppMarketPricing::quote( $tiers, array( 'tier' => 'nope' ) );
    }

    public function testPromotions()
    {
        $app = $this->app( array( 'sale_price' => 7900, 'sale_until' => 1800000100, 'coupons' => '[{"code":"LAUNCH","percent":20},{"code":"OLD","percent":50,"until":1700000000}]' ) );
        $q = expAppMarketPricing::quote( $app );
        $this->assertTrue( $q['sale'] );
        $this->assertSame( 7900, $q['price'] );
        $this->assertSame( 6320, expAppMarketPricing::quote( $app, array( 'coupon' => 'launch' ) )['price'] );
        $this->assertNull( expAppMarketPricing::coupon( $app, 'OLD' ) );
        expAppMarket::$now = 1800000200;
        $this->assertFalse( expAppMarketPricing::quote( $app )['sale'] );
    }

    public function testUpgradePolicies()
    {
        $this->assertSame( 0, expAppMarketPricing::quote( $this->app(), array( 'upgrade_from_major' => 1 ) )['price'] );
        $this->assertSame( 4950, expAppMarketPricing::quote( $this->app( array( 'upgrade_policy' => 'discount', 'upgrade_percent' => 50 ) ), array( 'upgrade_from_major' => 1 ) )['price'] );
        $this->assertSame( 9900, expAppMarketPricing::quote( $this->app( array( 'upgrade_policy' => 'full' ) ), array( 'upgrade_from_major' => 1 ) )['price'] );
    }

    public function testMinimumsAreEnforced()
    {
        $this->assertSame( array(), expAppMarketPricing::validate( $this->app() ) );
        $p = expAppMarketPricing::validate( $this->app( array( 'warranty_days' => 30, 'security_days' => 30, 'compat' => '' ) ) );
        $this->assertArrayHasKey( 'warranty_days', $p );
        $this->assertArrayHasKey( 'security_days', $p );
        $this->assertArrayHasKey( 'compat', $p );
        $this->assertArrayHasKey( 'billing_interval', expAppMarketPricing::validate( $this->app( array( 'pricing_model' => 'subscription' ) ) ) );
    }

    public function testPeriodEnd()
    {
        $this->assertSame( '2027-01-31', gmdate( 'Y-m-d', expAppMarketPricing::periodEnd( gmmktime( 0, 0, 0, 1, 31, 2026 ), 'year' ) ) );
        $this->assertSame( '2026-03-03', gmdate( 'Y-m-d', expAppMarketPricing::periodEnd( gmmktime( 0, 0, 0, 1, 31, 2026 ), 'month' ) ) );
    }

    public function testRefundWindows()
    {
        $paid = 1800000000 - 5 * 86400;
        $this->assertSame( '', expAppMarketRefund::reasonProblem( 'money_back', $paid ) );
        $late = 1800000000 - 20 * 86400;
        $this->assertNotSame( '', expAppMarketRefund::reasonProblem( 'money_back', $late ) );
        $this->assertSame( '', expAppMarketRefund::reasonProblem( 'not_as_described', $late ) );
        $this->assertSame( '', expAppMarketRefund::reasonProblem( 'security', $late ) );
        $this->assertNotSame( '', expAppMarketRefund::reasonProblem( 'whatever', $paid ) );
    }

    public function testPaidSalesStayOffWithoutLegalTexts()
    {
        expAppMarket::$settings = expAppMarketTestSettings( array( 'Market' => array( 'TestMode' => 'disabled', 'PaidSales' => 'enabled' ) ) );
        $this->assertFalse( expAppMarket::paidSalesEnabled() );
        expAppMarket::$settings['Market']['LegalApproved'] = '2026-12-15';
        $this->assertFalse( expAppMarket::paidSalesEnabled() );
        $this->assertCount( 6, expAppMarket::missingLegalTexts() );
        foreach ( array( 'seller-agreement', 'buyer-terms', 'privacy' ) as $t )
            foreach ( array( 'eng', 'ger' ) as $l )
                expAppMarket::$settings['Market']['LegalText']["$t.$l"] = "/legal/$t-$l";
        $this->assertTrue( expAppMarket::paidSalesEnabled() );
        expAppMarket::$settings['Market']['PaidSales'] = 'disabled';
        $this->assertFalse( expAppMarket::paidSalesEnabled() );
    }
}
