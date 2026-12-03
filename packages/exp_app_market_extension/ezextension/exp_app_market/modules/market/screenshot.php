<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// A screenshot of an app page (expAppMarketApp::screenshots()): read through the cluster file handler, so every node of
// a cluster serves the same file; public like the app page, cached by browsers for a day (a new screenshot gets a new
// number). Only screenshots of apps on show (listed, hidden, delisted) of this store are served. No output buffer is
// closed here: Velocity keeps its own (closing it hung the worker until its request timeout).
$Module = $Params['Module'];
$app = expAppMarketApp::fetch( (int) $Params['AppID'] );
$shot = null;
if ( $app && $app->attribute( 'store' ) === expAppMarket::store() && in_array( $app->attribute( 'state' ), array( 'listed', 'hidden', 'delisted' ), true ) )
    foreach ( $app->screenshots() as $s )
        if ( (int) $s['n'] === (int) $Params['Number'] )
            $shot = $s;
if ( !$shot || strpos( (string) $shot['file'], $app->screenshotFolder() . '/' ) !== 0 )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
$file = eZClusterFileHandler::instance( (string) $shot['file'] );
if ( !$file->exists() )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
$data = (string) $file->fetchContents();
header( 'Content-Type: ' . ( in_array( $shot['mime'], array( 'image/png', 'image/jpeg', 'image/webp' ), true ) ? $shot['mime'] : 'application/octet-stream' ) );
header( 'Content-Length: ' . strlen( $data ) );
header( 'Cache-Control: public, max-age=86400' );
header( 'X-Content-Type-Options: nosniff' );
echo $data;
eZExecution::cleanExit();
