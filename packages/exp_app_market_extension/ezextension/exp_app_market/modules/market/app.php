<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// An app's page: price, pricing model, warranty, support, guarantees, compatibility, quality, seller score, reviews
// (verified buyers and community kept apart), Buy and "Get it hosted".
$Module = $Params['Module'];
$app = expAppMarketApp::fetch( (int) $Params['AppID'] );
if ( !$app || !in_array( $app->attribute( 'state' ), array( 'listed', 'hidden', 'delisted' ), true ) || $app->attribute( 'store' ) !== expAppMarket::store() )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
expAppMarketStat::count( (int) $app->attribute( 'id' ), 'views' );
$seller = $app->seller();
$currency = (string) $app->attribute( 'currency' );
$quote = $app->quote();
$tiers = array();
foreach ( $app->tiers() as $tier )
    $tiers[] = $tier + array( 'price_text' => expAppMarketMoney::format( $tier['price'], $currency ) );
$reviews = array();
foreach ( array( 'verified', 'community' ) as $kind )
{
    $reviews[$kind] = array();
    foreach ( expAppMarketReview::approved( (int) $app->attribute( 'id' ), $kind ) as $r )
        $reviews[$kind][] = array( 'rating' => (int) $r->attribute( 'rating' ), 'title' => (string) $r->attribute( 'title' ), 'body' => (string) $r->attribute( 'body' ),
                                    'version' => (string) $r->attribute( 'version' ), 'created' => (int) $r->attribute( 'created' ),
                                    'reply' => (string) $r->attribute( 'reply' ) );
}
$uid = expAppMarketView::userID();
$owned = $uid ? expAppMarketLicense::fetchOne( array( 'app_id' => (int) $app->attribute( 'id' ), 'buyer_id' => $uid, 'state' => 'active' ) ) : null;
$upgrade = array( 'free' => 'Major upgrades are free: lifetime updates of every version.',
                  'discount' => 'Major upgrades cost ' . (100 - (int) $app->attribute( 'upgrade_percent' )) . ' % of the price for owners of the previous version.',
                  'full' => 'A new major version is a new purchase at the full price; updates within your major version are included.' );
// the language of the description: (lang)/de or (lang)/en chosen by the visitor; otherwise the siteaccess's language,
// and the page's script switches to German for a browser that asks for it (the page itself stays the same for everyone,
// so a cached copy is right for every visitor)
$lang = strtolower( (string) $Params['Lang'] );
if ( !in_array( $lang, array( 'en', 'de' ), true ) )
    $lang = '';
$locale = class_exists( 'eZLocale' ) ? (string) eZLocale::instance()->localeCode() : '';
$shown = $lang !== '' ? $lang : ( strpos( $locale, 'ger' ) === 0 ? 'de' : 'en' );
if ( !$app->hasGerman() )
    $shown = 'en';
return expAppMarketView::page( 'app', array(
    'lang' => $lang,
    'shown_lang' => $shown,
    'support_address' => $seller ? $seller->supportAddress() : expAppMarket::supportEmail(),
    'store_support' => $seller ? !$seller->hasOwnSupport() : true,
    'app' => $app,
    'seller' => $seller,
    'score' => $seller ? $seller->scoreData() + array( 'score' => (int) $seller->attribute( 'score' ) ) : array(),
    'price_text' => $app->priceText(),
    'list_text' => $quote['sale'] ? expAppMarketMoney::format( $quote['list'], $currency ) : '',
    'quote' => $quote,
    'tiers' => $tiers,
    'guarantees' => $app->guarantees(),
    'compat' => $app->compat(),
    'quality' => $app->quality(),
    'review_counts' => $app->reviewCounts(),
    'reviews' => $reviews,
    'owned' => $owned,
    'upgrade_text' => $upgrade[$app->attribute( 'upgrade_policy' )] ?? '',
    'on_sale' => $app->onSale(),
    'hosting_url' => expAppMarket::hostingURL(),
    'is_verified_buyer' => $uid ? expAppMarketReview::isVerifiedBuyer( (int) $app->attribute( 'id' ), $uid ) : false,
), (string) $app->attribute( 'title' ) );
