<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The store's administration (admin4 pages): overview, sellers (partner level from the subscription, payout account
// verified, state), the review queue (approve or reject with notes), refunds to decide (final), payouts (compute, pay),
// moderation of reviews, security reports and strikes, the mail outbox.
$Module = $Params['Module'];
$uid = expAppMarketView::userID();
$tabs = array( 'overview', 'sellers', 'review', 'requests', 'refunds', 'payouts', 'reviews', 'security', 'mail' );
$tab = in_array( $Params['Tab'], $tabs, true ) ? $Params['Tab'] : 'overview';
if ( $_SERVER['REQUEST_METHOD'] === 'POST' )
{
    try
    {
        switch ( (string) expAppMarketView::post( 'AdminAction' ) )
        {
            case 'SaveSeller':
                $seller = expAppMarketSeller::fetch( (int) expAppMarketView::post( 'SellerID' ) );
                if ( !$seller )
                    throw new expAppMarketException( 'No such seller.' );
                $level = (string) expAppMarketView::post( 'Level' );
                $seller->setAttribute( 'partner_level', $level === '' || expAppMarketPartner::rank( $level ) >= 0 ? $level : '' );
                $until = trim( (string) expAppMarketView::post( 'Until' ) );
                $seller->setAttribute( 'partner_until', $until !== '' ? (int) strtotime( $until . ' 23:59:59 UTC' ) : 0 );
                // a Stripe connected account is verified by Stripe's own answer (expAppMarketSeller::applyStripeStatus), never by hand
                if ( !( $seller->attribute( 'payout_method' ) === 'stripe' && preg_match( '/^acct_/', (string) $seller->attribute( 'payout_account' ) ) ) )
                    $seller->setAttribute( 'payout_verified', expAppMarketView::post( 'Verified' ) ? ( (int) $seller->attribute( 'payout_verified' ) ?: expAppMarket::now() ) : 0 );
                $state = (string) expAppMarketView::post( 'State' );
                if ( in_array( $state, array( 'pending', 'active', 'suspended', 'delisted' ), true ) )
                    $seller->setAttribute( 'state', $state );
                $seller->setAttribute( 'partner_checked', expAppMarket::now() );
                $seller->save();
                // the seller's own commission (empty: the level's rate) and the partner waiver, recorded when they change
                $commission = str_replace( ',', '.', trim( (string) expAppMarketView::post( 'Commission' ) ) );
                $current = $seller->hasOwnCommission() ? (int) $seller->attribute( 'commission_override' ) : null;
                $wanted = $commission === '' ? null : ( is_numeric( $commission ) ? (int) round( (float) $commission * 100 ) : -1 );
                if ( $wanted !== $current )
                    $seller->setOwnCommission( $commission === '' ? null : $commission, $uid, 'admin' );
                if ( (bool) expAppMarketView::post( 'PartnerWaived' ) !== $seller->partnerWaived() )
                    $seller->setPartnerWaived( (bool) expAppMarketView::post( 'PartnerWaived' ), $uid, 'admin' );
                if ( (bool) expAppMarketView::post( 'Provisional' ) !== $seller->isProvisional() )
                    $seller->setProvisional( (bool) expAppMarketView::post( 'Provisional' ), $uid, 'admin' );
                expAppMarketView::flash( 'Seller saved.' );
                break;
            case 'InviteSeller':
                // a signed, single-use invite link for a seller record waiting for its owner, shown once
                $seller = expAppMarketSeller::fetch( (int) expAppMarketView::post( 'SellerID' ) );
                if ( !$seller || $seller->attribute( 'store' ) !== expAppMarket::store() )
                    throw new expAppMarketException( 'No such seller.' );
                expAppMarketInvite::role();
                $invite = expAppMarketInvite::create( $seller, $uid );
                expAppMarketView::flash( 'Invite link for seller ' . (int) $seller->attribute( 'id' ) . ' (works once, until ' . gmdate( 'Y-m-d', $invite['expires'] ) . '; a new link replaces it): ' . $invite['url'] );
                break;
            case 'StripeRefresh':
                $seller = expAppMarketSeller::fetch( (int) expAppMarketView::post( 'SellerID' ) );
                if ( !$seller || !preg_match( '/^acct_/', (string) $seller->attribute( 'payout_account' ) ) )
                    throw new expAppMarketException( 'The seller has no Stripe account connected.' );
                $status = expAppMarketPaymentProvider::get( 'stripe' )->connectStatus( (string) $seller->attribute( 'payout_account' ) );
                $seller->applyStripeStatus( $status );
                expAppMarketView::flash( 'Stripe: ' . $status['state'] . '.' );
                break;
            case 'ReviewApp':
                $app = expAppMarketApp::fetch( (int) expAppMarketView::post( 'AppID' ) );
                if ( !$app )
                    throw new expAppMarketException( 'No such app.' );
                $approve = expAppMarketView::post( 'Decision' ) === 'approve';
                $checks = (array) expAppMarketView::post( 'Checklist', array() );
                if ( $approve && count( array_intersect( array( 'security', 'gpl', 'docs', 'compatibility' ), $checks ) ) < 4 )
                    throw new expAppMarketException( 'Tick the whole checklist (security, GPL, docs, compatibility) to approve.' );
                $app->setAttribute( 'review_state', $approve ? 'approved' : 'rejected' );
                $app->setAttribute( 'reviewed', expAppMarket::now() );
                $app->setAttribute( 'reviewed_version', mb_substr( (string) expAppMarketView::post( 'Version' ), 0, 64 ) );
                $app->setAttribute( 'state', $approve ? 'listed' : 'draft' );
                if ( $approve && !(int) $app->attribute( 'listed' ) )
                    $app->setAttribute( 'listed', expAppMarket::now() );
                $app->save();
                $seller = $app->seller();
                if ( $seller )
                    expAppMarketMail::send( (string) $seller->attribute( 'email' ), expAppMarket::storeName() . ': review of ' . $app->attribute( 'title' ),
                        ( $approve ? 'Approved and listed.' : 'Not approved.' ) . "\n\n" . (string) expAppMarketView::post( 'Notes' ) );
                expAppMarketEvent::add( 'review_decision', array( 'app_id' => (int) $app->attribute( 'id' ), 'user_id' => $uid,
                                                                  'data' => ( $approve ? 'approved ' : 'rejected ' ) . expAppMarketView::post( 'Notes' ) ) );
                expAppMarketView::flash( $approve ? 'Approved and listed.' : 'Rejected; the seller got the notes.' );
                break;
            case 'DecideRefund':
                $refund = expAppMarketRefund::fetch( (int) expAppMarketView::post( 'RefundID' ) );
                if ( !$refund )
                    throw new expAppMarketException( 'No such request.' );
                $refund->storeDecision( $uid, expAppMarketView::post( 'Decision' ) === 'approve', (string) expAppMarketView::post( 'Note' ) );
                expAppMarketView::flash( 'Decision recorded.' );
                break;
            case 'RunPayouts':
                $n = count( expAppMarketPayout::run( (string) expAppMarketView::post( 'Period' ) ) );
                expAppMarketView::flash( "$n payouts computed." );
                break;
            case 'PayPayout':
                $payout = expAppMarketPayout::fetch( (int) expAppMarketView::post( 'PayoutID' ) );
                if ( !$payout )
                    throw new expAppMarketException( 'No such payout.' );
                $payout->pay();
                expAppMarketView::flash( 'Paid.' );
                break;
            case 'Moderate':
                $review = expAppMarketReview::fetch( (int) expAppMarketView::post( 'ReviewID' ) );
                if ( !$review )
                    throw new expAppMarketException( 'No such review.' );
                $review->moderate( $uid, expAppMarketView::post( 'Decision' ) === 'approve' );
                expAppMarketView::flash( 'Review moderated.' );
                break;
            case 'ListingStep':
                // a step of a listing request: reviewed (the findings in the note), approved (only after the owner approved
                // it and the package is on ApprovedPackages[]), refused
                expAppMarketListing::step( (int) expAppMarketView::post( 'RequestID' ), (string) expAppMarketView::post( 'State' ),
                                           expAppMarketView::post( 'Note' ), $uid );
                expAppMarketView::flash( 'Request ' . (int) expAppMarketView::post( 'RequestID' ) . ': ' . (string) expAppMarketView::post( 'State' ) . '.' );
                break;
        }
    }
    catch ( expAppMarketException $e )
    {
        expAppMarketView::flash( $e->getMessage(), 'bad' );
    }
    return $Module->redirectTo( '/market/admin/' . $tab );
}
$db = eZDB::instance();
$count = function ( $sql ) use ( $db ) { $rows = $db->arrayQuery( $sql ); return (int) ( $rows[0]['n'] ?? 0 ); };
$data = array( 'tab' => $tab, 'tabs' => $tabs, 'levels' => expAppMarketPartner::levels(), 'store' => expAppMarket::store(),
               'program' => expAppMarket::partnerProgram(), 'missing_legal' => expAppMarket::missingLegalTexts(),
               'providers' => array_map( function ( $p ) { return array( 'name' => $p->name(), 'label' => $p->label(), 'live' => $p->isLive() ); },
                                         array_values( expAppMarketPaymentProvider::enabledList() ) ) );
$data['counts'] = array(
    'sellers' => $count( 'SELECT COUNT(*) AS n FROM expmkt_seller' ),
    'listed' => $count( "SELECT COUNT(*) AS n FROM expmkt_app WHERE state = 'listed'" ),
    'review' => $count( "SELECT COUNT(*) AS n FROM expmkt_app WHERE state = 'review'" ),
    'escalated' => $count( "SELECT COUNT(*) AS n FROM expmkt_refund WHERE state = 'escalated'" ),
    'pending_reviews' => $count( "SELECT COUNT(*) AS n FROM expmkt_review WHERE state = 'pending'" ),
    'sales' => $count( 'SELECT COUNT(*) AS n FROM expmkt_purchase WHERE paid > 0' ),
    'flags' => $count( "SELECT COUNT(*) AS n FROM expmkt_event WHERE type = 'download_flag'" ),
);
$data['sellers'] = expAppMarketSeller::fetchWhere( array(), null, 0, 200 );
$data['queue'] = expAppMarketApp::fetchWhere( array( 'state' => 'review' ), array( 'modified' => 'asc' ), 0, 100 );
$data['escalated'] = expAppMarketRefund::fetchWhere( array( 'state' => array( array( 'escalated', 'approved', 'failed' ) ) ), null, 0, 100 );
$data['pending_reviews'] = expAppMarketReview::fetchWhere( array( 'state' => 'pending' ), array( 'created' => 'asc' ), 0, 100 );
$payouts = array();
foreach ( expAppMarketPayout::fetchWhere( array(), null, 0, 100 ) as $p )
{
    $c = (string) $p->attribute( 'currency' );
    $row = array( 'id' => (int) $p->attribute( 'id' ), 'seller_id' => (int) $p->attribute( 'seller_id' ), 'period' => (string) $p->attribute( 'period_key' ),
                  'state' => (string) $p->attribute( 'state' ), 'method' => (string) $p->attribute( 'method' ) );
    foreach ( array( 'gross', 'commission', 'net', 'holdback', 'payable' ) as $f )
        $row[$f] = expAppMarketMoney::format( (int) $p->attribute( $f ), $c );
    $payouts[] = $row;
}
$data['payouts'] = $payouts;
$data['last_month'] = gmdate( 'Y-m', strtotime( 'first day of last month', expAppMarket::now() ) );
$data['security'] = expAppMarketEvent::fetchWhere( array( 'type' => array( array( 'security_open', 'security_fixed', 'strike', 'delist', 'download_flag' ) ) ), null, 0, 100 );
$data['mail'] = expAppMarketMail::fetchWhere( array(), null, 0, 50 );
// the listing requests, each with what the App Store says of the package now (when exp_app_store runs here)
$data['requests'] = array();
if ( $tab === 'requests' )
{
    foreach ( expAppMarketListing::all() as $request )
    {
        $request['check'] = in_array( $request['state'], array( 'requested', 'reviewed' ), true ) ? expAppMarketListing::storeCheck( $request['package'] ) : array();
        $data['requests'][] = $request;
    }
}
$data['counts']['requests'] = count( array_filter( expAppMarketListing::all(), function ( $r ) { return in_array( $r['state'], array( 'requested', 'reviewed' ), true ); } ) );
return expAppMarketView::page( 'admin/' . $tab, $data, 'App Market', true );
