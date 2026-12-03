<?php
/**
 * File containing the expAppMarket class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The App Market's settings and the facts every part shares: which store this installation is, whether paid sales
 * are switched on, the warranty and guarantee minimums, the commission, the holdback.
 *
 * Settings come from appmarket.ini; the unit tests set expAppMarket::$settings instead (no Exponential booted).
 *
 * Paid sales are OFF until the owner approves the legal texts: [Market] PaidSales=disabled is the shipped default, and
 * paidSalesEnabled() also wants [Market] LegalApproved=<date> and every LegalText[] page set. A test installation
 * switches them on with [Market] TestMode=enabled, which only allows providers in test or sandbox mode.
 */
class expAppMarket
{
    /** @var array|null section => key => value; the tests set it, null reads appmarket.ini */
    public static $settings = null;

    /** @var int|null the clock of the tests */
    public static $now = null;

    const PRICING_MODELS = array( 'one_time', 'subscription', 'free_support', 'tiers' );
    const UPGRADE_POLICIES = array( 'free', 'discount', 'full' );
    const INTERVALS = array( 'month', 'year' );

    public static function now()
    {
        return self::$now !== null ? (int) self::$now : time();
    }

    /** @return mixed the setting, $default when it is not set */
    public static function setting( $section, $key, $default = null )
    {
        if ( is_array( self::$settings ) )
            return isset( self::$settings[$section][$key] ) ? self::$settings[$section][$key] : $default;
        $ini = eZINI::instance( 'appmarket.ini' );
        return $ini->hasVariable( $section, $key ) ? $ini->variable( $section, $key ) : $default;
    }

    public static function enabled( $section, $key, $default = false )
    {
        $value = self::setting( $section, $key, null );
        if ( $value === null )
            return $default;
        return in_array( strtolower( (string) $value ), array( 'enabled', 'true', '1', 'yes', 'on' ), true );
    }

    /** @return string the store identifier of this installation: exponential or se7enx */
    public static function store()
    {
        return (string) self::setting( 'Market', 'Store', 'exponential' );
    }

    /** @return string the partner program sellers of this store need: exponential (Exponential Partner) or 7x (7x Partner) */
    public static function partnerProgram()
    {
        $map = (array) self::setting( 'Market', 'PartnerProgram', array() );
        $store = self::store();
        if ( isset( $map[$store] ) )
            return (string) $map[$store];
        return $store === 'se7enx' ? '7x' : 'exponential';
    }

    public static function storeName()
    {
        return (string) self::setting( 'Market', 'StoreName', 'Exponential App Store' );
    }

    public static function testMode()
    {
        return self::enabled( 'Market', 'TestMode' );
    }

    /**
     * Whether paid apps can be bought. Off unless [Market] PaidSales=enabled, LegalApproved is set and every legal text
     * is configured, or the installation is a test installation (TestMode=enabled, providers in test mode only).
     */
    public static function paidSalesEnabled()
    {
        if ( self::testMode() )
            return true;
        if ( !self::enabled( 'Market', 'PaidSales' ) )
            return false;
        if ( trim( (string) self::setting( 'Market', 'LegalApproved', '' ) ) === '' )
            return false;
        return !self::missingLegalTexts();
    }

    /** @return string[] the legal texts paid sales need that are not configured (seller agreement, buyer terms, privacy; English and German) */
    public static function missingLegalTexts()
    {
        $texts = (array) self::setting( 'Market', 'LegalText', array() );
        $missing = array();
        foreach ( array( 'seller-agreement', 'buyer-terms', 'privacy' ) as $text )
            foreach ( array( 'eng', 'ger' ) as $language )
                if ( empty( $texts["$text.$language"] ) )
                    $missing[] = "$text.$language";
        return $missing;
    }

    /** @return string why paid sales are off ('' when they are on) */
    public static function paidSalesOffReason()
    {
        if ( self::paidSalesEnabled() )
            return '';
        if ( !self::enabled( 'Market', 'PaidSales' ) )
            return 'Paid sales are switched off until the seller agreement, the buyer terms and the privacy update are approved and published.';
        if ( trim( (string) self::setting( 'Market', 'LegalApproved', '' ) ) === '' )
            return 'Paid sales wait for the approval of the legal texts ([Market] LegalApproved).';
        return 'Paid sales wait for the legal texts: ' . implode( ', ', self::missingLegalTexts() ) . '.';
    }

    /** @return int the store's commission in basis points (1500 = 15 %) for a partner level */
    public static function commissionRate( $partnerLevel = '' )
    {
        $byLevel = (array) self::setting( 'Commission', 'LevelPercent', array() );
        $percent = isset( $byLevel[$partnerLevel] ) && $byLevel[$partnerLevel] !== '' ? $byLevel[$partnerLevel]
                                                                                      : self::setting( 'Commission', 'Percent', '15' );
        return (int) round( (float) $percent * 100 );
    }

    public static function warrantyMinimumDays()
    {
        return max( 90, (int) self::setting( 'Guarantees', 'WarrantyMinimumDays', 90 ) );
    }

    public static function moneyBackDays()
    {
        return max( 14, (int) self::setting( 'Guarantees', 'MoneyBackDays', 14 ) );
    }

    /** @return int days the seller has to answer a refund request before the store steps in */
    public static function sellerRefundDays()
    {
        return (int) self::setting( 'Guarantees', 'SellerRefundDays', 3 );
    }

    public static function securityFixDays()
    {
        return min( 14, max( 1, (int) self::setting( 'Guarantees', 'SecurityFixDays', 14 ) ) );
    }

    public static function holdbackPercent()
    {
        return (int) self::setting( 'Payout', 'HoldbackPercent', 10 );
    }

    public static function holdbackDays()
    {
        return (int) self::setting( 'Payout', 'HoldbackDays', 30 );
    }

    public static function strikesToDelist()
    {
        return max( 1, (int) self::setting( 'Sellers', 'StrikesToDelist', 3 ) );
    }

    /** @return int days after a partner subscription ends until the seller's apps are hidden from sale */
    public static function partnerGraceDays()
    {
        return (int) self::setting( 'Sellers', 'PartnerGraceDays', 30 );
    }

    public static function renewalReminderDays()
    {
        return (int) self::setting( 'Subscriptions', 'ReminderDays', 7 );
    }

    /** @return string the absolute URL of this store (no trailing slash) */
    public static function publicURL()
    {
        $url = rtrim( (string) self::setting( 'Market', 'PublicURL', '' ), '/' );
        if ( $url === '' && class_exists( 'eZSys', false ) )
            $url = rtrim( eZSys::serverURL(), '/' );
        return $url;
    }

    /** @return string an absolute URL of a market view: url( 'market/app/5' ) */
    public static function url( $path )
    {
        $path = ltrim( (string) $path, '/' );
        if ( class_exists( 'eZURI', false ) && !is_array( self::$settings ) )
        {
            eZURI::transformURI( $path, false, 'full' );
            return $path;
        }
        return self::publicURL() . '/' . $path;
    }

    /** @return string the store's support address: [Market] SupportEmail, else the store's mail sender */
    public static function supportEmail()
    {
        $address = trim( (string) self::setting( 'Market', 'SupportEmail', '' ) );
        return $address !== '' ? $address : trim( (string) self::setting( 'Mail', 'Sender', '' ) );
    }

    /** @return string the "Get it hosted" link of the 7x hosting product */
    public static function hostingURL()
    {
        return (string) self::setting( 'Market', 'HostingURL', 'https://store.se7enx.com/' );
    }

    /** @return string a random token, URL safe */
    public static function token( $bytes = 24 )
    {
        return rtrim( strtr( base64_encode( random_bytes( $bytes ) ), '+/', '-_' ), '=' );
    }

    /** @return string the market's own secret for signatures (signed URLs, the registry API) */
    public static function secret( $name )
    {
        $ref = (string) self::setting( 'Secrets', $name, '' );
        if ( $ref === '' )
            return '';
        if ( is_array( self::$settings ) )
            return isset( self::$settings['SecretValues'][$ref] ) ? (string) self::$settings['SecretValues'][$ref] : '';
        if ( class_exists( 'expSecrets' ) )
            return (string) expSecrets::get( $ref );
        return '';
    }

    /** @return string a hash of a client address for the abuse record (never the address itself) */
    public static function ipHash( $ip )
    {
        return hash( 'sha256', 'expmkt-ip:' . self::secret( 'SigningSecret' ) . ':' . (string) $ip );
    }

    /** @return bool whether the code runs inside an Exponential installation (not in the unit tests) */
    public static function booted()
    {
        return !is_array( self::$settings ) && class_exists( 'eZINI', false );
    }
}
