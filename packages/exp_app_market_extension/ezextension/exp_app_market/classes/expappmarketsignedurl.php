<?php
/**
 * File containing the expAppMarketSignedURL class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Signed, expiring download links for manual downloads (owner decision 28: composer/git with the license key for
 * installs, signed expiring URLs for manual downloads):
 *
 *   market/download/<license id>/<version>/(expires)/<unix time>/(user)/<buyer id>/(sig)/<HMAC-SHA256>
 *
 * The signature covers the license, the version, the buyer and the expiry, with the market's SigningSecret
 * (appmarket.ini [Secrets] SigningSecret names the expSecrets entry). The view checks it with hash_equals() and that
 * the license is still active, so a revoked license stops its links at once.
 */
class expAppMarketSignedURL
{
    public static function signature( $licenseID, $version, $userID, $expires, $secret )
    {
        if ( (string) $secret === '' )
            throw new expAppMarketException( 'The market has no signing secret ([Secrets] SigningSecret).', 500 );
        $text = 'expmkt-dl-v1:' . (int) $licenseID . ':' . (string) $version . ':' . (int) $userID . ':' . (int) $expires;
        return hash_hmac( 'sha256', $text, (string) $secret );
    }

    /** @return string the path (without host) of a download link valid for $ttl seconds */
    public static function path( $licenseID, $version, $userID, $ttl, $secret, $now = null )
    {
        $expires = ( $now ?? expAppMarket::now() ) + max( 60, (int) $ttl );
        $sig = self::signature( $licenseID, $version, $userID, $expires, $secret );
        return 'market/download/' . (int) $licenseID . '/' . rawurlencode( (string) $version ) . '/(expires)/' . $expires
             . '/(user)/' . (int) $userID . '/(sig)/' . $sig;
    }

    /** @return string '' when valid, else why not */
    public static function check( $licenseID, $version, $userID, $expires, $sig, $secret, $now = null )
    {
        $now = $now ?? expAppMarket::now();
        if ( (int) $expires < $now )
            return 'This download link has expired. Open your account for a new one.';
        if ( !preg_match( '/^[0-9a-f]{64}$/', (string) $sig ) )
            return 'This download link is not valid.';
        if ( !hash_equals( self::signature( $licenseID, $version, $userID, $expires, $secret ), (string) $sig ) )
            return 'This download link is not valid.';
        return '';
    }
}
