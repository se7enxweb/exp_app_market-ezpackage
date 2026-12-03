<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The buyer's page on the store: purchases, licenses (lifetime or subscription, state, key prefix), invoices, refund
// requests, cancel a subscription, a signed download link, the install commands.
$Module = $Params['Module'];
// Not signed in: the page that explains the account, with the sign-in; signed in without market/buy: access denied.
if ( ( $gate = expAppMarketView::gate( $Module, 'buy', 'account' ) ) !== null )
    return $gate;
$uid = expAppMarketView::userID();
$rows = array();
foreach ( expAppMarketLicense::fetchWhere( array( 'buyer_id' => $uid, 'store' => expAppMarket::store() ), null, 0, 200 ) as $license )
{
    $app = $license->app();
    $purchase = $license->purchase();
    $payments = array();
    foreach ( expAppMarketPurchase::fetchWhere( array( 'license_id' => (int) $license->attribute( 'id' ) ), array( 'id' => 'asc' ), 0, 100 ) as $p )
    {
        $invoice = $p->invoice();
        $payments[] = array( 'id' => (int) $p->attribute( 'id' ), 'kind' => (string) $p->attribute( 'kind' ), 'paid' => (int) $p->attribute( 'paid' ),
                             'state' => (string) $p->attribute( 'state' ), 'gross' => expAppMarketMoney::format( (int) $p->attribute( 'gross' ), (string) $p->attribute( 'currency' ) ),
                             'invoice_id' => $invoice ? (int) $invoice->attribute( 'id' ) : 0, 'invoice_no' => $invoice ? (string) $invoice->attribute( 'invoice_no' ) : '',
                             'refundable' => $p->refundable(), 'window' => $p->refundWindow() );
    }
    $rows[] = array( 'license' => $license, 'app' => $app, 'payments' => $payments, 'active' => $license->isActive(),
                     'purchase_id' => $purchase ? (int) $purchase->attribute( 'id' ) : 0, 'host' => (string) $license->attribute( 'registry' ) );
}
$refunds = expAppMarketRefund::fetchWhere( array( 'buyer_id' => $uid ), null, 0, 50 );
return expAppMarketView::page( 'account', array( 'rows' => $rows, 'refunds' => $refunds, 'reasons' => expAppMarketRefund::REASONS,
                                                 'katalyst' => class_exists( 'expKatalystAccessService' ) ), 'Your apps and licenses' );
