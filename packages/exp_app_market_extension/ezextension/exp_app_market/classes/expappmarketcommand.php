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
        'seller' => array( 'Sets up a seller: seller <user id> [--legal-name=] [--address=] [--country=] [--email=] [--tax-id=] [--payout-method=paypal|stripe] [--payout-account=] [--verified] [--terms=<version>] [--level=<partner level>] [--until=<YYYY-MM-DD>] [--state=] [--tax-rules=<json>]',
                           '[legal-name:][address:][country:][email:][tax-id:][payout-method:][payout-account:][verified][terms:][level:][until:][state:][tax-rules:]',
                           array( 'level' => 'the active partner level (from the partner subscription)', 'until' => 'the end of the partner subscription',
                                  'verified' => 'the payout account is verified', 'terms' => 'the version of the seller agreement accepted' ) ),
        'app' => array( 'Lists an app: app <vendor/name> --seller=<user id> [--title=] [--summary=] [--model=one_time|subscription|free_support|tiers] [--price=99.00] [--currency=USD] [--interval=month|year] [--tiers=<json>] [--warranty=90] [--support=] [--support-hours=48] [--security=14] [--upgrade=free|discount|full] [--major=1] [--compat=<json>] [--bundle=<vendor/name,...>] [--private] [--state=draft|review|listed|hidden] [--reviewed=<version>]',
                        '[seller:][title:][summary:][model:][price:][currency:][interval:][tiers:][warranty:][support:][support-hours:][security:][upgrade:][major:][compat:][bundle:][private][state:][reviewed:][trial:]',
                        array( 'reviewed' => 'record the 7x review of a version (approved)' ) ),
        'refund-sent' => array( 'Records the transaction of a crypto refund the operator sent: refund-sent <refund id> <transaction id>', '', array() ),
        'security' => array( 'Security reports: security open <app id> --note=<text> | security fixed <report id> --version=<version>', '[note:][version:]', array() ),
        'status' => array( 'Sellers, apps, purchases, licenses, refunds, payouts and whether paid sales are on', '', array() ),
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

    protected function cmdSeller()
    {
        $userID = (int) ( $this->args[0] ?? 0 );
        if ( !$userID || !eZUser::fetch( $userID ) )
            throw new expAppMarketException( 'Name an existing user id.' );
        $seller = expAppMarketSeller::fetchByUser( $userID ) ?: expAppMarketSeller::create( $userID );
        $map = array( 'legal-name' => 'legal_name', 'address' => 'address', 'country' => 'country', 'email' => 'email', 'tax-id' => 'tax_id',
                      'payout-method' => 'payout_method', 'payout-account' => 'payout_account', 'level' => 'partner_level', 'state' => 'state' );
        foreach ( $map as $option => $field )
            if ( $this->opt( $option ) !== null )
                $seller->setAttribute( $field, $field === 'country' ? strtoupper( $this->opt( $option ) ) : (string) $this->opt( $option ) );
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
            $seller = expAppMarketSeller::fetchByUser( (int) $this->opt( 'seller', 0 ) );
            if ( !$seller )
                throw new expAppMarketException( 'A new app needs --seller=<user id> of a seller.' );
            $app = new expAppMarketApp( array( 'store' => expAppMarket::store(), 'seller_id' => (int) $seller->attribute( 'id' ), 'package_name' => $package,
                                               'slug' => str_replace( '/', '-', $package ), 'title' => $package, 'warranty_days' => expAppMarket::warrantyMinimumDays(),
                                               'security_days' => expAppMarket::securityFixDays(), 'support_hours' => 48, 'major_version' => 1,
                                               'support_channel' => 'The store\'s ticket queue' ) );
        }
        $currency = strtoupper( (string) $this->opt( 'currency', $app->attribute( 'currency' ) ?: 'USD' ) );
        $app->setAttribute( 'currency', $currency );
        $map = array( 'title' => 'title', 'summary' => 'summary', 'model' => 'pricing_model', 'interval' => 'billing_interval', 'support' => 'support_channel',
                      'upgrade' => 'upgrade_policy', 'state' => 'state', 'tiers' => 'tiers', 'compat' => 'compat' );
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
        $this->cli->output( 'providers: ' . implode( ', ', array_map( function ( $p ) { return $p->name() . ( $p->isLive() ? ' (live)' : ' (test)' ); }, expAppMarketPaymentProvider::enabledList() ) ) );
        foreach ( array( 'expmkt_seller' => 'sellers', 'expmkt_app' => 'apps', 'expmkt_purchase' => 'payments', 'expmkt_license' => 'licenses',
                         'expmkt_refund' => 'refund requests', 'expmkt_payout' => 'payouts', 'expmkt_review' => 'reviews', 'expmkt_invoice' => 'invoices',
                         'expmkt_mail' => 'mails' ) as $table => $label )
            $this->cli->output( sprintf( '%-16s %d', $label, $count( $table ) ) );
        return 0;
    }
}
