<?php
/**
 * File containing the expAppMarketIssuer classes.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Makes, extends and revokes the registry license keys of purchases (the registry's exppkg_license_key: only the key's
 * SHA-256 is stored there; the key is shown and mailed once). appmarket.ini [Registry] Issuer:
 *
 *   local    exp_package_registry runs in this installation: expPackageRegistryLicenseKey directly
 *   remote   the registry runs elsewhere (packages.exponential.earth next to appstore.exponential.earth): its
 *            market endpoint (market/registrykeys, exp_app_market with [Registry] Role=registry on the registry's
 *            site) with an HMAC-SHA256 signature of the body and the time under [Secrets] RegistrySecret
 *   none     no keys (a store without paid apps)
 */
abstract class expAppMarketIssuer
{
    /** @var expAppMarketIssuer|null the tests set their own */
    public static $instance = null;

    /** @return expAppMarketIssuer */
    public static function instance()
    {
        if ( self::$instance )
            return self::$instance;
        switch ( strtolower( (string) expAppMarket::setting( 'Registry', 'Issuer', 'local' ) ) )
        {
            case 'remote':
                return self::$instance = new expAppMarketRemoteIssuer();
            case 'none':
                return self::$instance = new expAppMarketNullIssuer();
        }
        return self::$instance = new expAppMarketLocalIssuer();
    }

    /** @return string the registry's host, for composer config http-basic.<host> */
    public static function host()
    {
        $host = (string) expAppMarket::setting( 'Registry', 'Host', '' );
        if ( $host === '' && class_exists( 'expPackageRegistry' ) && method_exists( 'expPackageRegistry', 'host' ) )
            $host = (string) expPackageRegistry::host();
        return $host;
    }

    /**
     * @return array ref (the key's id in the registry), prefix, key (clear text), registry (host)
     */
    abstract public function create( $packageName, $userID, $expires, $label );

    abstract public function setExpiry( $ref, $expires );

    abstract public function revoke( $ref );
}

class expAppMarketLocalIssuer extends expAppMarketIssuer
{
    protected function assertRegistry()
    {
        if ( !class_exists( 'expPackageRegistryLicenseKey' ) )
            throw new expAppMarketException( 'The package registry is not in this installation; set [Registry] Issuer=remote.', 500 );
    }

    public function create( $packageName, $userID, $expires, $label )
    {
        $this->assertRegistry();
        // a bundle names several packages, comma separated: each becomes part of the key's scope
        list( $row, $key ) = expPackageRegistryLicenseKey::create( explode( ',', (string) $packageName ), $label, (int) $userID, (int) $expires );
        return array( 'ref' => (string) $row->attribute( 'id' ), 'prefix' => (string) $row->attribute( 'key_prefix' ), 'key' => $key, 'registry' => self::host() );
    }

    public function setExpiry( $ref, $expires )
    {
        $this->assertRegistry();
        $row = expPackageRegistryLicenseKey::fetch( (int) $ref );
        if ( $row )
        {
            $row->setAttribute( 'expires', (int) $expires );
            $row->store();
        }
    }

    public function revoke( $ref )
    {
        $this->assertRegistry();
        $row = expPackageRegistryLicenseKey::fetch( (int) $ref );
        if ( $row && !(int) $row->attribute( 'revoked' ) )
            $row->revoke();
    }

    /** The registry side of the remote issuer: answers a signed request (market/registrykeys). */
    public static function serve( array $request )
    {
        $issuer = new self();
        switch ( $request['action'] ?? '' )
        {
            case 'create':
                return $issuer->create( (string) $request['package'], (int) $request['user'], (int) $request['expires'], (string) $request['label'] );
            case 'expiry':
                $issuer->setExpiry( (string) $request['ref'], (int) $request['expires'] );
                return array( 'ok' => true );
            case 'revoke':
                $issuer->revoke( (string) $request['ref'] );
                return array( 'ok' => true );
        }
        throw new expAppMarketException( 'Unknown action.', 400 );
    }
}

class expAppMarketRemoteIssuer extends expAppMarketIssuer
{
    /** @return string the signature header value of a body: t=<time>,v1=<hmac> */
    public static function sign( $body, $secret, $time )
    {
        return 't=' . (int) $time . ',v1=' . hash_hmac( 'sha256', (int) $time . '.' . $body, (string) $secret );
    }

    public static function verify( $body, $header, $secret, $now = null )
    {
        if ( !preg_match( '/^t=(\d+),v1=([0-9a-f]{64})$/', (string) $header, $m ) || (string) $secret === '' )
            return false;
        if ( abs( ( $now ?? expAppMarket::now() ) - (int) $m[1] ) > 300 )
            return false;
        return hash_equals( hash_hmac( 'sha256', $m[1] . '.' . $body, (string) $secret ), $m[2] );
    }

    protected function call( array $request )
    {
        $url = (string) expAppMarket::setting( 'Registry', 'KeyURL', '' );
        $secret = expAppMarket::secret( 'RegistrySecret' );
        if ( $url === '' || $secret === '' )
            throw new expAppMarketException( 'The registry\'s key endpoint is not configured ([Registry] KeyURL, [Secrets] RegistrySecret).', 500 );
        $body = json_encode( $request, JSON_UNESCAPED_SLASHES );
        return expAppMarketHttp::json( 'POST', $url, array( 'Content-Type: application/json',
                                                             'X-Exp-Market-Signature: ' . self::sign( $body, $secret, expAppMarket::now() ) ), $body );
    }

    public function create( $packageName, $userID, $expires, $label )
    {
        $answer = $this->call( array( 'action' => 'create', 'package' => $packageName, 'user' => (int) $userID, 'expires' => (int) $expires, 'label' => $label ) );
        if ( empty( $answer['key'] ) || empty( $answer['ref'] ) )
            throw new expAppMarketException( 'The registry did not make a key.', 502 );
        return array( 'ref' => (string) $answer['ref'], 'prefix' => (string) ( $answer['prefix'] ?? substr( $answer['key'], 0, 10 ) ),
                      'key' => (string) $answer['key'], 'registry' => (string) ( $answer['registry'] ?? self::host() ) );
    }

    public function setExpiry( $ref, $expires )
    {
        $this->call( array( 'action' => 'expiry', 'ref' => (string) $ref, 'expires' => (int) $expires ) );
    }

    public function revoke( $ref )
    {
        $this->call( array( 'action' => 'revoke', 'ref' => (string) $ref ) );
    }
}

class expAppMarketNullIssuer extends expAppMarketIssuer
{
    public function create( $packageName, $userID, $expires, $label )
    {
        throw new expAppMarketException( 'This store issues no license keys ([Registry] Issuer=none).', 500 );
    }

    public function setExpiry( $ref, $expires )
    {
    }

    public function revoke( $ref )
    {
    }
}
