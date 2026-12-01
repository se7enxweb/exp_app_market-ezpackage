<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// One invoice: the buyer, the seller who issued it (sales) or received it (commission), or the store's staff.
$Module = $Params['Module'];
$invoice = expAppMarketInvoice::fetch( (int) $Params['InvoiceID'] );
$uid = expAppMarketView::userID();
$seller = $invoice ? expAppMarketSeller::fetch( (int) $invoice->attribute( 'seller_id' ) ) : null;
$allowed = $invoice && $uid && ( (int) $invoice->attribute( 'buyer_id' ) === $uid || ( $seller && (int) $seller->attribute( 'user_id' ) === $uid ) || expAppMarketView::can( 'admin' ) );
if ( !$allowed )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
$currency = (string) $invoice->attribute( 'currency' );
$lines = $invoice->lines();
$items = array();
foreach ( (array) ( $lines['items'] ?? array() ) as $item )
    $items[] = array( 'text' => (string) $item['text'], 'amount' => expAppMarketMoney::format( (int) $item['amount'], $currency ) );
return expAppMarketView::page( 'invoice', array(
    'invoice' => $invoice, 'issuer' => $invoice->issuerData(), 'recipient' => $invoice->recipientData(), 'items' => $items,
    'discount' => !empty( $lines['discount'] ) ? expAppMarketMoney::format( (int) $lines['discount'], $currency ) : '',
    'net' => expAppMarketMoney::format( (int) $invoice->attribute( 'net' ), $currency ),
    'tax_label' => (string) ( $lines['tax']['label'] ?? '' ), 'tax_rate' => isset( $lines['tax']['rate'] ) ? ( (int) $lines['tax']['rate'] / 100 ) : 0,
    'tax' => expAppMarketMoney::format( (int) $invoice->attribute( 'tax' ), $currency ),
    'total' => expAppMarketMoney::format( (int) $invoice->attribute( 'total' ), $currency ),
    'note' => (string) ( $lines['note'] ?? '' ), 'guarantees' => (array) ( $lines['guarantees'] ?? array() ),
), 'Invoice ' . $invoice->attribute( 'invoice_no' ) );
