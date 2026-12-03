#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:seller — Sets up a seller: seller <user id>|new [--legal-name=] [--address=] [--country=] [--email=] [--tax-id=] [--payout-method=paypal|stripe] [--payout-account=] [--verified] [--terms=<version>] [--level=<partner level>] [--until=<YYYY-MM-DD>] [--state=] [--tax-rules=<json>]; staff settings: seller commission <seller id> <percent>|level, seller waive-partner <seller id> yes|no, seller owner <seller id> <user id> [--note=]
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description Sets up a seller: seller <user id>|new [--legal-name=] [--address=] [--country=] [--email=] [--tax-id=] [--payout-method=paypal|stripe] [--payout-account=] [--verified] [--terms=<version>] [--level=<partner level>] [--until=<YYYY-MM-DD>] [--state=] [--tax-rules=<json>]; staff settings: seller commission <seller id> <percent>|level, seller waive-partner <seller id> yes|no, seller owner <seller id> <user id> [--note=]
 */

$root = dirname( __DIR__, 4 );
// an extension linked into the installation from elsewhere (extension/<name> is a symbolic link): __DIR__ is the
// link's target, so the installation is the folder the command runs in
if ( !is_file( $root . '/autoload.php' ) && is_file( getcwd() . '/autoload.php' ) )
    $root = getcwd();
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'seller' );
