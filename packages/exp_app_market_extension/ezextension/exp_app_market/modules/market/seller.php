<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The seller dashboard on the store: overview (sales, revenue, downloads, views, conversion, refunds, tickets), apps
// (commercial fields), sales, payouts, refunds to answer, reviews to reply to, profile (legal data, payout account,
// tax rules, seller agreement, the Stripe connection).
//
// Stripe Connect (tabs that act and redirect): connect (POST from the profile: opens or reuses the seller's connected
// account and goes to Stripe's hosted onboarding), connected (Stripe's return: reads the account's state; the payout
// account counts as verified when Stripe can pay it out), reconnect (Stripe's refresh address: a new onboarding link).
$Module = $Params['Module'];
if ( !headers_sent() )
    header( 'Cache-Control: no-store, private' );
// Not signed in: the page that explains the seller area and how to become a seller; signed in without market/sell: denied.
if ( ( $gate = expAppMarketView::gate( $Module, 'sell', 'seller' ) ) !== null )
    return $gate;
$uid = expAppMarketView::userID();
$tab = in_array( $Params['Tab'], array( 'overview', 'apps', 'sales', 'payouts', 'refunds', 'reviews', 'profile', 'connect', 'connected', 'reconnect' ), true ) ? $Params['Tab'] : 'overview';
$seller = expAppMarketSeller::fetchByUser( $uid );
if ( in_array( $tab, array( 'connect', 'connected', 'reconnect' ), true ) )
{
    try
    {
        if ( !$seller )
            throw new expAppMarketException( 'Save your profile first.' );
        $stripe = expAppMarketPaymentProvider::get( 'stripe' );
        if ( $tab === 'connected' )
        {
            if ( !preg_match( '/^acct_/', (string) $seller->attribute( 'payout_account' ) ) )
                throw new expAppMarketException( 'No Stripe account is connected yet.' );
            $status = $stripe->connectStatus( (string) $seller->attribute( 'payout_account' ) );
            $seller->applyStripeStatus( $status );
            $texts = array( 'verified' => array( 'Stripe is connected. Your payouts go to your Stripe account.', 'ok' ),
                            'pending' => array( 'Thank you. Stripe is checking your details; your payouts start as soon as Stripe confirms them. Nothing else is needed from you.', 'info' ),
                            'incomplete' => array( 'Stripe still needs some details. Press "Continue with Stripe" to finish.', 'warn' ),
                            'restricted' => array( 'Stripe has put your account on hold. Open your Stripe account for the reason, or ask the store.', 'bad' ) );
            expAppMarketView::flash( $texts[$status['state']][0], $texts[$status['state']][1] );
            return $Module->redirectTo( '/market/seller/profile' );
        }
        if ( $tab === 'connect' && ( $_SERVER['REQUEST_METHOD'] !== 'POST' || !expAppMarketView::post( 'ConnectStripe' ) ) )
            return $Module->redirectTo( '/market/seller/profile' );
        if ( trim( (string) $seller->attribute( 'legal_name' ) ) === '' )
            throw new expAppMarketException( 'Save your legal name, address and country first.' );
        $account = $tab === 'connect' ? $stripe->connectAccount( $seller ) : (string) $seller->attribute( 'payout_account' );
        if ( !preg_match( '/^acct_/', $account ) )
            throw new expAppMarketException( 'Press "Connect Stripe" on your profile to start.' );
        $url = $stripe->onboardingLink( $account, expAppMarket::url( 'market/seller/reconnect' ), expAppMarket::url( 'market/seller/connected' ) );
        eZHTTPTool::redirect( $url, array(), 303, false );
        eZExecution::cleanExit();
    }
    catch ( expAppMarketException $e )
    {
        // Stripe refuses accounts in the seller's country for this platform (cross-border payouts not enabled on the
        // platform): nothing the seller can do; the store's staff get a ticket
        if ( $seller && preg_match( '/cross-border|recipient ToS|not supported for platforms/i', $e->getMessage() ) )
        {
            expAppMarketEvent::add( 'stripe_connect_refused', array( 'seller_id' => (int) $seller->attribute( 'id' ), 'data' => mb_substr( $e->getMessage(), 0, 900 ) ) );
            expAppMarketSupport::staffTicket( 'appmarket-stripe-country-' . (int) $seller->attribute( 'id' ), 'Stripe Connect refused for seller ' . (int) $seller->attribute( 'id' ),
                'Stripe did not open a connected account in ' . $seller->attribute( 'country' ) . ' for the store\'s platform: ' . $e->getMessage()
                . "\nEnable cross-border payouts for the platform in the Stripe dashboard (Connect settings), then tell the seller to press Connect Stripe again." );
            expAppMarketView::flash( 'Stripe cannot open a payout account in your country for this store yet. The store has been told and will let you know when to press "Connect Stripe" again; your sales are kept for you meanwhile.', 'warn' );
        }
        else
            expAppMarketView::flash( $e->getMessage(), 'bad' );
        return $Module->redirectTo( '/market/seller/profile' );
    }
}
if ( $_SERVER['REQUEST_METHOD'] === 'POST' )
{
    try
    {
        switch ( (string) expAppMarketView::post( 'SellerAction' ) )
        {
            case 'SaveProfile':
                $seller = $seller ?: expAppMarketSeller::create( $uid );
                foreach ( array( 'LegalName' => 'legal_name', 'Address' => 'address', 'TaxID' => 'tax_id', 'Email' => 'email', 'SupportEmail' => 'support_email' ) as $in => $field )
                    $seller->setAttribute( $field, mb_substr( trim( (string) expAppMarketView::post( $in ) ), 0, $field === 'address' ? 1000 : 255 ) );
                foreach ( array( 'email' => 'The e-mail for sales', 'support_email' => 'The support e-mail' ) as $field => $label )
                    if ( (string) $seller->attribute( $field ) !== '' && !filter_var( (string) $seller->attribute( $field ), FILTER_VALIDATE_EMAIL ) )
                        throw new expAppMarketException( $label . ' is not an e-mail address.' );
                $country = strtoupper( substr( trim( (string) expAppMarketView::post( 'Country' ) ), 0, 2 ) );
                if ( !preg_match( '/^[A-Z]{2}$/', $country ) )
                    throw new expAppMarketException( 'Choose your country.' );
                $countryChanged = $country !== (string) $seller->attribute( 'country' );
                $seller->setAttribute( 'country', $country );
                // payouts by PayPal instead of Stripe (checked by the store); Stripe is connected with its own button
                $paypal = trim( (string) expAppMarketView::post( 'PayoutPaypal' ) );
                if ( $paypal !== '' && ( $seller->attribute( 'payout_method' ) !== 'paypal' || $paypal !== $seller->attribute( 'payout_account' ) ) )
                {
                    if ( !filter_var( $paypal, FILTER_VALIDATE_EMAIL ) )
                        throw new expAppMarketException( 'The PayPal address is not an e-mail address.' );
                    $seller->setAttribute( 'payout_method', 'paypal' );
                    $seller->setAttribute( 'payout_account', mb_substr( $paypal, 0, 255 ) );
                    $seller->setAttribute( 'payout_verified', 0 ); // a changed account is verified again by the store
                    $seller->setAttribute( 'stripe_state', '' );
                }
                // the tax rules: the store's defaults for the country, unless the seller wrote own rules
                $rules = trim( (string) expAppMarketView::post( 'TaxRules' ) );
                $current = json_decode( (string) $seller->attribute( 'tax_rules' ), true );
                $posted = $rules !== '' ? json_decode( $rules, true ) : null;
                if ( $rules !== '' && !is_array( $posted ) )
                    throw new expAppMarketException( 'The tax rules are not valid JSON (see the seller guide for the format), or leave them as the store made them.' );
                if ( is_array( $posted ) && $posted != $current )
                {
                    if ( !expAppMarketTax::parseRules( $posted ) )
                        throw new expAppMarketException( 'The tax rules are not valid (see the seller guide for the format).' );
                    unset( $posted['_auto'] );
                    $seller->setJSON( 'tax_rules', $posted ); // as written (percent); taxRules() parses it
                }
                elseif ( $rules === '' || $countryChanged || $seller->taxRulesAuto() )
                {
                    if ( $rules === '' )
                        $seller->setAttribute( 'tax_rules', '' );
                    $seller->refreshDefaultTaxRules();
                }
                if ( expAppMarketView::post( 'AcceptTerms' ) && !(int) $seller->attribute( 'terms_accepted' ) )
                {
                    $seller->setAttribute( 'terms_accepted', expAppMarket::now() );
                    $seller->setAttribute( 'terms_version', (string) expAppMarket::setting( 'Market', 'LegalApproved', 'draft' ) ?: 'draft' );
                }
                $seller->save();
                expAppMarketEvent::add( 'seller_profile', array( 'seller_id' => (int) $seller->attribute( 'id' ), 'user_id' => $uid, 'data' => 'profile saved' ) );
                expAppMarketView::flash( preg_match( '/^acct_/', (string) $seller->attribute( 'payout_account' ) ) || $seller->attribute( 'payout_method' ) === 'paypal'
                                         ? 'Saved.' : 'Saved. Next: press "Connect Stripe" for your payouts.' );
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
    // the rules in words, for the profile
    $summary = array();
    $names = array( 'EU' => 'Buyers in the EU', '*' => 'Everyone else' );
    foreach ( $seller->taxRules() as $key => $list )
        foreach ( $list as $rule )
        {
            $who = isset( $names[$key] ) ? $names[$key] : 'Buyers in ' . $key;
            $who .= $rule['business_only'] ? ' (businesses with a VAT id, checked in VIES)' : ( $key === 'EU' ? ' (consumers)' : '' );
            $rate = $rule['rate'] === 'buyer' ? 'the VAT of the buyer\'s country (EU one-stop shop, OSS)'
                  : ( $rule['rate'] === 0 ? ( $rule['label'] !== '' ? $rule['label'] . ', no tax charged' : 'no tax' )
                      : rtrim( rtrim( number_format( $rule['rate'] / 100, 2, '.', '' ), '0' ), '.' ) . ' % ' . $rule['label'] );
            $summary[] = $who . ': ' . $rate;
        }
    $data['tax_summary'] = $summary;
    $data['stripe_ready'] = expAppMarketPaymentProvider::get( 'stripe' )->isEnabled() && expAppMarketPaymentProvider::get( 'stripe' )->isConfigured();
}
$countries = array();
if ( class_exists( 'eZCountryType' ) )
    foreach ( (array) eZCountryType::fetchCountryList() as $c )
        if ( !empty( $c['Alpha2'] ) )
            $countries[] = array( 'code' => strtoupper( (string) $c['Alpha2'] ), 'name' => (string) ( $c['Name'] ?? $c['Alpha2'] ) );
$data['countries'] = $countries;
$data['models'] = expAppMarket::PRICING_MODELS;
$data['policies'] = expAppMarket::UPGRADE_POLICIES;
return expAppMarketView::page( 'seller', $data, 'Seller dashboard' );
