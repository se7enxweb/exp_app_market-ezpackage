<?php
/**
 * Money in minor units, the split of a payment (fees first, then the commission, the tax to the seller), refunds and
 * the holdback.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class MoneyAndSplitTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expAppMarket::$settings = expAppMarketTestSettings();
    }

    public function testParseAndFormat()
    {
        $this->assertSame( 9900, expAppMarketMoney::parse( '99', 'USD' ) );
        $this->assertSame( 9900, expAppMarketMoney::parse( '99.00', 'USD' ) );
        $this->assertSame( 123450, expAppMarketMoney::parse( '1,234.5', 'EUR' ) );
        $this->assertSame( 1000, expAppMarketMoney::parse( '9.995', 'USD' ) );
        $this->assertSame( 500, expAppMarketMoney::parse( '500', 'JPY' ) );
        $this->assertSame( 'USD 99.00', expAppMarketMoney::format( 9900, 'USD' ) );
        $this->assertSame( 'KWD 1.500', expAppMarketMoney::format( 1500, 'KWD' ) );
        $this->assertSame( '-0.05', expAppMarketMoney::decimal( -5, 'USD' ) );
    }

    public function testSplitFeesFirstThenCommissionTaxToSeller()
    {
        // the worked example of the seller handbook: USD 99.00 + 19 % tax, fee 3.72
        $s = expAppMarketSplit::compute( 11781, 372, 1881, 1500 );
        $this->assertSame( 9528, $s['base'] );
        $this->assertSame( 1429, $s['commission'] );
        $this->assertSame( 9980, $s['seller_net'] );
        $this->assertSame( $s['gross'], $s['fee'] + $s['commission'] + $s['seller_net'] );
    }

    public function testSplitAlwaysAddsUp()
    {
        foreach ( array( array( 9900, 317, 0, 1500 ), array( 100, 59, 19, 1500 ), array( 50, 80, 8, 1500 ), array( 9900, 0, 0, 1000 ), array( 1, 0, 0, 1500 ) ) as $case )
        {
            $s = expAppMarketSplit::compute( ...$case );
            $this->assertGreaterThanOrEqual( 0, $s['seller_net'] );
            // the fee, the commission and the seller's share are the whole payment (a fee above the payment takes it all)
            $this->assertSame( $s['gross'], min( $s['fee'], $s['gross'] ) + $s['commission'] + $s['seller_net'], 'parts add up for ' . implode( ',', $case ) );
        }
    }
    public function testEXPMCPAt99AYear()
    {
        // EXP MCP: USD 99.00 a year, no tax rule; Stripe's fee 2.9 % + 0.30 = 3.17
        $s = expAppMarketSplit::compute( 9900, 317, 0, expAppMarket::commissionRate( '' ) );
        $this->assertSame( 1437, $s['commission'] );
        $this->assertSame( 8146, $s['seller_net'] );
    }

    public function testCommissionByPartnerLevel()
    {
        $this->assertSame( 1500, expAppMarket::commissionRate( 'gold' ) );
        $this->assertSame( 1000, expAppMarket::commissionRate( 'platinum' ) );
        $this->assertSame( 1500, expAppMarket::commissionRate( '' ) );
    }

    public function testRefundGivesBackCommissionProportionally()
    {
        $s = expAppMarketSplit::compute( 9900, 317, 0, 1500 );
        $full = expAppMarketSplit::refund( $s, 9900 );
        $this->assertSame( 1437, $full['commission_back'] );
        $this->assertSame( 9900 - 1437, $full['seller_back'] );
        $half = expAppMarketSplit::refund( $s, 4950 );
        $this->assertSame( 718, $half['commission_back'] );
    }

    public function testHoldback()
    {
        $h = expAppMarketSplit::holdback( 8146, 10 );
        $this->assertSame( 815, $h['holdback'] );
        $this->assertSame( 7331, $h['payable'] );
    }

    public function testPayoutComputation()
    {
        $p = array( 'gross' => 9900, 'fee' => 317, 'tax' => 0, 'commission' => 1437, 'seller_net' => 8146 );
        $c = expAppMarketPayout::compute( array( $p, $p ), array( array( 'seller_back' => 8463 ) ), 10, 500 );
        $this->assertSame( 19800, $c['gross'] );
        $this->assertSame( 2874, $c['commission'] );
        $this->assertSame( 16292 - 8463, $c['net'] );
        $this->assertSame( 783, $c['holdback'] );
        $this->assertSame( 7829 - 783 + 500, $c['payable'] );
        $neg = expAppMarketPayout::compute( array(), array( array( 'seller_back' => 1000 ) ), 10 );
        $this->assertSame( 0, $neg['payable'] );
        $this->assertSame( -1000, $neg['carry'] );
    }
}
