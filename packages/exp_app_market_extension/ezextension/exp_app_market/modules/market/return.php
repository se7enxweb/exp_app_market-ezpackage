<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// Back from the provider: confirms the payment (or finds it completed by the webhook), shows the license key once
// (opened with the claim token in the session) and, for a purchase from a site's admin, hands the claim token back.
$Module = $Params['Module'];
$purchase = expAppMarketPurchase::fetch( (int) $Params['PurchaseID'] );
$uid = expAppMarketView::userID();
if ( !$purchase || (int) $purchase->attribute( 'buyer_id' ) !== $uid )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
$error = '';
if ( $purchase->attribute( 'state' ) === 'pending' && $purchase->attribute( 'provider' ) !== 'tron' )
{
    try
    {
        $payment = expAppMarketPaymentProvider::get( (string) $purchase->attribute( 'provider' ) )->confirm( $purchase->toArray(), $_GET );
        expAppMarketCheckout::complete( $purchase, $payment );
    }
    catch ( expAppMarketException $e )
    {
        $error = $e->getMessage();
    }
    $purchase = expAppMarketPurchase::fetch( (int) $purchase->attribute( 'id' ) );
}
$token = expAppMarketView::token( (int) $purchase->attribute( 'id' ) );
$key = '';
$returnTo = '';
if ( $purchase->attribute( 'state' ) === 'paid' && $token !== '' )
{
    // an Exponential App Store names the place of the token in its address ("{claim}", a view parameter: its views
    // take no GET parameters); any other site gets it as appmarket_claim and appmarket_store in the query
    if ( strpos( (string) $purchase->attribute( 'return_url' ), '{claim}' ) !== false )
        $returnTo = str_replace( '{claim}', rawurlencode( $token ), (string) $purchase->attribute( 'return_url' ) );
    elseif ( (string) $purchase->attribute( 'return_url' ) !== '' )
        $returnTo = $purchase->attribute( 'return_url' ) . ( strpos( $purchase->attribute( 'return_url' ), '?' ) === false ? '?' : '&' )
                  . http_build_query( array( 'appmarket_claim' => $token, 'appmarket_store' => expAppMarket::publicURL() ) );
    else
    {
        try
        {
            $claim = expAppMarketCheckout::claim( $token );
            $key = $claim['key'];
        }
        catch ( expAppMarketException $e )
        {
            $key = '';
        }
    }
}
$app = $purchase->app();
return expAppMarketView::page( 'return', array(
    'purchase' => $purchase, 'app' => $app, 'error' => $error, 'key' => $key, 'return_to' => $returnTo,
    'commands' => $key !== '' ? expAppMarketCheckout::installCommands( $app, $key ) : array(),
    'gross_text' => expAppMarketMoney::format( (int) $purchase->attribute( 'gross' ), (string) $purchase->attribute( 'currency' ) ),
), 'Your purchase' );
