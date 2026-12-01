#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_app_market:install-schema — Creates or upgrades the tables of the market (idempotent); --check, --print=<engine>, --write-files
 * The code is in classes/expappmarketcommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 * @description Creates or upgrades the tables of the market (idempotent); --check, --print=<engine>, --write-files
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expAppMarketCommand::main( 'install-schema' );
