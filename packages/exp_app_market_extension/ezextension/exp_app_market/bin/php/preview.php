#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:preview — What a checkout of an app would charge a buyer and how it would be divided, without a purchase or a payment: preview <vendor/name> --country=<XX> [--vat-id=] [--tier=] [--coupon=] [--provider=stripe] [--fee=<minor units>]
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description What a checkout of an app would charge a buyer and how it would be divided, without a purchase or a payment (drafts too)
 */

$root = dirname( __DIR__, 4 );
// an extension linked into the installation from elsewhere (extension/<name> is a symbolic link): __DIR__ is the
// link's target, so the installation is the folder the command runs in
if ( !is_file( $root . '/autoload.php' ) && is_file( getcwd() . '/autoload.php' ) )
    $root = getcwd();
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'preview' );
