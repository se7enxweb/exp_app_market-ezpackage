<?php
/**
 * File containing the expAppMarketPaymentProvider class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * A payment provider of the market (owner decision 17: Stripe with Apple and Google Pay, PayPal, crypto on the TRON
 * network; no invoice and no bank transfer). Each runs a hosted payment page: the buyer never types card data into a
 * store page. Settings in appmarket.ini [Provider_<name>]:
 *
 *   Enabled=enabled|disabled
 *   Mode=test|live          live is refused while paid sales are off or the store is a test installation
 *   BaseURL=                the API (the test or sandbox API by default; tests/sandbox for the local simulator)
 *   <Name>Secret=           the NAME of an expSecrets entry, never a value
 *   FeePercent=, FeeFixed=  the fee to assume when the provider does not report it (minor units for FeeFixed)
 *
 * Normalised results: a payment is array( paid (bool), ref, amount, currency, fee, subscription, period_end, coin,
 * coin_amount, pending (bool) ); a webhook event is array( type, ref, subscription, amount, currency, fee, period_end,
 * purchase ) with type paid, renewed, refunded, subscription_ended or ignored.
 */
abstract class expAppMarketPaymentProvider
{
    const NAMES = array( 'stripe' => 'expAppMarketStripe', 'paypal' => 'expAppMarketPaypal', 'tron' => 'expAppMarketTronPay' );

    protected $name;

    public function __construct( $name )
    {
        $this->name = $name;
    }

    /** @return expAppMarketPaymentProvider */
    public static function get( $name )
    {
        $name = strtolower( (string) $name );
        if ( !isset( self::NAMES[$name] ) )
            throw new expAppMarketException( 'Unknown payment method.' );
        $class = self::NAMES[$name];
        return new $class( $name );
    }

    /** @return expAppMarketPaymentProvider[] the providers switched on for this store */
    public static function enabledList()
    {
        $out = array();
        foreach ( array_keys( self::NAMES ) as $name )
        {
            $provider = self::get( $name );
            if ( $provider->isEnabled() )
                $out[$name] = $provider;
        }
        return $out;
    }

    public function name()
    {
        return $this->name;
    }

    abstract public function label();

    protected function setting( $key, $default = null )
    {
        return expAppMarket::setting( 'Provider_' . $this->name, $key, $default );
    }

    protected function secretValue( $key )
    {
        $ref = (string) $this->setting( $key, '' );
        if ( $ref === '' )
            return '';
        if ( is_array( expAppMarket::$settings ) )
            return isset( expAppMarket::$settings['SecretValues'][$ref] ) ? (string) expAppMarket::$settings['SecretValues'][$ref] : '';
        return class_exists( 'expSecrets' ) ? (string) expSecrets::get( $ref ) : '';
    }

    public function isEnabled()
    {
        return expAppMarket::enabled( 'Provider_' . $this->name, 'Enabled' );
    }

    /**
     * @return bool whether the store has what the provider needs to take a payment (its keys, its address); a provider
     *              that is enabled but not configured is not offered at checkout
     */
    public function isConfigured()
    {
        switch ( $this->name )
        {
            case 'paypal':
                return $this->secretValue( 'ClientIDSecret' ) !== '' && $this->secretValue( 'ClientSecretSecret' ) !== '';
            case 'tron':
                return trim( (string) $this->setting( 'Address', '' ) ) !== '';
        }
        return true;
    }

    /** @return expAppMarketPaymentProvider[] the providers a buyer can pay with now: enabled and configured */
    public static function usableList()
    {
        $out = array();
        foreach ( self::enabledList() as $name => $provider )
            if ( $provider->isConfigured() )
                $out[$name] = $provider;
        return $out;
    }

    public function isLive()
    {
        return strtolower( (string) $this->setting( 'Mode', 'test' ) ) === 'live';
    }

    /** Refuses a live provider while paid sales are off or on a test installation (test keys and test money only). */
    public function assertUsable()
    {
        if ( !$this->isEnabled() )
            throw new expAppMarketException( $this->label() . ' is not available in this store.' );
        if ( $this->isLive() && ( expAppMarket::testMode() || !expAppMarket::paidSalesEnabled() ) )
            throw new expAppMarketException( $this->label() . ' is in live mode, which this store does not allow yet.', 503 );
    }

    /** @return int the assumed fee of an amount when the provider reports none */
    public function estimatedFee( $amount )
    {
        $percent = (float) $this->setting( 'FeePercent', '0' );
        return expAppMarketMoney::percentOf( $amount, (int) round( $percent * 100 ) ) + (int) $this->setting( 'FeeFixed', 0 );
    }

    /** @return bool whether the provider renews a subscription by itself (else the buyer pays each period on a reminder) */
    public function supportsAutoRenew()
    {
        return true;
    }

    /**
     * Starts a hosted payment.
     * @param array $c purchase (id), amount, currency, title, description, success_url, cancel_url, interval ('' once),
     *                 trial_days, email
     * @return array redirect (URL), ref (the provider's id of the checkout)
     */
    abstract public function startCheckout( array $c );

    /**
     * The state of a checkout after the buyer came back.
     * @param array $purchase the purchase row
     * @param array $query the return URL's query parameters
     * @return array normalised payment
     */
    abstract public function confirm( array $purchase, array $query );

    /**
     * Verifies and reads a webhook call.
     * @param string $body raw request body
     * @param array $headers lower-case name => value
     * @return array normalised event
     */
    abstract public function webhook( $body, array $headers );

    /**
     * Refunds (part of) a payment in the way it was paid: card or PayPal to the payer, crypto in the same coin.
     * @return array ref, state (refunded or pending when an operator has to send it)
     */
    abstract public function refund( array $purchase, $amount, array $o = array() );

    /** Ends auto-renewal at the end of the paid period. */
    abstract public function cancelSubscription( $subscriptionRef );

    /**
     * Pays a seller (decision 16: PayPal or Stripe, the seller's choice).
     * @return string the provider's reference of the transfer
     */
    public function payout( $account, $amount, $currency, $note )
    {
        throw new expAppMarketException( $this->label() . ' does not pay sellers.' );
    }
}
