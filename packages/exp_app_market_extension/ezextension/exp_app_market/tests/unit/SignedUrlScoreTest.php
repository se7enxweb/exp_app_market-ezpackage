<?php
/**
 * Signed download links, the remote issuer's signature, the public seller score and the partner benefits.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class SignedUrlScoreTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expAppMarket::$settings = expAppMarketTestSettings();
    }

    public function testSignedURL()
    {
        $path = expAppMarketSignedURL::path( 12, '1.2.0', 99, 3600, 'secret', 1800000000 );
        $this->assertMatchesRegularExpression( '{^market/download/12/1\.2\.0/\(expires\)/1800003600/\(user\)/99/\(sig\)/[0-9a-f]{64}$}', $path );
        preg_match( '{\(sig\)/([0-9a-f]{64})}', $path, $m );
        $this->assertSame( '', expAppMarketSignedURL::check( 12, '1.2.0', 99, 1800003600, $m[1], 'secret', 1800000100 ) );
        $this->assertNotSame( '', expAppMarketSignedURL::check( 12, '1.2.0', 99, 1800003600, $m[1], 'secret', 1800003700 ), 'expired' );
        $this->assertNotSame( '', expAppMarketSignedURL::check( 12, '2.0.0', 99, 1800003600, $m[1], 'secret', 1800000100 ), 'another version' );
        $this->assertNotSame( '', expAppMarketSignedURL::check( 12, '1.2.0', 98, 1800003600, $m[1], 'secret', 1800000100 ), 'another user' );
        $this->assertNotSame( '', expAppMarketSignedURL::check( 12, '1.2.0', 99, 1800003600, $m[1], 'other', 1800000100 ), 'another secret' );
    }

    public function testRemoteIssuerSignature()
    {
        $body = '{"action":"create"}';
        $header = expAppMarketRemoteIssuer::sign( $body, 'reg', 1800000000 );
        $this->assertTrue( expAppMarketRemoteIssuer::verify( $body, $header, 'reg', 1800000100 ) );
        $this->assertFalse( expAppMarketRemoteIssuer::verify( $body, $header, 'reg', 1800001000 ) );
        $this->assertFalse( expAppMarketRemoteIssuer::verify( $body . 'x', $header, 'reg', 1800000100 ) );
    }

    public function testSellerScore()
    {
        $new = expAppMarketScore::compute( array() );
        $this->assertTrue( $new['new'] );
        $this->assertSame( 90, $new['score'], 'neutral parts: 30 + 30 + 20 + 10' );
        $good = expAppMarketScore::compute( array( 'sales' => 50, 'refunds' => 1, 'ratings' => array( 5, 5, 4 ), 'response_hours' => array( 2, 10, 30 ) ) );
        $this->assertFalse( $good['new'] );
        $this->assertSame( 2.0, $good['refund_rate'] );
        $this->assertSame( 10.0, $good['median_response_hours'] );
        $this->assertGreaterThan( 90, $good['score'] );
        $bad = expAppMarketScore::compute( array( 'sales' => 10, 'refunds' => 5, 'ratings' => array( 1, 2 ), 'response_hours' => array( 80 ), 'strikes' => 2 ) );
        $this->assertLessThan( 15, $bad['score'] );
    }

    public function testPartnerBenefits()
    {
        $this->assertSame( array( 'student', 'gold', 'platinum' ), array_keys( expAppMarketPartner::levels() ) );
        $this->assertTrue( expAppMarketPartner::featured( 'gold' ) );
        $this->assertFalse( expAppMarketPartner::featured( 'student' ) );
        $this->assertSame( 2, expAppMarketPartner::reviewDays( 'platinum' ) );
        $this->assertSame( 10, expAppMarketPartner::reviewDays( 'student' ) );
        $this->assertSame( -1, expAppMarketPartner::rank( 'diamond' ) );
        $this->assertSame( '7x', ( expAppMarket::$settings['Market']['Store'] = 'se7enx' ) ? expAppMarket::partnerProgram() : '' );
    }
}
