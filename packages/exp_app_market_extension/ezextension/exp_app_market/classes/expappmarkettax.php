<?php
/**
 * File containing the expAppMarketTax class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The seller's tax rules (owner decision: the seller enters their rates and rules per country; the store applies them
 * to the price and to the invoice in the seller's name, and the seller remits the tax). Stored on the seller as JSON:
 *
 *   {"DE": {"rate": 19, "label": "USt."},
 *    "EU": [{"rate": 0, "label": "Reverse charge", "business_only": true},
 *           {"rate": "buyer", "label": "VAT"}],
 *    "*":  {"rate": 0, "label": ""}}
 *
 * A key holds one rule or a list of rules, tried in order. A rule is chosen by the buyer's country, then by the group
 * "EU" for a country of the European Union, then "*"; within a key, the first rule that fits the buyer wins.
 * "business_only": the rule applies only to a business buyer (a VAT id, checked in VIES for the EU at checkout); a
 * consumer falls through to the next rule. "rate": "buyer" is the standard VAT rate of the buyer's country (the EU
 * one-stop shop, OSS, for consumers in the EU). "inclusive": the price already contains the tax (the default is
 * exclusive: tax is added). Rates may have up to two decimals (7.7). Keys starting with "_" are notes ("_auto": the
 * rules are the store's defaults for the seller's country, made again when the country changes).
 *
 * A seller without rules gets defaultRules() of the seller's country: domestic VAT where the store knows the rate, EU
 * business buyers by reverse charge, EU consumers the VAT of their country (OSS), everyone else no tax.
 */
class expAppMarketTax
{
    const EU = array( 'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU',
                      'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK' );

    /**
     * The standard VAT rates (percent) the store knows, as of 2026-12: the EU member states (OSS) and a few countries
     * close to it for a seller's domestic sales. appmarket.ini [Tax] StandardRate[<country>] overrides one.
     */
    const STANDARD_RATES = array(
        'AT' => '20', 'BE' => '21', 'BG' => '20', 'CY' => '19', 'CZ' => '21', 'DE' => '19', 'DK' => '25', 'EE' => '24',
        'ES' => '21', 'FI' => '25.5', 'FR' => '20', 'GR' => '24', 'HR' => '25', 'HU' => '27', 'IE' => '23', 'IT' => '22',
        'LT' => '21', 'LU' => '17', 'LV' => '21', 'MT' => '18', 'NL' => '21', 'PL' => '23', 'PT' => '23', 'RO' => '21',
        'SE' => '25', 'SI' => '22', 'SK' => '23',
        'GB' => '20', 'CH' => '8.1', 'LI' => '8.1', 'NO' => '25', 'IS' => '24',
    );

    /** @return string|null the standard VAT rate of a country in percent, null when the store does not know it */
    public static function standardRate( $country )
    {
        $country = strtoupper( (string) $country );
        $own = (array) expAppMarket::setting( 'Tax', 'StandardRate', array() );
        if ( isset( $own[$country] ) && is_numeric( $own[$country] ) )
            return (string) $own[$country];
        return isset( self::STANDARD_RATES[$country] ) ? self::STANDARD_RATES[$country] : null;
    }

    /**
     * The store's tax rules for a seller of a country ('' when the country is not known yet): domestic VAT for every
     * buyer of the seller's own country (when the rate is known), reverse charge for business buyers elsewhere in the
     * EU, the buyer's VAT for consumers in the EU (OSS; non-EU sellers too, non-Union OSS), no tax elsewhere.
     * @return array the rules as stored (percent), with "_auto"
     */
    public static function defaultRules( $sellerCountry )
    {
        $sellerCountry = strtoupper( trim( (string) $sellerCountry ) );
        $rules = array( '_auto' => 1 );
        $rate = preg_match( '/^[A-Z]{2}$/', $sellerCountry ) ? self::standardRate( $sellerCountry ) : null;
        if ( $rate !== null )
            $rules[$sellerCountry] = array( 'rate' => (float) $rate, 'label' => 'VAT' );
        $rules['EU'] = array(
            array( 'rate' => 0, 'label' => 'Reverse charge', 'business_only' => true ),
            array( 'rate' => 'buyer', 'label' => 'VAT' ),
        );
        $rules['*'] = array( 'rate' => 0, 'label' => '' );
        return $rules;
    }

    /** @return bool whether stored rules are the store's defaults (made again when the seller's country changes) */
    public static function isAuto( $json )
    {
        $rules = is_array( $json ) ? $json : json_decode( (string) $json, true );
        return !is_array( $rules ) || !$rules || !empty( $rules['_auto'] );
    }

    /** @return array cleaned rules: country => list of rules (rate in basis points or "buyer", label, business_only, inclusive) */
    public static function parseRules( $json )
    {
        $rules = is_array( $json ) ? $json : json_decode( (string) $json, true );
        $out = array();
        foreach ( (array) $rules as $country => $list )
        {
            $country = strtoupper( trim( (string) $country ) );
            if ( !preg_match( '/^([A-Z]{2}|EU|\*)$/', $country ) || !is_array( $list ) )
                continue;
            // one rule, or a list of rules tried in order
            if ( array_key_exists( 'rate', $list ) )
                $list = array( $list );
            $clean = array();
            foreach ( $list as $rule )
            {
                if ( !is_array( $rule ) || !isset( $rule['rate'] ) )
                    continue;
                if ( $rule['rate'] === 'buyer' )
                    $rate = 'buyer';
                elseif ( is_numeric( $rule['rate'] ) )
                {
                    $rate = (int) round( (float) $rule['rate'] * 100 );
                    if ( $rate < 0 || $rate > 10000 )
                        continue;
                }
                else
                    continue;
                $clean[] = array(
                    'rate' => $rate,
                    'label' => mb_substr( trim( (string) ( isset( $rule['label'] ) ? $rule['label'] : '' ) ), 0, 60 ),
                    'business_only' => !empty( $rule['business_only'] ),
                    'inclusive' => !empty( $rule['inclusive'] ),
                );
            }
            if ( $clean )
                $out[$country] = $clean;
        }
        return $out;
    }

    /** @return array|null the rule for a buyer (rate resolved to basis points), null when no rule applies (no tax) */
    public static function ruleFor( array $rules, $country, $vatId = '' )
    {
        $country = strtoupper( (string) $country );
        $business = trim( (string) $vatId ) !== '';
        $candidates = array( $country );
        if ( in_array( $country, self::EU, true ) )
            $candidates[] = 'EU';
        $candidates[] = '*';
        foreach ( $candidates as $key )
        {
            if ( !isset( $rules[$key] ) )
                continue;
            // the parsed form of 1.0.1 held one rule per key
            $list = isset( $rules[$key]['rate'] ) ? array( $rules[$key] ) : $rules[$key];
            foreach ( $list as $rule )
            {
                if ( $rule['business_only'] && !$business )
                    continue;
                if ( $rule['rate'] === 'buyer' )
                {
                    $standard = self::standardRate( $country );
                    if ( $standard === null )
                        continue;
                    $rule['rate'] = (int) round( (float) $standard * 100 );
                }
                return $rule + array( 'country' => $key );
            }
        }
        return null;
    }

    /**
     * The tax on a net price for a buyer.
     * @return array net, tax, gross, rate (basis points), label
     */
    public static function apply( $price, array $rules, $country, $vatId = '' )
    {
        $price = max( 0, (int) $price );
        $rule = self::ruleFor( $rules, $country, $vatId );
        if ( !$rule || $rule['rate'] === 0 )
            return array( 'net' => $price, 'tax' => 0, 'gross' => $price, 'rate' => 0, 'label' => $rule ? $rule['label'] : '' );
        if ( $rule['inclusive'] )
        {
            // gross is the price; net = gross / (1 + rate)
            $net = (int) round( $price * 10000 / ( 10000 + $rule['rate'] ) );
            return array( 'net' => $net, 'tax' => $price - $net, 'gross' => $price, 'rate' => $rule['rate'], 'label' => $rule['label'] );
        }
        $tax = expAppMarketMoney::percentOf( $price, $rule['rate'] );
        return array( 'net' => $price, 'tax' => $tax, 'gross' => $price + $tax, 'rate' => $rule['rate'], 'label' => $rule['label'] );
    }
}
