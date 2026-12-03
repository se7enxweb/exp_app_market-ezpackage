<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// JSON for a buyer's site. POST market/api/claim with {"claim": "<token>"}: the license key of a purchase made from
// that site's admin, once, with the registry host and the package, so the site stores the key in expSecrets, adds the
// Composer auth and installs the app. The token is the only credential (only its SHA-256 is stored here).
//
// GET market/api/app/(vendor)/<vendor>/(package)/<name>: what this store sells of a package, public, for the Buy button of a
// site's App Store: the app's id, title, price, pricing model, warranty, support and guarantees, whether it can be
// bought now, its page and checkout URLs and the registry its license keys open. 404 when the store does not sell it.
if ( (string) $Params['Action'] === 'app' && in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) )
{
    $vendor = strtolower( (string) ( $Params['Vendor'] ?? '' ) );
    $name = strtolower( (string) ( $Params['Package'] ?? '' ) );
    if ( !preg_match( '/^[a-z0-9]([_.-]?[a-z0-9]+)*$/', $vendor ) || !preg_match( '/^[a-z0-9]([_.-]?[a-z0-9]+)*$/', $name ) )
        expAppMarketView::json( array( 'ok' => false, 'error' => 'say (vendor)/<vendor>/(package)/<name>' ), 400 );
    $app = expAppMarketApp::fetchByPackage( "$vendor/$name" );
    if ( !$app || !in_array( $app->attribute( 'state' ), array( 'listed', 'hidden' ), true ) )
        expAppMarketView::json( array( 'ok' => false, 'error' => 'not sold here' ), 404 );
    $id = (int) $app->attribute( 'id' );
    // the package's Composer type as the local registry (exp_package_registry) has it, for the App Store's type gate
    $type = '';
    if ( class_exists( 'expPackageRegistryPackage' ) && class_exists( 'expPackageRegistrySchema' ) && expPackageRegistrySchema::installed() )
    {
        $package = eZPersistentObject::fetchObject( expPackageRegistryPackage::definition(), null, array( 'name' => "$vendor/$name" ), true );
        $type = $package ? (string) $package->attribute( 'type' ) : '';
    }
    expAppMarketView::json( array(
        'ok' => true, 'store' => expAppMarket::store(), 'store_url' => expAppMarket::publicURL(),
        'app' => array(
            'id' => $id, 'package' => (string) $app->attribute( 'package_name' ), 'type' => $type, 'title' => (string) $app->attribute( 'title' ),
            'summary' => (string) $app->attribute( 'summary' ), 'paid' => (bool) $app->isPaid(), 'recurring' => (bool) $app->isRecurring(),
            'pricing_model' => (string) $app->attribute( 'pricing_model' ), 'billing_interval' => (string) $app->attribute( 'billing_interval' ),
            'price_text' => (string) $app->priceText(), 'currency' => (string) $app->attribute( 'currency' ),
            'warranty_days' => (int) $app->attribute( 'warranty_days' ), 'support_channel' => (string) $app->attribute( 'support_channel' ),
            'support_hours' => (int) $app->attribute( 'support_hours' ), 'upgrade_policy' => (string) $app->attribute( 'upgrade_policy' ),
            'guarantees' => array_values( $app->guarantees() ), 'on_sale' => (bool) $app->onSale(), 'bundle' => $app->bundle(),
        ),
        'page_url' => expAppMarket::url( 'market/app/' . $id ),
        'buy_url' => expAppMarket::url( 'market/buy/' . $id ),
        'registry' => (string) expAppMarketIssuer::host(),
    ) );
}
if ( $_SERVER['REQUEST_METHOD'] !== 'POST' )
    expAppMarketView::json( array( 'error' => 'POST only' ), 405 );
$in = json_decode( (string) file_get_contents( 'php://input' ), true );
switch ( (string) $Params['Action'] )
{
    case 'claim':
        try
        {
            $claim = expAppMarketCheckout::claim( (string) ( $in['claim'] ?? '' ) );
            $purchase = $claim['purchase'];
            $app = $purchase->app();
            $license = $purchase->license();
            expAppMarketEvent::add( 'claim', array( 'ref_id' => (int) $purchase->attribute( 'id' ), 'app_id' => (int) $app->attribute( 'id' ),
                                                    'ip_hash' => expAppMarket::ipHash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
            expAppMarketView::json( array( 'ok' => true, 'package' => (string) $app->attribute( 'package_name' ), 'bundle' => $app->bundle(), 'title' => (string) $app->attribute( 'title' ),
                                           'key' => $claim['key'], 'registry' => (string) $license->attribute( 'registry' ),
                                           'license' => array( 'kind' => (string) $license->attribute( 'kind' ), 'period_end' => (int) $license->attribute( 'period_end' ) ) ) );
        }
        catch ( expAppMarketException $e )
        {
            expAppMarketView::json( array( 'ok' => false, 'error' => $e->getMessage() ), $e->status() );
        }
}
expAppMarketView::json( array( 'error' => 'unknown action' ), 404 );
