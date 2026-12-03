<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// Ask for a package to be listed in the App Store (expAppMarketListing): a signed-in user names vendor/name and says
// why; the store's staff review the request on the Requests tab of the market's administration, and only the owner
// approves it (appstore.ini [DisplayRules] ApprovedPackages[]). GET: the form and the user's own requests; POST: the
// request, then back here with a notice.
$Module = $Params['Module'];
$uid = expAppMarketView::userID();
if ( $_SERVER['REQUEST_METHOD'] === 'POST' )
{
    try
    {
        $id = expAppMarketListing::submit( expAppMarketView::post( 'Package' ), expAppMarketView::post( 'Note' ), $uid );
        expAppMarketView::flash( 'Thank you: request ' . $id . ' is in the queue. The store reviews it, and the owner decides whether the package is listed.' );
    }
    catch ( expAppMarketException $e )
    {
        expAppMarketView::flash( $e->getMessage(), 'bad' );
    }
    return $Module->redirectTo( '/market/listing' );
}
$mine = array();
if ( $uid )
{
    foreach ( expAppMarketListing::all() as $request )
    {
        if ( $request['user_id'] === $uid )
            $mine[] = $request;
    }
}
return expAppMarketView::page( 'listing', array( 'mine' => $mine, 'signed_in' => (bool) $uid, 'checks' => expAppMarketListing::CHECKS ),
                               'Ask for a package' );
