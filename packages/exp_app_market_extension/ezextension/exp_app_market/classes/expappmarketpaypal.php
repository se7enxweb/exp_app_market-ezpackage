<?php
/**
 * File containing the expAppMarketPaypal class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * PayPal: Orders v2 for one-time payments (approve on PayPal, capture on return), Subscriptions v1 for renewals (a
 * product and a plan per app and price, made on first use), refunds of a capture or a sale, Payouts for sellers.
 * [Provider_paypal]: ClientIDSecret, ClientSecretSecret (expSecrets names), WebhookID, BaseURL
 * (https://api-m.sandbox.paypal.com in test mode, https://api-m.paypal.com live).
 *
 * Webhooks are verified by PayPal itself (POST /v1/notifications/verify-webhook-signature with the transmission
 * headers and the webhook id). Events: PAYMENT.SALE.COMPLETED of a subscription (renewed), BILLING.SUBSCRIPTION.
 * CANCELLED / EXPIRED (subscription_ended), PAYMENT.CAPTURE.REFUNDED (refunded).
 */
class expAppMarketPaypal extends expAppMarketPaymentProvider
{
    /** @var string|null the access token of this request */
    protected $token = null;

    public function label()
    {
        return 'PayPal';
    }

    protected function base()
    {
        $default = $this->isLive() ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
        return rtrim( (string) $this->setting( 'BaseURL', $default ), '/' );
    }

    protected function accessToken()
    {
        if ( $this->token !== null )
            return $this->token;
        $id = $this->secretValue( 'ClientIDSecret' );
        $secret = $this->secretValue( 'ClientSecretSecret' );
        if ( $id === '' || $secret === '' )
            throw new expAppMarketException( 'PayPal has no client credentials ([Provider_paypal] ClientIDSecret, ClientSecretSecret).', 500 );
        $answer = expAppMarketHttp::json( 'POST', $this->base() . '/v1/oauth2/token',
                                          array( 'Authorization: Basic ' . base64_encode( "$id:$secret" ), 'Content-Type: application/x-www-form-urlencoded' ),
                                          'grant_type=client_credentials' );
        if ( empty( $answer['access_token'] ) )
            throw new expAppMarketException( 'PayPal did not give an access token.', 502 );
        return $this->token = (string) $answer['access_token'];
    }

    protected function call( $method, $path, $data = null, array $extra = array() )
    {
        $headers = array_merge( array( 'Authorization: Bearer ' . $this->accessToken(), 'Content-Type: application/json' ), $extra );
        return expAppMarketHttp::json( $method, $this->base() . $path, $headers,
                                       $data === null ? null : json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    }

    protected static function link( array $answer, array $rels )
    {
        foreach ( (array) ( $answer['links'] ?? array() ) as $link )
            if ( in_array( $link['rel'] ?? '', $rels, true ) )
                return (string) $link['href'];
        return '';
    }

    protected static function value( $minor, $currency )
    {
        return expAppMarketMoney::decimal( $minor, $currency );
    }

    public function startCheckout( array $c )
    {
        $this->assertUsable();
        $currency = strtoupper( $c['currency'] );
        $context = array( 'return_url' => $c['success_url'], 'cancel_url' => $c['cancel_url'], 'brand_name' => expAppMarket::storeName(),
                          'user_action' => in_array( $c['interval'] ?? '', expAppMarket::INTERVALS, true ) ? 'SUBSCRIBE_NOW' : 'PAY_NOW',
                          'shipping_preference' => 'NO_SHIPPING' );
        if ( in_array( $c['interval'] ?? '', expAppMarket::INTERVALS, true ) )
        {
            $plan = $this->plan( $c );
            $answer = $this->call( 'POST', '/v1/billing/subscriptions', array(
                'plan_id' => $plan, 'custom_id' => (string) (int) $c['purchase'], 'application_context' => $context ),
                array( 'PayPal-Request-Id: expmkt-sub-' . (int) $c['purchase'] ) );
            $approve = self::link( $answer, array( 'approve' ) );
            if ( empty( $answer['id'] ) || $approve === '' )
                throw new expAppMarketException( 'PayPal did not open a subscription.', 502 );
            return array( 'redirect' => $approve, 'ref' => 'sub:' . $answer['id'] );
        }
        $answer = $this->call( 'POST', '/v2/checkout/orders', array(
            'intent' => 'CAPTURE',
            'purchase_units' => array( array(
                'reference_id' => 'purchase-' . (int) $c['purchase'],
                'custom_id' => (string) (int) $c['purchase'],
                'description' => mb_substr( (string) $c['title'], 0, 127 ),
                'amount' => array( 'currency_code' => $currency, 'value' => self::value( $c['amount'], $currency ) ),
            ) ),
            'application_context' => $context,
        ), array( 'PayPal-Request-Id: expmkt-order-' . (int) $c['purchase'] ) );
        $approve = self::link( $answer, array( 'approve', 'payer-action' ) );
        if ( empty( $answer['id'] ) || $approve === '' )
            throw new expAppMarketException( 'PayPal did not open a checkout.', 502 );
        return array( 'redirect' => $approve, 'ref' => (string) $answer['id'] );
    }

    /** @return string the id of a billing plan for this app, price and interval (a product and a plan made once, cached by name) */
    protected function plan( array $c )
    {
        $currency = strtoupper( $c['currency'] );
        $product = $this->call( 'POST', '/v1/catalogs/products', array(
            'name' => mb_substr( (string) $c['title'], 0, 127 ), 'type' => 'DIGITAL', 'category' => 'SOFTWARE' ),
            array( 'PayPal-Request-Id: expmkt-product-' . md5( $c['title'] ) ) );
        $cycles = array();
        if ( !empty( $c['trial_days'] ) )
            $cycles[] = array( 'frequency' => array( 'interval_unit' => 'DAY', 'interval_count' => (int) $c['trial_days'] ),
                               'tenure_type' => 'TRIAL', 'sequence' => 1, 'total_cycles' => 1 );
        $cycles[] = array( 'frequency' => array( 'interval_unit' => strtoupper( $c['interval'] ), 'interval_count' => 1 ),
                           'tenure_type' => 'REGULAR', 'sequence' => count( $cycles ) + 1, 'total_cycles' => 0,
                           'pricing_scheme' => array( 'fixed_price' => array( 'value' => self::value( $c['amount'], $currency ), 'currency_code' => $currency ) ) );
        $plan = $this->call( 'POST', '/v1/billing/plans', array(
            'product_id' => (string) $product['id'], 'name' => mb_substr( (string) $c['title'], 0, 127 ), 'billing_cycles' => $cycles,
            'payment_preferences' => array( 'auto_bill_outstanding' => true, 'payment_failure_threshold' => 1 ) ),
            array( 'PayPal-Request-Id: expmkt-plan-' . md5( $c['title'] . $c['amount'] . $currency . $c['interval'] . ( $c['trial_days'] ?? 0 ) ) ) );
        if ( empty( $plan['id'] ) )
            throw new expAppMarketException( 'PayPal did not make a plan.', 502 );
        return (string) $plan['id'];
    }

    public function confirm( array $purchase, array $query )
    {
        $ref = (string) $purchase['provider_ref'];
        if ( strpos( $ref, 'sub:' ) === 0 )
        {
            $id = substr( $ref, 4 );
            if ( isset( $query['subscription_id'] ) && $query['subscription_id'] !== $id )
                throw new expAppMarketException( 'This return does not belong to the purchase.', 403 );
            $sub = $this->call( 'GET', '/v1/billing/subscriptions/' . rawurlencode( $id ) );
            $active = in_array( $sub['status'] ?? '', array( 'ACTIVE' ), true );
            $amount = isset( $sub['billing_info']['last_payment']['amount']['value'] )
                ? expAppMarketMoney::parse( $sub['billing_info']['last_payment']['amount']['value'], $purchase['currency'] ) : (int) $purchase['gross'];
            $next = isset( $sub['billing_info']['next_billing_time'] ) ? (int) strtotime( (string) $sub['billing_info']['next_billing_time'] ) : 0;
            return array( 'paid' => $active, 'pending' => ( $sub['status'] ?? '' ) === 'APPROVAL_PENDING' || ( $sub['status'] ?? '' ) === 'APPROVED',
                          'ref' => $ref, 'payment_ref' => '', 'amount' => $amount, 'currency' => strtoupper( (string) $purchase['currency'] ),
                          'fee' => $this->estimatedFee( $amount ), 'subscription' => $id, 'period_end' => $next,
                          'purchase' => (int) ( $sub['custom_id'] ?? 0 ) );
        }
        if ( isset( $query['token'] ) && $query['token'] !== $ref )
            throw new expAppMarketException( 'This return does not belong to the purchase.', 403 );
        $order = $this->call( 'POST', '/v2/checkout/orders/' . rawurlencode( $ref ) . '/capture', new stdClass(),
                              array( 'PayPal-Request-Id: expmkt-capture-' . (int) $purchase['id'] ) );
        return $this->fromOrder( $order, $purchase['currency'] );
    }

    /** @return array normalised payment of a captured order */
    public function fromOrder( array $order, $currency )
    {
        $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? array();
        $amount = isset( $capture['amount']['value'] ) ? expAppMarketMoney::parse( $capture['amount']['value'], $capture['amount']['currency_code'] ?? $currency ) : 0;
        $fee = isset( $capture['seller_receivable_breakdown']['paypal_fee']['value'] )
            ? expAppMarketMoney::parse( $capture['seller_receivable_breakdown']['paypal_fee']['value'], $currency ) : $this->estimatedFee( $amount );
        return array(
            'paid' => ( $order['status'] ?? '' ) === 'COMPLETED' && ( $capture['status'] ?? '' ) === 'COMPLETED',
            'pending' => ( $capture['status'] ?? '' ) === 'PENDING',
            'ref' => (string) ( $order['id'] ?? '' ),
            'payment_ref' => (string) ( $capture['id'] ?? '' ),
            'amount' => $amount,
            'currency' => strtoupper( (string) ( $capture['amount']['currency_code'] ?? $currency ) ),
            'fee' => $fee,
            'subscription' => '',
            'period_end' => 0,
            'purchase' => (int) ( $order['purchase_units'][0]['custom_id'] ?? ( $capture['custom_id'] ?? 0 ) ),
        );
    }

    public function webhook( $body, array $headers )
    {
        $webhookID = (string) $this->setting( 'WebhookID', '' );
        $event = json_decode( (string) $body, true );
        if ( $webhookID === '' || !is_array( $event ) )
            throw new expAppMarketException( 'The PayPal webhook is not configured.', 400 );
        $check = $this->call( 'POST', '/v1/notifications/verify-webhook-signature', array(
            'auth_algo' => $headers['paypal-auth-algo'] ?? '', 'cert_url' => $headers['paypal-cert-url'] ?? '',
            'transmission_id' => $headers['paypal-transmission-id'] ?? '', 'transmission_sig' => $headers['paypal-transmission-sig'] ?? '',
            'transmission_time' => $headers['paypal-transmission-time'] ?? '', 'webhook_id' => $webhookID, 'webhook_event' => $event ) );
        if ( ( $check['verification_status'] ?? '' ) !== 'SUCCESS' )
            throw new expAppMarketException( 'The PayPal signature is not valid.', 400 );
        $r = $event['resource'] ?? array();
        $none = array( 'type' => 'ignored', 'ref' => '', 'subscription' => '', 'amount' => 0, 'currency' => '', 'fee' => 0,
                       'period_end' => 0, 'purchase' => 0, 'event' => (string) ( $event['id'] ?? '' ) );
        switch ( $event['event_type'] ?? '' )
        {
            case 'PAYMENT.SALE.COMPLETED':
                if ( empty( $r['billing_agreement_id'] ) )
                    return $none;
                $currency = (string) ( $r['amount']['currency'] ?? 'USD' );
                $amount = expAppMarketMoney::parse( (string) ( $r['amount']['total'] ?? '0' ), $currency );
                $fee = isset( $r['transaction_fee']['value'] ) ? expAppMarketMoney::parse( $r['transaction_fee']['value'], $currency ) : $this->estimatedFee( $amount );
                return array( 'type' => 'renewed', 'ref' => (string) ( $r['id'] ?? '' ), 'payment_ref' => (string) ( $r['id'] ?? '' ),
                              'subscription' => (string) $r['billing_agreement_id'], 'amount' => $amount, 'currency' => strtoupper( $currency ),
                              'fee' => $fee, 'period_end' => 0 ) + $none;
            case 'BILLING.SUBSCRIPTION.CANCELLED':
            case 'BILLING.SUBSCRIPTION.EXPIRED':
                return array( 'type' => 'subscription_ended', 'subscription' => (string) ( $r['id'] ?? '' ) ) + $none;
            case 'PAYMENT.CAPTURE.REFUNDED':
                $currency = (string) ( $r['amount']['currency_code'] ?? 'USD' );
                return array( 'type' => 'refunded', 'ref' => (string) ( $r['id'] ?? '' ),
                              'amount' => expAppMarketMoney::parse( (string) ( $r['amount']['value'] ?? '0' ), $currency ),
                              'currency' => strtoupper( $currency ) ) + $none;
        }
        return $none;
    }

    public function refund( array $purchase, $amount, array $o = array() )
    {
        $this->assertUsable();
        $capture = (string) ( $o['payment_ref'] ?? '' );
        if ( $capture === '' )
            throw new expAppMarketException( 'PayPal has no capture to refund for this purchase.', 409 );
        $currency = strtoupper( (string) $purchase['currency'] );
        $body = array( 'amount' => array( 'value' => self::value( $amount, $currency ), 'currency_code' => $currency ) );
        if ( !empty( $o['sale'] ) )
            $answer = $this->call( 'POST', '/v1/payments/sale/' . rawurlencode( $capture ) . '/refund',
                                   array( 'amount' => array( 'total' => self::value( $amount, $currency ), 'currency' => $currency ) ) );
        else
            $answer = $this->call( 'POST', '/v2/payments/captures/' . rawurlencode( $capture ) . '/refund', $body,
                                   array( 'PayPal-Request-Id: expmkt-refund-' . (int) $purchase['id'] . '-' . (int) $amount ) );
        $status = strtoupper( (string) ( $answer['status'] ?? $answer['state'] ?? '' ) );
        return array( 'ref' => (string) ( $answer['id'] ?? '' ), 'state' => in_array( $status, array( 'COMPLETED', 'PENDING' ), true ) ? 'refunded' : 'failed' );
    }

    public function cancelSubscription( $subscriptionRef )
    {
        $this->call( 'POST', '/v1/billing/subscriptions/' . rawurlencode( (string) $subscriptionRef ) . '/cancel',
                     array( 'reason' => 'Cancelled by the buyer; active until the end of the paid period.' ) );
    }

    public function payout( $account, $amount, $currency, $note )
    {
        $this->assertUsable();
        if ( !filter_var( (string) $account, FILTER_VALIDATE_EMAIL ) )
            throw new expAppMarketException( 'The seller\'s PayPal account is not an e-mail address.' );
        $currency = strtoupper( $currency );
        $batch = 'expmkt-' . md5( $account . $amount . $currency . $note );
        $answer = $this->call( 'POST', '/v1/payments/payouts', array(
            'sender_batch_header' => array( 'sender_batch_id' => $batch, 'email_subject' => expAppMarket::storeName() . ': your payout' ),
            'items' => array( array( 'recipient_type' => 'EMAIL', 'receiver' => (string) $account, 'note' => mb_substr( (string) $note, 0, 4000 ),
                                     'amount' => array( 'value' => self::value( $amount, $currency ), 'currency' => $currency ) ) ),
        ) );
        return (string) ( $answer['batch_header']['payout_batch_id'] ?? '' );
    }
}
