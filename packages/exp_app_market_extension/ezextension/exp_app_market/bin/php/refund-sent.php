#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:refund-sent — Records the transaction of a crypto refund the operator sent: refund-sent <refund id> <transaction id>
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description Records the transaction of a crypto refund the operator sent: refund-sent <refund id> <transaction id>
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'refund-sent' );
