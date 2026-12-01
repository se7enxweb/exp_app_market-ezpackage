<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The registry side of the remote key issuer ([Registry] Role=registry on the registry's site, next to
// exp_package_registry): a store's signed request makes, extends or revokes a license key.
if ( strtolower( (string) expAppMarket::setting( 'Registry', 'Role', 'store' ) ) !== 'registry' || $_SERVER['REQUEST_METHOD'] !== 'POST' )
    expAppMarketView::json( array( 'error' => 'not found' ), 404 );
$body = (string) file_get_contents( 'php://input' );
$headers = expAppMarketView::requestHeaders();
if ( !expAppMarketRemoteIssuer::verify( $body, $headers['x-exp-market-signature'] ?? '', expAppMarket::secret( 'RegistrySecret' ) ) )
    expAppMarketView::json( array( 'error' => 'bad signature' ), 401 );
try
{
    expAppMarketView::json( expAppMarketLocalIssuer::serve( (array) json_decode( $body, true ) ) );
}
catch ( expAppMarketException $e )
{
    expAppMarketView::json( array( 'error' => $e->getMessage() ), $e->status() );
}
