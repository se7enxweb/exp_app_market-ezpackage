<?php
/**
 * File containing the expAppMarketSplit class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * How one payment is divided (owner decisions: the payment fees come off first, then the store takes its commission,
 * 15 % unless the seller's partner level has a lower rate, and the rest goes to the seller; the tax the seller charges
 * on the invoice belongs to the seller, who remits it). All amounts in minor units of the sale's currency.
 *
 *   gross       what the buyer paid (price - discount + tax)
 *   fee         the payment provider's fee for this payment
 *   tax         the tax on the seller's invoice (passed to the seller in full)
 *   base        gross - tax - fee: what is divided
 *   commission  base * rate, rounded half up
 *   seller_net  base - commission + tax: what the seller is owed (before the holdback)
 *
 * A fee larger than the sale (a tiny price with a fixed fee) leaves base at 0: no commission, and the seller still
 * gets the tax. Example: USD 99.00 with 19 % tax = 117.81 gross, fee 3.72: base 95.28, commission 14.29, seller
 * 80.99 + 18.81 tax = 99.80. Check: 3.72 + 14.29 + 99.80 = 117.81.
 */
class expAppMarketSplit
{
    /**
     * @param int $gross
     * @param int $fee
     * @param int $tax
     * @param int $rate commission in basis points (1500 = 15 %)
     * @return array gross, fee, tax, base, commission, commission_rate, seller_net
     */
    public static function compute( $gross, $fee, $tax, $rate )
    {
        $gross = max( 0, (int) $gross );
        $fee = max( 0, (int) $fee );
        $tax = max( 0, min( (int) $tax, $gross ) );
        $rate = max( 0, min( 10000, (int) $rate ) );
        $base = max( 0, $gross - $tax - $fee );
        $commission = expAppMarketMoney::percentOf( $base, $rate );
        // a fee above the untaxed part comes out of the tax share last, so the three parts always add up to gross
        $taxShare = min( $tax, $gross - $fee - $base );
        $taxShare = max( 0, $taxShare );
        $sellerNet = $base - $commission + $taxShare;
        return array(
            'gross' => $gross,
            'fee' => $fee,
            'tax' => $tax,
            'base' => $base,
            'commission' => $commission,
            'commission_rate' => $rate,
            'seller_net' => $sellerNet,
        );
    }

    /**
     * A refund of $amount of a sale, divided back in the same proportions: the seller gives back their share, the
     * store its commission; the provider's fee is not returned by the providers and stays a loss of the seller's
     * share (so the store never pays for a refund it did not cause). A full refund reverses everything.
     *
     * @return array refund, commission_back, seller_back
     */
    public static function refund( array $split, $amount )
    {
        $amount = max( 0, min( (int) $amount, (int) $split['gross'] ) );
        if ( $amount === (int) $split['gross'] )
            return array( 'refund' => $amount, 'commission_back' => (int) $split['commission'],
                          'seller_back' => $amount - (int) $split['commission'] );
        $commissionBack = $split['gross'] > 0 ? intdiv( (int) $split['commission'] * $amount, (int) $split['gross'] ) : 0;
        return array( 'refund' => $amount, 'commission_back' => $commissionBack, 'seller_back' => $amount - $commissionBack );
    }

    /** @return array holdback, payable: the part of a seller's net held back for the holdback days */
    public static function holdback( $sellerNet, $percent )
    {
        $sellerNet = max( 0, (int) $sellerNet );
        $holdback = expAppMarketMoney::percentOf( $sellerNet, (int) $percent * 100 );
        return array( 'holdback' => $holdback, 'payable' => $sellerNet - $holdback );
    }
}
