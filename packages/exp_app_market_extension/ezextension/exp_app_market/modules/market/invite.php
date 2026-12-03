<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The seller's invite (expAppMarketInvite): market/invite/<seller id>/<expires>/<token>/<signature>. A visitor who is
// not signed in is asked to create an account or sign in, and comes back here afterwards (the kernel's
// RedirectAfterLogin and RedirectAfterUserRegister); a signed-in visitor claims the seller record with one button
// (POST, so a link preview or a crawler never claims it) and goes on to the seller profile.
$Module = $Params['Module'];
if ( !headers_sent() )
{
    header( 'Cache-Control: no-store, private' );
    header( 'X-Robots-Tag: noindex, nofollow' );
    header( 'Referrer-Policy: no-referrer' );
}
$seller = expAppMarketSeller::fetch( (int) $Params['SellerID'] );
if ( $seller && $seller->attribute( 'store' ) !== expAppMarket::store() )
    $seller = null;
$expires = (int) $Params['Expires'];
$token = (string) $Params['Token'];
$sig = (string) $Params['Sig'];
$path = 'market/invite/' . (int) $Params['SellerID'] . '/' . $expires . '/' . rawurlencode( $token ) . '/' . $sig;
$problem = expAppMarketInvite::check( $seller, $expires, $token, $sig );
$uid = expAppMarketView::userID();
// the owner who used the link already lands in the seller area
if ( $problem !== '' && $seller && $uid && (int) $seller->attribute( 'user_id' ) === $uid )
    return $Module->redirectTo( '/market/seller/profile' );
if ( $problem === '' && $uid && $_SERVER['REQUEST_METHOD'] === 'POST' && expAppMarketView::post( 'ClaimSeller' ) )
{
    try
    {
        expAppMarketInvite::claim( $seller, $uid );
        expAppMarketView::flash( 'Welcome. The seller profile is yours now: fill in your details below and connect Stripe for your payouts.' );
        return $Module->redirectTo( '/market/seller/profile' );
    }
    catch ( expAppMarketException $e )
    {
        $problem = $e->getMessage();
    }
}
if ( $problem === '' && !$uid )
{
    // back to this link after signing in or registering
    $http = eZHTTPTool::instance();
    $http->setSessionVariable( 'RedirectAfterLogin', '/' . $path );
    $http->setSessionVariable( 'RedirectAfterUserRegister', '/' . $path );
}
return expAppMarketView::page( 'invite', array(
    'problem' => $problem,
    'seller_name' => $seller ? (string) $seller->attribute( 'legal_name' ) : '',
    'invite_path' => $path,
    'expires' => $expires,
    'signed_in' => (bool) $uid,
    'support' => expAppMarket::supportEmail(),
), 'Seller invite' );
