<?php
/**
 * File containing the expAppMarketMoney class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Amounts are integers in the currency's minor unit (cents): no float ever holds money. The seller sets one price in
 * one currency; the buyer is charged in that currency and the payment provider converts (owner decision).
 */
class expAppMarketMoney
{
    /** ISO 4217 currencies without a minor unit, and those with three decimals */
    const ZERO_DECIMAL = array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );
    const THREE_DECIMAL = array( 'BHD', 'JOD', 'KWD', 'OMR', 'TND' );

    public static function decimals( $currency )
    {
        $currency = strtoupper( (string) $currency );
        if ( in_array( $currency, self::ZERO_DECIMAL, true ) )
            return 0;
        if ( in_array( $currency, self::THREE_DECIMAL, true ) )
            return 3;
        return 2;
    }

    public static function validCurrency( $currency )
    {
        return (bool) preg_match( '/^[A-Z]{3}$/', (string) $currency );
    }

    /** @return int minor units of a decimal text ("99", "99.00", "1,234.5") */
    public static function parse( $text, $currency )
    {
        $text = str_replace( array( ',', ' ', "\u{00a0}" ), '', trim( (string) $text ) );
        if ( !preg_match( '/^-?\d+(\.\d+)?$/', $text ) )
            throw new InvalidArgumentException( "not an amount: $text" );
        $decimals = self::decimals( $currency );
        $negative = $text[0] === '-';
        $text = ltrim( $text, '-' );
        $parts = explode( '.', $text ) + array( 1 => '' );
        $fraction = substr( str_pad( $parts[1], $decimals + 1, '0' ), 0, $decimals + 1 );
        $minor = (int) $parts[0] * ( 10 ** $decimals ) + ( $decimals ? (int) substr( $fraction, 0, $decimals ) : 0 );
        if ( (int) substr( $fraction, -1 ) >= 5 )
            $minor++;
        return $negative ? -$minor : $minor;
    }

    /** @return string "99.00" */
    public static function decimal( $minor, $currency )
    {
        $decimals = self::decimals( $currency );
        $minor = (int) $minor;
        $sign = $minor < 0 ? '-' : '';
        $minor = abs( $minor );
        if ( !$decimals )
            return $sign . $minor;
        $unit = 10 ** $decimals;
        return $sign . intdiv( $minor, $unit ) . '.' . str_pad( (string) ( $minor % $unit ), $decimals, '0', STR_PAD_LEFT );
    }

    /** @return string "USD 99.00" */
    public static function format( $minor, $currency )
    {
        return strtoupper( (string) $currency ) . ' ' . self::decimal( $minor, $currency );
    }

    /** @return int $minor * $basisPoints / 10000, rounded half up (half away from zero) */
    public static function percentOf( $minor, $basisPoints )
    {
        $value = (int) $minor * (int) $basisPoints;
        $result = intdiv( abs( $value ) + 5000, 10000 );
        return $value < 0 ? -$result : $result;
    }
}
