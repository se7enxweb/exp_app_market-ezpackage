<?php
/**
 * File containing the expAppMarketVies class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The check of an EU VAT id in VIES, the European Commission's VAT Information Exchange System, at checkout: only a
 * VAT id VIES confirms makes a buyer in the EU a business (reverse charge); an id VIES rejects stops the checkout with
 * a clear message (the buyer removes it and pays as a consumer, or corrects it).
 *
 * The answers are kept in expmkt_vatcheck (the id, the answer, the time; no name or address of the business): a valid
 * id for [Vies] ValidDays (30), an invalid one for InvalidHours (24).
 *
 * VIES down (fail-open with a record): when VIES or the member state's service does not answer (timeout,
 * MS_UNAVAILABLE, SERVICE_UNAVAILABLE ...), an id of the right form is accepted as a business id, so a buyer is never
 * kept from paying by an outage of the Commission's service; the answer "unchecked" is kept for UncheckedMinutes (60)
 * only, and every such case is written to the market's event record (type vies_unavailable) and the error log, so
 * store staff can check the id later. [Vies] FailOpen=disabled refuses the checkout instead.
 *
 * Ids outside the EU (GB, CH, NO ...) are not checked: VIES knows only EU ids; their rules do not depend on it.
 * Greece is "EL" in VIES and "GR" as a country.
 */
class expAppMarketVies extends expAppMarketObject
{
    const URL = 'https://ec.europa.eu/taxation_customs/vies/rest-api/ms/%s/vat/%s';

    public static function definition()
    {
        return self::tableDefinition( 'expmkt_vatcheck', __CLASS__ );
    }

    /**
     * @return array|null array( prefix, number ) of a VAT id of an EU country (prefix in VIES form, EL for Greece), null
     *                    when the text is not of that form; $country is the buyer's country (GR or EL for Greece)
     */
    public static function split( $vatId, $country = '' )
    {
        $id = strtoupper( preg_replace( '/[\s.\-\/]/', '', (string) $vatId ) );
        $country = strtoupper( (string) $country );
        $prefix = $country === 'GR' ? 'EL' : $country;
        if ( preg_match( '/^([A-Z]{2})([0-9A-Z+*]{8,12})$/', $id, $m ) && ( $m[1] === $prefix || ( $prefix === '' && in_array( $m[1] === 'EL' ? 'GR' : $m[1], expAppMarketTax::EU, true ) ) ) )
            return array( $m[1], $m[2] );
        // the number alone, for the buyer's EU country
        if ( $prefix !== '' && in_array( $prefix === 'EL' ? 'GR' : $prefix, expAppMarketTax::EU, true ) && preg_match( '/^[0-9A-Z+*]{8,12}$/', $id ) )
            return array( $prefix, $id );
        return null;
    }

    /**
     * Checks a VAT id of a buyer in an EU country.
     * @return array state (valid, invalid, unchecked, malformed, not_eu), business (bool: the buyer counts as a
     *               business), id (normalised), message (for the buyer when not a business)
     */
    public static function check( $vatId, $country )
    {
        $country = strtoupper( (string) $country );
        $vatId = trim( (string) $vatId );
        if ( $vatId === '' )
            return array( 'state' => 'none', 'business' => false, 'id' => '', 'message' => '' );
        if ( !in_array( $country, expAppMarketTax::EU, true ) )
            return array( 'state' => 'not_eu', 'business' => true, 'id' => strtoupper( preg_replace( '/\s+/', '', $vatId ) ), 'message' => '' );
        $parts = self::split( $vatId, $country );
        if ( !$parts )
            return array( 'state' => 'malformed', 'business' => false, 'id' => $vatId,
                          'message' => 'The VAT id does not have the form of a VAT id of ' . $country . ' (for example ' . ( $country === 'GR' ? 'EL' : $country ) . '123456789). Correct it, or leave it empty to buy as a consumer.' );
        $id = $parts[0] . $parts[1];
        $cached = self::cached( $id );
        $state = $cached !== null ? $cached : self::ask( $parts[0], $parts[1] );
        if ( $cached === null )
            self::remember( $id, $state );
        if ( $state === 'valid' )
            return array( 'state' => 'valid', 'business' => true, 'id' => $id, 'message' => '' );
        if ( $state === 'invalid' )
            return array( 'state' => 'invalid', 'business' => false, 'id' => $id,
                          'message' => 'The EU VAT information exchange (VIES) does not know the VAT id ' . $id . '. Correct it, or leave it empty to buy as a consumer.' );
        // VIES did not answer
        if ( $cached === null )
        {
            if ( class_exists( 'expAppMarketEvent' ) && expAppMarket::booted() )
                expAppMarketEvent::add( 'vies_unavailable', array( 'data' => 'VAT id ' . $id . ' accepted unchecked' . ( self::failOpen() ? '' : ' (refused: FailOpen disabled)' ) ) );
            if ( class_exists( 'eZDebug', false ) )
                eZDebug::writeWarning( "VIES did not answer for $id; " . ( self::failOpen() ? 'accepted unchecked (fail-open)' : 'refused' ), 'exp_app_market' );
        }
        if ( self::failOpen() )
            return array( 'state' => 'unchecked', 'business' => true, 'id' => $id, 'message' => '' );
        return array( 'state' => 'unchecked', 'business' => false, 'id' => $id,
                      'message' => 'The EU VAT information exchange (VIES) cannot check VAT ids right now. Try again later, or leave the VAT id empty to buy as a consumer.' );
    }

    public static function failOpen()
    {
        return expAppMarket::enabled( 'Vies', 'FailOpen', true );
    }

    /** @return string valid, invalid or unchecked: VIES's answer for a VAT id */
    public static function ask( $prefix, $number )
    {
        try
        {
            list( $status, , $text ) = expAppMarketHttp::request( 'GET', sprintf( (string) expAppMarket::setting( 'Vies', 'URL', self::URL ), rawurlencode( $prefix ), rawurlencode( $number ) ),
                                                                  array( 'Accept: application/json' ), null, (int) expAppMarket::setting( 'Vies', 'Timeout', 10 ) );
        }
        catch ( expAppMarketException $e )
        {
            return 'unchecked';
        }
        $data = json_decode( (string) $text, true );
        if ( $status !== 200 || !is_array( $data ) || !array_key_exists( 'isValid', $data ) )
            return 'unchecked';
        $error = strtoupper( (string) ( $data['userError'] ?? '' ) );
        if ( $data['isValid'] === true )
            return 'valid';
        // an answer of the member state ("INVALID", "INVALID_INPUT") is final; anything else means VIES could not ask
        return in_array( $error, array( '', 'INVALID', 'INVALID_INPUT' ), true ) ? 'invalid' : 'unchecked';
    }

    /** @return string|null the kept answer for an id while it is fresh */
    protected static function cached( $id )
    {
        if ( !expAppMarket::booted() )
            return null;
        $row = self::fetchOne( array( 'vat_id' => (string) $id ) );
        if ( !$row )
            return null;
        $age = expAppMarket::now() - (int) $row->attribute( 'checked' );
        $state = (string) $row->attribute( 'state' );
        $ttl = array( 'valid' => 86400 * (int) expAppMarket::setting( 'Vies', 'ValidDays', 30 ),
                      'invalid' => 3600 * (int) expAppMarket::setting( 'Vies', 'InvalidHours', 24 ),
                      'unchecked' => 60 * (int) expAppMarket::setting( 'Vies', 'UncheckedMinutes', 60 ) );
        return isset( $ttl[$state] ) && $age < $ttl[$state] ? $state : null;
    }

    protected static function remember( $id, $state )
    {
        if ( !expAppMarket::booted() )
            return;
        $row = self::fetchOne( array( 'vat_id' => (string) $id ) ) ?: new self( array( 'vat_id' => (string) $id ) );
        $row->setAttribute( 'state', (string) $state );
        $row->setAttribute( 'checked', expAppMarket::now() );
        $row->save();
    }
}
