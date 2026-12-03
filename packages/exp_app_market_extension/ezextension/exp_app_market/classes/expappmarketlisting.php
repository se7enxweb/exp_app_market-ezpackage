<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * Listing requests: how a package gets into the App Store's allow list (exp_app_store appstore.ini [DisplayRules]
 * ApprovedPackages[]). A signed-in user asks for a package (market/listing); the store's staff review it (type, status,
 * code, tests) and record the outcome on the Requests tab of the market's administration; only the owner approves,
 * by adding the package to ApprovedPackages[]; then the package shows.
 *
 * The queue is kept in the market's event record (expmkt_event): a request is an event of type listing_request
 * (data: JSON package, note), each step an event of type listing_step whose ref_id is the request (data: JSON state,
 * note). No table of its own. States: requested, reviewed (the review is done, its findings in the note), approved
 * (the owner approved; the package goes on the allow list), refused.
 */
class expAppMarketListing
{
    const STATES = array( 'requested', 'reviewed', 'approved', 'refused' );

    /** The checks of the review, each one a line of the staff's note */
    const CHECKS = array( 'type' => 'type is exponential-extension', 'status' => 'official status Supported or Approved stated in the package',
                          'code' => 'code read (no known-bad patterns, PHP syntax on the supported PHP versions)', 'tests' => 'tests run and pass' );

    /**
     * The package name a user typed, lower case, or null when it is not vendor/name.
     */
    public static function packageName( $text )
    {
        $name = strtolower( trim( (string) $text ) );
        return strlen( $name ) <= 128 && preg_match( '#^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$#', $name ) ? $name : null;
    }

    /** A note as it is kept: plain text, at most 600 characters */
    public static function note( $text )
    {
        $text = trim( preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', (string) $text ) );
        return mb_substr( $text, 0, 600 );
    }

    /**
     * The requests with their current state, newest first: list of hash id, package, note, user_id, created, state,
     * steps (list of hash state, note, user_id, created). $events: rows (arrays) of the event record, for the tests;
     * null reads the record.
     */
    public static function all( $events = null )
    {
        if ( $events === null )
        {
            $events = array();
            foreach ( expAppMarketEvent::fetchWhere( array( 'type' => array( array( 'listing_request', 'listing_step' ) ) ), array( 'id' => 'asc' ), 0, 2000 ) as $row )
            {
                $events[] = array( 'id' => (int) $row->attribute( 'id' ), 'type' => (string) $row->attribute( 'type' ), 'ref_id' => (int) $row->attribute( 'ref_id' ),
                                   'user_id' => (int) $row->attribute( 'user_id' ), 'created' => (int) $row->attribute( 'created' ), 'data' => (string) $row->attribute( 'data' ) );
            }
        }
        usort( $events, function ( $a, $b ) { return (int) $a['id'] - (int) $b['id']; } );
        $requests = array();
        foreach ( $events as $event )
        {
            $data = json_decode( (string) $event['data'], true );
            $data = is_array( $data ) ? $data : array();
            if ( $event['type'] === 'listing_request' && isset( $data['package'] ) )
            {
                $requests[(int) $event['id']] = array( 'id' => (int) $event['id'], 'package' => (string) $data['package'],
                    'note' => isset( $data['note'] ) ? (string) $data['note'] : '', 'user_id' => (int) $event['user_id'],
                    'created' => (int) $event['created'], 'state' => 'requested', 'steps' => array() );
            }
            elseif ( $event['type'] === 'listing_step' && isset( $requests[(int) $event['ref_id']], $data['state'] )
                     && in_array( $data['state'], self::STATES, true ) )
            {
                $requests[(int) $event['ref_id']]['state'] = (string) $data['state'];
                $requests[(int) $event['ref_id']]['steps'][] = array( 'state' => (string) $data['state'], 'note' => isset( $data['note'] ) ? (string) $data['note'] : '',
                                                                      'user_id' => (int) $event['user_id'], 'created' => (int) $event['created'] );
            }
        }
        return array_reverse( array_values( $requests ) );
    }

    /** The open request (requested or reviewed) of a package, or null */
    public static function open( $package, array $requests )
    {
        foreach ( $requests as $request )
        {
            if ( $request['package'] === $package && in_array( $request['state'], array( 'requested', 'reviewed' ), true ) )
                return $request;
        }
        return null;
    }

    /**
     * A user asks for a package to be listed. One open request per package: a second one is refused.
     *
     * @return int the request's id
     * @throws expAppMarketException
     */
    public static function submit( $packageText, $noteText, $userID )
    {
        $package = self::packageName( $packageText );
        if ( $package === null )
            throw new expAppMarketException( 'Name the package as vendor/name, for example se7enxweb/ticketsystem.' );
        if ( !(int) $userID )
            throw new expAppMarketException( 'Sign in to ask for a package.', 403 );
        if ( self::open( $package, self::all() ) )
            throw new expAppMarketException( 'There is already an open request for ' . $package . '.' );
        $note = self::note( $noteText );
        $event = expAppMarketEvent::add( 'listing_request', array( 'user_id' => (int) $userID,
            'data' => json_encode( array( 'package' => $package, 'note' => mb_substr( $note, 0, 800 ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
        $id = (int) $event->attribute( 'id' );
        if ( class_exists( 'expAppMarketSupport' ) )
        {
            expAppMarketSupport::staffTicket( 'appmarket-listing-' . $id, 'Listing request: ' . $package,
                'A request to list ' . $package . " in the App Store.\n\n" . ( $note !== '' ? "Note: $note\n\n" : '' )
                . "Review it (type, status, code, tests) on the App Market's Requests tab; only the owner approves it, by adding the package to"
                . ' appstore.ini [DisplayRules] ApprovedPackages[].' );
        }
        return $id;
    }

    /**
     * The staff record a step of a request: reviewed, approved (after the owner's approval) or refused.
     *
     * @throws expAppMarketException
     */
    public static function step( $requestID, $state, $noteText, $userID )
    {
        if ( !in_array( $state, array( 'reviewed', 'approved', 'refused' ), true ) )
            throw new expAppMarketException( 'Unknown state.' );
        $found = null;
        foreach ( self::all() as $request )
        {
            if ( $request['id'] === (int) $requestID )
                $found = $request;
        }
        if ( !$found )
            throw new expAppMarketException( 'No such request.' );
        if ( in_array( $found['state'], array( 'approved', 'refused' ), true ) )
            throw new expAppMarketException( 'This request is closed (' . $found['state'] . ').' );
        expAppMarketEvent::add( 'listing_step', array( 'ref_id' => (int) $requestID, 'user_id' => (int) $userID,
            'data' => json_encode( array( 'state' => $state, 'note' => self::note( $noteText ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
        return $state;
    }

    /**
     * What the App Store (when it runs here) says of a package now: hash shown, rule, reason, status, type, approved.
     * Empty without exp_app_store.
     */
    public static function storeCheck( $package )
    {
        if ( !class_exists( 'expAppStoreDisplayRules' ) || !class_exists( 'expAppStoreSources' ) )
            return array();
        $catalogue = expAppStoreSources::catalogue();
        $app = isset( $catalogue[$package] ) ? $catalogue[$package] : null;
        if ( !$app )
        {
            $latest = expAppStoreSources::latest( $package );
            $app = $latest ? array( 'name' => $package, 'type' => (string) ( $latest['type'] ?? '' ), 'status' => (string) ( $latest['status'] ?? '' ),
                                    'replaced_by' => (string) ( $latest['replaced_by'] ?? '' ) ) : array( 'name' => $package );
        }
        $decision = expAppStoreDisplayRules::decide( $app );
        return array( 'shown' => $decision['shown'], 'rule' => $decision['rule'], 'reason' => $decision['reason'],
                      'status' => $decision['status'], 'type' => (string) ( $app['type'] ?? '' ),
                      'approved' => in_array( $package, expAppStoreDisplayRules::approved(), true ) );
    }
}
