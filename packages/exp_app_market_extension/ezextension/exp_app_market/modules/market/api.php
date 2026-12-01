<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// JSON for a buyer's site. POST market/api/claim with {"claim": "<token>"}: the license key of a purchase made from
// that site's admin, once, with the registry host and the package, so the site stores the key in expSecrets, adds the
// Composer auth and installs the app. The token is the only credential (only its SHA-256 is stored here).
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
            expAppMarketView::json( array( 'ok' => true, 'package' => (string) $app->attribute( 'package_name' ), 'title' => (string) $app->attribute( 'title' ),
                                           'key' => $claim['key'], 'registry' => (string) $license->attribute( 'registry' ),
                                           'license' => array( 'kind' => (string) $license->attribute( 'kind' ), 'period_end' => (int) $license->attribute( 'period_end' ) ) ) );
        }
        catch ( expAppMarketException $e )
        {
            expAppMarketView::json( array( 'ok' => false, 'error' => $e->getMessage() ), $e->status() );
        }
}
expAppMarketView::json( array( 'error' => 'unknown action' ), 404 );
