<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The seller dashboard on the store: overview (sales, revenue, downloads, views, conversion, refunds, tickets), apps
// (commercial fields), sales, payouts, refunds to answer, reviews to reply to, profile (legal data, payout account,
// tax rules, seller agreement).
$Module = $Params['Module'];
// Not signed in: the page that explains the seller area and how to become a seller; signed in without market/sell: denied.
if ( ( $gate = expAppMarketView::gate( $Module, 'sell', 'seller' ) ) !== null )
    return $gate;
$uid = expAppMarketView::userID();
$tab = in_array( $Params['Tab'], array( 'overview', 'apps', 'sales', 'payouts', 'refunds', 'reviews', 'profile' ), true ) ? $Params['Tab'] : 'overview';
$seller = expAppMarketSeller::fetchByUser( $uid );
if ( $_SERVER['REQUEST_METHOD'] === 'POST' )
{
    try
    {
        switch ( (string) expAppMarketView::post( 'SellerAction' ) )
        {
            case 'SaveProfile':
                $seller = $seller ?: expAppMarketSeller::create( $uid );
                foreach ( array( 'LegalName' => 'legal_name', 'Address' => 'address', 'TaxID' => 'tax_id', 'Email' => 'email' ) as $in => $field )
                    $seller->setAttribute( $field, mb_substr( trim( (string) expAppMarketView::post( $in ) ), 0, $field === 'address' ? 1000 : 255 ) );
                $seller->setAttribute( 'country', strtoupper( substr( trim( (string) expAppMarketView::post( 'Country' ) ), 0, 2 ) ) );
                $method = (string) expAppMarketView::post( 'PayoutMethod' );
                $account = trim( (string) expAppMarketView::post( 'PayoutAccount' ) );
                if ( $method !== $seller->attribute( 'payout_method' ) || $account !== $seller->attribute( 'payout_account' ) )
                    $seller->setAttribute( 'payout_verified', 0 ); // a changed account is verified again by the store
                $seller->setAttribute( 'payout_method', in_array( $method, array( 'paypal', 'stripe' ), true ) ? $method : '' );
                $seller->setAttribute( 'payout_account', mb_substr( $account, 0, 255 ) );
                $rules = trim( (string) expAppMarketView::post( 'TaxRules' ) );
                if ( $rules !== '' )
                {
                    $parsed = expAppMarketTax::parseRules( $rules );
                    if ( !$parsed )
                        throw new expAppMarketException( 'The tax rules are not valid (see the seller handbook for the format).' );
                    $seller->setJSON( 'tax_rules', json_decode( $rules, true ) ); // as written (percent); taxRules() parses it
                }
                if ( expAppMarketView::post( 'AcceptTerms' ) && !(int) $seller->attribute( 'terms_accepted' ) )
                {
                    $seller->setAttribute( 'terms_accepted', expAppMarket::now() );
                    $seller->setAttribute( 'terms_version', (string) expAppMarket::setting( 'Market', 'LegalApproved', 'draft' ) ?: 'draft' );
                }
                $seller->save();
                expAppMarketView::flash( 'Saved.' );
                break;
            case 'SaveApp':
                $app = expAppMarketApp::fetch( (int) expAppMarketView::post( 'AppID' ) );
                if ( !$seller || !$app || (int) $app->attribute( 'seller_id' ) !== (int) $seller->attribute( 'id' ) )
                    throw new expAppMarketException( 'Not your app.', 403 );
                $currency = strtoupper( (string) expAppMarketView::post( 'Currency' ) );
                $app->setAttribute( 'currency', $currency );
                $app->setAttribute( 'price', expAppMarketMoney::parse( (string) expAppMarketView::post( 'Price', '0' ) ?: '0', $currency ) );
                foreach ( array( 'Title' => 'title', 'Summary' => 'summary', 'Model' => 'pricing_model', 'Interval' => 'billing_interval', 'Support' => 'support_channel',
                                 'Upgrade' => 'upgrade_policy', 'Guarantee' => 'guarantee', 'Tiers' => 'tiers', 'Compat' => 'compat' ) as $in => $field )
                    $app->setAttribute( $field, trim( (string) expAppMarketView::post( $in ) ) );
                foreach ( array( 'Warranty' => 'warranty_days', 'SupportHours' => 'support_hours', 'Security' => 'security_days', 'UpgradePercent' => 'upgrade_percent', 'Trial' => 'trial_days' ) as $in => $field )
                    $app->setAttribute( $field, (int) expAppMarketView::post( $in ) );
                $problems = expAppMarketPricing::validate( $app->pricingRow() );
                if ( expAppMarketView::post( 'SubmitForReview' ) && !$problems )
                {
                    $app->setAttribute( 'state', 'review' );
                    $app->setAttribute( 'review_state', 'queued' );
                    expAppMarketSupport::staffTicket( 'appmarket-review-' . (int) $app->attribute( 'id' ), 'App review: ' . $app->attribute( 'title' ),
                        'Review the release of ' . $app->attribute( 'package_name' ) . " (checklist: security, GPL, docs, compatibility).\nTarget: "
                        . expAppMarketPartner::reviewDays( (string) $seller->attribute( 'partner_level' ) ) . ' days (partner level ' . $seller->levelName() . ').' );
                }
                $app->save();
                expAppMarketView::flash( $problems ? 'Saved. Before review: ' . implode( ' ', $problems ) : 'Saved.', $problems ? 'warn' : 'ok' );
                break;
            case 'DecideRefund':
                $refund = expAppMarketRefund::fetch( (int) expAppMarketView::post( 'RefundID' ) );
                if ( !$refund )
                    throw new expAppMarketException( 'No such request.' );
                $refund->sellerDecision( $uid, expAppMarketView::post( 'Decision' ) === 'approve', (string) expAppMarketView::post( 'Note' ) );
                expAppMarketView::flash( 'Your answer is recorded.' );
                break;
            case 'Reply':
                $review = expAppMarketReview::fetch( (int) expAppMarketView::post( 'ReviewID' ) );
                if ( !$review )
                    throw new expAppMarketException( 'No such review.' );
                $review->reply( $uid, (string) expAppMarketView::post( 'Reply' ) );
                expAppMarketView::flash( 'Your reply is shown under the review.' );
                break;
        }
    }
    catch ( expAppMarketException $e )
    {
        expAppMarketView::flash( $e->getMessage(), 'bad' );
    }
    return $Module->redirectTo( '/market/seller/' . $tab );
}
$data = array( 'seller' => $seller, 'tab' => $tab, 'missing' => $seller ? $seller->missing() : array( 'a seller profile' ) );
if ( $seller )
{
    $sid = (int) $seller->attribute( 'id' );
    $apps = expAppMarketApp::fetchWhere( array( 'seller_id' => $sid ), null, 0, 200 );
    $appIDs = array_map( function ( $a ) { return (int) $a->attribute( 'id' ); }, $apps );
    $data['apps'] = $apps;
    $data['stats'] = expAppMarketStat::totals( $appIDs, 30 );
    $db = eZDB::instance();
    $data['revenue'] = array();
    foreach ( (array) $db->arrayQuery( "SELECT currency, COUNT(*) AS n, SUM(gross) AS gross, SUM(seller_net) AS net, SUM(refunded_amount) AS refunded FROM expmkt_purchase WHERE seller_id = $sid AND paid > 0 GROUP BY currency" ) as $row )
        $data['revenue'][] = array( 'currency' => $row['currency'], 'sales' => (int) $row['n'], 'gross' => expAppMarketMoney::format( (int) $row['gross'], $row['currency'] ),
                                    'net' => expAppMarketMoney::format( (int) $row['net'], $row['currency'] ), 'refunded' => expAppMarketMoney::format( (int) $row['refunded'], $row['currency'] ) );
    $data['open_refunds'] = expAppMarketRefund::fetchWhere( array( 'seller_id' => $sid, 'state' => 'requested' ), null, 0, 100 );
    $data['refunds'] = expAppMarketRefund::fetchWhere( array( 'seller_id' => $sid ), null, 0, 100 );
    $data['score'] = $seller->scoreData() + array( 'score' => (int) $seller->attribute( 'score' ) );
    $sales = array();
    foreach ( expAppMarketPurchase::fetchWhere( array( 'seller_id' => $sid, 'paid' => array( '>', 0 ) ), null, 0, 200 ) as $p )
    {
        $c = (string) $p->attribute( 'currency' );
        $sales[] = array( 'id' => (int) $p->attribute( 'id' ), 'paid' => (int) $p->attribute( 'paid' ), 'kind' => (string) $p->attribute( 'kind' ),
                          'app_id' => (int) $p->attribute( 'app_id' ), 'state' => (string) $p->attribute( 'state' ), 'provider' => (string) $p->attribute( 'provider' ),
                          'gross' => expAppMarketMoney::format( (int) $p->attribute( 'gross' ), $c ), 'fee' => expAppMarketMoney::format( (int) $p->attribute( 'fee' ), $c ),
                          'tax' => expAppMarketMoney::format( (int) $p->attribute( 'tax' ), $c ), 'commission' => expAppMarketMoney::format( (int) $p->attribute( 'commission' ), $c ),
                          'net' => expAppMarketMoney::format( (int) $p->attribute( 'seller_net' ), $c ), 'invoice_id' => (int) $p->attribute( 'invoice_id' ) );
    }
    $data['sales'] = $sales;
    $payouts = array();
    foreach ( expAppMarketPayout::fetchWhere( array( 'seller_id' => $sid ), null, 0, 100 ) as $p )
    {
        $c = (string) $p->attribute( 'currency' );
        $row = array( 'period' => (string) $p->attribute( 'period_key' ), 'state' => (string) $p->attribute( 'state' ), 'held_until' => (int) $p->attribute( 'held_until' ),
                      'commission_inv' => (int) $p->attribute( 'commission_inv' ) );
        foreach ( array( 'gross', 'fees', 'commission', 'refunds', 'net', 'holdback', 'released', 'payable' ) as $f )
            $row[$f] = expAppMarketMoney::format( (int) $p->attribute( $f ), $c );
        $payouts[] = $row;
    }
    $data['payouts'] = $payouts;
    $reviews = array();
    if ( $appIDs )
        $reviews = expAppMarketReview::fetchWhere( array( 'app_id' => array( $appIDs ), 'state' => 'approved' ), null, 0, 100 );
    $data['reviews'] = $reviews;
    $data['tax_rules'] = (string) $seller->attribute( 'tax_rules' );
}
$data['models'] = expAppMarket::PRICING_MODELS;
$data['policies'] = expAppMarket::UPGRADE_POLICIES;
return expAppMarketView::page( 'seller', $data, 'Seller dashboard' );
