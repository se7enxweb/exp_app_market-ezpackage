<?php
/**
 * File containing the expAppMarketTronPay class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Crypto payments on the TRON network (TRC-20 stablecoins, USDT by default), read through the TronGrid API. No wallet
 * key is ever on the web server: the store only watches its receiving address.
 *
 * - Checkout: the buyer gets the store's address and an exact amount: the price converted into the coin, plus a few
 *   millionths that make the amount unique to the purchase (purchase id mod 1000, in the coin's smallest unit), on the
 *   market's own payment page (market/pay/<purchase>), which checks the chain until the transfer is confirmed.
 * - Confirm: a confirmed TRC-20 Transfer of the coin's contract to the store address, with exactly that value, after
 *   the purchase was made. The sending address is kept: a refund goes back to it.
 * - Refund (owner decision: in the same coin, for the amount paid): an instruction for the store's operator, who
 *   sends it from the store wallet and records the transaction id (./console ext:exp_app_market:refund-sent), which the
 *   market checks on the chain before it marks the refund done.
 * - Renewals: no auto-renewal; the buyer gets a reminder with a payment link before the period ends.
 *
 * [Provider_tron]: BaseURL (https://nile.trongrid.io in test mode, https://api.trongrid.io live), Address (the store's
 * receiving address), Coin (USDT), Contract[<coin>] (the TRC-20 contract of the network), Decimals[<coin>] (6),
 * Rate[<currency>] (USD per unit of the currency for a USD stablecoin: USD=1), ApiKeySecret (TRON-PRO-API-KEY, optional).
 */
class expAppMarketTronPay extends expAppMarketPaymentProvider
{
    public function label()
    {
        return 'Crypto: ' . $this->coin() . ' on TRON';
    }

    public function supportsAutoRenew()
    {
        return false;
    }

    protected function base()
    {
        $default = $this->isLive() ? 'https://api.trongrid.io' : 'https://nile.trongrid.io';
        return rtrim( (string) $this->setting( 'BaseURL', $default ), '/' );
    }

    public function coin()
    {
        return strtoupper( (string) $this->setting( 'Coin', 'USDT' ) );
    }

    protected function contract()
    {
        $contracts = (array) $this->setting( 'Contract', array() );
        $contract = (string) ( $contracts[$this->coin()] ?? '' );
        if ( $contract === '' )
            throw new expAppMarketException( 'No TRC-20 contract for ' . $this->coin() . ' ([Provider_tron] Contract[]).', 500 );
        return $contract;
    }

    protected function decimals()
    {
        $decimals = (array) $this->setting( 'Decimals', array() );
        return (int) ( $decimals[$this->coin()] ?? 6 );
    }

    public function address()
    {
        $address = (string) $this->setting( 'Address', '' );
        if ( !self::validAddress( $address ) )
            throw new expAppMarketException( 'The store has no valid TRON receiving address ([Provider_tron] Address).', 500 );
        return $address;
    }

    public static function validAddress( $address )
    {
        return (bool) preg_match( '/^T[1-9A-HJ-NP-Za-km-z]{33}$/', (string) $address );
    }

    /**
     * The coin amount (in the coin's smallest unit, as a decimal string) for a price, unique to the purchase.
     * @return string
     */
    public function coinAmount( $minor, $currency, $purchaseID )
    {
        $rates = (array) $this->setting( 'Rate', array() );
        $currency = strtoupper( (string) $currency );
        if ( !isset( $rates[$currency] ) || !is_numeric( $rates[$currency] ) || (float) $rates[$currency] <= 0 )
            throw new expAppMarketException( 'Crypto payments are not available in ' . $currency . '.' );
        // the price in micro units of the currency, times the rate (kept to 6 decimals), into the coin's unit
        $priceDecimals = expAppMarketMoney::decimals( $currency );
        $rateMicro = (int) round( (float) $rates[$currency] * 1000000 );
        $decimals = $this->decimals();
        // amount = minor / 10^priceDecimals * rateMicro / 10^6 * 10^decimals
        $numerator = (int) $minor * $rateMicro * ( 10 ** $decimals );
        $denominator = ( 10 ** $priceDecimals ) * 1000000;
        $amount = intdiv( $numerator + intdiv( $denominator, 2 ), $denominator );
        return (string) ( $amount + ( (int) $purchaseID % 1000 ) );
    }

    /** @return string the coin amount for people: "99.000123" */
    public function coinDecimal( $amount )
    {
        $decimals = $this->decimals();
        $amount = str_pad( ltrim( (string) $amount, '0' ), $decimals + 1, '0', STR_PAD_LEFT );
        return substr( $amount, 0, -$decimals ) . '.' . substr( $amount, -$decimals );
    }

    protected function call( $path, array $query )
    {
        $headers = array( 'Accept: application/json' );
        $key = $this->secretValue( 'ApiKeySecret' );
        if ( $key !== '' )
            $headers[] = 'TRON-PRO-API-KEY: ' . $key;
        return expAppMarketHttp::json( 'GET', $this->base() . $path . '?' . http_build_query( $query ), $headers );
    }

    public function startCheckout( array $c )
    {
        $this->assertUsable();
        $this->address();
        $this->contract();
        // the payment page of the market shows address and amount; the purchase row keeps the coin amount
        return array( 'redirect' => expAppMarket::url( 'market/pay/' . (int) $c['purchase'] ), 'ref' => 'tron:' . (int) $c['purchase'] );
    }

    /** @return array[] confirmed TRC-20 transfers of the coin to (or from, with $outgoing) the store address since $since */
    public function transfers( $since, $outgoing = false )
    {
        $answer = $this->call( '/v1/accounts/' . rawurlencode( $this->address() ) . '/transactions/trc20', array(
            $outgoing ? 'only_from' : 'only_to' => 'true', 'only_confirmed' => 'true', 'contract_address' => $this->contract(),
            'min_timestamp' => max( 0, (int) $since - 600 ) * 1000, 'limit' => 200, 'order_by' => 'block_timestamp,asc' ) );
        $out = array();
        foreach ( (array) ( $answer['data'] ?? array() ) as $t )
        {
            if ( ( $t['type'] ?? '' ) !== 'Transfer' || strcasecmp( (string) ( $t['token_info']['address'] ?? '' ), $this->contract() ) !== 0 )
                continue;
            $out[] = array( 'txid' => (string) ( $t['transaction_id'] ?? '' ), 'from' => (string) ( $t['from'] ?? '' ),
                            'to' => (string) ( $t['to'] ?? '' ), 'value' => (string) ( $t['value'] ?? '' ),
                            'time' => intdiv( (int) ( $t['block_timestamp'] ?? 0 ), 1000 ) );
        }
        return $out;
    }

    public function confirm( array $purchase, array $query )
    {
        $none = array( 'paid' => false, 'pending' => true, 'ref' => (string) $purchase['provider_ref'], 'payment_ref' => '',
                       'amount' => 0, 'currency' => (string) $purchase['currency'], 'fee' => 0, 'subscription' => '', 'period_end' => 0,
                       'purchase' => (int) $purchase['id'], 'coin' => $this->coin(), 'coin_amount' => (string) $purchase['coin_amount'], 'from' => '' );
        if ( (string) $purchase['coin_amount'] === '' )
            return $none;
        foreach ( $this->transfers( (int) $purchase['created'] ) as $t )
        {
            if ( $t['to'] !== $this->address() || $t['value'] !== (string) $purchase['coin_amount'] || $t['time'] < (int) $purchase['created'] - 60 )
                continue;
            return array( 'paid' => true, 'pending' => false, 'payment_ref' => $t['txid'], 'amount' => (int) $purchase['gross'],
                          'fee' => $this->estimatedFee( (int) $purchase['gross'] ), 'from' => $t['from'] ) + $none;
        }
        return $none;
    }

    public function webhook( $body, array $headers )
    {
        // TronGrid has no webhooks: the payment page and the market's timer check the chain (confirm)
        throw new expAppMarketException( 'TRON payments have no webhook.', 404 );
    }

    public function refund( array $purchase, $amount, array $o = array() )
    {
        $this->assertUsable();
        $to = (string) ( $o['address'] ?? $purchase['coin_address'] );
        if ( !self::validAddress( $to ) )
            throw new expAppMarketException( 'There is no TRON address to refund to.', 409 );
        $gross = max( 1, (int) $purchase['gross'] );
        $coinAmount = $amount >= $gross ? (string) $purchase['coin_amount']
                                         : (string) intdiv( (int) $purchase['coin_amount'] * (int) $amount, $gross );
        return array( 'ref' => '', 'state' => 'pending', 'coin' => $this->coin(), 'coin_amount' => $coinAmount, 'address' => $to,
                      'instruction' => 'Send ' . $this->coinDecimal( $coinAmount ) . ' ' . $this->coin() . " (TRC-20) to $to from the store wallet, then record the transaction id." );
    }

    /** @return bool whether a refund transaction went out from the store address with the amount to the address */
    public function verifyRefund( $txid, $address, $coinAmount, $since )
    {
        foreach ( $this->transfers( $since, true ) as $t )
            if ( $t['txid'] === (string) $txid && $t['to'] === (string) $address && $t['value'] === (string) $coinAmount )
                return true;
        return false;
    }

    public function cancelSubscription( $subscriptionRef )
    {
        // nothing renews by itself
    }
}
