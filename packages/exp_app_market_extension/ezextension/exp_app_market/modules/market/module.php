<?php
/**
 * exp_app_market: the paid side of the App Store on the store sites.
 *
 *   market/app/<id>                 an app's page: price, warranty, support, guarantees, quality, seller score, reviews
 *   market/checkout                 POST: starts a purchase (policy market/buy) and goes to the provider's page
 *   market/buy/<id>                 the checkout form (also the target of a site admin's Buy button, with (return))
 *   market/return/<purchase>        back from the provider: confirms, shows the license key once
 *   market/cancel/<purchase>        the buyer cancelled at the provider
 *   market/pay/<purchase>           the crypto payment page (address and exact amount), with (check)/1 as JSON
 *   market/webhook/<provider>       the providers' webhooks (signed; no session)
 *   market/account                  the buyer: purchases, licenses, keys, invoices, refunds, subscriptions
 *   market/invoice/<id>             one invoice (buyer, seller or staff)
 *   market/download/<license>/<v>   a signed, expiring manual download
 *   market/action                   POST: review, refund request, escalation, cancel a subscription, download link
 *   market/seller[/<tab>]           the seller dashboard (policy market/sell); tabs connect, connected, reconnect: Stripe Connect
 *   market/invite/<seller>/<expires>/<token>/<sig>  a seller's invite: takes over a seller record waiting for its owner
 *   market/screenshot/<app>/<n>     a screenshot of an app's page, from the store's storage
 *   market/listing                  ask for a package to be listed in the App Store (signed in); the staff review it on
 *                                   market/admin/requests, the owner approves it (exp_app_store ApprovedPackages[])
 *   market/admin[/<tab>]            the store's administration (policy market/admin)
 *   market/api/<action>             JSON for a buyer's site: claim (the key of a purchase made from its admin)
 *   market/registrykeys             the registry side of the remote key issuer (signed; [Registry] Role=registry)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

$Module = array( 'name' => 'App Market', 'variable_params' => true );

$ViewList = array();
$ViewList['app'] = array( 'script' => 'app.php', 'functions' => array( 'read' ), 'params' => array( 'AppID' ), 'unordered_params' => array( 'lang' => 'Lang' ) );
$ViewList['buy'] = array( 'script' => 'buy.php', 'functions' => array( 'buy' ), 'params' => array( 'AppID' ),
                          'unordered_params' => array( 'return' => 'Return', 'tier' => 'Tier' ) );
$ViewList['checkout'] = array( 'script' => 'checkout.php', 'functions' => array( 'buy' ), 'params' => array() );
$ViewList['return'] = array( 'script' => 'return.php', 'functions' => array( 'buy' ), 'params' => array( 'PurchaseID' ) );
$ViewList['cancel'] = array( 'script' => 'cancel.php', 'functions' => array( 'buy' ), 'params' => array( 'PurchaseID' ) );
$ViewList['pay'] = array( 'script' => 'pay.php', 'functions' => array( 'buy' ), 'params' => array( 'PurchaseID' ),
                          'unordered_params' => array( 'check' => 'Check' ) );
$ViewList['webhook'] = array( 'script' => 'webhook.php', 'params' => array( 'Provider' ) );
$ViewList['account'] = array( 'script' => 'account.php', 'functions' => array( 'buy' ), 'params' => array() );
$ViewList['invoice'] = array( 'script' => 'invoice.php', 'functions' => array( 'read' ), 'params' => array( 'InvoiceID' ) );
$ViewList['download'] = array( 'script' => 'download.php', 'params' => array( 'LicenseID', 'Version' ),
                               'unordered_params' => array( 'expires' => 'Expires', 'user' => 'User', 'sig' => 'Sig' ) );
$ViewList['action'] = array( 'script' => 'action.php', 'functions' => array( 'read' ), 'params' => array() );
$ViewList['seller'] = array( 'script' => 'seller.php', 'functions' => array( 'sell' ), 'params' => array( 'Tab' ) );
$ViewList['admin'] = array( 'script' => 'admin.php', 'functions' => array( 'admin' ), 'default_navigation_part' => 'expappmarketnavigationpart',
                            'params' => array( 'Tab' ) );
$ViewList['api'] = array( 'script' => 'api.php', 'params' => array( 'Action' ), 'unordered_params' => array( 'vendor' => 'Vendor', 'package' => 'Package' ) );
$ViewList['registrykeys'] = array( 'script' => 'registrykeys.php', 'params' => array() );
$ViewList['invite'] = array( 'script' => 'invite.php', 'params' => array( 'SellerID', 'Expires', 'Token', 'Sig' ) );
$ViewList['screenshot'] = array( 'script' => 'screenshot.php', 'params' => array( 'AppID', 'Number' ) );
$ViewList['listing'] = array( 'script' => 'listing.php', 'functions' => array( 'read' ), 'params' => array() );

$FunctionList = array();
// See the store's app pages and invoices of one's own (anonymous users too, for app pages)
$FunctionList['read'] = array();
// Buy apps, see one's purchases and licenses, ask for refunds, write reviews
$FunctionList['buy'] = array();
// The seller dashboard: apps, sales, analytics, payouts, refunds, review replies, tax rules
$FunctionList['sell'] = array();
// The store's administration: sellers and partner levels, the review queue, refunds to decide, payouts, strikes
$FunctionList['admin'] = array();
