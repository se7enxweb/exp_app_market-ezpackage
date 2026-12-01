#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:security — Security reports: security open <app id> --note=<text> | security fixed <report id> --version=<version>
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description Security reports: security open <app id> --note=<text> | security fixed <report id> --version=<version>
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'security' );
