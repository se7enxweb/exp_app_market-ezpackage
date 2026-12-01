<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// POST from market/buy: starts the purchase and goes to the provider's hosted payment page.
$Module = $Params['Module'];
if ( $_SERVER['REQUEST_METHOD'] !== 'POST' )
    return $Module->redirectTo( '/market/account' );
$app = expAppMarketApp::fetch( (int) expAppMarketView::post( 'AppID', 0 ) );
if ( !$app )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
if ( !expAppMarketView::post( 'AcceptTerms' ) )
{
    expAppMarketView::flash( 'Please accept the buyer terms and the immediate delivery of the download.', 'bad' );
    return $Module->redirectTo( '/market/buy/' . (int) $app->attribute( 'id' ) );
}
try
{
    $user = eZUser::currentUser();
    $r = expAppMarketCheckout::start( $app, expAppMarketView::userID(), array(
        'provider' => (string) expAppMarketView::post( 'Provider' ), 'tier' => (string) expAppMarketView::post( 'Tier' ),
        'coupon' => (string) expAppMarketView::post( 'Coupon' ), 'country' => (string) expAppMarketView::post( 'Country' ),
        'vat_id' => (string) expAppMarketView::post( 'VatID' ), 'email' => (string) $user->attribute( 'email' ),
        'return_url' => (string) expAppMarketView::post( 'ReturnURL' ), 'upgrade' => (bool) expAppMarketView::post( 'Upgrade' ),
    ) );
}
catch ( expAppMarketException $e )
{
    expAppMarketView::flash( $e->getMessage(), 'bad' );
    return $Module->redirectTo( '/market/buy/' . (int) $app->attribute( 'id' ) );
}
expAppMarketView::rememberToken( (int) $r['purchase']->attribute( 'id' ), $r['token'] );
eZHTTPTool::redirect( $r['redirect'], array(), 303, false );
eZExecution::cleanExit();
