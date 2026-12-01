<?php
/**
 * The payment providers against a recorded transport: the requests the market makes, the answers it reads, the webhook
 * signatures it checks (Stripe's HMAC, PayPal's verification call), the crypto amount and the chain check, the refund
 * in the same coin; live mode refused on a test store.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class ProvidersTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expAppMarket::$settings = expAppMarketTestSettings();
        expAppMarket::$now = null;
    }

    protected function tearDown(): void
    {
        expAppMarketHttp::$transport = null;
    }

    protected function checkout( array $more = array() )
    {
        return $more + array( 'purchase' => 7, 'amount' => 9900, 'currency' => 'USD', 'title' => 'EXP MCP', 'description' => '', 'interval' => '',
                              'trial_days' => 0, 'email' => 'buyer@example.test', 'success_url' => 'https://appstore.example/market/return/7',
                              'cancel_url' => 'https://appstore.example/market/cancel/7' );
    }

    public function testStripeCheckoutRequest()
    {
        expAppMarketHttp::$transport = expAppMarketTestTransport( array( 'POST /v1/checkout/sessions' => array( 'id' => 'cs_test_1', 'url' => 'https://checkout.test/cs_test_1' ) ) );
        $r = expAppMarketPaymentProvider::get( 'stripe' )->startCheckout( $this->checkout( array( 'interval' => 'year', 'trial_days' => 7 ) ) );
        $this->assertSame( 'cs_test_1', $r['ref'] );
        $req = $GLOBALS['expmkt_requests'][0];
        $this->assertContains( 'Authorization: Bearer sk_test_unit', $req['headers'] );
        parse_str( $req['body'], $form );
        $this->assertSame( 'subscription', $form['mode'] );
        $this->assertSame( '9900', $form['line_items'][0]['price_data']['unit_amount'] );
        $this->assertSame( 'year', $form['line_items'][0]['price_data']['recurring']['interval'] );
        $this->assertSame( '7', $form['subscription_data']['trial_period_days'] );
        $this->assertStringContainsString( 'session_id={CHECKOUT_SESSION_ID}', $form['success_url'] );
    }

    public function testStripeRefusesLiveKeyInTestMode()
    {
        expAppMarket::$settings['SecretValues']['stripe_key'] = 'sk_live_x';
        $this->expectException( expAppMarketException::class );
        expAppMarketPaymentProvider::get( 'stripe' )->startCheckout( $this->checkout() );
    }

    public function testLiveModeRefusedOnATestStore()
    {
        expAppMarket::$settings['Provider_paypal']['Mode'] = 'live';
        $this->expectExceptionMessage( 'live mode' );
        expAppMarketPaymentProvider::get( 'paypal' )->assertUsable();
    }

    public function testStripeConfirmReadsFeeAndSubscription()
    {
        $p = expAppMarketPaymentProvider::get( 'stripe' )->fromSession( array( 'id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 9900, 'currency' => 'usd',
            'client_reference_id' => '7', 'payment_intent' => array( 'id' => 'pi_1', 'latest_charge' => array( 'balance_transaction' => array( 'fee' => 317 ) ) ),
            'subscription' => array( 'id' => 'sub_1', 'current_period_end' => 1830000000 ) ) );
        $this->assertTrue( $p['paid'] );
        $this->assertSame( 317, $p['fee'] );
        $this->assertSame( 'pi_1', $p['payment_ref'] );
        $this->assertSame( 'sub_1', $p['subscription'] );
        $this->assertSame( 7, $p['purchase'] );
        $unpaid = expAppMarketPaymentProvider::get( 'stripe' )->fromSession( array( 'id' => 'cs_2', 'payment_status' => 'unpaid', 'status' => 'open', 'amount_total' => 9900 ) );
        $this->assertFalse( $unpaid['paid'] );
        $this->assertSame( 317, $unpaid['fee'], 'the estimated fee: 2.9 % + 30' );
    }

    public function testStripeWebhookSignature()
    {
        $body = json_encode( array( 'id' => 'evt_1', 'type' => 'invoice.paid', 'data' => array( 'object' => array( 'id' => 'in_1', 'billing_reason' => 'subscription_cycle',
                             'subscription' => 'sub_1', 'amount_paid' => 9900, 'currency' => 'usd', 'payment_intent' => 'pi_2',
                             'lines' => array( 'data' => array( array( 'period' => array( 'end' => 1860000000 ) ) ) ) ) ) ) );
        $header = expAppMarketStripe::sign( $body, 'whsec_unit', time() );
        $event = expAppMarketPaymentProvider::get( 'stripe' )->webhook( $body, array( 'stripe-signature' => $header ) );
        $this->assertSame( 'renewed', $event['type'] );
        $this->assertSame( 1860000000, $event['period_end'] );
        $this->assertFalse( expAppMarketStripe::verifySignature( $body . ' ', $header, 'whsec_unit' ) );
        $this->assertFalse( expAppMarketStripe::verifySignature( $body, expAppMarketStripe::sign( $body, 'whsec_unit', time() - 3600 ), 'whsec_unit' ) );
        $this->expectException( expAppMarketException::class );
        expAppMarketPaymentProvider::get( 'stripe' )->webhook( $body, array( 'stripe-signature' => expAppMarketStripe::sign( $body, 'wrong', time() ) ) );
    }

    public function testPaypalOrderCaptureAndRefund()
    {
        expAppMarketHttp::$transport = expAppMarketTestTransport( array(
            'POST /v1/oauth2/token' => array( 'access_token' => 'A21' ),
            'POST /v2/checkout/orders/ORDER1/capture' => array( 'id' => 'ORDER1', 'status' => 'COMPLETED', 'purchase_units' => array( array( 'custom_id' => '7', 'payments' => array( 'captures' => array( array(
                'id' => 'CAP1', 'status' => 'COMPLETED', 'amount' => array( 'currency_code' => 'USD', 'value' => '99.00' ),
                'seller_receivable_breakdown' => array( 'paypal_fee' => array( 'currency_code' => 'USD', 'value' => '3.95' ) ) ) ) ) ) ) ),
            'POST /v2/checkout/orders' => array( 'id' => 'ORDER1', 'links' => array( array( 'rel' => 'approve', 'href' => 'https://paypal.test/approve/ORDER1' ) ) ),
            'POST /v2/payments/captures/CAP1/refund' => array( 'id' => 'REF1', 'status' => 'COMPLETED' ),
        ) );
        $pp = expAppMarketPaymentProvider::get( 'paypal' );
        $r = $pp->startCheckout( $this->checkout() );
        $this->assertSame( 'https://paypal.test/approve/ORDER1', $r['redirect'] );
        $order = json_decode( $GLOBALS['expmkt_requests'][1]['body'], true );
        $this->assertSame( '99.00', $order['purchase_units'][0]['amount']['value'] );
        $p = $pp->confirm( array( 'id' => 7, 'provider_ref' => 'ORDER1', 'currency' => 'USD', 'gross' => 9900 ), array( 'token' => 'ORDER1' ) );
        $this->assertTrue( $p['paid'] );
        $this->assertSame( 9900, $p['amount'] );
        $this->assertSame( 395, $p['fee'] );
        $this->assertSame( 'CAP1', $p['payment_ref'] );
        $refund = $pp->refund( array( 'id' => 7, 'currency' => 'USD' ), 9900, array( 'payment_ref' => 'CAP1' ) );
        $this->assertSame( 'refunded', $refund['state'] );
    }

    public function testPaypalReturnOfAnotherOrderIsRefused()
    {
        $this->expectExceptionMessage( 'does not belong' );
        expAppMarketPaymentProvider::get( 'paypal' )->confirm( array( 'id' => 7, 'provider_ref' => 'ORDER1', 'currency' => 'USD' ), array( 'token' => 'OTHER' ) );
    }

    public function testPaypalWebhookIsVerifiedByPaypal()
    {
        expAppMarketHttp::$transport = expAppMarketTestTransport( array(
            'POST /v1/oauth2/token' => array( 'access_token' => 'A21' ),
            'POST /v1/notifications/verify-webhook-signature' => function ( $url, $body ) {
                $in = json_decode( $body, true );
                return array( 200, array(), json_encode( array( 'verification_status' => $in['transmission_sig'] === 'good' ? 'SUCCESS' : 'FAILURE' ) ) );
            },
        ) );
        $body = json_encode( array( 'id' => 'WH-EV-1', 'event_type' => 'BILLING.SUBSCRIPTION.CANCELLED', 'resource' => array( 'id' => 'I-SUB' ) ) );
        $event = expAppMarketPaymentProvider::get( 'paypal' )->webhook( $body, array( 'paypal-transmission-sig' => 'good' ) );
        $this->assertSame( 'subscription_ended', $event['type'] );
        $this->assertSame( 'I-SUB', $event['subscription'] );
        $this->expectException( expAppMarketException::class );
        expAppMarketPaymentProvider::get( 'paypal' )->webhook( $body, array( 'paypal-transmission-sig' => 'forged' ) );
    }

    public function testTronAmountChainCheckAndRefundInTheSameCoin()
    {
        $tron = expAppMarketPaymentProvider::get( 'tron' );
        $this->assertSame( '99000007', $tron->coinAmount( 9900, 'USD', 7 ) );
        $this->assertSame( '106920007', $tron->coinAmount( 9900, 'EUR', 7 ) );
        $this->assertSame( '99.000007', $tron->coinDecimal( '99000007' ) );
        $this->assertFalse( $tron->supportsAutoRenew() );
        $purchase = array( 'id' => 7, 'provider_ref' => 'tron:7', 'currency' => 'USD', 'gross' => 9900, 'coin_amount' => '99000007', 'created' => time() - 60,
                           'coin_address' => '' );
        $chain = array( array( 'transaction_id' => 'tx-other', 'type' => 'Transfer', 'from' => 'TBuyerAddressxxxxxxxxxxxxxxxxxxxxx', 'to' => 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8',
                               'value' => '99000008', 'block_timestamp' => time() * 1000, 'token_info' => array( 'address' => 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf' ) ) );
        expAppMarketHttp::$transport = expAppMarketTestTransport( array( 'GET /v1/accounts/' => function () use ( &$chain ) { return array( 200, array(), json_encode( array( 'data' => $chain ) ) ); } ) );
        $this->assertFalse( $tron->confirm( $purchase, array() )['paid'], 'another amount is not this purchase' );
        $chain[] = array( 'transaction_id' => 'tx-1', 'type' => 'Transfer', 'from' => 'TNPeeaaFB7K9cmo4uQpcU32zGK8G1NYqeL', 'to' => 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8',
                          'value' => '99000007', 'block_timestamp' => time() * 1000, 'token_info' => array( 'address' => 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf' ) );
        $paid = $tron->confirm( $purchase, array() );
        $this->assertTrue( $paid['paid'] );
        $this->assertSame( 'tx-1', $paid['payment_ref'] );
        $this->assertSame( 'TNPeeaaFB7K9cmo4uQpcU32zGK8G1NYqeL', $paid['from'] );
        $purchase['coin_address'] = $paid['from'];
        $refund = $tron->refund( $purchase, 9900 );
        $this->assertSame( 'pending', $refund['state'] );
        $this->assertSame( '99000007', $refund['coin_amount'], 'the amount paid, in the same coin' );
        $this->assertSame( 'TNPeeaaFB7K9cmo4uQpcU32zGK8G1NYqeL', $refund['address'] );
        $half = $tron->refund( $purchase, 4950 );
        $this->assertSame( '49500003', $half['coin_amount'] );
    }
}
