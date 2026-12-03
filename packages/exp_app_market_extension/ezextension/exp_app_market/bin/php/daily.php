#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:daily — The daily run (the timer): renewal reminders, lapsed subscriptions, refund escalations, partner checks, security deadlines, crypto payments
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description The daily run (the timer): renewal reminders, lapsed subscriptions, refund escalations, partner checks, security deadlines, crypto payments
 */

$root = dirname( __DIR__, 4 );
// an extension linked into the installation from elsewhere (extension/<name> is a symbolic link): __DIR__ is the
// link's target, so the installation is the folder the command runs in
if ( !is_file( $root . '/autoload.php' ) && is_file( getcwd() . '/autoload.php' ) )
    $root = getcwd();
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'daily' );
