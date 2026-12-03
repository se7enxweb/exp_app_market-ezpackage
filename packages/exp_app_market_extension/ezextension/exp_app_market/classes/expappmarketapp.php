<?php
/**
 * File containing the expAppMarketApp class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * An app for sale in one store (table expmkt_app): the package it sells (a registry package name), its pricing
 * (expAppMarketPricing), the seller's warranty, support and guarantees (at least the store's minimums), the upgrade
 * policy for major versions, the compatibility statement, and its state:
 *
 *   draft      the seller is preparing it
 *   review     waiting for the human review of the 7x team (paid apps: first release and each major version)
 *   listed     on sale
 *   hidden     not on sale (partner subscription ended, the seller paused it); buyers keep everything
 *   delisted   taken off by the store (strikes, a missed security deadline); guarantees and escrow apply
 */
class expAppMarketApp extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_app', __CLASS__, array( 'function_attributes' => array(
            'seller' => 'seller', 'on_sale' => 'onSale', 'quote' => 'quote', 'compat_list' => 'compat', 'tier_list' => 'tiers',
            'is_paid' => 'isPaid', 'is_recurring' => 'isRecurring', 'price_text' => 'priceText', 'review_counts' => 'reviewCounts',
            'quality' => 'quality', 'guarantee_list' => 'guarantees', 'bundle_list' => 'bundle', 'description_html' => 'descriptionHTML',
            'description_de_html' => 'descriptionGermanHTML', 'screenshot_list' => 'screenshots', 'has_german' => 'hasGerman' ) ) );
    }

    /** @return string the long description as HTML (expAppMarketText) */
    public function descriptionHTML()
    {
        return expAppMarketText::html( (string) $this->attribute( 'description' ) );
    }

    /** @return string the German long description as HTML ('' when there is none) */
    public function descriptionGermanHTML()
    {
        return expAppMarketText::html( (string) $this->attribute( 'description_de' ) );
    }

    /** @return bool whether the app has a German summary or description */
    public function hasGerman()
    {
        return trim( (string) $this->attribute( 'summary_de' ) ) !== '' || trim( (string) $this->attribute( 'description_de' ) ) !== '';
    }

    /**
     * The screenshots of the app page: kept in the store's storage through the cluster file handler (one copy for every
     * node of a cluster), listed in expmkt_app.screenshots as JSON, served by market/screenshot/<app>/<n>.
     * @return array[] n, file, mime, width, height, caption, caption_de, url (the view's path)
     */
    public function screenshots()
    {
        $out = array();
        foreach ( $this->json( 'screenshots' ) as $shot )
        {
            if ( !is_array( $shot ) || empty( $shot['file'] ) )
                continue;
            $shot += array( 'n' => count( $out ) + 1, 'mime' => 'image/png', 'width' => 0, 'height' => 0, 'caption' => '', 'caption_de' => '' );
            $shot['url'] = 'market/screenshot/' . (int) $this->attribute( 'id' ) . '/' . (int) $shot['n'];
            $out[] = $shot;
        }
        return $out;
    }

    /** @return string the storage folder of the app's screenshots */
    public function screenshotFolder()
    {
        return eZSys::storageDirectory() . '/appmarket/screenshots/' . preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $this->attribute( 'store' ) ) )
             . '/' . (int) $this->attribute( 'id' );
    }

    /**
     * Stores a PNG, JPEG or WebP file as the next screenshot (5 MB at most) and lists it.
     * @return array the screenshot's entry
     */
    public function addScreenshot( $path, $caption = '', $captionGerman = '' )
    {
        $data = @file_get_contents( (string) $path );
        if ( $data === false || $data === '' )
            throw new expAppMarketException( 'Cannot read the screenshot ' . $path . '.' );
        if ( strlen( $data ) > 5 * 1024 * 1024 )
            throw new expAppMarketException( 'A screenshot may have 5 MB at most.' );
        $info = @getimagesizefromstring( $data );
        $types = array( 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp' );
        if ( !$info || !isset( $types[$info['mime']] ) )
            throw new expAppMarketException( 'A screenshot is a PNG, JPEG or WebP image.' );
        $list = $this->screenshots();
        $n = $list ? max( array_column( $list, 'n' ) ) + 1 : 1;
        $file = $this->screenshotFolder() . '/' . $n . '-' . substr( hash( 'sha256', $data ), 0, 16 ) . '.' . $types[$info['mime']];
        eZClusterFileHandler::instance( $file )->storeContents( $data, 'appmarket', $info['mime'] );
        $entry = array( 'n' => $n, 'file' => $file, 'mime' => $info['mime'], 'width' => (int) $info[0], 'height' => (int) $info[1],
                        'caption' => mb_substr( trim( (string) $caption ), 0, 200 ), 'caption_de' => mb_substr( trim( (string) $captionGerman ), 0, 200 ) );
        $stored = array_map( function ( $s ) { unset( $s['url'] ); return $s; }, $list );
        $stored[] = $entry;
        $this->setJSON( 'screenshots', $stored );
        $this->save();
        return $entry;
    }

    /** Removes every screenshot (the files and the list). */
    public function clearScreenshots()
    {
        foreach ( $this->screenshots() as $shot )
            eZClusterFileHandler::instance( (string) $shot['file'] )->delete();
        $this->setAttribute( 'screenshots', '' );
        $this->save();
    }

    /** @return expAppMarketApp|null */
    public static function fetchByPackage( $packageName, $store = null )
    {
        return self::fetchOne( array( 'store' => $store ?? expAppMarket::store(), 'package_name' => strtolower( (string) $packageName ) ) );
    }

    /** @return expAppMarketSeller|null */
    public function seller()
    {
        return expAppMarketSeller::fetch( (int) $this->attribute( 'seller_id' ) );
    }

    /** @return array the row as a plain array, for the pure pricing rules */
    public function pricingRow()
    {
        return $this->toArray();
    }

    public function tiers()
    {
        return array_values( expAppMarketPricing::tiers( $this->pricingRow() ) );
    }

    public function isPaid()
    {
        return expAppMarketPricing::isPaid( $this->pricingRow() );
    }

    public function isRecurring()
    {
        return expAppMarketPricing::isRecurring( $this->pricingRow() );
    }

    /** @return array the quote without options (the price shown on the app page) */
    public function quote()
    {
        try
        {
            $tiers = $this->tiers();
            return expAppMarketPricing::quote( $this->pricingRow(), array( 'tier' => $tiers ? $tiers[0]['id'] : '' ) );
        }
        catch ( expAppMarketException $e )
        {
            return array( 'list' => 0, 'price' => 0, 'discount' => 0, 'sale' => false, 'coupon' => '', 'trial_days' => 0, 'recurring' => false, 'interval' => '' );
        }
    }

    public function priceText()
    {
        $q = $this->quote();
        $text = expAppMarketMoney::format( $q['price'], (string) $this->attribute( 'currency' ) );
        if ( $q['interval'] !== '' )
            $text .= $q['interval'] === 'year' ? ' a year' : ' a month';
        if ( $this->attribute( 'pricing_model' ) === 'free_support' )
            $text = 'Free; support ' . $text;
        if ( $this->attribute( 'pricing_model' ) === 'tiers' )
            $text = 'From ' . $text;
        return $text;
    }

    public function compat()
    {
        return $this->json( 'compat' );
    }

    /**
     * A bundle (promotion 24): the other packages one purchase of this app opens, besides its own package (expmkt_app.bundle,
     * a JSON list of vendor/name). The license key covers all of them; each is installed on its own.
     * @return string[]
     */
    public function bundle()
    {
        $out = array();
        foreach ( $this->json( 'bundle' ) as $name )
        {
            $name = strtolower( trim( (string) $name ) );
            if ( preg_match( '#^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9]([_.-]?[a-z0-9]+)*$#', $name ) && $name !== strtolower( (string) $this->attribute( 'package_name' ) ) )
                $out[$name] = $name;
        }
        return array_values( $out );
    }

    /** @return string[] every package a license of this app opens: its own first, then the bundle */
    public function licensedPackages()
    {
        return array_merge( array( strtolower( (string) $this->attribute( 'package_name' ) ) ), $this->bundle() );
    }

    /** @return bool whether a buyer can buy now */
    public function onSale()
    {
        if ( $this->attribute( 'state' ) !== 'listed' )
            return false;
        $seller = $this->seller();
        if ( !$seller || !$seller->canSell() )
            return false;
        return !$this->isPaid() || expAppMarket::paidSalesEnabled();
    }

    /** @return string[] the guarantees stated on the app page and stored with every license */
    public function guarantees()
    {
        $warranty = (int) $this->attribute( 'warranty_days' );
        $list = array(
            'warranty' => "A $warranty-day warranty: defects are fixed.",
            'money_back' => 'A ' . expAppMarket::moneyBackDays() . '-day money-back guarantee.',
            'as_described' => 'Works as described, or a refund even after ' . expAppMarket::moneyBackDays() . ' days.',
            'compatibility' => 'Works with the versions stated below, or a fix or a refund.',
            'security' => 'Security fixes within ' . (int) $this->attribute( 'security_days' ) . ' days during the warranty.',
            'escrow' => 'Source escrow: if the seller disappears, buyers keep updates (7x or another partner takes over, or a free GPL fork).',
        );
        $own = trim( (string) $this->attribute( 'guarantee' ) );
        if ( $own !== '' )
            $list['seller'] = $own;
        return $list;
    }

    /** @return array verified and community: count and average rating of the approved reviews */
    public function reviewCounts()
    {
        $id = (int) $this->attribute( 'id' );
        $out = array( 'verified' => array( 'count' => 0, 'average' => null ), 'community' => array( 'count' => 0, 'average' => null ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT kind, COUNT(*) AS n, AVG(rating) AS avg_rating FROM expmkt_review WHERE app_id = $id AND state = 'approved' GROUP BY kind" );
        foreach ( (array) $rows as $row )
            if ( isset( $out[$row['kind']] ) )
                $out[$row['kind']] = array( 'count' => (int) $row['n'], 'average' => round( (float) $row['avg_rating'], 1 ) );
        return $out;
    }

    /**
     * The quality facts of the app page (follow-up 15): the registry's scan and the store's review of the latest
     * version (with date and version), the compatibility matrix of the registry's CI when it is in this installation,
     * the install count.
     */
    public function quality()
    {
        $out = array( 'scan' => null, 'review' => null, 'matrix' => array(), 'installs' => 0, 'latest' => '' );
        if ( (int) $this->attribute( 'reviewed' ) )
            $out['review'] = array( 'state' => (string) $this->attribute( 'review_state' ), 'version' => (string) $this->attribute( 'reviewed_version' ),
                                    'date' => (int) $this->attribute( 'reviewed' ) );
        if ( class_exists( 'expPackageRegistryPackage' ) && class_exists( 'expPackageRegistrySchema' ) && expPackageRegistrySchema::installed() )
        {
            $package = eZPersistentObject::fetchObject( expPackageRegistryPackage::definition(), null,
                                                        array( 'name' => (string) $this->attribute( 'package_name' ) ), true );
            if ( $package )
            {
                $out['installs'] = (int) $package->attribute( 'downloads' );
                $out['latest'] = (string) $package->attribute( 'latest' );
                $rows = eZDB::instance()->arrayQuery( 'SELECT s.state, s.summary, s.finished, s.results, v.version FROM exppkg_scan s, exppkg_version v'
                    . ' WHERE s.version_id = v.id AND s.package_id = ' . (int) $package->attribute( 'id' ) . ' ORDER BY s.id DESC', array( 'limit' => 1 ) );
                if ( $rows )
                {
                    $out['scan'] = array( 'state' => (string) $rows[0]['state'], 'summary' => (string) $rows[0]['summary'],
                                          'date' => (int) $rows[0]['finished'], 'version' => (string) $rows[0]['version'] );
                    $results = json_decode( (string) $rows[0]['results'], true );
                    if ( isset( $results['matrix'] ) && is_array( $results['matrix'] ) )
                        $out['matrix'] = $results['matrix'];
                }
            }
        }
        return $out;
    }

    /** Takes the app off sale by the store (strikes, a missed security deadline): the guarantees apply to its buyers. */
    public function delist( $reason )
    {
        $this->setAttribute( 'state', 'delisted' );
        $this->setAttribute( 'hidden_reason', mb_substr( (string) $reason, 0, 255 ) );
        $this->save();
        expAppMarketEvent::add( 'delist', array( 'app_id' => (int) $this->attribute( 'id' ), 'seller_id' => (int) $this->attribute( 'seller_id' ),
                                                 'data' => (string) $reason ) );
    }
}

/**
 * A strike against a seller (table expmkt_strike); a strike counts for a year.
 */
class expAppMarketStrike extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_strike', __CLASS__ );
    }

    public static function activeCount( $sellerID )
    {
        $now = expAppMarket::now();
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS n FROM expmkt_strike WHERE seller_id = ' . (int) $sellerID . " AND expires > $now" );
        return (int) ( $rows[0]['n'] ?? 0 );
    }
}

/**
 * The market's audit and abuse record (table expmkt_event): never a key, never an address (ip_hash only).
 */
class expAppMarketEvent extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_event', __CLASS__ );
    }

    public static function add( $type, array $values = array() )
    {
        $row = new self( array( 'type' => mb_substr( (string) $type, 0, 32 ), 'app_id' => (int) ( $values['app_id'] ?? 0 ),
                                'seller_id' => (int) ( $values['seller_id'] ?? 0 ), 'user_id' => (int) ( $values['user_id'] ?? 0 ),
                                'ref_id' => (int) ( $values['ref_id'] ?? 0 ), 'ip_hash' => (string) ( $values['ip_hash'] ?? '' ),
                                'data' => mb_substr( (string) ( $values['data'] ?? '' ), 0, 1000 ) ) );
        $row->save();
        return $row;
    }
}

/**
 * Seller analytics per app and day (table expmkt_stat): views, checkouts, purchases, downloads.
 */
class expAppMarketStat
{
    const COLUMNS = array( 'views', 'checkouts', 'purchases', 'downloads' );

    public static function count( $appID, $column, $n = 1 )
    {
        if ( !in_array( $column, self::COLUMNS, true ) || !(int) $appID )
            return;
        $db = eZDB::instance();
        $app = (int) $appID;
        $day = (int) gmdate( 'Ymd', expAppMarket::now() );
        $n = (int) $n;
        $db->query( "UPDATE expmkt_stat SET $column = $column + $n WHERE app_id = $app AND day_key = $day" );
        $rows = $db->arrayQuery( "SELECT app_id FROM expmkt_stat WHERE app_id = $app AND day_key = $day" );
        if ( !$rows )
        {
            $values = array_fill_keys( self::COLUMNS, 0 );
            $values[$column] = $n;
            if ( $db->query( 'INSERT INTO expmkt_stat (app_id, day_key, ' . implode( ', ', self::COLUMNS ) . ") VALUES ($app, $day, " . implode( ', ', $values ) . ')' ) === false )
                $db->query( "UPDATE expmkt_stat SET $column = $column + $n WHERE app_id = $app AND day_key = $day" );
        }
    }

    /** @return array totals of the columns for the apps over the last $days days, with the conversion (purchases / views) */
    public static function totals( array $appIDs, $days = 30 )
    {
        $out = array_fill_keys( self::COLUMNS, 0 );
        $ids = array_filter( array_map( 'intval', $appIDs ) );
        if ( $ids )
        {
            $since = (int) gmdate( 'Ymd', expAppMarket::now() - (int) $days * 86400 );
            $rows = eZDB::instance()->arrayQuery( 'SELECT SUM(views) AS views, SUM(checkouts) AS checkouts, SUM(purchases) AS purchases, SUM(downloads) AS downloads'
                                                  . ' FROM expmkt_stat WHERE app_id IN (' . implode( ',', $ids ) . ") AND day_key >= $since" );
            foreach ( self::COLUMNS as $column )
                $out[$column] = (int) ( $rows[0][$column] ?? 0 );
        }
        $out['conversion'] = $out['views'] ? round( $out['purchases'] / $out['views'] * 100, 1 ) : 0.0;
        return $out;
    }
}
