<?php
/**
 * File containing the expAppMarketSchema class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The tables of the App Market, defined once here in the kernel's generic schema format (the way expqueue and
 * exp_package_registry do it). share/db_schema.dba, sql/<engine>/schema.sql and sql/mongodb/schema.json are generated
 * from it (bin/php/install-schema.php --write-files), and ensure() creates what is missing in the current database with
 * the kernel's schema handler of that database (MySQL/MariaDB, PostgreSQL, SQLite, Oracle, MongoDB). An installation
 * of an earlier state gets its missing columns and indexes from ensure() too, so --install is also the upgrade.
 *
 * Orders themselves are the kernel shop's (ezorder, ezproductcollection): a purchase points at its order. Every name
 * stays within Oracle's 30 characters and no column is a reserved word of the five engines (hence billing_interval,
 * partner_level, invoice_no, day_key). Money is stored as integers in the currency's minor unit (cents).
 *
 *   expmkt_seller    a seller of one store: legal data, payout account, partner level, strikes, score, tax rules, and
 *                    what store staff set for one seller: an own commission (commission_override in basis points, used
 *                    when commission_set is a time) and a waived partner requirement (partner_waived, a time); the
 *                    owner's invite (invite_hash, invite_expires), the store's backing while the profile is incomplete
 *                    (provisional, a time), the support address and the Stripe Connect state (stripe_state, stripe_checked)
 *   expmkt_app       an app for sale: pricing, warranty, support, guarantees, upgrade policy, review state, the
 *                    German summary and description, the screenshots (a JSON list of files in the store's storage)
 *   expmkt_purchase  one payment (a purchase or a renewal): the order, the provider, the split, the invoice
 *   expmkt_license   what a buyer owns: the registry key, lifetime or subscription, its period, revocation
 *   expmkt_refund    a refund request: seller first, the store after the seller's days, the decision
 *   expmkt_payout    a seller's payout per month and currency: commission, fees, holdback, state
 *   expmkt_review    reviews: verified buyers and signed-in users, kept apart; moderation and the seller's reply
 *   expmkt_invoice   invoices in the seller's name (sales) and the store's commission invoices
 *   expmkt_strike    strikes against a seller (missed security deadlines, upheld disputes ...)
 *   expmkt_stat      views, checkouts, purchases and downloads per app and day (seller analytics)
 *   expmkt_mail      the outbox of store mail (receipts, keys, reminders), sent through expqueue or directly
 *   expmkt_vatcheck  the answers of VIES for EU VAT ids given at checkout (the id, valid/invalid/unchecked, when)
 *   expmkt_event     the market's audit and abuse record (downloads with a hashed address, decisions, strikes)
 */
class expAppMarketSchema
{
    const PREFIX = 'expmkt';

    /** @return array generic schema (without _info) */
    public static function definition()
    {
        $int = array( 'length' => 11, 'type' => 'int', 'not_null' => '1', 'default' => 0 );
        $varchar = function ( $length, $default = '' )
        {
            return array( 'length' => $length, 'type' => 'varchar', 'not_null' => '1', 'default' => $default );
        };
        $text = array( 'type' => 'longtext', 'default' => false );
        $auto = array( 'type' => 'auto_increment', 'default' => false );
        $index = function ()
        {
            return array( 'type' => 'non-unique', 'fields' => func_get_args() );
        };
        $primary = array( 'type' => 'primary', 'fields' => array( 'id' ) );
        $tables = array(
            'expmkt_seller' => array(
                'fields' => array(
                    'address' => $varchar( 1000 ), 'commission_override' => $int, 'commission_set' => $int,
                    'country' => $varchar( 2 ), 'created' => $int, 'email' => $varchar( 255 ),
                    'holdback_percent' => $int, 'id' => $auto, 'invite_expires' => $int, 'invite_hash' => $varchar( 64 ),
                    'invoice_prefix' => $varchar( 16 ), 'invoice_seq' => $int,
                    'legal_name' => $varchar( 255 ), 'modified' => $int, 'partner_checked' => $int, 'partner_level' => $varchar( 32 ),
                    'partner_until' => $int, 'partner_waived' => $int, 'payout_account' => $varchar( 255 ), 'payout_method' => $varchar( 16 ),
                    'payout_verified' => $int, 'provisional' => $int, 'score' => $int, 'score_data' => $text, 'state' => $varchar( 16, 'pending' ),
                    'store' => $varchar( 32 ), 'strikes' => $int, 'stripe_checked' => $int, 'stripe_state' => $varchar( 16 ),
                    'support_email' => $varchar( 255 ), 'tax_id' => $varchar( 64 ), 'tax_rules' => $text,
                    'terms_accepted' => $int, 'terms_version' => $varchar( 32 ), 'user_id' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_seller_user' => array( 'type' => 'unique', 'fields' => array( 'store', 'user_id' ) ),
                                    'expmkt_seller_state' => $index( 'store', 'state' ) ),
            ),
            'expmkt_app' => array(
                'fields' => array(
                    'billing_interval' => $varchar( 8 ), 'bundle' => $text, 'compat' => $text, 'coupons' => $text, 'created' => $int,
                    'currency' => $varchar( 3, 'USD' ), 'description' => $text, 'description_de' => $text, 'featured' => $int, 'guarantee' => $text,
                    'hidden_reason' => $varchar( 255 ), 'id' => $auto, 'listed' => $int, 'major_version' => $int,
                    'modified' => $int, 'package_name' => $varchar( 191 ), 'price' => $int, 'pricing_model' => $varchar( 16, 'one_time' ),
                    'private_source' => $int, 'review_state' => $varchar( 16, 'none' ), 'reviewed' => $int,
                    'reviewed_version' => $varchar( 64 ), 'sale_price' => $int, 'sale_until' => $int, 'screenshots' => $text, 'security_days' => $int,
                    'seller_id' => $int, 'slug' => $varchar( 191 ), 'source_url' => $varchar( 500 ), 'state' => $varchar( 16, 'draft' ),
                    'store' => $varchar( 32 ), 'summary' => $varchar( 500 ), 'summary_de' => $varchar( 500 ), 'support_channel' => $varchar( 255 ),
                    'support_hours' => $int, 'tiers' => $text, 'title' => $varchar( 255 ), 'trial_days' => $int,
                    'upgrade_percent' => $int, 'upgrade_policy' => $varchar( 16, 'free' ), 'warranty_days' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_app_pkg' => array( 'type' => 'unique', 'fields' => array( 'store', 'package_name' ) ),
                                    'expmkt_app_slug' => $index( 'store', 'slug' ),
                                    'expmkt_app_seller' => $index( 'seller_id' ),
                                    'expmkt_app_state' => $index( 'store', 'state' ) ),
            ),
            'expmkt_purchase' => array(
                'fields' => array(
                    'app_id' => $int, 'buyer_country' => $varchar( 2 ), 'buyer_id' => $int, 'claim_box' => $varchar( 500 ), 'claim_hash' => $varchar( 64 ),
                    'coin' => $varchar( 16 ), 'coin_address' => $varchar( 64 ), 'coin_amount' => $varchar( 64 ),
                    'commission' => $int, 'commission_rate' => $int, 'created' => $int, 'currency' => $varchar( 3 ),
                    'discount' => $int, 'fee' => $int, 'gross' => $int, 'id' => $auto, 'invoice_id' => $int,
                    'kind' => $varchar( 16, 'purchase' ), 'license_id' => $int, 'modified' => $int, 'order_id' => $int,
                    'paid' => $int, 'payment_ref' => $varchar( 191 ), 'period_end' => $int, 'period_start' => $int, 'price' => $int, 'provider' => $varchar( 16 ),
                    'provider_ref' => $varchar( 191 ), 'provider_sub' => $varchar( 191 ), 'refunded' => $int,
                    'refunded_amount' => $int, 'return_url' => $varchar( 500 ), 'seller_id' => $int, 'seller_net' => $int,
                    'state' => $varchar( 16, 'pending' ), 'store' => $varchar( 32 ), 'tax' => $int, 'tax_label' => $varchar( 64 ),
                    'tax_rate' => $int, 'tier' => $varchar( 64 ),
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_purchase_ref' => $index( 'provider', 'provider_ref' ),
                                    'expmkt_purchase_buyer' => $index( 'buyer_id' ),
                                    'expmkt_purchase_seller' => $index( 'seller_id', 'paid' ),
                                    'expmkt_purchase_app' => $index( 'app_id' ) ),
            ),
            'expmkt_license' => array(
                'fields' => array(
                    'app_id' => $int, 'auto_renew' => $int, 'billing_interval' => $varchar( 8 ), 'buyer_id' => $int,
                    'cancel_at_end' => $int, 'created' => $int, 'escrow' => $int, 'id' => $auto, 'key_prefix' => $varchar( 16 ),
                    'key_ref' => $varchar( 64 ), 'kind' => $varchar( 16, 'lifetime' ), 'max_major' => $int, 'modified' => $int,
                    'period_end' => $int, 'provider' => $varchar( 16 ), 'provider_sub' => $varchar( 191 ), 'purchase_id' => $int,
                    'registry' => $varchar( 255 ), 'reminded' => $int, 'revoke_reason' => $varchar( 255 ), 'revoked' => $int,
                    'state' => $varchar( 16, 'active' ), 'store' => $varchar( 32 ),
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_license_buyer' => $index( 'buyer_id' ),
                                    'expmkt_license_app' => $index( 'app_id' ),
                                    'expmkt_license_period' => $index( 'state', 'period_end' ) ),
            ),
            'expmkt_refund' => array(
                'fields' => array(
                    'amount' => $int, 'buyer_id' => $int, 'coin_amount' => $varchar( 64 ), 'created' => $int, 'decided' => $int,
                    'decided_by' => $int, 'decision_note' => $varchar( 1000 ), 'id' => $auto, 'modified' => $int,
                    'provider_ref' => $varchar( 191 ), 'purchase_id' => $int, 'reason' => $varchar( 1000 ),
                    'reason_type' => $varchar( 32 ), 'refund_address' => $varchar( 64 ), 'seller_due' => $int, 'seller_id' => $int,
                    'state' => $varchar( 16, 'requested' ), 'ticket_id' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_refund_due' => $index( 'state', 'seller_due' ),
                                    'expmkt_refund_purchase' => $index( 'purchase_id' ) ),
            ),
            'expmkt_payout' => array(
                'fields' => array(
                    'commission' => $int, 'commission_inv' => $int, 'created' => $int, 'currency' => $varchar( 3 ), 'fees' => $int,
                    'gross' => $int, 'held_until' => $int, 'holdback' => $int, 'id' => $auto, 'method' => $varchar( 16 ),
                    'modified' => $int, 'net' => $int, 'paid' => $int, 'payable' => $int, 'period_key' => $varchar( 16 ),
                    'provider_ref' => $varchar( 191 ), 'refunds' => $int, 'released' => $int, 'seller_id' => $int,
                    'state' => $varchar( 16, 'open' ), 'store' => $varchar( 32 ), 'tax' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_payout_period' => array( 'type' => 'unique', 'fields' => array( 'seller_id', 'period_key', 'currency' ) ),
                                    'expmkt_payout_state' => $index( 'state', 'held_until' ) ),
            ),
            'expmkt_review' => array(
                'fields' => array(
                    'app_id' => $int, 'body' => $text, 'created' => $int, 'id' => $auto, 'kind' => $varchar( 16, 'community' ),
                    'moderated_by' => $int, 'modified' => $int, 'rating' => $int, 'replied' => $int, 'reply' => $text,
                    'state' => $varchar( 16, 'pending' ), 'title' => $varchar( 255 ), 'user_id' => $int, 'version' => $varchar( 64 ),
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_review_user' => array( 'type' => 'unique', 'fields' => array( 'app_id', 'user_id', 'kind' ) ),
                                    'expmkt_review_app' => $index( 'app_id', 'kind', 'state' ) ),
            ),
            'expmkt_invoice' => array(
                'fields' => array(
                    'buyer_id' => $int, 'created' => $int, 'currency' => $varchar( 3 ), 'id' => $auto, 'invoice_no' => $varchar( 64 ),
                    'issued' => $int, 'issuer' => $text, 'kind' => $varchar( 16, 'sale' ), 'line_items' => $text, 'net' => $int,
                    'payout_id' => $int, 'purchase_id' => $int, 'recipient' => $text, 'seller_id' => $int,
                    'store' => $varchar( 32 ), 'tax' => $int, 'total' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_invoice_no' => array( 'type' => 'unique', 'fields' => array( 'store', 'invoice_no' ) ),
                                    'expmkt_invoice_buyer' => $index( 'buyer_id' ),
                                    'expmkt_invoice_seller' => $index( 'seller_id' ) ),
            ),
            'expmkt_strike' => array(
                'fields' => array(
                    'app_id' => $int, 'created' => $int, 'created_by' => $int, 'expires' => $int, 'id' => $auto,
                    'note' => $varchar( 1000 ), 'reason_type' => $varchar( 32 ), 'seller_id' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary, 'expmkt_strike_seller' => $index( 'seller_id' ) ),
            ),
            'expmkt_stat' => array(
                'fields' => array(
                    'app_id' => $int, 'checkouts' => $int, 'day_key' => $int, 'downloads' => $int, 'purchases' => $int, 'views' => $int,
                ),
                'indexes' => array( 'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'app_id', 'day_key' ) ) ),
            ),
            'expmkt_mail' => array(
                'fields' => array(
                    'attempts' => $int, 'body' => $text, 'created' => $int, 'id' => $auto, 'is_sensitive' => $int,
                    'job_id' => $int, 'last_error' => $varchar( 500 ), 'recipient' => $varchar( 255 ), 'sent' => $int,
                    'state' => $varchar( 16, 'queued' ), 'subject' => $varchar( 255 ),
                ),
                'indexes' => array( 'PRIMARY' => $primary, 'expmkt_mail_state' => $index( 'state', 'created' ) ),
            ),
            'expmkt_vatcheck' => array(
                'fields' => array(
                    'checked' => $int, 'created' => $int, 'id' => $auto, 'modified' => $int, 'state' => $varchar( 16 ), 'vat_id' => $varchar( 32 ),
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_vatcheck_id' => array( 'type' => 'unique', 'fields' => array( 'vat_id' ) ) ),
            ),
            'expmkt_event' => array(
                'fields' => array(
                    'app_id' => $int, 'created' => $int, 'data' => $varchar( 1000 ), 'id' => $auto, 'ip_hash' => $varchar( 64 ),
                    'ref_id' => $int, 'seller_id' => $int, 'type' => $varchar( 32 ), 'user_id' => $int,
                ),
                'indexes' => array( 'PRIMARY' => $primary,
                                    'expmkt_event_type' => $index( 'type', 'created' ),
                                    'expmkt_event_ref' => $index( 'ref_id', 'type' ) ),
            ),
        );
        foreach ( $tables as $name => &$def )
            $def = array( 'name' => $name ) + $def;
        return $tables;
    }

    /** @return array the collections and indexes on MongoDB (sql/mongodb/schema.json), from the same definition */
    public static function mongoDescription()
    {
        $collections = array();
        foreach ( self::definition() as $table => $def )
        {
            $indexes = array();
            foreach ( $def['indexes'] as $name => $index )
            {
                $keys = array();
                foreach ( $index['fields'] as $field )
                    $keys[$field] = 1;
                $options = array( 'name' => $table . '_' . strtolower( $name ) );
                if ( $index['type'] === 'primary' || $index['type'] === 'unique' )
                    $options['unique'] = true;
                $indexes[] = array( 'keys' => $keys, 'options' => $options );
            }
            $collections[] = array( 'name' => $table, 'indexes' => $indexes );
        }
        return array(
            'database' => 'exp_app_market',
            'comment' => 'exp_app_market on MongoDB: the collections and indexes the kernel\'s MongoDB schema handler (expMongoSchema) creates from share/db_schema.dba; ./console ext:exp_app_market:install-schema does it in a running installation.',
            'collections' => $collections,
        );
    }

    public static function tables()
    {
        return array_keys( self::definition() );
    }

    /** @return string the share/db_schema.dba file content */
    public static function dbaText()
    {
        $schema = self::definition();
        ksort( $schema );
        $schema['_info'] = array( 'format' => 'generic' );
        return "<?php\n"
             . "// The database schema of exp_app_market: generated from expAppMarketSchema::definition() by\n"
             . "// extension/exp_app_market/bin/php/install-schema.php --write-files. Do not edit by hand.\n"
             . '$schema = ' . var_export( $schema, true ) . ";\n\n?>\n";
    }

    /**
     * The schema handler for an engine (mysql, postgresql, sqlite, oracle, mongodb).
     * @return eZDBSchemaInterface|null
     */
    public static function handler( $engine, array $schema, $db = null )
    {
        $classes = array( 'mysql' => 'eZMysqlSchema', 'postgresql' => 'eZPgsqlSchema', 'sqlite' => 'eZSQLiteSchema',
                          'oracle' => 'eZOracleSchema', 'mongodb' => 'expMongoSchema' );
        if ( !isset( $classes[$engine] ) )
            return null;
        $class = $classes[$engine];
        if ( !class_exists( $class ) && $engine === 'oracle' )
        {
            $file = eZExtension::baseDirectory() . '/ezoracle/ezdb/dbms-schema/ezoracleschema.php';
            if ( is_file( $file ) )
                require_once $file;
        }
        if ( !class_exists( $class ) )
            return null;
        return new $class( array( 'schema' => $schema, 'instance' => $db, 'type' => $engine ) );
    }

    /** @return string[] SQL statements of the engine for the given tables (all when empty) */
    public static function sqlStatements( $engine, array $tables = array() )
    {
        $schema = self::definition();
        $handler = self::handler( $engine, $schema );
        if ( !$handler )
            return array();
        $local = $schema;
        $local['_info'] = array( 'format' => 'generic' );
        $handler->transformSchema( $local, true );
        unset( $local['_info'] );
        $out = array();
        foreach ( $local as $table => $def )
        {
            if ( $tables && !in_array( $table, $tables, true ) )
                continue;
            foreach ( $handler->generateTableSQLList( $table, $def, array( 'format' => 'local', 'table_type' => $engine === 'mysql' ? 'innodb' : '' ), false ) as $statement )
            {
                $statement = trim( $statement );
                // PL/SQL blocks (Oracle sequences and triggers) end in "END;", which belongs to them
                if ( !preg_match( '/^(BEGIN\b|CREATE OR REPLACE TRIGGER\b)/i', $statement ) )
                    $statement = rtrim( $statement, ';' );
                if ( $statement !== '' )
                    $out[] = $statement;
            }
        }
        return $out;
    }

    /** @return string engine name of a database connection */
    public static function engineOf( eZDBInterface $db )
    {
        $name = strtolower( (string) $db->databaseName() );
        if ( $name === 'postgresql' || $name === 'pgsql' )
            return 'postgresql';
        if ( strpos( $name, 'sqlite' ) === 0 )
            return 'sqlite';
        if ( strpos( $name, 'mongo' ) === 0 )
            return 'mongodb';
        return $name;
    }

    /** @return string[] the market tables missing in the database */
    public static function missingTables( $db = null )
    {
        $db = $db ?: eZDB::instance();
        return array_values( array_diff( self::tables(), self::existingTables( $db ) ) );
    }

    /** @return bool whether every table exists */
    public static function installed( $db = null )
    {
        static $cache = array();
        $db = $db ?: eZDB::instance();
        $key = spl_object_hash( $db );
        if ( !empty( $cache[$key] ) )
            return true;
        return $cache[$key] = !self::missingTables( $db );
    }

    /**
     * The registry tables that exist. eZTableList() of the drivers lists only tables named ez*, so each engine is
     * asked directly.
     * @return string[]
     */
    public static function existingTables( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $engine = self::engineOf( $db );
        if ( $engine === 'mongodb' && method_exists( $db, 'listCollectionNames' ) )
            $names = $db->listCollectionNames();
        else
        {
            switch ( $engine )
            {
                case 'sqlite':
                    $sql = "SELECT name FROM sqlite_master WHERE type='table' AND name LIKE 'expmkt%'";
                    break;
                case 'mysql':
                    $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'expmkt%'";
                    break;
                case 'postgresql':
                    $sql = "SELECT relname AS name FROM pg_class WHERE relkind = 'r' AND relname LIKE 'expmkt%'";
                    break;
                case 'oracle':
                    $sql = "SELECT LOWER(table_name) AS name FROM user_tables WHERE table_name LIKE 'EXPMKT%'";
                    break;
                default:
                    return array_values( array_intersect( self::tables(), array_map( 'strtolower', array_keys( (array) $db->eZTableList() ) ) ) );
            }
            $names = array();
            foreach ( (array) $db->arrayQuery( $sql ) as $row )
            {
                $row = array_change_key_case( $row, CASE_LOWER );
                $names[] = isset( $row['name'] ) ? $row['name'] : reset( $row );
            }
        }
        return array_values( array_intersect( self::tables(), array_map( 'strtolower', (array) $names ) ) );
    }

    /**
     * The columns of a market table in the database.
     * @return string[]|null lower-case names, null when the engine cannot tell (MongoDB: no fixed columns)
     */
    public static function existingColumns( $table, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $table = preg_replace( '/[^a-z_]/', '', (string) $table );
        switch ( self::engineOf( $db ) )
        {
            case 'sqlite':
                $rows = $db->arrayQuery( "PRAGMA table_info($table)" );
                break;
            case 'mysql':
                $rows = $db->arrayQuery( "SELECT column_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '$table'" );
                break;
            case 'postgresql':
                $rows = $db->arrayQuery( "SELECT column_name AS name FROM information_schema.columns WHERE table_name = '$table'" );
                break;
            case 'oracle':
                $rows = $db->arrayQuery( "SELECT LOWER(column_name) AS name FROM user_tab_columns WHERE table_name = '" . strtoupper( $table ) . "'" );
                break;
            default:
                return null;
        }
        $out = array();
        foreach ( (array) $rows as $row )
        {
            $row = array_change_key_case( $row, CASE_LOWER );
            if ( isset( $row['name'] ) )
                $out[] = strtolower( (string) $row['name'] );
        }
        return $out;
    }

    /** @return string[]|null the index names of a market table in the database (lower case), null when unknown */
    public static function existingIndexes( $table, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $table = preg_replace( '/[^a-z_]/', '', (string) $table );
        switch ( self::engineOf( $db ) )
        {
            case 'sqlite':
                $sql = "SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = '$table'";
                break;
            case 'mysql':
                $sql = "SELECT DISTINCT index_name AS name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = '$table'";
                break;
            case 'postgresql':
                $sql = "SELECT indexname AS name FROM pg_indexes WHERE tablename = '$table'";
                break;
            case 'oracle':
                $sql = "SELECT LOWER(index_name) AS name FROM user_indexes WHERE table_name = '" . strtoupper( $table ) . "'";
                break;
            default:
                return null;
        }
        $out = array();
        foreach ( (array) $db->arrayQuery( $sql ) as $row )
        {
            $row = array_change_key_case( $row, CASE_LOWER );
            $out[] = strtolower( (string) $row['name'] );
        }
        return $out;
    }

    /** @return string[] "table.column" and "table index name" the existing tables lack */
    public static function missingColumns( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $out = array();
        $existing = self::existingTables( $db );
        foreach ( self::definition() as $table => $def )
        {
            if ( !in_array( $table, $existing, true ) )
                continue;
            $columns = self::existingColumns( $table, $db );
            if ( $columns !== null )
                foreach ( array_keys( $def['fields'] ) as $field )
                    if ( !in_array( $field, $columns, true ) )
                        $out[] = "$table.$field";
            $indexes = self::existingIndexes( $table, $db );
            if ( $indexes !== null )
                foreach ( $def['indexes'] as $name => $index )
                    if ( $name !== 'PRIMARY' && !in_array( strtolower( $name ), $indexes, true ) )
                        $out[] = "$table index $name";
        }
        return $out;
    }

    /** @return string[] ALTER TABLE ADD / CREATE INDEX statements for what missingColumns() reports */
    public static function upgradeStatements( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $schema = self::definition();
        $handler = self::handler( self::engineOf( $db ), $schema );
        if ( !$handler )
            return array();
        $local = $schema;
        $local['_info'] = array( 'format' => 'generic' );
        $handler->transformSchema( $local, true );
        $statements = array();
        foreach ( self::missingColumns( $db ) as $missing )
        {
            if ( preg_match( '/^(\w+)\.(\w+)$/', $missing, $m ) )
                $sql = $handler->generateAddFieldSql( $m[1], $m[2], $local[$m[1]]['fields'][$m[2]], array( 'format' => 'local' ) );
            elseif ( preg_match( '/^(\w+) index (\w+)$/', $missing, $m ) )
                $sql = $handler->generateAddIndexSql( $m[1], $m[2], $local[$m[1]]['indexes'][$m[2]], array( 'format' => 'local' ) );
            else
                continue;
            foreach ( preg_split( '/;\s*\n/', (string) $sql ) as $statement )
                if ( trim( $statement ) !== '' )
                    $statements[] = rtrim( trim( $statement ), ';' );
        }
        return $statements;
    }

    /**
     * Creates the missing tables, columns and indexes (idempotent).
     * @return array( string[] created, string[] errors )
     */
    public static function ensure( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $engine = self::engineOf( $db );
        $created = array();
        $errors = array();
        if ( $engine !== 'mongodb' )
            foreach ( self::upgradeStatements( $db ) as $statement )
            {
                if ( $db->query( $statement ) === false )
                    $errors[] = $engine . ': ' . substr( $statement, 0, 120 );
                else
                    $created[] = 'upgrade: ' . substr( $statement, 0, 120 );
            }
        $missing = self::missingTables( $db );
        if ( !$missing )
            return array( $created, $errors );
        if ( $engine === 'mongodb' )
        {
            $schema = array_intersect_key( self::definition(), array_flip( $missing ) );
            $handler = self::handler( 'mongodb', $schema, $db );
            if ( $handler && method_exists( $handler, 'insertSchema' ) && $handler->insertSchema( array( 'schema' => true, 'data' => false ) ) )
                $created = array_merge( $created, $missing );
            else
                $errors[] = 'mongodb: the schema handler could not create ' . implode( ', ', $missing );
            return array( $created, $errors );
        }
        $statements = self::sqlStatements( $engine, $missing );
        if ( !$statements )
            return array( array(), array( "no schema handler for the engine $engine" ) );
        foreach ( $statements as $statement )
        {
            if ( $db->query( $statement ) === false )
                $errors[] = $engine . ': ' . substr( $statement, 0, 80 );
        }
        $remaining = self::missingTables( $db );
        return array( array_merge( $created, array_values( array_diff( $missing, $remaining ) ) ), $errors );
    }
}
