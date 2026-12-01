<?php
/**
 * File containing the expAppMarketHttp class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The HTTP client of the payment providers and the registry API: curl, a timeout, no redirects followed. The tests
 * replace it with expAppMarketHttp::$transport, a callable( $method, $url, $headers, $body ) returning
 * array( status, headers, body ).
 */
class expAppMarketHttp
{
    /** @var callable|null */
    public static $transport = null;

    /**
     * @param string $method
     * @param string $url
     * @param string[] $headers "Name: value" lines
     * @param string|null $body
     * @return array( int status, array headers (lower-case name => value), string body )
     */
    public static function request( $method, $url, array $headers = array(), $body = null, $timeout = 20 )
    {
        if ( self::$transport )
            return call_user_func( self::$transport, strtoupper( $method ), $url, $headers, $body );
        if ( !preg_match( '{^https?://}i', (string) $url ) )
            throw new expAppMarketException( 'Not an HTTP URL.', 500 );
        $responseHeaders = array();
        $ch = curl_init( $url );
        curl_setopt_array( $ch, array(
            CURLOPT_CUSTOMREQUEST => strtoupper( $method ),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => (int) $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => array_merge( array( 'User-Agent: exp_app_market/1.0' ), $headers ),
            CURLOPT_HEADERFUNCTION => function ( $ch, $line ) use ( &$responseHeaders )
            {
                $parts = explode( ':', $line, 2 );
                if ( count( $parts ) === 2 )
                    $responseHeaders[strtolower( trim( $parts[0] ) )] = trim( $parts[1] );
                return strlen( $line );
            },
        ) );
        if ( $body !== null )
            curl_setopt( $ch, CURLOPT_POSTFIELDS, $body );
        $out = curl_exec( $ch );
        $status = (int) curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
        $error = curl_error( $ch );
        if ( PHP_VERSION_ID < 80000 )
            curl_close( $ch );
        if ( $out === false )
            throw new expAppMarketException( 'The payment service did not answer: ' . $error, 502 );
        return array( $status, $responseHeaders, (string) $out );
    }

    /** @return array the JSON answer; throws on a non-2xx status with the service's message */
    public static function json( $method, $url, array $headers = array(), $body = null )
    {
        list( $status, , $text ) = self::request( $method, $url, $headers, $body );
        $data = json_decode( $text, true );
        if ( $status < 200 || $status >= 300 )
        {
            $message = '';
            if ( is_array( $data ) )
            {
                if ( isset( $data['error']['message'] ) )
                    $message = (string) $data['error']['message'];
                elseif ( isset( $data['message'] ) )
                    $message = (string) $data['message'];
                elseif ( isset( $data['error_description'] ) )
                    $message = (string) $data['error_description'];
            }
            throw new expAppMarketException( "The payment service answered $status" . ( $message !== '' ? ": $message" : '' ), 502 );
        }
        return is_array( $data ) ? $data : array();
    }
}
