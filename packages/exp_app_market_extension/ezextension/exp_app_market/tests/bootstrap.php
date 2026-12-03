<?php
/**
 * PHPUnit bootstrap for the exp_app_market unit tests: the plain PHP classes from this checkout, appmarket.ini replaced
 * by expAppMarket::$settings, the network by expAppMarketHttp::$transport. Nothing of Exponential is booted; the
 * persistent classes load against a stand-in eZPersistentObject so their pure rules (refund windows, payouts) can be
 * tested.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

date_default_timezone_set( 'UTC' );
if ( !class_exists( 'eZPersistentObject', false ) ) // never the kernel's (a vendor autoloader may know it): no database here
{
    class eZPersistentObject
    {
        protected $values = array();
        public function __construct( $row = array() ) { $this->values = (array) $row; }
        public function attribute( $name ) { return $this->values[$name] ?? null; }
        public function setAttribute( $name, $value ) { $this->values[$name] = $value; }
        public function hasAttribute( $name ) { return true; }
        public function attributes() { return array_keys( $this->values ); }
        /** no database: a stored row is recorded in $GLOBALS['expmkt_stored'] (class and values) */
        public function store( $fields = null ) { $GLOBALS['expmkt_stored'][] = array( get_class( $this ), $this->values ); }
    }
}
$checkout = dirname( __DIR__ );
foreach ( array( 'expappmarket', 'expappmarketexception', 'expappmarketmoney', 'expappmarketsplit', 'expappmarkettax', 'expappmarketpricing',
                 'expappmarketsignedurl', 'expappmarketscore', 'expappmarkethttp', 'expappmarketpaymentprovider', 'expappmarketstripe',
                 'expappmarketpaypal', 'expappmarkettronpay', 'expappmarketschema', 'expappmarketobject', 'expappmarketrefund',
                 'expappmarketpayout', 'expappmarketissuer', 'expappmarketpartner', 'expappmarketapp', 'expappmarketseller',
                 'expappmarketcheckout', 'expappmarketvies', 'expappmarketinvite', 'expappmarkettext', 'expappmarketlisting' ) as $file )
{
    require_once $checkout . '/classes/' . $file . '.php';
}

/** appmarket.ini as the tests need it */
function expAppMarketTestSettings( array $more = array() )
{
    return array_replace_recursive( array(
        'Market' => array( 'Store' => 'exponential', 'StoreName' => 'Test Store', 'PublicURL' => 'https://appstore.example', 'TestMode' => 'enabled' ),
        'Commission' => array( 'Percent' => '15', 'LevelPercent' => array( 'platinum' => '10' ) ),
        'Partner' => array( 'Levels' => array( 'student' => 'Student', 'gold' => 'Gold', 'platinum' => 'Platinum' ), 'FeaturedLevels' => array( 'gold', 'platinum' ),
                            'ReviewDays' => array( 'platinum' => '2' ), 'DefaultReviewDays' => '10' ),
        'Guarantees' => array( 'WarrantyMinimumDays' => '90', 'MoneyBackDays' => '14', 'SellerRefundDays' => '3', 'SecurityFixDays' => '14' ),
        'Payout' => array( 'HoldbackPercent' => '10', 'HoldbackDays' => '30' ),
        'Secrets' => array( 'SigningSecret' => 'sign', 'RegistrySecret' => 'reg' ),
        'SecretValues' => array( 'sign' => 'test-signing-secret', 'reg' => 'test-registry-secret', 'stripe_key' => 'sk_test_unit', 'stripe_wh' => 'whsec_unit',
                                 'pp_id' => 'client', 'pp_secret' => 'secret' ),
        'Provider_stripe' => array( 'Enabled' => 'enabled', 'Mode' => 'test', 'BaseURL' => 'https://stripe.test', 'SecretKeySecret' => 'stripe_key',
                                    'WebhookSecret' => 'stripe_wh', 'FeePercent' => '2.9', 'FeeFixed' => '30' ),
        'Provider_paypal' => array( 'Enabled' => 'enabled', 'Mode' => 'test', 'BaseURL' => 'https://paypal.test', 'ClientIDSecret' => 'pp_id',
                                    'ClientSecretSecret' => 'pp_secret', 'WebhookID' => 'WH-1' ),
        'Provider_tron' => array( 'Enabled' => 'enabled', 'Mode' => 'test', 'BaseURL' => 'https://tron.test', 'Address' => 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8',
                                  'Coin' => 'USDT', 'Contract' => array( 'USDT' => 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf' ), 'Decimals' => array( 'USDT' => '6' ),
                                  'Rate' => array( 'USD' => '1', 'EUR' => '1.08' ) ),
    ), $more );
}

/** A recording transport: answers by "METHOD path" prefix from $routes, records every request in $GLOBALS['expmkt_requests'] */
function expAppMarketTestTransport( array $routes )
{
    $GLOBALS['expmkt_requests'] = array();
    return function ( $method, $url, $headers, $body ) use ( $routes )
    {
        $GLOBALS['expmkt_requests'][] = array( 'method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body );
        $path = (string) parse_url( $url, PHP_URL_PATH );
        foreach ( $routes as $key => $answer )
        {
            list( $m, $prefix ) = explode( ' ', $key, 2 );
            if ( $m === $method && strpos( $path, $prefix ) === 0 )
                return is_callable( $answer ) ? $answer( $url, $body ) : array( 200, array(), json_encode( $answer ) );
        }
        return array( 404, array(), '{"error":{"message":"no route"}}' );
    };
}
