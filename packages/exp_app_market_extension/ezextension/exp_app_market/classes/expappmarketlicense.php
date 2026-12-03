<?php
/**
 * File containing the expAppMarketLicense, expAppMarketPurchase and expAppMarketInvoice classes.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * What a buyer owns (table expmkt_license). Bound to the buyer's account, unlimited sites (decision 12, follow-up 2):
 * the key opens the app's package in the registry; the license itself is checked only when an update is downloaded
 * (final 3: installed apps never phone home).
 *
 *   kind lifetime       a one-time purchase: every version (upgrade_policy free) or up to max_major
 *   kind subscription   until period_end; auto_renew moves it on; lapsed: the app keeps running at the last version,
 *                       downloads and support stop until a renewal (decision 23, final 14)
 *   state revoked       after a refund (decision 21): no updates, no support; the installed GPL code keeps running
 */
class expAppMarketLicense extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_license', __CLASS__, array( 'function_attributes' => array(
            'app' => 'app', 'active' => 'isActive', 'purchase' => 'purchase', 'guarantees' => 'guarantees' ) ) );
    }

    /** @return expAppMarketApp|null */
    public function app()
    {
        return expAppMarketApp::fetch( (int) $this->attribute( 'app_id' ) );
    }

    /** @return expAppMarketPurchase|null */
    public function purchase()
    {
        return expAppMarketPurchase::fetch( (int) $this->attribute( 'purchase_id' ) );
    }

    public function isActive()
    {
        if ( $this->attribute( 'state' ) !== 'active' )
            return false;
        return $this->attribute( 'kind' ) !== 'subscription' || (int) $this->attribute( 'period_end' ) >= expAppMarket::now();
    }

    /** @return bool whether the license opens a version (major upgrades of a lifetime license with a paid upgrade policy) */
    public function coversVersion( $version )
    {
        $max = (int) $this->attribute( 'max_major' );
        if ( !$max || !preg_match( '/^v?(\d+)/', (string) $version, $m ) )
            return true;
        return (int) $m[1] <= $max;
    }

    /** @return string[] the guarantees of the app at the time of purchase (kept on the purchase's invoice lines) */
    public function guarantees()
    {
        $purchase = $this->purchase();
        $invoice = $purchase ? expAppMarketInvoice::fetch( (int) $purchase->attribute( 'invoice_id' ) ) : null;
        $lines = $invoice ? $invoice->json( 'line_items' ) : array();
        return isset( $lines['guarantees'] ) ? (array) $lines['guarantees'] : array();
    }

    /**
     * Makes the license and its registry key for a paid purchase.
     * @return array( expAppMarketLicense, string the key in clear text: shown and mailed once )
     */
    public static function issue( expAppMarketApp $app, expAppMarketPurchase $purchase, $periodEnd = 0 )
    {
        $recurring = $app->isRecurring();
        $maxMajor = 0;
        if ( !$recurring && $app->attribute( 'upgrade_policy' ) !== 'free' )
            $maxMajor = max( 1, (int) $app->attribute( 'major_version' ) );
        $buyer = (int) $purchase->attribute( 'buyer_id' );
        $issuer = expAppMarketIssuer::instance();
        // one key for the app's package and, for a bundle, every package it includes (a comma list: the registry's scope)
        $key = $issuer->create( implode( ',', $app->licensedPackages() ), $buyer, $recurring ? (int) $periodEnd : 0,
                                expAppMarket::store() . ' purchase ' . (int) $purchase->attribute( 'id' ) );
        $license = new self( array(
            'store' => expAppMarket::store(),
            'app_id' => (int) $app->attribute( 'id' ),
            'buyer_id' => $buyer,
            'purchase_id' => (int) $purchase->attribute( 'id' ),
            'key_ref' => (string) $key['ref'],
            'key_prefix' => (string) $key['prefix'],
            'registry' => (string) $key['registry'],
            'state' => 'active',
            'kind' => $recurring ? 'subscription' : 'lifetime',
            'max_major' => $maxMajor,
            'period_end' => $recurring ? (int) $periodEnd : 0,
            'billing_interval' => $recurring ? (string) $app->attribute( 'billing_interval' ) : '',
            'provider' => (string) $purchase->attribute( 'provider' ),
            'provider_sub' => (string) $purchase->attribute( 'provider_sub' ),
            'auto_renew' => $recurring && (string) $purchase->attribute( 'provider_sub' ) !== '' ? 1 : 0,
        ) );
        $license->save();
        return array( $license, (string) $key['key'] );
    }

    /** Moves a subscription to a new period end (a renewal) and its registry key with it. */
    public function extend( $periodEnd )
    {
        $this->setAttribute( 'period_end', (int) $periodEnd );
        $this->setAttribute( 'state', 'active' );
        $this->setAttribute( 'reminded', 0 );
        $this->save();
        expAppMarketIssuer::instance()->setExpiry( (string) $this->attribute( 'key_ref' ), (int) $periodEnd );
    }

    /** Revokes the license and its registry key (a refund, a chargeback). The installed code keeps running. */
    public function revoke( $reason )
    {
        $this->setAttribute( 'state', 'revoked' );
        $this->setAttribute( 'revoked', expAppMarket::now() );
        $this->setAttribute( 'revoke_reason', mb_substr( (string) $reason, 0, 255 ) );
        $this->setAttribute( 'auto_renew', 0 );
        $this->save();
        expAppMarketIssuer::instance()->revoke( (string) $this->attribute( 'key_ref' ) );
    }

    /** A subscription past its period without renewal: updates and support stop, the app keeps working. */
    public function lapse()
    {
        $this->setAttribute( 'state', 'lapsed' );
        $this->save();
    }
}

/**
 * One payment (table expmkt_purchase): a purchase, a renewal or an upgrade. The kernel shop's order (ezorder) holds the
 * checkout; this row holds what the market needs: the provider and its references, the split, the license, the invoice.
 * States: pending, paid, refunded (in full; refunded_amount for a part), failed, cancelled.
 */
class expAppMarketPurchase extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_purchase', __CLASS__, array( 'function_attributes' => array(
            'app' => 'app', 'license' => 'license', 'invoice' => 'invoice', 'refundable' => 'refundable', 'refund_window' => 'refundWindow' ) ) );
    }

    public function app()
    {
        return expAppMarketApp::fetch( (int) $this->attribute( 'app_id' ) );
    }

    public function license()
    {
        return expAppMarketLicense::fetch( (int) $this->attribute( 'license_id' ) );
    }

    public function invoice()
    {
        return expAppMarketInvoice::fetch( (int) $this->attribute( 'invoice_id' ) );
    }

    /** @return expAppMarketPurchase|null by the provider's reference */
    public static function fetchByRef( $provider, $ref )
    {
        return self::fetchOne( array( 'provider' => (string) $provider, 'provider_ref' => (string) $ref ) );
    }

    /** @return string money_back (within the days), guarantee (later: works as described, compatibility, security), or '' */
    public function refundWindow()
    {
        if ( $this->attribute( 'state' ) !== 'paid' )
            return '';
        return expAppMarket::now() <= (int) $this->attribute( 'paid' ) + expAppMarket::moneyBackDays() * 86400 ? 'money_back' : 'guarantee';
    }

    public function refundable()
    {
        return $this->refundWindow() !== '' && !expAppMarketRefund::fetchOne( array( 'purchase_id' => (int) $this->attribute( 'id' ),
                                                                                    'state' => array( array( 'requested', 'approved', 'escalated' ) ) ) );
    }

    /** @return array the split of this payment as stored */
    public function split()
    {
        return array( 'gross' => (int) $this->attribute( 'gross' ), 'fee' => (int) $this->attribute( 'fee' ), 'tax' => (int) $this->attribute( 'tax' ),
                      'commission' => (int) $this->attribute( 'commission' ), 'seller_net' => (int) $this->attribute( 'seller_net' ) );
    }
}

/**
 * An invoice (table expmkt_invoice). Sales are invoiced in the seller's name to the buyer, with the seller's tax
 * (decision 6, follow-up 1); the store invoices its commission to the seller once per payout (kind commission).
 * issuer, recipient and line_items are kept as they were at the time (JSON), so a later change of a name or an
 * address never rewrites an issued invoice.
 */
class expAppMarketInvoice extends expAppMarketObject
{
    public static function definition()
    {
        return self::tableDefinition( 'expmkt_invoice', __CLASS__, array( 'function_attributes' => array(
            'issuer_data' => 'issuerData', 'recipient_data' => 'recipientData', 'lines' => 'lines' ) ) );
    }

    public function issuerData()
    {
        return $this->json( 'issuer' );
    }

    public function recipientData()
    {
        return $this->json( 'recipient' );
    }

    public function lines()
    {
        return $this->json( 'line_items' );
    }

    /** @return expAppMarketInvoice the sale invoice of a paid purchase, in the seller's name */
    public static function forSale( expAppMarketPurchase $purchase, expAppMarketSeller $seller, expAppMarketApp $app, array $buyer )
    {
        $currency = (string) $purchase->attribute( 'currency' );
        $price = (int) $purchase->attribute( 'price' );
        $discount = (int) $purchase->attribute( 'discount' );
        $lines = array(
            'items' => array( array( 'text' => (string) $app->attribute( 'title' ) . ( $purchase->attribute( 'tier' ) !== '' ? ' (' . $purchase->attribute( 'tier' ) . ')' : '' )
                                                . ( $purchase->attribute( 'period_end' ) ? ', ' . gmdate( 'Y-m-d', (int) $purchase->attribute( 'period_start' ) ) . ' to ' . gmdate( 'Y-m-d', (int) $purchase->attribute( 'period_end' ) ) : '' ),
                                     'amount' => $price + $discount ) ),
            'discount' => $discount,
            'net' => $price,
            'tax' => array( 'label' => (string) $purchase->attribute( 'tax_label' ), 'rate' => (int) $purchase->attribute( 'tax_rate' ),
                            'amount' => (int) $purchase->attribute( 'tax' ) ),
            'total' => (int) $purchase->attribute( 'gross' ),
            'paid_with' => (string) $purchase->attribute( 'provider' ),
            'guarantees' => $app->guarantees(),
            'note' => 'Sold by ' . (string) $seller->attribute( 'legal_name' ) . ' through ' . expAppMarket::storeName()
                    . '. The seller is responsible for the tax on this invoice.',
        );
        $invoice = new self( array(
            'store' => expAppMarket::store(), 'kind' => 'sale', 'purchase_id' => (int) $purchase->attribute( 'id' ),
            'seller_id' => (int) $seller->attribute( 'id' ), 'buyer_id' => (int) $purchase->attribute( 'buyer_id' ),
            'invoice_no' => $seller->nextInvoiceNumber(), 'currency' => $currency, 'net' => $price, 'tax' => (int) $purchase->attribute( 'tax' ),
            'total' => (int) $purchase->attribute( 'gross' ), 'issued' => expAppMarket::now(),
        ) );
        $invoice->setJSON( 'issuer', array( 'name' => (string) $seller->attribute( 'legal_name' ), 'address' => (string) $seller->attribute( 'address' ),
                                            'country' => (string) $seller->attribute( 'country' ), 'tax_id' => (string) $seller->attribute( 'tax_id' ) ) );
        $invoice->setJSON( 'recipient', $buyer );
        $invoice->setJSON( 'line_items', $lines );
        $invoice->save();
        return $invoice;
    }

    /** @return expAppMarketInvoice the store's commission invoice to a seller for a payout */
    public static function forCommission( expAppMarketPayout $payout, expAppMarketSeller $seller )
    {
        $store = (array) expAppMarket::setting( 'Market', 'Operator', array() );
        $year = gmdate( 'Y', expAppMarket::now() );
        $invoice = new self( array(
            'store' => expAppMarket::store(), 'kind' => 'commission', 'payout_id' => (int) $payout->attribute( 'id' ),
            'seller_id' => (int) $seller->attribute( 'id' ), 'invoice_no' => 'C-' . $year . '-' . str_pad( (string) (int) $payout->attribute( 'id' ), 6, '0', STR_PAD_LEFT ),
            'currency' => (string) $payout->attribute( 'currency' ), 'net' => (int) $payout->attribute( 'commission' ), 'tax' => 0,
            'total' => (int) $payout->attribute( 'commission' ), 'issued' => expAppMarket::now(),
        ) );
        $invoice->setJSON( 'issuer', array( 'name' => (string) ( $store['name'] ?? expAppMarket::storeName() ), 'address' => (string) ( $store['address'] ?? '' ),
                                            'tax_id' => (string) ( $store['tax_id'] ?? '' ) ) );
        $invoice->setJSON( 'recipient', array( 'name' => (string) $seller->attribute( 'legal_name' ), 'address' => (string) $seller->attribute( 'address' ),
                                               'country' => (string) $seller->attribute( 'country' ), 'tax_id' => (string) $seller->attribute( 'tax_id' ) ) );
        $invoice->setJSON( 'line_items', array( 'items' => array( array( 'text' => 'Commission of ' . expAppMarket::storeName() . ' for ' . $payout->attribute( 'period_key' )
                                                                       . ' (' . expAppMarketMoney::format( (int) $payout->attribute( 'gross' ), (string) $payout->attribute( 'currency' ) ) . ' of sales, after payment fees)',
                                                                       'amount' => (int) $payout->attribute( 'commission' ) ) ),
                                                'total' => (int) $payout->attribute( 'commission' ), 'note' => 'Deducted from the payout.' ) );
        $invoice->save();
        return $invoice;
    }
}
