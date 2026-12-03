#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:app — Lists an app: app <vendor/name> --seller=<user id>|--seller-id=<seller id> [--description-file=<file>] [--title=] [--summary=] [--model=one_time|subscription|free_support|tiers] [--price=99.00] [--currency=USD] [--interval=month|year] [--tiers=<json>] [--warranty=90] [--support=] [--support-hours=48] [--security=14] [--upgrade=free|discount|full] [--major=1] [--compat=<json>] [--private] [--state=draft|review|listed|hidden] [--reviewed=<version>]
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description Lists an app: app <vendor/name> --seller=<user id>|--seller-id=<seller id> [--description-file=<file>] [--title=] [--summary=] [--model=one_time|subscription|free_support|tiers] [--price=99.00] [--currency=USD] [--interval=month|year] [--tiers=<json>] [--warranty=90] [--support=] [--support-hours=48] [--security=14] [--upgrade=free|discount|full] [--major=1] [--compat=<json>] [--private] [--state=draft|review|listed|hidden] [--reviewed=<version>]
 */

$root = dirname( __DIR__, 4 );
// an extension linked into the installation from elsewhere (extension/<name> is a symbolic link): __DIR__ is the
// link's target, so the installation is the folder the command runs in
if ( !is_file( $root . '/autoload.php' ) && is_file( getcwd() . '/autoload.php' ) )
    $root = getcwd();
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'app' );
