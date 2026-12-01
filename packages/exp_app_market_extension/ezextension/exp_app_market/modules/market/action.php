<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// POST actions of buyers: Review, RequestRefund, Escalate, CancelSubscription, DownloadLink.
$Module = $Params['Module'];
$uid = expAppMarketView::userID();
$do = (string) expAppMarketView::post( 'MarketAction' );
$back = '/market/account';
if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || !$uid )
    return $Module->redirectTo( $back );
try
{
    switch ( $do )
    {
        case 'Review':
            $app = expAppMarketApp::fetch( (int) expAppMarketView::post( 'AppID' ) );
            if ( !$app )
                throw new expAppMarketException( 'No such app.' );
            $back = '/market/app/' . (int) $app->attribute( 'id' );
            $review = expAppMarketReview::submit( $app, $uid, (int) expAppMarketView::post( 'Rating' ), (string) expAppMarketView::post( 'Title' ),
                                                 (string) expAppMarketView::post( 'Body' ), (string) expAppMarketView::post( 'Version' ) );
            expAppMarketView::flash( 'Thank you. Your ' . ( $review->attribute( 'kind' ) === 'verified' ? 'verified-buyer' : 'community' ) . ' review is shown after moderation.' );
            break;
        case 'RequestRefund':
            $purchase = expAppMarketPurchase::fetch( (int) expAppMarketView::post( 'PurchaseID' ) );
            if ( !$purchase )
                throw new expAppMarketException( 'No such purchase.' );
            expAppMarketRefund::request( $purchase, $uid, (string) expAppMarketView::post( 'ReasonType' ), (string) expAppMarketView::post( 'Reason' ),
                                         (string) expAppMarketView::post( 'RefundAddress' ) );
            expAppMarketView::flash( 'Your request went to the seller, who answers within ' . expAppMarket::sellerRefundDays() . ' days; after that the store decides.' );
            break;
        case 'Escalate':
            $refund = expAppMarketRefund::fetch( (int) expAppMarketView::post( 'RefundID' ) );
            if ( !$refund )
                throw new expAppMarketException( 'No such request.' );
            $refund->escalate( $uid );
            expAppMarketView::flash( 'The store will decide from the ticket record.' );
            break;
        case 'CancelSubscription':
            $license = expAppMarketLicense::fetch( (int) expAppMarketView::post( 'LicenseID' ) );
            if ( !$license )
                throw new expAppMarketException( 'No such license.' );
            expAppMarketCheckout::cancel( $license, $uid );
            expAppMarketView::flash( 'Cancelled: your subscription stays active until ' . gmdate( 'Y-m-d', (int) $license->attribute( 'period_end' ) ) . '.' );
            break;
        case 'DownloadLink':
            $license = expAppMarketLicense::fetch( (int) expAppMarketView::post( 'LicenseID' ) );
            if ( !$license || (int) $license->attribute( 'buyer_id' ) !== $uid || !$license->isActive() )
                throw new expAppMarketException( 'No active license.' );
            $version = trim( (string) expAppMarketView::post( 'Version' ) );
            if ( !preg_match( '/^[A-Za-z0-9._+-]{1,64}$/', $version ) )
                throw new expAppMarketException( 'Name a version.' );
            $path = expAppMarketSignedURL::path( (int) $license->attribute( 'id' ), $version, $uid,
                                                 (int) expAppMarket::setting( 'Checkout', 'DownloadLinkHours', 24 ) * 3600, expAppMarket::secret( 'SigningSecret' ) );
            eZHTTPTool::redirect( expAppMarket::url( $path ), array(), 303, false );
            eZExecution::cleanExit();
        default:
            throw new expAppMarketException( 'Unknown action.' );
    }
}
catch ( expAppMarketException $e )
{
    expAppMarketView::flash( $e->getMessage(), 'bad' );
}
return $Module->redirectTo( $back );
