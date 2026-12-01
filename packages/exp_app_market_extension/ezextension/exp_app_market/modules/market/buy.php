<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The checkout form: tier, payment method, country (the seller's tax), VAT id, coupon. A site admin's Buy button opens
// it with (return)/<base64url of the site's return URL>, so the key goes back to that site after payment.
$Module = $Params['Module'];
$app = expAppMarketApp::fetch( (int) $Params['AppID'] );
if ( !$app || $app->attribute( 'store' ) !== expAppMarket::store() )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
$return = '';
if ( !empty( $Params['Return'] ) )
{
    $decoded = base64_decode( strtr( (string) $Params['Return'], '-_', '+/' ), true );
    if ( $decoded !== false && preg_match( '{^https?://[^\s]+$}i', $decoded ) )
        $return = $decoded;
}
$providers = array();
foreach ( expAppMarketPaymentProvider::enabledList() as $name => $provider )
    if ( !$app->isRecurring() || $provider->supportsAutoRenew() || !(int) $app->attribute( 'trial_days' ) )
        $providers[] = array( 'name' => $name, 'label' => $provider->label(), 'test' => !$provider->isLive(), 'renews' => $provider->supportsAutoRenew() );
$currency = (string) $app->attribute( 'currency' );
$tiers = array();
foreach ( $app->tiers() as $tier )
    $tiers[] = $tier + array( 'price_text' => expAppMarketMoney::format( $tier['price'], $currency ) );
$user = eZUser::currentUser();
return expAppMarketView::page( 'buy', array(
    'app' => $app, 'price_text' => $app->priceText(), 'tiers' => $tiers, 'tier' => (string) $Params['Tier'], 'providers' => $providers,
    'return_url' => $return, 'guarantees' => $app->guarantees(), 'on_sale' => $app->onSale(), 'email' => (string) $user->attribute( 'email' ),
    'countries' => (array) expAppMarket::setting( 'Checkout', 'Countries', array() ),
), 'Buy ' . $app->attribute( 'title' ) );
