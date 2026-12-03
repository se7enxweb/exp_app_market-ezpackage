<?php
/**
 * File containing the expAppMarketInvite class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The invite link that hands a seller record waiting for its owner (user 0) to the owner's account, without a staff
 * step: store staff make it (./console ext:exp_app_market:seller invite <seller id>, or Market admin > Sellers), send it
 * to the owner, and the owner opens it, creates an account or signs in, and the record is theirs (market/invite).
 *
 *   market/invite/<seller id>/<expires>/<token>/<signature>
 *
 * - signed: the signature is an HMAC-SHA256 of the seller id, the expiry and the token with the market's SigningSecret,
 *   checked with hash_equals();
 * - single use: only the SHA-256 of the token is kept on the seller (invite_hash); claiming clears it, and a new invite
 *   replaces the old one;
 * - expiring: invite_expires ([Sellers] InviteDays, 14 by default);
 * - only for a record without an owner, and only for an account without a seller record of its own in the store.
 *
 * Claiming gives the account the role "App Market Seller" (market/sell, buy, read), made by the invite command when the
 * installation has no such role, so the owner reaches the seller area at once.
 */
class expAppMarketInvite
{
    const ROLE = 'App Market Seller';

    /** @return int days an invite is valid */
    public static function days()
    {
        return max( 1, min( 90, (int) expAppMarket::setting( 'Sellers', 'InviteDays', 14 ) ) );
    }

    public static function signature( $sellerID, $expires, $token, $secret )
    {
        if ( (string) $secret === '' )
            throw new expAppMarketException( 'The market has no signing secret ([Secrets] SigningSecret).', 500 );
        return hash_hmac( 'sha256', 'expmkt-invite-v1:' . (int) $sellerID . ':' . (int) $expires . ':' . (string) $token, (string) $secret );
    }

    /** @return string the market's signing secret; made (32 random bytes, in expSecrets) when an installation has none */
    public static function secret()
    {
        $secret = expAppMarket::secret( 'SigningSecret' );
        if ( $secret !== '' || !expAppMarket::booted() || !class_exists( 'expSecrets' ) )
            return $secret;
        $name = (string) expAppMarket::setting( 'Secrets', 'SigningSecret', '' );
        if ( $name === '' )
            return '';
        expSecrets::set( $name, bin2hex( random_bytes( 32 ) ), 'exp_app_market', 'The App Market\'s signing secret (signed download and invite links)' );
        return (string) expSecrets::get( $name );
    }

    /**
     * Makes a new invite for a seller record waiting for its owner (replaces an open one) and stores its hash.
     * @return array url (absolute), path, expires
     */
    public static function create( expAppMarketSeller $seller, $staffUserID, $days = null )
    {
        if ( (int) $seller->attribute( 'user_id' ) )
            throw new expAppMarketException( 'Seller ' . (int) $seller->attribute( 'id' ) . ' belongs to an account already; an invite is for a record waiting for its owner.' );
        $days = $days !== null ? max( 1, min( 90, (int) $days ) ) : self::days();
        $expires = expAppMarket::now() + $days * 86400;
        $token = expAppMarket::token( 24 );
        $path = self::path( (int) $seller->attribute( 'id' ), $expires, $token, self::secret() );
        $seller->setAttribute( 'invite_hash', hash( 'sha256', $token ) );
        $seller->setAttribute( 'invite_expires', $expires );
        $seller->save();
        expAppMarketEvent::add( 'seller_invite', array( 'seller_id' => (int) $seller->attribute( 'id' ), 'user_id' => (int) $staffUserID,
                                                        'data' => 'invite made, valid until ' . gmdate( 'Y-m-d H:i', $expires ) . ' UTC' ) );
        return array( 'url' => expAppMarket::publicURL() . '/' . $path, 'path' => $path, 'expires' => $expires );
    }

    /** @return string the path of an invite (without host) */
    public static function path( $sellerID, $expires, $token, $secret )
    {
        return 'market/invite/' . (int) $sellerID . '/' . (int) $expires . '/' . rawurlencode( (string) $token ) . '/' . self::signature( $sellerID, $expires, $token, $secret );
    }

    /**
     * Checks an invite against its seller.
     * @return string '' when it may be claimed, else why not (for the visitor)
     */
    public static function check( $seller, $expires, $token, $sig, $secret = null, $now = null )
    {
        $now = $now ?? expAppMarket::now();
        if ( !$seller instanceof expAppMarketSeller )
            return 'This invite link is not valid.';
        if ( !preg_match( '/^[0-9a-f]{64}$/', (string) $sig ) || !preg_match( '/^[A-Za-z0-9_-]{16,64}$/', (string) $token )
             || !hash_equals( self::signature( (int) $seller->attribute( 'id' ), (int) $expires, (string) $token, $secret ?? self::secret() ), (string) $sig ) )
            return 'This invite link is not valid. Check that the whole link was opened, or ask the store for a new one.';
        if ( (int) $seller->attribute( 'user_id' ) )
            return 'This invite link was used already: the seller account is set up. Sign in with the account that opened it.';
        if ( (int) $expires < $now || (int) $seller->attribute( 'invite_expires' ) < $now )
            return 'This invite link has expired. Ask the store for a new one.';
        if ( !hash_equals( (string) $seller->attribute( 'invite_hash' ), hash( 'sha256', (string) $token ) ) )
            return 'This invite link was replaced by a newer one or was used already. Use the newest link, or ask the store for a new one.';
        return '';
    }

    /** Hands the seller record to a user (single use), gives the user the seller role, and records it. */
    public static function claim( expAppMarketSeller $seller, $userID )
    {
        $userID = (int) $userID;
        if ( !$userID )
            throw new expAppMarketException( 'Sign in first.', 403 );
        $other = expAppMarketSeller::fetchByUser( $userID );
        if ( $other && (int) $other->attribute( 'id' ) !== (int) $seller->attribute( 'id' ) )
            throw new expAppMarketException( 'This account has a seller profile of its own already. Sign in with another account, or ask the store to move the app to your profile.', 409 );
        $seller->setAttribute( 'user_id', $userID );
        if ( preg_match( '/^S0?$/', (string) $seller->attribute( 'invoice_prefix' ) ) )
            $seller->setAttribute( 'invoice_prefix', 'S' . $userID );
        $seller->setAttribute( 'invite_hash', '' );
        $seller->setAttribute( 'invite_expires', 0 );
        $seller->save();
        self::grantRole( $userID );
        expAppMarketEvent::add( 'seller_owner', array( 'seller_id' => (int) $seller->attribute( 'id' ), 'user_id' => $userID, 'data' => 'claimed by invite: user 0 -> ' . $userID ) );
        return $seller;
    }

    /** @return eZRole the role of sellers (market/sell, buy, read), made when missing */
    public static function role()
    {
        $role = eZRole::fetchByName( self::ROLE );
        if ( $role )
            return $role;
        $role = eZRole::create( self::ROLE );
        $role->store();
        foreach ( array( 'sell', 'buy', 'read' ) as $function )
            $role->appendPolicy( 'market', $function );
        $role->store();
        return $role;
    }

    /** Gives a user the seller role (once) and expires the cached policies, so the seller area opens at once. */
    public static function grantRole( $userID )
    {
        $role = self::role();
        $assigned = eZDB::instance()->arrayQuery( 'SELECT id FROM ezuser_role WHERE role_id = ' . (int) $role->attribute( 'id' ) . ' AND contentobject_id = ' . (int) $userID );
        if ( !$assigned )
            $role->assignToUser( (int) $userID );
        if ( class_exists( 'eZUser' ) && method_exists( 'eZUser', 'purgeUserCacheByUserId' ) )
            eZUser::purgeUserCacheByUserId( (int) $userID );
        eZRole::expireCache();
    }
}
