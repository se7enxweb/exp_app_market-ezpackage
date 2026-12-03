<?php
/**
 * Listing requests (expAppMarketListing): the package name and note as they are kept, and the queue rebuilt from the
 * event record (requests, steps, the current state, the open request of a package). No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class ListingTest extends PHPUnit\Framework\TestCase
{
    private static function event( $id, $type, array $data, $ref = 0, $user = 7 )
    {
        return array( 'id' => $id, 'type' => $type, 'ref_id' => $ref, 'user_id' => $user, 'created' => 1764750000 + $id, 'data' => json_encode( $data ) );
    }

    public function testPackageName()
    {
        $this->assertSame( 'se7enxweb/ticketsystem', expAppMarketListing::packageName( '  SE7ENXWEB/TicketSystem ' ) );
        $this->assertSame( 'se7enxweb/cjw-bootstrap5', expAppMarketListing::packageName( 'se7enxweb/cjw-bootstrap5' ) );
        foreach ( array( '', 'ticketsystem', 'a/b/c', 'vendor/', '/name', 'vendor/na me', 'vendor/<script>', str_repeat( 'a', 70 ) . '/' . str_repeat( 'b', 70 ) ) as $bad )
        {
            $this->assertNull( expAppMarketListing::packageName( $bad ), $bad );
        }
    }

    public function testNoteIsPlainAndShort()
    {
        $this->assertSame( 'a b', expAppMarketListing::note( "a\x07b" ) );
        $this->assertSame( 600, mb_strlen( expAppMarketListing::note( str_repeat( 'ä', 900 ) ) ) );
    }

    public function testTheQueueFromTheEventRecord()
    {
        $events = array(
            self::event( 1, 'listing_request', array( 'package' => 'v/a', 'note' => 'please' ) ),
            self::event( 2, 'listing_request', array( 'package' => 'v/b' ) ),
            self::event( 3, 'listing_step', array( 'state' => 'reviewed', 'note' => 'type ok, status stated, tests pass' ), 1, 2 ),
            self::event( 4, 'listing_step', array( 'state' => 'refused', 'note' => 'a library' ), 2, 2 ),
            self::event( 5, 'listing_step', array( 'state' => 'nonsense' ), 1, 2 ),
            self::event( 6, 'listing_step', array( 'state' => 'approved' ), 99, 2 ),
            self::event( 7, 'download_flag', array( 'package' => 'v/c' ) ),
            self::event( 8, 'listing_request', array( 'note' => 'no package' ) ),
        );
        $all = expAppMarketListing::all( $events );
        $this->assertSame( array( 2, 1 ), array_map( function ( $r ) { return $r['id']; }, $all ) );
        $this->assertSame( 'refused', $all[0]['state'] );
        $this->assertSame( 'reviewed', $all[1]['state'] );
        $this->assertSame( 'please', $all[1]['note'] );
        $this->assertCount( 1, $all[1]['steps'] );
        $this->assertSame( 'type ok, status stated, tests pass', $all[1]['steps'][0]['note'] );
        $this->assertSame( 1, expAppMarketListing::open( 'v/a', $all )['id'] );
        $this->assertNull( expAppMarketListing::open( 'v/b', $all ) );
        $this->assertNull( expAppMarketListing::open( 'v/c', $all ) );
    }

    public function testTheReviewChecks()
    {
        $this->assertSame( array( 'type', 'status', 'code', 'tests' ), array_keys( expAppMarketListing::CHECKS ) );
    }
}
