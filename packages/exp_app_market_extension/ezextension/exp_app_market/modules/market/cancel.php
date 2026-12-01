<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

// The buyer cancelled at the provider: the purchase and its temporary order stay pending and are cleaned up later.
$Module = $Params['Module'];
$purchase = expAppMarketPurchase::fetch( (int) $Params['PurchaseID'] );
if ( $purchase && (int) $purchase->attribute( 'buyer_id' ) === expAppMarketView::userID() && $purchase->attribute( 'state' ) === 'pending' )
{
    $purchase->setAttribute( 'state', 'cancelled' );
    $purchase->save();
    expAppMarketView::flash( 'The payment was cancelled; nothing was charged.', 'warn' );
    return $Module->redirectTo( '/market/app/' . (int) $purchase->attribute( 'app_id' ) );
}
return $Module->redirectTo( '/market/account' );
