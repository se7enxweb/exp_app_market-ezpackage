<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// A signed, expiring manual download of a licensed version (the dist zip the registry built). Checks the signature,
// the expiry, that the license is active and covers the version; counts the download; flags unusual patterns (many
// addresses for one license in a day).
$Module = $Params['Module'];
$license = expAppMarketLicense::fetch( (int) $Params['LicenseID'] );
$version = rawurldecode( (string) $Params['Version'] );
$problem = expAppMarketSignedURL::check( (int) $Params['LicenseID'], $version, (int) $Params['User'], (int) $Params['Expires'], (string) $Params['Sig'],
                                         expAppMarket::secret( 'SigningSecret' ) );
if ( $problem === '' && ( !$license || (int) $license->attribute( 'buyer_id' ) !== (int) $Params['User'] ) )
    $problem = 'This download link is not valid.';
if ( $problem === '' && !$license->isActive() )
    $problem = 'The license is not active (revoked or lapsed): updates stop, the installed code keeps running.';
if ( $problem === '' && !$license->coversVersion( $version ) )
    $problem = 'Your license does not include this major version.';
$file = '';
if ( $problem === '' )
{
    $app = $license->app();
    if ( class_exists( 'expPackageRegistryPackage' ) )
    {
        $package = eZPersistentObject::fetchObject( expPackageRegistryPackage::definition(), null, array( 'name' => (string) $app->attribute( 'package_name' ) ), true );
        $row = $package ? eZPersistentObject::fetchObject( expPackageRegistryVersion::definition(), null,
                                                            array( 'package_id' => (int) $package->attribute( 'id' ), 'version' => $version ), true ) : null;
        $file = $row ? (string) $row->distPath() : '';
    }
    if ( $file === '' || !is_file( $file ) )
        $problem = 'This version has no download here; install it with Composer and your key.';
}
if ( $problem !== '' )
{
    header( 'HTTP/1.1 403 Forbidden' );
    return expAppMarketView::page( 'message', array( 'message' => $problem, 'tone' => 'bad' ), 'Download' );
}
$ipHash = expAppMarket::ipHash( $_SERVER['REMOTE_ADDR'] ?? '' );
expAppMarketEvent::add( 'download', array( 'ref_id' => (int) $license->attribute( 'id' ), 'app_id' => (int) $license->attribute( 'app_id' ),
                                           'user_id' => (int) $license->attribute( 'buyer_id' ), 'ip_hash' => $ipHash, 'data' => $version ) );
expAppMarketStat::count( (int) $license->attribute( 'app_id' ), 'downloads' );
$db = eZDB::instance();
$since = expAppMarket::now() - 86400;
$distinct = $db->arrayQuery( 'SELECT COUNT(DISTINCT ip_hash) AS n FROM expmkt_event WHERE type = ' . "'download'" . ' AND ref_id = ' . (int) $license->attribute( 'id' ) . " AND created > $since" );
if ( (int) ( $distinct[0]['n'] ?? 0 ) > (int) expAppMarket::setting( 'Checkout', 'FlagAddressesPerDay', 10 ) )
    expAppMarketEvent::add( 'download_flag', array( 'ref_id' => (int) $license->attribute( 'id' ), 'user_id' => (int) $license->attribute( 'buyer_id' ),
                                                    'data' => 'many addresses for one license in a day' ) );
header( 'Content-Type: application/zip' );
header( 'Content-Length: ' . filesize( $file ) );
header( 'Content-Disposition: attachment; filename="' . str_replace( '/', '-', (string) $app->attribute( 'package_name' ) ) . '-' . preg_replace( '/[^A-Za-z0-9._-]/', '', $version ) . '.zip"' );
header( 'Cache-Control: private, no-store' );
readfile( $file );
eZExecution::cleanExit();
