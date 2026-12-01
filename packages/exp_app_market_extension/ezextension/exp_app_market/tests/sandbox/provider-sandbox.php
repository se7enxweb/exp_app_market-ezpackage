<?php
/**
 * A local sandbox of the three payment providers for the end-to-end tests of a test store, for PHP's built-in server:
 *
 *   SANDBOX_STATE=/dev/shm/.../sandbox STRIPE_WEBHOOK_URL=http://127.0.0.1:18531/site/market/webhook/stripe \
 *   STRIPE_WEBHOOK_SECRET=whsec_... php -S 127.0.0.1:18532 tests/sandbox/provider-sandbox.php
 *
 * It answers the requests the market makes with the shapes the providers document (Stripe API 2024-06-20, PayPal
 * REST v1/v2, TronGrid v1), keeps its state in JSON files, and plays the buyer's part on the hosted pages:
 *
 *   GET  /stripe/pay/<session>          the buyer pays: the session is paid, a signed checkout.session.completed is
 *                                       sent to STRIPE_WEBHOOK_URL, and the browser goes to the success URL
 *   POST /stripe/_trigger/renewal       {"subscription": ..., "amount": ...}: a signed invoice.paid (subscription_cycle)
 *   GET  /paypal/approve/<order>        the buyer approves: back to the return URL with ?token=<order>
 *   POST /tron/_send                    {"from","to","value","contract"}: a confirmed TRC-20 transfer on the "chain"
 *
 * Never a real key, never real money: it accepts only sk_test_ keys. For tests and development only.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

if ( PHP_SAPI !== 'cli-server' )
{
    fwrite( STDERR, "provider-sandbox.php is a router of PHP's built-in web server\n" );
    exit( 1 );
}

$stateDir = getenv( 'SANDBOX_STATE' ) ?: sys_get_temp_dir() . '/expmkt-sandbox';
if ( !is_dir( $stateDir ) )
    mkdir( $stateDir, 0700, true );

function sb_load( $name )
{
    global $stateDir;
    $file = "$stateDir/$name.json";
    $data = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
    return is_array( $data ) ? $data : array();
}

function sb_save( $name, array $data )
{
    global $stateDir;
    file_put_contents( "$stateDir/$name.json", json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ), LOCK_EX );
}

function sb_json( $data, $status = 200 )
{
    http_response_code( $status );
    header( 'Content-Type: application/json' );
    echo json_encode( $data, JSON_UNESCAPED_SLASHES );
    exit;
}

function sb_id( $prefix )
{
    return $prefix . bin2hex( random_bytes( 8 ) );
}

function sb_log( $line )
{
    global $stateDir;
    file_put_contents( "$stateDir/requests.log", gmdate( 'c' ) . " $line\n", FILE_APPEND | LOCK_EX );
}

function sb_post_json( $url, $body, array $headers )
{
    $ch = curl_init( $url );
    curl_setopt_array( $ch, array( CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
                                   CURLOPT_HTTPHEADER => array_merge( array( 'Content-Type: application/json' ), $headers ) ) );
    $out = curl_exec( $ch );
    $status = (int) curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
    sb_log( "webhook $url -> $status " . substr( (string) $out, 0, 200 ) );
    return array( $status, (string) $out );
}

function sb_stripe_webhook( array $event )
{
    $url = getenv( 'STRIPE_WEBHOOK_URL' );
    $secret = getenv( 'STRIPE_WEBHOOK_SECRET' );
    if ( !$url || !$secret )
        return array( 0, 'no webhook configured' );
    $body = json_encode( $event, JSON_UNESCAPED_SLASHES );
    $t = time();
    return sb_post_json( $url, $body, array( 'Stripe-Signature: t=' . $t . ',v1=' . hash_hmac( 'sha256', $t . '.' . $body, $secret ) ) );
}

$method = $_SERVER['REQUEST_METHOD'];
$path = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$raw = (string) file_get_contents( 'php://input' );
$host = 'http://' . $_SERVER['HTTP_HOST'];
$auth = isset( $_SERVER['HTTP_AUTHORIZATION'] ) ? (string) $_SERVER['HTTP_AUTHORIZATION'] : '';
sb_log( "$method $path" );

// ---- Stripe ------------------------------------------------------------------------------------------------------
if ( strpos( $path, '/stripe/' ) === 0 )
{
    $p = substr( $path, 7 );
    $sessions = sb_load( 'stripe-sessions' );
    if ( preg_match( '{^/pay/(cs_test_\w+)$}', $p, $m ) )
    {
        if ( !isset( $sessions[$m[1]] ) )
            sb_json( array( 'error' => array( 'message' => 'No such session' ) ), 404 );
        $s = $sessions[$m[1]];
        $s['status'] = 'complete';
        $s['payment_status'] = 'paid';
        $fee = (int) round( $s['amount_total'] * 0.029 ) + 30;
        if ( $s['mode'] === 'subscription' )
        {
            $s['subscription'] = sb_id( 'sub_' );
            $s['payment_intent'] = null;
            $s['invoice'] = sb_id( 'in_' );
            $s['_period_end'] = strtotime( $s['_interval'] === 'year' ? '+1 year' : '+1 month' );
            $subs = sb_load( 'stripe-subs' );
            $subs[$s['subscription']] = array( 'id' => $s['subscription'], 'current_period_end' => $s['_period_end'], 'cancel_at_period_end' => false,
                                               'invoice' => $s['invoice'], 'payment_intent' => sb_id( 'pi_' ) );
            sb_save( 'stripe-subs', $subs );
            $invoices = sb_load( 'stripe-invoices' );
            $invoices[$s['invoice']] = array( 'id' => $s['invoice'], 'payment_intent' => $subs[$s['subscription']]['payment_intent'] );
            sb_save( 'stripe-invoices', $invoices );
        }
        else
            $s['payment_intent'] = sb_id( 'pi_' );
        $s['_fee'] = $fee;
        $sessions[$m[1]] = $s;
        sb_save( 'stripe-sessions', $sessions );
        $object = $s;
        unset( $object['_fee'], $object['_interval'], $object['_period_end'] );
        sb_stripe_webhook( array( 'id' => sb_id( 'evt_' ), 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => array( 'object' => $object ) ) );
        header( 'Location: ' . str_replace( '{CHECKOUT_SESSION_ID}', $s['id'], $s['success_url'] ), true, 303 );
        exit;
    }
    if ( $p === '/_trigger/renewal' && $method === 'POST' )
    {
        $in = json_decode( $raw, true );
        $subs = sb_load( 'stripe-subs' );
        $sub = (string) $in['subscription'];
        if ( !isset( $subs[$sub] ) )
            sb_json( array( 'error' => 'no such subscription' ), 404 );
        $end = strtotime( '+1 month', (int) $subs[$sub]['current_period_end'] );
        $subs[$sub]['current_period_end'] = $end;
        sb_save( 'stripe-subs', $subs );
        list( $status, $out ) = sb_stripe_webhook( array( 'id' => sb_id( 'evt_' ), 'object' => 'event', 'type' => 'invoice.paid', 'data' => array( 'object' => array(
            'id' => sb_id( 'in_' ), 'object' => 'invoice', 'billing_reason' => 'subscription_cycle', 'subscription' => $sub, 'payment_intent' => sb_id( 'pi_' ),
            'amount_paid' => (int) $in['amount'], 'currency' => (string) ( $in['currency'] ?? 'usd' ),
            'lines' => array( 'data' => array( array( 'period' => array( 'start' => time(), 'end' => $end ) ) ) ) ) ) ) );
        sb_json( array( 'sent' => $status, 'answer' => json_decode( $out, true ) ) );
    }
    if ( stripos( $auth, 'Bearer sk_test_' ) !== 0 )
        sb_json( array( 'error' => array( 'type' => 'invalid_request_error', 'message' => 'The sandbox takes sk_test_ keys only.' ) ), 401 );
    parse_str( $raw, $form );
    if ( $p === '/v1/checkout/sessions' && $method === 'POST' )
    {
        $item = $form['line_items'][0]['price_data'];
        $id = sb_id( 'cs_test_' );
        $sessions[$id] = array( 'id' => $id, 'object' => 'checkout.session', 'mode' => $form['mode'], 'status' => 'open', 'payment_status' => 'unpaid',
                                'amount_total' => (int) $item['unit_amount'], 'currency' => $item['currency'], 'client_reference_id' => $form['client_reference_id'] ?? null,
                                'metadata' => $form['metadata'] ?? array(), 'success_url' => $form['success_url'], 'cancel_url' => $form['cancel_url'],
                                'url' => "$host/stripe/pay/$id", 'payment_intent' => null, 'subscription' => null,
                                '_interval' => $item['recurring']['interval'] ?? '' );
        sb_save( 'stripe-sessions', $sessions );
        $out = $sessions[$id];
        unset( $out['_interval'] );
        sb_json( $out );
    }
    if ( preg_match( '{^/v1/checkout/sessions/(cs_test_\w+)$}', $p, $m ) && $method === 'GET' )
    {
        if ( !isset( $sessions[$m[1]] ) )
            sb_json( array( 'error' => array( 'message' => 'No such checkout.session' ) ), 404 );
        $s = $sessions[$m[1]];
        $expand = (array) ( $_GET['expand'] ?? array() );
        if ( in_array( 'payment_intent.latest_charge.balance_transaction', $expand, true ) && $s['payment_intent'] )
            $s['payment_intent'] = array( 'id' => $s['payment_intent'], 'object' => 'payment_intent',
                                          'latest_charge' => array( 'id' => sb_id( 'ch_' ), 'balance_transaction' => array( 'id' => sb_id( 'txn_' ), 'fee' => (int) $s['_fee'] ) ) );
        if ( in_array( 'subscription', $expand, true ) && $s['subscription'] )
        {
            $subs = sb_load( 'stripe-subs' );
            $s['subscription'] = $subs[$s['subscription']];
        }
        unset( $s['_fee'], $s['_interval'], $s['_period_end'] );
        sb_json( $s );
    }
    if ( preg_match( '{^/v1/invoices/(in_\w+)$}', $p, $m ) )
    {
        $invoices = sb_load( 'stripe-invoices' );
        isset( $invoices[$m[1]] ) ? sb_json( $invoices[$m[1]] ) : sb_json( array( 'error' => array( 'message' => 'No such invoice' ) ), 404 );
    }
    if ( $p === '/v1/refunds' && $method === 'POST' )
    {
        $refunds = sb_load( 'stripe-refunds' );
        $id = sb_id( 're_' );
        $refunds[$id] = array( 'id' => $id, 'object' => 'refund', 'payment_intent' => $form['payment_intent'], 'amount' => (int) $form['amount'], 'status' => 'succeeded' );
        sb_save( 'stripe-refunds', $refunds );
        sb_json( $refunds[$id] );
    }
    if ( preg_match( '{^/v1/subscriptions/(sub_\w+)$}', $p, $m ) && $method === 'POST' )
    {
        $subs = sb_load( 'stripe-subs' );
        $subs[$m[1]]['cancel_at_period_end'] = ( $form['cancel_at_period_end'] ?? '' ) === 'true';
        sb_save( 'stripe-subs', $subs );
        sb_json( $subs[$m[1]] );
    }
    if ( $p === '/v1/transfers' && $method === 'POST' )
    {
        $transfers = sb_load( 'stripe-transfers' );
        $id = sb_id( 'tr_' );
        $transfers[$id] = array( 'id' => $id, 'object' => 'transfer', 'amount' => (int) $form['amount'], 'currency' => $form['currency'], 'destination' => $form['destination'] );
        sb_save( 'stripe-transfers', $transfers );
        sb_json( $transfers[$id] );
    }
    sb_json( array( 'error' => array( 'message' => "Unrecognized request URL ($method $p)" ) ), 404 );
}

// ---- PayPal ------------------------------------------------------------------------------------------------------
if ( strpos( $path, '/paypal/' ) === 0 )
{
    $p = substr( $path, 7 );
    $orders = sb_load( 'paypal-orders' );
    if ( preg_match( '{^/approve/(\w+)$}', $p, $m ) && isset( $orders[$m[1]] ) )
    {
        $orders[$m[1]]['status'] = 'APPROVED';
        sb_save( 'paypal-orders', $orders );
        $return = $orders[$m[1]]['_return'];
        header( 'Location: ' . $return . ( strpos( $return, '?' ) === false ? '?' : '&' ) . 'token=' . $m[1] . '&PayerID=SANDBOXPAYER', true, 303 );
        exit;
    }
    if ( $p === '/v1/oauth2/token' )
    {
        if ( stripos( $auth, 'Basic ' ) !== 0 )
            sb_json( array( 'error' => 'invalid_client', 'error_description' => 'Client Authentication failed' ), 401 );
        sb_json( array( 'access_token' => 'A21-sandbox-' . bin2hex( random_bytes( 6 ) ), 'token_type' => 'Bearer', 'expires_in' => 32400 ) );
    }
    if ( stripos( $auth, 'Bearer A21-sandbox-' ) !== 0 )
        sb_json( array( 'name' => 'AUTHENTICATION_FAILURE', 'message' => 'Authentication failed.' ), 401 );
    $in = json_decode( $raw, true );
    if ( $p === '/v2/checkout/orders' && $method === 'POST' )
    {
        $id = strtoupper( bin2hex( random_bytes( 8 ) ) );
        $unit = $in['purchase_units'][0];
        $orders[$id] = array( 'id' => $id, 'status' => 'CREATED', 'purchase_units' => array( $unit ),
                              '_return' => $in['application_context']['return_url'], 'links' => array(
                                  array( 'rel' => 'self', 'href' => "$host/paypal/v2/checkout/orders/$id" ),
                                  array( 'rel' => 'approve', 'href' => "$host/paypal/approve/$id" ) ) );
        sb_save( 'paypal-orders', $orders );
        $out = $orders[$id];
        unset( $out['_return'] );
        sb_json( $out, 201 );
    }
    if ( preg_match( '{^/v2/checkout/orders/(\w+)/capture$}', $p, $m ) && isset( $orders[$m[1]] ) )
    {
        $o = $orders[$m[1]];
        if ( $o['status'] !== 'APPROVED' && $o['status'] !== 'COMPLETED' )
            sb_json( array( 'name' => 'UNPROCESSABLE_ENTITY', 'message' => 'ORDER_NOT_APPROVED' ), 422 );
        $amount = $o['purchase_units'][0]['amount'];
        $fee = number_format( round( (float) $amount['value'] * 0.0349 + 0.49, 2 ), 2, '.', '' );
        $o['status'] = 'COMPLETED';
        $o['purchase_units'][0]['payments'] = array( 'captures' => array( array(
            'id' => $o['_capture'] ?? ( $o['_capture'] = strtoupper( bin2hex( random_bytes( 8 ) ) ) ), 'status' => 'COMPLETED', 'amount' => $amount,
            'custom_id' => $o['purchase_units'][0]['custom_id'],
            'seller_receivable_breakdown' => array( 'gross_amount' => $amount, 'paypal_fee' => array( 'currency_code' => $amount['currency_code'], 'value' => $fee ) ) ) ) );
        $orders[$m[1]] = $o;
        sb_save( 'paypal-orders', $orders );
        unset( $o['_return'], $o['_capture'] );
        sb_json( $o, 201 );
    }
    if ( preg_match( '{^/v2/payments/captures/(\w+)/refund$}', $p, $m ) )
        sb_json( array( 'id' => strtoupper( bin2hex( random_bytes( 8 ) ) ), 'status' => 'COMPLETED', 'amount' => $in['amount'] ?? null ), 201 );
    if ( $p === '/v1/payments/payouts' )
        sb_json( array( 'batch_header' => array( 'payout_batch_id' => strtoupper( bin2hex( random_bytes( 6 ) ) ), 'batch_status' => 'PENDING' ) ), 201 );
    if ( $p === '/v1/notifications/verify-webhook-signature' )
        sb_json( array( 'verification_status' => ( $in['transmission_sig'] ?? '' ) === 'sandbox-signed' && ( $in['webhook_id'] ?? '' ) !== '' ? 'SUCCESS' : 'FAILURE' ) );
    if ( $p === '/v1/catalogs/products' )
        sb_json( array( 'id' => 'PROD-' . strtoupper( substr( md5( $raw ), 0, 12 ) ) ), 201 );
    if ( $p === '/v1/billing/plans' )
        sb_json( array( 'id' => 'P-' . strtoupper( substr( md5( $raw ), 0, 16 ) ), 'status' => 'ACTIVE' ), 201 );
    if ( $p === '/v1/billing/subscriptions' && $method === 'POST' )
    {
        $subs = sb_load( 'paypal-subs' );
        $id = 'I-' . strtoupper( bin2hex( random_bytes( 6 ) ) );
        $subs[$id] = array( 'id' => $id, 'status' => 'APPROVAL_PENDING', 'custom_id' => $in['custom_id'], '_return' => $in['application_context']['return_url'] );
        sb_save( 'paypal-subs', $subs );
        sb_json( array( 'id' => $id, 'status' => 'APPROVAL_PENDING', 'links' => array( array( 'rel' => 'approve', 'href' => "$host/paypal/approvesub/$id" ) ) ), 201 );
    }
    sb_json( array( 'name' => 'RESOURCE_NOT_FOUND', 'message' => "No sandbox route for $method $p" ), 404 );
}

// ---- TronGrid -----------------------------------------------------------------------------------------------------
if ( strpos( $path, '/tron/' ) === 0 )
{
    $p = substr( $path, 5 );
    $chain = sb_load( 'tron-chain' );
    if ( $p === '/_send' && $method === 'POST' )
    {
        $in = json_decode( $raw, true );
        $tx = array( 'transaction_id' => bin2hex( random_bytes( 32 ) ), 'token_info' => array( 'symbol' => 'USDT', 'address' => (string) $in['contract'], 'decimals' => 6, 'name' => 'Tether USD' ),
                     'block_timestamp' => (int) round( microtime( true ) * 1000 ), 'from' => (string) $in['from'], 'to' => (string) $in['to'], 'type' => 'Transfer', 'value' => (string) $in['value'] );
        $chain[] = $tx;
        sb_save( 'tron-chain', $chain );
        sb_json( $tx );
    }
    if ( preg_match( '{^/v1/accounts/(T\w{33})/transactions/trc20$}', $p, $m ) )
    {
        $out = array();
        foreach ( $chain as $tx )
        {
            if ( !empty( $_GET['only_to'] ) && $tx['to'] !== $m[1] )
                continue;
            if ( !empty( $_GET['only_from'] ) && $tx['from'] !== $m[1] )
                continue;
            if ( empty( $_GET['only_to'] ) && empty( $_GET['only_from'] ) && $tx['to'] !== $m[1] && $tx['from'] !== $m[1] )
                continue;
            if ( !empty( $_GET['contract_address'] ) && $tx['token_info']['address'] !== $_GET['contract_address'] )
                continue;
            if ( !empty( $_GET['min_timestamp'] ) && $tx['block_timestamp'] < (int) $_GET['min_timestamp'] )
                continue;
            $out[] = $tx;
        }
        sb_json( array( 'data' => $out, 'success' => true, 'meta' => array( 'at' => (int) round( microtime( true ) * 1000 ), 'page_size' => count( $out ) ) ) );
    }
    sb_json( array( 'success' => false, 'error' => "No sandbox route for $method $p" ), 404 );
}

sb_json( array( 'sandbox' => 'exp_app_market provider sandbox', 'routes' => array( '/stripe/', '/paypal/', '/tron/' ) ) );
