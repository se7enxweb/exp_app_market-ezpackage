<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The providers' webhooks: the raw body is verified by the provider class (Stripe's signature, PayPal's verification
// API), then applied (paid, renewed, subscription ended). Answers 200 for an event it ignores, 400 for a bad signature.
$name = strtolower( (string) $Params['Provider'] );
if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset( expAppMarketPaymentProvider::NAMES[$name] ) )
    expAppMarketView::json( array( 'error' => 'not found' ), 404 );
$body = (string) file_get_contents( 'php://input' );
try
{
    $provider = expAppMarketPaymentProvider::get( $name );
    if ( !$provider->isEnabled() )
        throw new expAppMarketException( 'not enabled', 404 );
    $event = $provider->webhook( $body, expAppMarketView::requestHeaders() );
    $done = expAppMarketCheckout::applyEvent( $name, $event );
    expAppMarketEvent::add( 'webhook', array( 'data' => $name . ' ' . $event['type'] . ': ' . $done ) );
    expAppMarketView::json( array( 'ok' => true, 'result' => $done ) );
}
catch ( expAppMarketException $e )
{
    expAppMarketEvent::add( 'webhook_refused', array( 'data' => $name . ': ' . $e->getMessage() ) );
    expAppMarketView::json( array( 'error' => $e->getMessage() ), $e->status() );
}
