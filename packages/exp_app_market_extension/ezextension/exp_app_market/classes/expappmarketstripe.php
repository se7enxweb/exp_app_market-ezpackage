<?php
/**
 * File containing the expAppMarketStripe class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Stripe Checkout (cards, Apple Pay and Google Pay on Stripe's hosted page), Stripe Billing for subscriptions, refunds
 * and Connect transfers for seller payouts. [Provider_stripe]: SecretKeySecret (sk_test_... in test mode),
 * WebhookSecret (whsec_...), BaseURL (https://api.stripe.com), WebhookTolerance (seconds, 300).
 *
 * Webhooks used: checkout.session.completed (paid), invoice.paid with billing_reason subscription_cycle (renewed),
 * customer.subscription.deleted (subscription_ended), charge.refunded (refunded). The Stripe-Signature header is
 * checked as Stripe documents it: HMAC-SHA256 of "<t>.<body>" with the endpoint secret, any v1 value, within the
 * tolerance.
 */
class expAppMarketStripe extends expAppMarketPaymentProvider
{
    public function label()
    {
        return 'Card, Apple Pay or Google Pay (Stripe)';
    }

    protected function base()
    {
        return rtrim( (string) $this->setting( 'BaseURL', 'https://api.stripe.com' ), '/' );
    }

    protected function call( $method, $path, array $params = array() )
    {
        $key = $this->secretValue( 'SecretKeySecret' );
        if ( $key === '' )
            throw new expAppMarketException( 'Stripe has no API key ([Provider_stripe] SecretKeySecret).', 500 );
        if ( !$this->isLive() && strpos( $key, 'sk_test_' ) !== 0 )
            throw new expAppMarketException( 'Stripe is in test mode but the key is not a test key (sk_test_...).', 500 );
        $headers = array( 'Authorization: Bearer ' . $key, 'Stripe-Version: 2024-06-20' );
        $body = null;
        $url = $this->base() . $path;
        if ( $method === 'GET' )
            $url .= $params ? ( strpos( $url, '?' ) === false ? '?' : '&' ) . http_build_query( $params ) : '';
        else
        {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $body = http_build_query( $params );
        }
        return expAppMarketHttp::json( $method, $url, $headers, $body );
    }

    public function startCheckout( array $c )
    {
        $this->assertUsable();
        $recurring = in_array( $c['interval'] ?? '', expAppMarket::INTERVALS, true );
        $price = array( 'currency' => strtolower( $c['currency'] ), 'unit_amount' => (int) $c['amount'],
                        'product_data' => array( 'name' => mb_substr( (string) $c['title'], 0, 200 ) ) );
        if ( $recurring )
            $price['recurring'] = array( 'interval' => $c['interval'] );
        $params = array(
            'mode' => $recurring ? 'subscription' : 'payment',
            'line_items' => array( array( 'price_data' => $price, 'quantity' => 1 ) ),
            'success_url' => $c['success_url'] . ( strpos( $c['success_url'], '?' ) === false ? '?' : '&' ) . 'session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $c['cancel_url'],
            'client_reference_id' => (string) (int) $c['purchase'],
            'metadata' => array( 'purchase' => (string) (int) $c['purchase'], 'store' => expAppMarket::store() ),
        );
        if ( !empty( $c['email'] ) )
            $params['customer_email'] = (string) $c['email'];
        if ( $recurring )
        {
            $params['subscription_data'] = array( 'metadata' => array( 'purchase' => (string) (int) $c['purchase'] ) );
            if ( !empty( $c['trial_days'] ) )
                $params['subscription_data']['trial_period_days'] = (int) $c['trial_days'];
        }
        else
            $params['payment_intent_data'] = array( 'metadata' => array( 'purchase' => (string) (int) $c['purchase'] ) );
        $session = $this->call( 'POST', '/v1/checkout/sessions', $params );
        if ( empty( $session['id'] ) || empty( $session['url'] ) )
            throw new expAppMarketException( 'Stripe did not open a checkout.', 502 );
        return array( 'redirect' => (string) $session['url'], 'ref' => (string) $session['id'] );
    }

    public function confirm( array $purchase, array $query )
    {
        $id = (string) ( $query['session_id'] ?? $purchase['provider_ref'] );
        if ( $id === '' || ( $purchase['provider_ref'] !== '' && $id !== $purchase['provider_ref'] ) )
            throw new expAppMarketException( 'This return does not belong to the purchase.', 403 );
        $session = $this->call( 'GET', '/v1/checkout/sessions/' . rawurlencode( $id ),
                                array( 'expand' => array( 'payment_intent.latest_charge.balance_transaction', 'subscription' ) ) );
        return $this->fromSession( $session );
    }

    /** @return array normalised payment of a checkout session object */
    public function fromSession( array $session )
    {
        $status = (string) ( $session['payment_status'] ?? '' );
        $paid = $status === 'paid' || $status === 'no_payment_required';
        $fee = null;
        $paymentRef = '';
        $intent = $session['payment_intent'] ?? null;
        if ( is_array( $intent ) )
        {
            $paymentRef = (string) ( $intent['id'] ?? '' );
            $fee = $intent['latest_charge']['balance_transaction']['fee'] ?? null;
        }
        elseif ( is_string( $intent ) )
            $paymentRef = $intent;
        $subscription = $session['subscription'] ?? '';
        $periodEnd = 0;
        if ( is_array( $subscription ) )
        {
            $periodEnd = (int) ( $subscription['current_period_end'] ?? 0 );
            $subscription = (string) ( $subscription['id'] ?? '' );
        }
        $amount = (int) ( $session['amount_total'] ?? 0 );
        return array(
            'paid' => $paid,
            'pending' => !$paid && ( $session['status'] ?? '' ) === 'open',
            'ref' => (string) ( $session['id'] ?? '' ),
            'payment_ref' => $paymentRef,
            'amount' => $amount,
            'currency' => strtoupper( (string) ( $session['currency'] ?? '' ) ),
            'fee' => $fee !== null ? (int) $fee : $this->estimatedFee( $amount ),
            'subscription' => (string) $subscription,
            'period_end' => $periodEnd,
            'purchase' => (int) ( $session['client_reference_id'] ?? ( $session['metadata']['purchase'] ?? 0 ) ),
        );
    }

    /** @return bool whether a Stripe-Signature header is valid for the body */
    public static function verifySignature( $body, $header, $secret, $tolerance = 300, $now = null )
    {
        if ( (string) $secret === '' || (string) $header === '' )
            return false;
        $timestamp = null;
        $signatures = array();
        foreach ( explode( ',', (string) $header ) as $part )
        {
            $kv = explode( '=', trim( $part ), 2 );
            if ( count( $kv ) !== 2 )
                continue;
            if ( $kv[0] === 't' )
                $timestamp = (int) $kv[1];
            elseif ( $kv[0] === 'v1' )
                $signatures[] = $kv[1];
        }
        if ( !$timestamp || !$signatures )
            return false;
        if ( abs( ( $now ?? expAppMarket::now() ) - $timestamp ) > $tolerance )
            return false;
        $expected = hash_hmac( 'sha256', $timestamp . '.' . $body, (string) $secret );
        foreach ( $signatures as $signature )
            if ( hash_equals( $expected, (string) $signature ) )
                return true;
        return false;
    }

    /** @return string a Stripe-Signature header for a body (the local sandbox and the tests sign their events with it) */
    public static function sign( $body, $secret, $timestamp )
    {
        return 't=' . (int) $timestamp . ',v1=' . hash_hmac( 'sha256', (int) $timestamp . '.' . $body, (string) $secret );
    }

    public function webhook( $body, array $headers )
    {
        $secret = $this->secretValue( 'WebhookSecret' );
        if ( !self::verifySignature( $body, $headers['stripe-signature'] ?? '', $secret, (int) $this->setting( 'WebhookTolerance', 300 ) ) )
            throw new expAppMarketException( 'The Stripe signature is not valid.', 400 );
        $event = json_decode( (string) $body, true );
        $object = $event['data']['object'] ?? array();
        $none = array( 'type' => 'ignored', 'ref' => '', 'subscription' => '', 'amount' => 0, 'currency' => '', 'fee' => 0,
                       'period_end' => 0, 'purchase' => 0, 'event' => (string) ( $event['id'] ?? '' ) );
        switch ( $event['type'] ?? '' )
        {
            case 'checkout.session.completed':
                $payment = $this->fromSession( $object );
                if ( !$payment['paid'] )
                    return $none;
                return array( 'type' => 'paid' ) + $payment + $none;
            case 'invoice.paid':
                if ( ( $object['billing_reason'] ?? '' ) !== 'subscription_cycle' )
                    return $none;
                $periodEnd = (int) ( $object['lines']['data'][0]['period']['end'] ?? 0 );
                $amount = (int) ( $object['amount_paid'] ?? 0 );
                return array( 'type' => 'renewed', 'ref' => (string) ( $object['id'] ?? '' ),
                              'payment_ref' => (string) ( $object['payment_intent'] ?? '' ),
                              'subscription' => (string) ( $object['subscription'] ?? '' ), 'amount' => $amount,
                              'currency' => strtoupper( (string) ( $object['currency'] ?? '' ) ), 'fee' => $this->estimatedFee( $amount ),
                              'period_end' => $periodEnd ) + $none;
            case 'customer.subscription.deleted':
                return array( 'type' => 'subscription_ended', 'subscription' => (string) ( $object['id'] ?? '' ),
                              'period_end' => (int) ( $object['current_period_end'] ?? 0 ) ) + $none;
            case 'charge.refunded':
                return array( 'type' => 'refunded', 'ref' => (string) ( $object['payment_intent'] ?? '' ),
                              'amount' => (int) ( $object['amount_refunded'] ?? 0 ),
                              'currency' => strtoupper( (string) ( $object['currency'] ?? '' ) ) ) + $none;
        }
        return $none;
    }

    public function refund( array $purchase, $amount, array $o = array() )
    {
        $this->assertUsable();
        $intent = (string) ( $o['payment_ref'] ?? '' );
        if ( $intent === '' )
        {
            $session = $this->call( 'GET', '/v1/checkout/sessions/' . rawurlencode( (string) $purchase['provider_ref'] ) );
            $intent = is_array( $session['payment_intent'] ?? null ) ? (string) $session['payment_intent']['id'] : (string) ( $session['payment_intent'] ?? '' );
            if ( $intent === '' && !empty( $session['invoice'] ) )
            {
                $invoice = $this->call( 'GET', '/v1/invoices/' . rawurlencode( (string) $session['invoice'] ) );
                $intent = (string) ( $invoice['payment_intent'] ?? '' );
            }
        }
        if ( $intent === '' )
            throw new expAppMarketException( 'Stripe has no payment to refund for this purchase.', 409 );
        $refund = $this->call( 'POST', '/v1/refunds', array( 'payment_intent' => $intent, 'amount' => (int) $amount,
                                                             'metadata' => array( 'purchase' => (string) (int) $purchase['id'] ) ) );
        $state = (string) ( $refund['status'] ?? '' );
        return array( 'ref' => (string) ( $refund['id'] ?? '' ), 'state' => $state === 'failed' || $state === 'canceled' ? 'failed' : 'refunded' );
    }

    public function cancelSubscription( $subscriptionRef )
    {
        $this->call( 'POST', '/v1/subscriptions/' . rawurlencode( (string) $subscriptionRef ), array( 'cancel_at_period_end' => 'true' ) );
    }

    public function payout( $account, $amount, $currency, $note )
    {
        $this->assertUsable();
        if ( !preg_match( '/^acct_[A-Za-z0-9]+$/', (string) $account ) )
            throw new expAppMarketException( 'The seller\'s Stripe account is not a connected account (acct_...).' );
        $transfer = $this->call( 'POST', '/v1/transfers', array( 'amount' => (int) $amount, 'currency' => strtolower( $currency ),
                                                                 'destination' => (string) $account, 'description' => mb_substr( (string) $note, 0, 200 ) ) );
        return (string) ( $transfer['id'] ?? '' );
    }
}
