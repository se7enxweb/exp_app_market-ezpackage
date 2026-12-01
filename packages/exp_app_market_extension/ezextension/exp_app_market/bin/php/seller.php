#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:seller — Sets up a seller: seller <user id> [--legal-name=] [--address=] [--country=] [--email=] [--tax-id=] [--payout-method=paypal|stripe] [--payout-account=] [--verified] [--terms=<version>] [--level=<partner level>] [--until=<YYYY-MM-DD>] [--state=] [--tax-rules=<json>]
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description Sets up a seller: seller <user id> [--legal-name=] [--address=] [--country=] [--email=] [--tax-id=] [--payout-method=paypal|stripe] [--payout-account=] [--verified] [--terms=<version>] [--level=<partner level>] [--until=<YYYY-MM-DD>] [--state=] [--tax-rules=<json>]
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'seller' );
