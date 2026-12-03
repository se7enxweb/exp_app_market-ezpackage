<?php
/**
 * File containing the expAppMarketPartner class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Partner levels (owner follow-ups 3, 5, 6, 9, 10). The market does not invent prices or levels: the levels and their
 * order come from appmarket.ini [Partner] Levels[] (as published on https://exponential.earth/partner: student, now,
 * starter, basic, professional, silver, gold, platinum), and a seller's active level and its end come from the partner
 * subscriptions:
 *
 *   [Partner] Source=manual   staff confirm the level and its end date from the subscription (Market admin > Sellers)
 *   [Partner] Source=remote   a JSON endpoint of the program's shop answers for a user id or e-mail address:
 *                             {"level": "gold", "active_until": 1798761600}; signed with the RemoteSecret (HMAC-SHA256
 *                             of "<store>:<email>:<time>", header X-Exp-Signature), checked daily by the timer
 *
 * Benefits by level: a lower commission ([Commission] LevelPercent[<level>], 15 % unless set), featured placement on
 * Discover ([Partner] FeaturedLevels[]), and faster human review ([Partner] ReviewDays[<level>]).
 */
class expAppMarketPartner
{
    /** @return string[] level identifier => name, lowest first */
    public static function levels()
    {
        $levels = (array) expAppMarket::setting( 'Partner', 'Levels', array() );
        $out = array();
        foreach ( $levels as $id => $name )
            $out[is_int( $id ) ? strtolower( (string) $name ) : (string) $id] = (string) $name;
        return $out;
    }

    public static function levelName( $level )
    {
        $levels = self::levels();
        return $level === '' ? '' : ( $levels[$level] ?? ucfirst( (string) $level ) );
    }

    /** @return int position of a level (0 lowest), -1 unknown */
    public static function rank( $level )
    {
        $pos = array_search( (string) $level, array_keys( self::levels() ), true );
        return $pos === false ? -1 : (int) $pos;
    }

    public static function featured( $level )
    {
        return in_array( (string) $level, (array) expAppMarket::setting( 'Partner', 'FeaturedLevels', array() ), true );
    }

    /** @return int the days the human review of a paid release should take for a level */
    public static function reviewDays( $level )
    {
        $days = (array) expAppMarket::setting( 'Partner', 'ReviewDays', array() );
        return (int) ( $days[$level] ?? expAppMarket::setting( 'Partner', 'DefaultReviewDays', 10 ) );
    }

    /**
     * Asks the program's shop for a seller's level (Source=remote); manual sources keep what staff entered.
     * @return array|null level, active_until, or null when the source is manual or did not answer
     */
    public static function lookup( $email )
    {
        if ( strtolower( (string) expAppMarket::setting( 'Partner', 'Source', 'manual' ) ) !== 'remote' )
            return null;
        $url = (string) expAppMarket::setting( 'Partner', 'RemoteURL', '' );
        $secret = expAppMarket::secret( 'PartnerSecret' );
        if ( $url === '' || $secret === '' )
            return null;
        $time = expAppMarket::now();
        $signature = hash_hmac( 'sha256', expAppMarket::store() . ':' . strtolower( (string) $email ) . ':' . $time, $secret );
        try
        {
            $data = expAppMarketHttp::json( 'GET', $url . ( strpos( $url, '?' ) === false ? '?' : '&' )
                                                  . http_build_query( array( 'program' => expAppMarket::partnerProgram(), 'email' => $email, 'time' => $time ) ),
                                            array( 'X-Exp-Signature: ' . $signature, 'Accept: application/json' ) );
        }
        catch ( expAppMarketException $e )
        {
            return null;
        }
        $level = strtolower( (string) ( $data['level'] ?? '' ) );
        if ( $level !== '' && self::rank( $level ) < 0 )
            return null;
        return array( 'level' => $level, 'active_until' => (int) ( $data['active_until'] ?? 0 ) );
    }

    /**
     * The daily partner check: refreshes remote levels, stops sales of sellers whose subscription ended and hides
     * their apps after the grace days. Existing buyers keep everything.
     * @return array checked, hidden (app ids), ended (seller ids)
     */
    public static function check()
    {
        $now = expAppMarket::now();
        $result = array( 'checked' => 0, 'hidden' => array(), 'ended' => array() );
        foreach ( expAppMarketSeller::fetchWhere( array( 'store' => expAppMarket::store() ), null, 0, 10000 ) as $seller )
        {
            $result['checked']++;
            $found = self::lookup( (string) $seller->attribute( 'email' ) );
            if ( $found )
            {
                $seller->setAttribute( 'partner_level', $found['level'] );
                $seller->setAttribute( 'partner_until', $found['active_until'] );
            }
            $seller->setAttribute( 'partner_checked', $now );
            $seller->save();
            $until = (int) $seller->attribute( 'partner_until' );
            // a seller whose partner requirement staff waived keeps selling without a subscription
            if ( $seller->partnerActive() || !$until || $seller->partnerWaived() )
                continue;
            $result['ended'][] = (int) $seller->attribute( 'id' );
            if ( $until + expAppMarket::partnerGraceDays() * 86400 > $now )
                continue;
            foreach ( expAppMarketApp::fetchWhere( array( 'seller_id' => (int) $seller->attribute( 'id' ), 'state' => 'listed' ), null, 0, 1000 ) as $app )
            {
                $app->setAttribute( 'state', 'hidden' );
                $app->setAttribute( 'hidden_reason', 'The seller\'s partner subscription ended.' );
                $app->save();
                $result['hidden'][] = (int) $app->attribute( 'id' );
            }
        }
        return $result;
    }
}
