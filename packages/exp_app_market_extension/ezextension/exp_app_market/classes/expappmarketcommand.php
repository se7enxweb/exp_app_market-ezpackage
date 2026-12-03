<?php
/**
 * File containing the expAppMarketCommand class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The command line of the market: ./console ext:exp_app_market:<command> (bin/php/<command>.php). Every command prints
 * PASS/FAIL lines and exits 1 on a failure.
 */
class expAppMarketCommand
{
    const COMMANDS = array(
        'install-schema' => array( 'Creates or upgrades the tables of the market (idempotent); --check, --print=<engine>, --write-files',
                                   '[check][print:][write-files]', array( 'check' => 'only report what is missing', 'print' => 'print the SQL of an engine',
                                                                          'write-files' => 'rewrite share/db_schema.dba, sql/*/schema.sql and sql/mongodb/schema.json' ) ),
        'daily' => array( 'The daily run (the timer): renewal reminders, lapsed subscriptions, refund escalations, partner checks, security deadlines, crypto payments',
                          '', array() ),
        'payouts' => array( 'Computes the payouts of a month: payouts <YYYY-MM> [--pay]', '[pay]', array( 'pay' => 'pay the ready payouts through PayPal or Stripe' ) ),
        'seller' => array( 'Sets up a seller: seller <user id>|new [--legal-name=] [--address=] [--country=] [--email=] [--tax-id=] [--payout-method=paypal|stripe] [--payout-account=] [--verified] [--terms=<version>] [--level=<partner level>] [--until=<YYYY-MM-DD>] [--state=] [--tax-rules=<json>] [--support-email=]; staff settings: seller commission <seller id> <percent>|level, seller waive-partner <seller id> yes|no, seller owner <seller id> <user id>, seller invite <seller id> [--days=14], seller provisional <seller id> yes|no, seller stripe-refresh <seller id> [--note=]',
                           '[legal-name:][address:][country:][email:][tax-id:][payout-method:][payout-account:][verified][terms:][level:][until:][state:][tax-rules:][note:][support-email:][days:]',
                           array( 'level' => 'the active partner level (from the partner subscription)', 'until' => 'the end of the partner subscription',
                                  'verified' => 'the payout account is verified', 'terms' => 'the version of the seller agreement accepted',
                                  'note' => 'why (commission, waive-partner, provisional): kept in the market\'s event record',
                                  'days' => 'invite: days the link is valid (default [Sellers] InviteDays, 14)' ) ),
        'app' => array( 'Lists an app: app <vendor/name> --seller=<user id>|--seller-id=<seller id> [--title=] [--summary=] [--summary-de=] [--description-file=<file>] [--description-de-file=<file>] [--screenshot=<png or jpeg file>] [--caption=] [--caption-de=] [--screenshots-clear] [--model=one_time|subscription|free_support|tiers] [--price=99.00] [--currency=USD] [--interval=month|year] [--tiers=<json>] [--warranty=90] [--support=] [--support-hours=48] [--security=14] [--upgrade=free|discount|full] [--major=1] [--compat=<json>] [--bundle=<vendor/name,...>] [--private] [--state=draft|review|listed|hidden] [--reviewed=<version>]',
                        '[seller:][seller-id:][title:][summary:][summary-de:][description-file:][description-de-file:][screenshot:][caption:][caption-de:][screenshots-clear][model:][price:][currency:][interval:][tiers:][warranty:][support:][support-hours:][security:][upgrade:][major:][compat:][bundle:][private][state:][reviewed:][trial:]',
                        array( 'reviewed' => 'record the 7x review of a version (approved)' ) ),
        'preview' => array( 'What a checkout of an app would charge a buyer and how it would be divided, without a purchase or a payment (drafts too): preview <vendor/name> --country=<XX> [--vat-id=] [--tier=] [--coupon=] [--provider=stripe] [--fee=<minor units>] [--seller-country=<XX>]',
                            '[country:][vat-id:][tier:][coupon:][provider:][fee:][seller-country:]', array( 'fee' => 'the payment fee in minor units (default: the provider\'s FeePercent and FeeFixed)', 'seller-country' => 'as if the seller were in this country (the store\'s default tax rules of that country; nothing is stored)' ) ),
        'refund-sent' => array( 'Records the transaction of a crypto refund the operator sent: refund-sent <refund id> <transaction id>', '', array() ),
        'security' => array( 'Security reports: security open <app id> --note=<text> | security fixed <report id> --version=<version>', '[note:][version:]', array() ),
        'status' => array( 'Sellers, apps, purchases, licenses, refunds, payouts and whether paid sales are on; the sellers and apps by id', '', array() ),
    );

    /** @var eZCLI */
    protected $cli;
    /** @var eZScript */
    protected $script;
    protected $options = array();
    protected $args = array();

    public static function main( $name )
    {
        $command = new self();
        exit( $command->start( $name ) );
    }

    public function start( $name )
    {
        if ( !isset( self::COMMANDS[$name] ) )
        {
            fwrite( STDERR, "FAIL unknown command $name\n" );
            return 1;
        }
        list( $description, $spec, $help ) = self::COMMANDS[$name];
        $this->cli = eZCLI::instance();
        $this->script = eZScript::instance( array( 'description' => "exp_app_market: $description\n", 'use-session' => false,
                                                   'use-modules' => true, 'use-extensions' => true ) );
        $this->script->startup();
        $this->options = $this->script->getOptions( $spec, '', $help );
        $this->script->initialize();
        $this->args = isset( $this->options['arguments'] ) ? array_values( $this->options['arguments'] ) : array();
        if ( $name !== 'install-schema' && !expAppMarketSchema::installed() )
        {
            $this->cli->error( 'FAIL the tables of the market are missing: run ./console ext:exp_app_market:install-schema' );
            $this->script->shutdown( 1 );
            return 1;
        }
        $method = 'cmd' . str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) );
        try
        {
            $code = (int) $this->$method();
        }
        catch ( Exception $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            $code = 1;
        }
        $this->script->shutdown( $code );
        return $code;
    }

    protected function opt( $name, $default = null )
    {
        return isset( $this->options[$name] ) && $this->options[$name] !== null && $this->options[$name] !== false ? $this->options[$name] : $default;
    }

    protected function cmdInstallSchema()
    {
        if ( $this->opt( 'write-files' ) )
            return $this->writeSchemaFiles();
        if ( $this->opt( 'print' ) )
        {
            foreach ( expAppMarketSchema::sqlStatements( $this->opt( 'print' ) ) as $s )
                $this->cli->output( $s . ';' );
            return 0;
        }
        $db = eZDB::instance();
        $this->cli->output( 'database engine: ' . expAppMarketSchema::engineOf( $db ) );
        $missing = array_merge( expAppMarketSchema::missingTables( $db ), expAppMarketSchema::missingColumns( $db ) );
        if ( $this->opt( 'check' ) )
        {
            $this->cli->output( $missing ? 'FAIL missing: ' . implode( ', ', $missing ) : 'PASS every table, column and index is there' );
            return $missing ? 1 : 0;
        }
        list( $created, $errors ) = expAppMarketSchema::ensure( $db );
        foreach ( $created as $c )
            $this->cli->output( "PASS created $c" );
        foreach ( $errors as $e )
            $this->cli->error( "FAIL $e" );
        $left = expAppMarketSchema::missingTables( $db );
        $this->cli->output( $left ? 'FAIL still missing: ' . implode( ', ', $left ) : 'PASS the market tables are in place' );
        return $errors || $left ? 1 : 0;
    }

    protected function writeSchemaFiles()
    {
        $base = dirname( __DIR__ );
        $failed = false;
        $write = function ( $file, $text ) use ( &$failed )
        {
            if ( !is_dir( dirname( $file ) ) )
                mkdir( dirname( $file ), 0755, true );
            if ( file_put_contents( $file, $text ) === false )
            {
                $this->cli->error( "FAIL could not write $file" );
                $failed = true;
                return false;
            }
            return true;
        };
        if ( $write( "$base/share/db_schema.dba", expAppMarketSchema::dbaText() ) )
            $this->cli->output( 'PASS wrote share/db_schema.dba' );
        $upgradeHead = "-- exp_app_market upgrade statements for tables that exist already, cumulative, oldest first;\n"
                     . "-- ./console ext:exp_app_market:install-schema runs the ones whose column or index is missing (new tables\n"
                     . "-- come from schema.sql). Never edit a released statement; add the next release's below it.\n\n"
                     . "-- 1.0.0: the first schema; nothing to upgrade.\n";
        foreach ( array( 'mysql', 'postgresql', 'sqlite', 'oracle' ) as $engine )
        {
            $statements = expAppMarketSchema::sqlStatements( $engine );
            if ( !$statements )
            {
                $this->cli->error( "FAIL no schema handler for $engine" );
                $failed = true;
                continue;
            }
            $text = '-- exp_app_market: the tables ' . implode( ', ', expAppMarketSchema::tables() ) . " ($engine).\n"
                  . "-- Generated from expAppMarketSchema::definition() by bin/php/install-schema.php --write-files with the kernel's\n"
                  . "-- schema handler; ./console ext:exp_app_market:install-schema creates the same tables in a running installation.\n\n";
            foreach ( $statements as $statement )
                $text .= $statement . ( substr( $statement, -1 ) === ';' ? "\n" : ";\n" ) . ( preg_match( '/^CREATE (TABLE|OR REPLACE TRIGGER)/i', $statement ) ? "\n" : '' );
            if ( $engine === 'oracle' )
                $text = preg_replace( '/^(END;)$/m', "$1\n/", $text );
            if ( $write( "$base/sql/$engine/schema.sql", $text ) )
                $this->cli->output( "PASS wrote sql/$engine/schema.sql (" . count( $statements ) . ' statements)' );
            if ( !is_file( "$base/sql/$engine/upgrade.sql" ) && $write( "$base/sql/$engine/upgrade.sql", $upgradeHead ) )
                $this->cli->output( "PASS wrote sql/$engine/upgrade.sql" );
        }
        if ( $write( "$base/sql/mongodb/schema.json", json_encode( expAppMarketSchema::mongoDescription(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" ) )
            $this->cli->output( 'PASS wrote sql/mongodb/schema.json' );
        if ( !is_file( "$base/sql/mongodb/upgrade.json" )
             && $write( "$base/sql/mongodb/upgrade.json", json_encode( array( 'comment' => 'exp_app_market upgrades on MongoDB, cumulative: fields need no migration; new indexes are listed per release and created by install-schema.',
                                                                         'releases' => array( '1.0.0' => array( 'indexes' => array() ) ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" ) )
            $this->cli->output( 'PASS wrote sql/mongodb/upgrade.json' );
        return $failed ? 1 : 0;
    }

    protected function cmdDaily()
    {
        $r = expAppMarketCheckout::daily();
        $this->cli->output( sprintf( 'PASS daily: %d reminded, %d lapsed, %d refunds to the store, %d delisted (security), %d crypto payments confirmed, %d sellers checked, %d apps hidden (partner ended)',
                                     $r['reminded'], $r['lapsed'], $r['escalated'], $r['delisted'], $r['crypto_paid'], $r['partner']['checked'], count( $r['partner']['hidden'] ) ) );
        return 0;
    }

    protected function cmdPayouts()
    {
        $period = (string) ( $this->args[0] ?? gmdate( 'Y-m', strtotime( 'first day of last month', expAppMarket::now() ) ) );
        $failed = 0;
        foreach ( expAppMarketPayout::run( $period ) as $p )
        {
            $c = (string) $p->attribute( 'currency' );
            $this->cli->output( sprintf( 'PASS payout %d seller %d %s %s: gross %s, fees %s, commission %s, refunds %s, net %s, holdback %s until %s, released %s, payable %s [%s]',
                (int) $p->attribute( 'id' ), (int) $p->attribute( 'seller_id' ), $period, $c,
                expAppMarketMoney::decimal( $p->attribute( 'gross' ), $c ), expAppMarketMoney::decimal( $p->attribute( 'fees' ), $c ),
                expAppMarketMoney::decimal( $p->attribute( 'commission' ), $c ), expAppMarketMoney::decimal( $p->attribute( 'refunds' ), $c ),
                expAppMarketMoney::decimal( $p->attribute( 'net' ), $c ), expAppMarketMoney::decimal( $p->attribute( 'holdback' ), $c ),
                gmdate( 'Y-m-d', (int) $p->attribute( 'held_until' ) ), expAppMarketMoney::decimal( $p->attribute( 'released' ), $c ),
                expAppMarketMoney::decimal( $p->attribute( 'payable' ), $c ), $p->attribute( 'state' ) ) );
            if ( $this->opt( 'pay' ) && $p->attribute( 'state' ) === 'ready' )
            {
                try
                {
                    $p->pay();
                    $this->cli->output( '  PASS paid: ' . $p->attribute( 'provider_ref' ) );
                }
                catch ( expAppMarketException $e )
                {
                    $this->cli->error( '  FAIL ' . $e->getMessage() );
                    $failed++;
                }
            }
        }
        return $failed ? 1 : 0;
    }

    /** @return expAppMarketSeller the seller named by its id (store staff commands) */
    protected function sellerByID( $id )
    {
        $seller = expAppMarketSeller::fetch( (int) $id );
        if ( !$seller || $seller->attribute( 'store' ) !== expAppMarket::store() )
            throw new expAppMarketException( 'No seller ' . (int) $id . ' in this store (./console ext:exp_app_market:status lists them).' );
        return $seller;
    }

    /** @return int the user id of the staff member at the console (the script's signed-in user, 0 for anonymous) */
    protected function staffUserID()
    {
        if ( !class_exists( 'eZUser' ) )
            return 0;
        $id = (int) eZUser::currentUserID();
        return $id === (int) eZUser::anonymousId() ? 0 : $id;
    }

    /** @return string how a staff change from the console is recorded: the shell user who ran it and the --note */
    protected function consoleNote()
    {
        $who = (string) ( getenv( 'SUDO_USER' ) ?: ( function_exists( 'posix_geteuid' ) ? ( posix_getpwuid( posix_geteuid() )['name'] ?? '' ) : '' ) );
        return 'console' . ( $who !== '' ? " ($who)" : '' ) . ( $this->opt( 'note' ) ? ', ' . $this->opt( 'note' ) : '' );
    }

    protected function cmdSeller()
    {
        $action = (string) ( $this->args[0] ?? '' );
        if ( $action === 'commission' )
        {
            // seller commission <seller id> <percent>|level: the seller's own commission, before the level's rate
            $seller = $this->sellerByID( $this->args[1] ?? 0 );
            $value = strtolower( trim( (string) ( $this->args[2] ?? '' ) ) );
            if ( $value === '' )
                throw new expAppMarketException( 'seller commission <seller id> <percent, 0 to 100>|level' );
            $seller->setOwnCommission( $value === 'level' ? null : str_replace( ',', '.', $value ), $this->staffUserID(), $this->consoleNote() );
            $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . ': commission ' . $seller->commissionPercent() . ' %'
                                . ( $seller->hasOwnCommission() ? ' (own, set by staff)' : ' (the partner level\'s rate)' ) );
            return 0;
        }
        if ( $action === 'waive-partner' )
        {
            // seller waive-partner <seller id> yes|no: sells without a partner subscription
            $seller = $this->sellerByID( $this->args[1] ?? 0 );
            $value = strtolower( (string) ( $this->args[2] ?? '' ) );
            if ( !in_array( $value, array( 'yes', 'no' ), true ) )
                throw new expAppMarketException( 'seller waive-partner <seller id> yes|no' );
            $seller->setPartnerWaived( $value === 'yes', $this->staffUserID(), $this->consoleNote() );
            $missing = $seller->missing();
            $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . ': partner requirement ' . ( $seller->partnerWaived() ? 'waived' : 'applies' )
                                . ( $missing ? '; missing: ' . implode( ', ', $missing ) : '; can sell' ) );
            return 0;
        }
        if ( $action === 'owner' )
        {
            // seller owner <seller id> <user id>: hands a seller record that waits for its owner to the owner's account
            $seller = $this->sellerByID( $this->args[1] ?? 0 );
            $userID = (int) ( $this->args[2] ?? 0 );
            if ( !$userID || !eZUser::fetch( $userID ) )
                throw new expAppMarketException( 'Name the existing user id of the owner.' );
            $other = expAppMarketSeller::fetchByUser( $userID );
            if ( $other && (int) $other->attribute( 'id' ) !== (int) $seller->attribute( 'id' ) )
                throw new expAppMarketException( 'User ' . $userID . ' has seller record ' . (int) $other->attribute( 'id' ) . ' already.' );
            $was = (int) $seller->attribute( 'user_id' );
            $seller->setAttribute( 'user_id', $userID );
            if ( !$was && preg_match( '/^S0?$/', (string) $seller->attribute( 'invoice_prefix' ) ) )
                $seller->setAttribute( 'invoice_prefix', 'S' . $userID );
            $seller->save();
            expAppMarketEvent::add( 'seller_owner', array( 'seller_id' => (int) $seller->attribute( 'id' ), 'user_id' => $this->staffUserID(),
                                                           'data' => "user $was -> $userID" ) );
            $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . " belongs to user $userID now" );
            return 0;
        }
        if ( $action === 'invite' )
        {
            // seller invite <seller id> [--days=]: a signed, single-use, expiring link that hands the record to its owner
            $seller = $this->sellerByID( $this->args[1] ?? 0 );
            expAppMarketInvite::role();
            $invite = expAppMarketInvite::create( $seller, $this->staffUserID(), $this->opt( 'days' ) !== null ? (int) $this->opt( 'days' ) : null );
            $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . ' invite, valid until ' . gmdate( 'Y-m-d H:i', $invite['expires'] ) . ' UTC (once; a new invite replaces it):' );
            $this->cli->output( $invite['url'] );
            return 0;
        }
        if ( $action === 'provisional' )
        {
            // seller provisional <seller id> yes|no: the store backs the sales while the owner completes the profile
            $seller = $this->sellerByID( $this->args[1] ?? 0 );
            $value = strtolower( (string) ( $this->args[2] ?? '' ) );
            if ( !in_array( $value, array( 'yes', 'no' ), true ) )
                throw new expAppMarketException( 'seller provisional <seller id> yes|no' );
            $seller->setProvisional( $value === 'yes', $this->staffUserID(), $this->consoleNote() );
            $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . ': store backing ' . ( $seller->isProvisional() ? 'on' : 'off' )
                                . ( $seller->canSell() ? '; can sell' : '; cannot sell: ' . implode( ', ', $seller->missing() ) . ( $seller->attribute( 'state' ) !== 'active' ? ' (state ' . $seller->attribute( 'state' ) . ')' : '' ) ) );
            return 0;
        }
        if ( $action === 'stripe-refresh' )
        {
            // seller stripe-refresh <seller id>: reads the connected account's state from Stripe
            $seller = $this->sellerByID( $this->args[1] ?? 0 );
            $status = expAppMarketPaymentProvider::get( 'stripe' )->connectStatus( (string) $seller->attribute( 'payout_account' ) );
            $seller->applyStripeStatus( $status );
            $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . ': Stripe ' . $status['state'] . ' (payouts ' . ( $status['payouts_enabled'] ? 'on' : 'off' )
                                . ', transfers ' . ( $status['transfers'] ?: 'none' ) . '), payout account ' . ( (int) $seller->attribute( 'payout_verified' ) ? 'verified' : 'not verified' ) );
            return 0;
        }
        if ( $action === 'new' )
        {
            // seller new [options]: a seller record that waits for its owner's account (user 0, one per store)
            if ( expAppMarketSeller::fetchByUser( 0 ) )
                throw new expAppMarketException( 'A seller record waits for its owner already (seller ' . (int) expAppMarketSeller::fetchByUser( 0 )->attribute( 'id' )
                                                 . '); hand it over with seller owner first.' );
            $seller = expAppMarketSeller::create( 0, array( 'invoice_prefix' => 'S0' ) );
            return $this->sellerOptions( $seller, 0 );
        }
        $userID = (int) $action;
        if ( !$userID || !eZUser::fetch( $userID ) )
            throw new expAppMarketException( 'Name an existing user id.' );
        $seller = expAppMarketSeller::fetchByUser( $userID ) ?: expAppMarketSeller::create( $userID );
        return $this->sellerOptions( $seller, $userID );
    }

    protected function sellerOptions( expAppMarketSeller $seller, $userID )
    {
        $map = array( 'legal-name' => 'legal_name', 'address' => 'address', 'country' => 'country', 'email' => 'email', 'tax-id' => 'tax_id',
                      'payout-method' => 'payout_method', 'payout-account' => 'payout_account', 'level' => 'partner_level', 'state' => 'state',
                      'support-email' => 'support_email' );
        foreach ( $map as $option => $field )
            if ( $this->opt( $option ) !== null )
                $seller->setAttribute( $field, $field === 'country' ? strtoupper( $this->opt( $option ) ) : (string) $this->opt( $option ) );
        if ( $this->opt( 'country' ) !== null && !$this->opt( 'tax-rules' ) )
            $seller->refreshDefaultTaxRules();
        if ( $this->opt( 'until' ) )
            $seller->setAttribute( 'partner_until', (int) strtotime( $this->opt( 'until' ) . ' 23:59:59 UTC' ) );
        if ( $this->opt( 'verified' ) )
            $seller->setAttribute( 'payout_verified', expAppMarket::now() );
        if ( $this->opt( 'terms' ) )
        {
            $seller->setAttribute( 'terms_version', (string) $this->opt( 'terms' ) );
            $seller->setAttribute( 'terms_accepted', expAppMarket::now() );
        }
        if ( $this->opt( 'tax-rules' ) )
        {
            $rules = expAppMarketTax::parseRules( (string) $this->opt( 'tax-rules' ) );
            if ( !$rules )
                throw new expAppMarketException( 'The tax rules are not valid JSON rules.' );
            $seller->setJSON( 'tax_rules', json_decode( (string) $this->opt( 'tax-rules' ), true ) ); // as written (percent)
        }
        $seller->save();
        $missing = $seller->missing();
        $this->cli->output( 'PASS seller ' . (int) $seller->attribute( 'id' ) . ' (user ' . $userID . ', ' . $seller->attribute( 'state' ) . ')'
                            . ( $missing ? '; missing: ' . implode( ', ', $missing ) : '; can sell' ) );
        return 0;
    }

    protected function cmdApp()
    {
        $package = strtolower( (string) ( $this->args[0] ?? '' ) );
        if ( !preg_match( '{^[a-z0-9_.-]+/[a-z0-9_.-]+$}', $package ) )
            throw new expAppMarketException( 'Name the package: vendor/name.' );
        $app = expAppMarketApp::fetchByPackage( $package );
        if ( !$app )
        {
            $seller = $this->opt( 'seller-id' ) ? $this->sellerByID( $this->opt( 'seller-id' ) ) : expAppMarketSeller::fetchByUser( (int) $this->opt( 'seller', 0 ) );
            if ( !$seller || ( !$this->opt( 'seller-id' ) && !(int) $this->opt( 'seller', 0 ) ) )
                throw new expAppMarketException( 'A new app needs --seller=<user id> of a seller, or --seller-id=<seller id>.' );
            $app = new expAppMarketApp( array( 'store' => expAppMarket::store(), 'seller_id' => (int) $seller->attribute( 'id' ), 'package_name' => $package,
                                               'slug' => str_replace( '/', '-', $package ), 'title' => $package, 'warranty_days' => expAppMarket::warrantyMinimumDays(),
                                               'security_days' => expAppMarket::securityFixDays(), 'support_hours' => 48, 'major_version' => 1,
                                               'support_channel' => 'The store\'s ticket queue' ) );
        }
        $currency = strtoupper( (string) $this->opt( 'currency', $app->attribute( 'currency' ) ?: 'USD' ) );
        $app->setAttribute( 'currency', $currency );
        $map = array( 'title' => 'title', 'summary' => 'summary', 'summary-de' => 'summary_de', 'model' => 'pricing_model', 'interval' => 'billing_interval',
                      'support' => 'support_channel', 'upgrade' => 'upgrade_policy', 'state' => 'state', 'tiers' => 'tiers', 'compat' => 'compat' );
        foreach ( $map as $option => $field )
            if ( $this->opt( $option ) !== null )
                $app->setAttribute( $field, (string) $this->opt( $option ) );
        foreach ( array( 'warranty' => 'warranty_days', 'support-hours' => 'support_hours', 'security' => 'security_days', 'major' => 'major_version', 'trial' => 'trial_days' ) as $option => $field )
            if ( $this->opt( $option ) !== null )
                $app->setAttribute( $field, (int) $this->opt( $option ) );
        if ( $this->opt( 'price' ) !== null )
            $app->setAttribute( 'price', expAppMarketMoney::parse( $this->opt( 'price' ), $currency ) );
        if ( $this->opt( 'private' ) )
            $app->setAttribute( 'private_source', 1 );
        if ( $this->opt( 'description-file' ) )
        {
            $text = @file_get_contents( (string) $this->opt( 'description-file' ) );
            if ( $text === false )
                throw new expAppMarketException( 'Cannot read ' . $this->opt( 'description-file' ) . '.' );
            $app->setAttribute( 'description', $text );
        }
        if ( $this->opt( 'description-de-file' ) )
        {
            $text = @file_get_contents( (string) $this->opt( 'description-de-file' ) );
            if ( $text === false )
                throw new expAppMarketException( 'Cannot read ' . $this->opt( 'description-de-file' ) . '.' );
            $app->setAttribute( 'description_de', $text );
        }
        if ( $this->opt( 'screenshots-clear' ) )
            $app->clearScreenshots();
        if ( $this->opt( 'screenshot' ) )
        {
            if ( !(int) $app->attribute( 'id' ) )
                $app->save();
            $shot = $app->addScreenshot( (string) $this->opt( 'screenshot' ), (string) $this->opt( 'caption', '' ), (string) $this->opt( 'caption-de', '' ) );
            $this->cli->output( 'PASS screenshot ' . $shot['n'] . ' (' . $shot['width'] . 'x' . $shot['height'] . ') stored as ' . $shot['file'] );
        }
        if ( $this->opt( 'bundle' ) !== null )
            $app->setJSON( 'bundle', array_values( array_filter( array_map( 'trim', explode( ',', strtolower( (string) $this->opt( 'bundle' ) ) ) ), 'strlen' ) ) );
        if ( $this->opt( 'reviewed' ) )
        {
            $app->setAttribute( 'review_state', 'approved' );
            $app->setAttribute( 'reviewed_version', (string) $this->opt( 'reviewed' ) );
            $app->setAttribute( 'reviewed', expAppMarket::now() );
        }
        $problems = expAppMarketPricing::validate( $app->pricingRow() );
        if ( $app->attribute( 'state' ) === 'listed' )
        {
            if ( $problems )
                throw new expAppMarketException( 'The app cannot be listed: ' . implode( ' ', $problems ) );
            if ( $app->isPaid() && $app->attribute( 'review_state' ) !== 'approved' )
                throw new expAppMarketException( 'A paid app is listed after the 7x review (--reviewed=<version>).' );
            if ( !(int) $app->attribute( 'listed' ) )
                $app->setAttribute( 'listed', expAppMarket::now() );
        }
        $app->save();
        $this->cli->output( 'PASS app ' . (int) $app->attribute( 'id' ) . " $package (" . $app->attribute( 'state' ) . ', ' . $app->priceText() . ')'
                            . ( $problems ? '; to fix before listing: ' . implode( ' ', $problems ) : '' ) );
        return 0;
    }

    protected function cmdPreview()
    {
        $package = strtolower( (string) ( $this->args[0] ?? '' ) );
        $app = $package !== '' ? expAppMarketApp::fetchByPackage( $package ) : null;
        if ( !$app )
            throw new expAppMarketException( 'No app ' . $package . ' in this store.' );
        $seller = $app->seller();
        if ( !$seller )
            throw new expAppMarketException( 'The app has no seller.' );
        if ( $this->opt( 'seller-country' ) )
        {
            // as if the seller were in that country (nothing stored): the store's default rules of that country, unless own rules
            $seller = clone $seller;
            $seller->setAttribute( 'country', strtoupper( (string) $this->opt( 'seller-country' ) ) );
            $seller->refreshDefaultTaxRules();
        }
        $p = expAppMarketCheckout::preview( $app, $seller, array( 'country' => $this->opt( 'country', '' ), 'vat_id' => $this->opt( 'vat-id', '' ),
                                                                  'tier' => $this->opt( 'tier', '' ), 'coupon' => $this->opt( 'coupon', '' ),
                                                                  'provider' => $this->opt( 'provider', 'stripe' ), 'fee' => $this->opt( 'fee' ) ) );
        $c = $p['currency'];
        $m = function ( $amount ) use ( $c ) { return expAppMarketMoney::format( (int) $amount, $c ); };
        $this->cli->output( 'app ' . $app->attribute( 'package_name' ) . ' (' . $app->attribute( 'state' ) . '), seller ' . (int) $seller->attribute( 'id' )
                            . ', buyer ' . strtoupper( (string) $this->opt( 'country' ) ) . ( $this->opt( 'vat-id' ) ? ' with a VAT id' : ' without a VAT id' ) );
        if ( $this->opt( 'vat-id' ) )
            $this->cli->output( 'VAT id: ' . $p['vies'] . ( $p['business'] ? ', taxed as a business' : ', taxed as a consumer' ) . ( $p['vies_message'] !== '' ? ' (' . $p['vies_message'] . ')' : '' ) );
        $this->cli->output( 'price ' . $m( $p['price'] ) . ( $p['recurring'] ? ' a ' . $p['interval'] : '' ) . ( $p['discount'] ? ', discount ' . $m( $p['discount'] ) : '' ) );
        $this->cli->output( 'tax ' . $m( $p['tax'] ) . ' (' . ( $p['tax_label'] !== '' ? $p['tax_label'] . ', ' : '' ) . rtrim( rtrim( number_format( $p['tax_rate'] / 100, 2, '.', '' ), '0' ), '.' ) . ' %)' );
        $this->cli->output( 'gross ' . $m( $p['gross'] ) . ', payment fee ' . $m( $p['fee'] ) . ', divided base ' . $m( $p['base'] ) );
        $this->cli->output( 'commission ' . $m( $p['commission'] ) . ' (' . rtrim( rtrim( number_format( $p['commission_rate'] / 100, 2, '.', '' ), '0' ), '.' ) . ' %'
                            . ( $seller->hasOwnCommission() ? ', the seller\'s own' : ', the level\'s rate' ) . ')' );
        $this->cli->output( 'seller ' . $m( $p['seller_net'] ) . ' (base ' . $m( $p['base'] - $p['commission'] ) . ' + tax ' . $m( $p['seller_tax_share'] ) . ')' );
        $ok = $p['fee'] + $p['commission'] + $p['seller_net'] === $p['gross'] || $p['fee'] >= $p['gross'];
        $this->cli->output( $ok ? 'PASS the parts add up to the gross' : 'FAIL the parts do not add up' );
        return $ok ? 0 : 1;
    }

    protected function cmdRefundSent()
    {
        $refund = expAppMarketRefund::fetch( (int) ( $this->args[0] ?? 0 ) );
        if ( !$refund )
            throw new expAppMarketException( 'No such refund.' );
        $refund->recordSent( (string) ( $this->args[1] ?? '' ) );
        $this->cli->output( 'PASS refund ' . (int) $refund->attribute( 'id' ) . ' is refunded (' . $refund->attribute( 'provider_ref' ) . ')' );
        return 0;
    }

    protected function cmdSecurity()
    {
        $action = (string) ( $this->args[0] ?? '' );
        $id = (int) ( $this->args[1] ?? 0 );
        if ( $action === 'open' )
        {
            $app = expAppMarketApp::fetch( $id );
            if ( !$app )
                throw new expAppMarketException( 'No such app.' );
            $report = expAppMarketEvent::add( 'security_open', array( 'app_id' => $id, 'seller_id' => (int) $app->attribute( 'seller_id' ), 'data' => (string) $this->opt( 'note', '' ) ) );
            $seller = $app->seller();
            if ( $seller )
                expAppMarketMail::send( (string) $seller->attribute( 'email' ), expAppMarket::storeName() . ': security report for ' . $app->attribute( 'title' ),
                    'A security report was filed for ' . $app->attribute( 'title' ) . '. Deliver a fixed release within ' . (int) $app->attribute( 'security_days' )
                    . " days, or the app is delisted and the buyers' guarantees apply.\n\n" . $this->opt( 'note', '' ) );
            $this->cli->output( 'PASS security report ' . (int) $report->attribute( 'id' ) . ' opened; deadline ' . gmdate( 'Y-m-d', expAppMarket::now() + (int) $app->attribute( 'security_days' ) * 86400 ) );
            return 0;
        }
        if ( $action === 'fixed' )
        {
            $report = expAppMarketEvent::fetchOne( array( 'id' => $id, 'type' => 'security_open' ) );
            if ( !$report )
                throw new expAppMarketException( 'No such security report.' );
            expAppMarketEvent::add( 'security_fixed', array( 'ref_id' => $id, 'app_id' => (int) $report->attribute( 'app_id' ), 'data' => (string) $this->opt( 'version', '' ) ) );
            $this->cli->output( "PASS security report $id is fixed" );
            return 0;
        }
        throw new expAppMarketException( 'security open <app id> | security fixed <report id>' );
    }

    protected function cmdStatus()
    {
        $count = function ( $table, $where = '' ) {
            $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM $table" . ( $where !== '' ? " WHERE $where" : '' ) );
            return (int) ( $rows[0]['n'] ?? 0 );
        };
        $this->cli->output( 'store: ' . expAppMarket::store() . ' (' . expAppMarket::storeName() . '), partner program: ' . expAppMarket::partnerProgram() );
        $this->cli->output( 'paid sales: ' . ( expAppMarket::paidSalesEnabled() ? ( expAppMarket::testMode() ? 'on (test mode: test and sandbox payments only)' : 'on' ) : 'off: ' . expAppMarket::paidSalesOffReason() ) );
        $this->cli->output( 'providers: ' . implode( ', ', array_map( function ( $p ) { return $p->name() . ( $p->isLive() ? ' (live' : ' (test' ) . ( $p->isConfigured() ? ')' : ', NOT CONFIGURED: no keys)' ); }, expAppMarketPaymentProvider::enabledList() ) ) );
        foreach ( array( 'expmkt_seller' => 'sellers', 'expmkt_app' => 'apps', 'expmkt_purchase' => 'payments', 'expmkt_license' => 'licenses',
                         'expmkt_refund' => 'refund requests', 'expmkt_payout' => 'payouts', 'expmkt_review' => 'reviews', 'expmkt_invoice' => 'invoices',
                         'expmkt_mail' => 'mails' ) as $table => $label )
            $this->cli->output( sprintf( '%-16s %d', $label, $count( $table ) ) );
        // the sellers by id (the staff commands name them so), without personal data
        foreach ( expAppMarketSeller::fetchWhere( array( 'store' => expAppMarket::store() ), array( 'id' => 'asc' ), 0, 1000 ) as $s )
        {
            $missing = $s->missing();
            $this->cli->output( sprintf( 'seller %d: user %d, %s, commission %s %% (%s), partner %s%s', (int) $s->attribute( 'id' ), (int) $s->attribute( 'user_id' ),
                                         $s->attribute( 'state' ), $s->commissionPercent(), $s->hasOwnCommission() ? 'own' : 'level',
                                         $s->partnerWaived() ? 'waived' : ( $s->partnerActive() ? 'active' : 'required' ),
                                         $missing ? '; missing: ' . implode( ', ', $missing ) : '; can sell' ) );
        }
        foreach ( expAppMarketApp::fetchWhere( array( 'store' => expAppMarket::store() ), array( 'id' => 'asc' ), 0, 1000 ) as $a )
            $this->cli->output( sprintf( 'app %d: %s, seller %d, %s, review %s, %s', (int) $a->attribute( 'id' ), $a->attribute( 'package_name' ),
                                         (int) $a->attribute( 'seller_id' ), $a->attribute( 'state' ), $a->attribute( 'review_state' ), $a->priceText() ) );
        return 0;
    }
}
