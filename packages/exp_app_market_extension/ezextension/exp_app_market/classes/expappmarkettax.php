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
 *   {"DE": {"rate": 19, "label": "USt."}, "AT": {"rate": 20, "label": "USt."}, "EU": {"rate": 0, "label": "Reverse charge",
 *    "business_only": true}, "*": {"rate": 0, "label": ""}}
 *
 * A rule is chosen by the buyer's country, then by the group "EU" for a country of the European Union, then "*".
 * "business_only": the rule applies only when the buyer gives a VAT id (reverse charge); a consumer falls through to the
 * next rule. "inclusive": the price already contains the tax (the default is exclusive: tax is added). Rates may have
 * up to two decimals (7.7).
 */
class expAppMarketTax
{
    const EU = array( 'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU',
                      'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK' );

    /** @return array cleaned rules: country => rate (basis points), label, business_only, inclusive */
    public static function parseRules( $json )
    {
        $rules = is_array( $json ) ? $json : json_decode( (string) $json, true );
        $out = array();
        foreach ( (array) $rules as $country => $rule )
        {
            $country = strtoupper( trim( (string) $country ) );
            if ( !preg_match( '/^([A-Z]{2}|EU|\*)$/', $country ) || !is_array( $rule ) || !isset( $rule['rate'] ) || !is_numeric( $rule['rate'] ) )
                continue;
            $rate = (int) round( (float) $rule['rate'] * 100 );
            if ( $rate < 0 || $rate > 10000 )
                continue;
            $out[$country] = array(
                'rate' => $rate,
                'label' => mb_substr( trim( (string) ( isset( $rule['label'] ) ? $rule['label'] : '' ) ), 0, 60 ),
                'business_only' => !empty( $rule['business_only'] ),
                'inclusive' => !empty( $rule['inclusive'] ),
            );
        }
        return $out;
    }

    /** @return array|null the rule for a buyer, null when no rule applies (no tax) */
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
            if ( $rules[$key]['business_only'] && !$business )
                continue;
            return $rules[$key] + array( 'country' => $key );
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
