<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The crypto payment page: the store's address and the exact amount; (check)/1 asks the chain (JSON) and completes
// the purchase when the transfer is confirmed.
$Module = $Params['Module'];
$purchase = expAppMarketPurchase::fetch( (int) $Params['PurchaseID'] );
if ( !$purchase || (int) $purchase->attribute( 'buyer_id' ) !== expAppMarketView::userID() || $purchase->attribute( 'provider' ) !== 'tron' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
$tron = expAppMarketPaymentProvider::get( 'tron' );
if ( !empty( $Params['Check'] ) )
{
    try
    {
        if ( $purchase->attribute( 'state' ) === 'pending' )
            expAppMarketCheckout::complete( $purchase, $tron->confirm( $purchase->toArray(), array() ) );
        $purchase = expAppMarketPurchase::fetch( (int) $purchase->attribute( 'id' ) );
        expAppMarketView::json( array( 'state' => (string) $purchase->attribute( 'state' ),
                                       'next' => $purchase->attribute( 'state' ) === 'paid' ? expAppMarket::url( 'market/return/' . (int) $purchase->attribute( 'id' ) ) : '' ) );
    }
    catch ( expAppMarketException $e )
    {
        expAppMarketView::json( array( 'state' => 'error', 'message' => $e->getMessage() ), $e->status() );
    }
}
return expAppMarketView::page( 'pay', array(
    'purchase' => $purchase, 'app' => $purchase->app(), 'address' => $tron->address(), 'coin' => $tron->coin(),
    'amount' => $tron->coinDecimal( (string) $purchase->attribute( 'coin_amount' ) ), 'test' => !$tron->isLive(),
    'gross_text' => expAppMarketMoney::format( (int) $purchase->attribute( 'gross' ), (string) $purchase->attribute( 'currency' ) ),
), 'Pay with ' . $tron->coin() );
