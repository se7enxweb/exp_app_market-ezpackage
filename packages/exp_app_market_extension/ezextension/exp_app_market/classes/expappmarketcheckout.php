<?php
/**
 * File containing the expAppMarketCheckout class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * A purchase from start to license:
 *
 * 1. start(): the quote (expAppMarketPricing), the seller's tax for the buyer's country (expAppMarketTax), an order of
 *    the kernel shop (ezproductcollection, ezorder, temporary until paid), the purchase row, a claim token, and the
 *    provider's hosted payment page.
 * 2. complete(): from the buyer's return (confirm) or the provider's webhook, whichever comes first (idempotent): the
 *    amount is checked, the split computed with the real fee, the order activated, the license and its registry key
 *    made, the invoice in the seller's name issued, the receipt and the key mailed.
 * 3. renew(), subscriptionEnded(): the provider's renewals and cancellations.
 * 4. daily(): reminders before a renewal, lapsed subscriptions, refunds past the seller's days, partner checks and
 *    security deadlines.
 *
 * The claim token: the license key is shown once on the return page and, for a purchase from a site's admin, handed to
 * that site once (market/api/claim). The market keeps no key it could read: at start a key pair is derived from the
 * token (only the token's SHA-256 and the public key are stored); at completion the key is sealed to that public key;
 * only the token opens it. A claim is good for ClaimDays (7).
 */
class expAppMarketCheckout
{
    /**
     * @param array $o provider, tier, coupon, country, vat_id, email, name, return_url (a site admin's return), upgrade (bool)
     * @return array redirect, purchase (expAppMarketPurchase), token (the claim token: keep it in the session)
     */
    public static function start( expAppMarketApp $app, $buyerID, array $o )
    {
        if ( !(int) $buyerID )
            throw new expAppMarketException( 'Sign in to buy.', 403 );
        if ( !$app->onSale() )
            throw new expAppMarketException( $app->isPaid() && !expAppMarket::paidSalesEnabled() ? expAppMarket::paidSalesOffReason() : 'This app is not on sale.', 409 );
        $seller = $app->seller();
        if ( (int) $seller->attribute( 'user_id' ) === (int) $buyerID )
            throw new expAppMarketException( 'You cannot buy your own app.', 409 );
        $provider = expAppMarketPaymentProvider::get( (string) ( $o['provider'] ?? '' ) );
        $provider->assertUsable();
        $country = strtoupper( (string) ( $o['country'] ?? '' ) );
        if ( !preg_match( '/^[A-Z]{2}$/', $country ) )
            throw new expAppMarketException( 'Choose your country (the seller\'s tax depends on it).' );
        $returnURL = (string) ( $o['return_url'] ?? '' );
        if ( $returnURL !== '' && !preg_match( '{^https?://[^\s]+$}i', $returnURL ) )
            throw new expAppMarketException( 'The return address is not valid.' );
        $row = $app->pricingRow();
        $upgradeFrom = null;
        if ( !empty( $o['upgrade'] ) )
        {
            $old = expAppMarketLicense::fetchOne( array( 'app_id' => (int) $app->attribute( 'id' ), 'buyer_id' => (int) $buyerID, 'state' => 'active', 'kind' => 'lifetime' ) );
            if ( $old )
                $upgradeFrom = (int) $old->attribute( 'max_major' );
        }
        $used = (int) expAppMarketPurchase::countWhere( array( 'app_id' => (int) $app->attribute( 'id' ), 'state' => 'paid' ) );
        $quote = expAppMarketPricing::quote( $row, array( 'tier' => (string) ( $o['tier'] ?? '' ), 'coupon' => (string) ( $o['coupon'] ?? '' ),
                                                          'coupon_used' => $used ) + ( $upgradeFrom !== null ? array( 'upgrade_from_major' => $upgradeFrom ) : array() ) );
        if ( $quote['price'] <= 0 )
            throw new expAppMarketException( 'Nothing to pay: this is free for you.', 409 );
        // an EU VAT id counts only when VIES confirms it (or VIES is down: fail-open, recorded)
        $vies = expAppMarketVies::check( (string) ( $o['vat_id'] ?? '' ), $country );
        if ( !$vies['business'] && $vies['message'] !== '' )
            throw new expAppMarketException( $vies['message'] );
        $o['vat_id'] = $vies['business'] ? $vies['id'] : '';
        $tax = self::taxFor( $quote['price'], $seller, $country, $vies );
        $currency = (string) $app->attribute( 'currency' );
        if ( $quote['recurring'] && !$provider->supportsAutoRenew() && $quote['trial_days'] )
            throw new expAppMarketException( 'A free trial needs a payment method that renews (card or PayPal).', 409 );

        $token = expAppMarket::token( 32 );
        $purchase = new expAppMarketPurchase( array(
            'store' => expAppMarket::store(), 'app_id' => (int) $app->attribute( 'id' ), 'seller_id' => (int) $seller->attribute( 'id' ),
            'buyer_id' => (int) $buyerID, 'kind' => $upgradeFrom !== null ? 'upgrade' : 'purchase', 'tier' => (string) ( $o['tier'] ?? '' ),
            'provider' => $provider->name(), 'currency' => $currency, 'price' => $tax['net'], 'discount' => $quote['discount'],
            'tax' => $tax['tax'], 'tax_label' => $tax['label'], 'tax_rate' => $tax['rate'], 'gross' => $tax['gross'],
            'buyer_country' => $country, 'state' => 'pending', 'return_url' => mb_substr( $returnURL, 0, 500 ),
            'claim_hash' => hash( 'sha256', $token ), 'claim_box' => 'pk:' . base64_encode( self::claimPublicKey( $token ) ),
        ) );
        $purchase->save();
        $purchase->setAttribute( 'order_id', self::createOrder( $app, $purchase, $o ) );
        if ( $provider instanceof expAppMarketTronPay )
        {
            $purchase->setAttribute( 'coin', $provider->coin() );
            $purchase->setAttribute( 'coin_amount', $provider->coinAmount( $tax['gross'], $currency, (int) $purchase->attribute( 'id' ) ) );
        }
        $id = (int) $purchase->attribute( 'id' );
        $checkout = $provider->startCheckout( array(
            'purchase' => $id, 'amount' => $tax['gross'], 'currency' => $currency, 'title' => (string) $app->attribute( 'title' ),
            'description' => (string) $app->attribute( 'summary' ), 'interval' => $quote['interval'], 'trial_days' => $quote['trial_days'],
            'email' => (string) ( $o['email'] ?? '' ),
            'success_url' => expAppMarket::url( 'market/return/' . $id ), 'cancel_url' => expAppMarket::url( 'market/cancel/' . $id ),
        ) );
        $purchase->setAttribute( 'provider_ref', (string) $checkout['ref'] );
        $purchase->save();
        expAppMarketStat::count( (int) $app->attribute( 'id' ), 'checkouts' );
        return array( 'redirect' => (string) $checkout['redirect'], 'purchase' => $purchase, 'token' => $token );
    }

    /**
     * What a checkout would charge and how the payment would be divided, without a purchase, an order or a payment (for
     * staff checks of a listing, drafts included): the quote, the seller's tax for the buyer's country and VAT id, the
     * gross, the payment fee (given, or the provider's FeePercent/FeeFixed estimate) and the split with the seller's
     * commission in force (their own, set by staff, or the level's rate).
     * @param array $o country, vat_id, tier, coupon, provider, fee (minor units; overrides the estimate)
     * @return array price, discount, tax, tax_label, tax_rate, gross, currency, fee, base, commission, commission_rate,
     *               seller_net, seller_tax_share, recurring, interval
     */
    public static function preview( expAppMarketApp $app, expAppMarketSeller $seller, array $o )
    {
        $country = strtoupper( (string) ( $o['country'] ?? '' ) );
        if ( !preg_match( '/^[A-Z]{2}$/', $country ) )
            throw new expAppMarketException( 'Name the buyer\'s country (two letters).' );
        $quote = expAppMarketPricing::quote( $app->pricingRow(), array( 'tier' => (string) ( $o['tier'] ?? '' ), 'coupon' => (string) ( $o['coupon'] ?? '' ) ) );
        $vies = expAppMarketVies::check( (string) ( $o['vat_id'] ?? '' ), $country );
        $tax = self::taxFor( $quote['price'], $seller, $country, $vies );
        if ( isset( $o['fee'] ) && $o['fee'] !== null && $o['fee'] !== '' )
            $fee = (int) $o['fee'];
        else
        {
            try
            {
                $fee = expAppMarketPaymentProvider::get( (string) ( $o['provider'] ?? 'stripe' ) )->estimatedFee( $tax['gross'] );
            }
            catch ( expAppMarketException $e )
            {
                $fee = 0;
            }
        }
        $split = expAppMarketSplit::compute( $tax['gross'], $fee, $tax['tax'], $seller->commissionRate() );
        return array( 'vies' => $vies['state'], 'business' => $vies['business'], 'vies_message' => $vies['message'],
                      'price' => $tax['net'], 'discount' => $quote['discount'], 'tax' => $tax['tax'], 'tax_label' => $tax['label'],
                      'tax_rate' => $tax['rate'], 'gross' => $tax['gross'], 'currency' => (string) $app->attribute( 'currency' ),
                      'fee' => $split['fee'], 'base' => $split['base'], 'commission' => $split['commission'], 'commission_rate' => $split['commission_rate'],
                      'seller_net' => $split['seller_net'], 'seller_tax_share' => $split['seller_net'] - $split['base'] + $split['commission'],
                      'recurring' => $quote['recurring'], 'interval' => $quote['interval'] );
    }

    /**
     * The seller's tax for a buyer: the buyer is a business only with a VAT id VIES confirmed (or one VIES could not
     * check: fail-open, the label says so); every other buyer is taxed as a consumer.
     * @param array $vies expAppMarketVies::check()
     * @return array expAppMarketTax::apply()
     */
    public static function taxFor( $price, expAppMarketSeller $seller, $country, array $vies )
    {
        $tax = expAppMarketTax::apply( $price, $seller->taxRules(), $country, $vies['business'] ? $vies['id'] : '' );
        if ( $vies['state'] === 'unchecked' && $vies['business'] && $tax['label'] !== '' )
            $tax['label'] = mb_substr( $tax['label'] . ' (VAT id not yet confirmed by VIES)', 0, 64 );
        return $tax;
    }

    /** @return int the id of a temporary order of the kernel shop for the purchase (0 when the shop is not there) */
    protected static function createOrder( expAppMarketApp $app, expAppMarketPurchase $purchase, array $o )
    {
        if ( !expAppMarket::booted() || !class_exists( 'eZOrder' ) )
            return 0;
        $db = eZDB::instance();
        $db->begin();
        $collection = eZProductCollection::create();
        $collection->setAttribute( 'currency_code', (string) $purchase->attribute( 'currency' ) );
        $collection->store();
        $item = eZProductCollectionItem::create( (int) $collection->attribute( 'id' ) );
        $item->setAttribute( 'contentobject_id', 0 );
        $item->setAttribute( 'item_count', 1 );
        $item->setAttribute( 'name', mb_substr( (string) $app->attribute( 'title' ), 0, 255 ) );
        $item->setAttribute( 'price', expAppMarketMoney::decimal( (int) $purchase->attribute( 'gross' ), (string) $purchase->attribute( 'currency' ) ) );
        $item->setAttribute( 'is_vat_inc', 1 );
        $item->setAttribute( 'vat_value', (int) $purchase->attribute( 'tax_rate' ) / 100 );
        $item->setAttribute( 'discount', 0 );
        $item->store();
        $xml = new DOMDocument( '1.0', 'utf-8' );
        $root = $xml->createElement( 'shop_account' );
        $xml->appendChild( $root );
        foreach ( array( 'email' => (string) ( $o['email'] ?? '' ), 'country' => (string) $purchase->attribute( 'buyer_country' ),
                         'vat_id' => (string) ( $o['vat_id'] ?? '' ), 'market_purchase' => (string) (int) $purchase->attribute( 'id' ) ) as $name => $value )
        {
            $node = $xml->createElement( $name );
            $node->appendChild( $xml->createTextNode( $value ) );
            $root->appendChild( $node );
        }
        $order = new eZOrder( array( 'productcollection_id' => (int) $collection->attribute( 'id' ), 'user_id' => (int) $purchase->attribute( 'buyer_id' ),
                                     'is_temporary' => 1, 'created' => expAppMarket::now(), 'status_id' => eZOrderStatus::PENDING,
                                     'account_identifier' => 'appmarket', 'email' => (string) ( $o['email'] ?? '' ), 'data_text_1' => $xml->saveXML() ) );
        $order->store();
        $db->commit();
        return (int) $order->attribute( 'id' );
    }

    /** @return string the public key of the claim key pair derived from a token */
    public static function claimPublicKey( $token )
    {
        return sodium_crypto_box_publickey( self::claimKeyPair( $token ) );
    }

    protected static function claimKeyPair( $token )
    {
        return sodium_crypto_box_seed_keypair( hash( 'sha256', 'expmkt-claim-seed:' . $token, true ) );
    }

    /** Seals a license key for the purchase's claim token (only the token opens it). */
    public static function seal( expAppMarketPurchase $purchase, $key )
    {
        $box = (string) $purchase->attribute( 'claim_box' );
        if ( strpos( $box, 'pk:' ) !== 0 )
            return;
        $publicKey = base64_decode( substr( $box, 3 ) );
        $purchase->setAttribute( 'claim_box', 'box:' . base64_encode( sodium_crypto_box_seal( (string) $key, $publicKey ) ) );
    }

    /**
     * Opens the sealed key of a purchase with its token, once (a later claim answers that it was claimed).
     * @return array purchase (expAppMarketPurchase), key
     */
    public static function claim( $token, $consume = true )
    {
        $token = (string) $token;
        if ( strlen( $token ) < 20 )
            throw new expAppMarketException( 'Unknown claim.', 404 );
        $purchase = expAppMarketPurchase::fetchOne( array( 'claim_hash' => hash( 'sha256', $token ) ) );
        if ( !$purchase )
            throw new expAppMarketException( 'Unknown claim.', 404 );
        $box = (string) $purchase->attribute( 'claim_box' );
        if ( strpos( $box, 'pk:' ) === 0 )
            throw new expAppMarketException( 'The payment is not confirmed yet; try again in a moment.', 409 );
        if ( strpos( $box, 'box:' ) !== 0 )
            throw new expAppMarketException( 'This key was claimed already; the buyer finds it in the account and in the receipt mail.', 410 );
        if ( (int) $purchase->attribute( 'paid' ) + (int) expAppMarket::setting( 'Checkout', 'ClaimDays', 7 ) * 86400 < expAppMarket::now() )
            throw new expAppMarketException( 'This claim has expired.', 410 );
        $key = sodium_crypto_box_seal_open( base64_decode( substr( $box, 4 ) ), self::claimKeyPair( $token ) );
        if ( $key === false )
            throw new expAppMarketException( 'Unknown claim.', 404 );
        if ( $consume )
        {
            $purchase->setAttribute( 'claim_box', 'claimed:' . expAppMarket::now() );
            $purchase->save();
        }
        return array( 'purchase' => $purchase, 'key' => $key );
    }

    /**
     * Completes a purchase from a normalised payment (idempotent).
     * @return bool whether the purchase is paid now
     */
    public static function complete( expAppMarketPurchase $purchase, array $payment )
    {
        if ( $purchase->attribute( 'state' ) === 'paid' || $purchase->attribute( 'state' ) === 'refunded' )
            return true;
        if ( empty( $payment['paid'] ) )
            return false;
        $db = eZDB::instance();
        // a second worker (the webhook and the return at once) must not complete twice
        $id = (int) $purchase->attribute( 'id' );
        $db->query( "UPDATE expmkt_purchase SET state = 'completing' WHERE id = $id AND state = 'pending'" );
        $check = $db->arrayQuery( "SELECT state FROM expmkt_purchase WHERE id = $id" );
        $fresh = expAppMarketPurchase::fetch( $id );
        if ( !$fresh || $fresh->attribute( 'state' ) !== 'completing' || ( $check && $check[0]['state'] !== 'completing' ) )
            return $fresh && $fresh->attribute( 'state' ) === 'paid';
        $purchase = $fresh;
        $currency = strtoupper( (string) $purchase->attribute( 'currency' ) );
        if ( (int) $payment['amount'] !== (int) $purchase->attribute( 'gross' ) || ( $payment['currency'] !== '' && strtoupper( $payment['currency'] ) !== $currency ) )
        {
            // a trial or a zero first invoice reports 0: the license starts, the money comes with the first renewal
            if ( !( (int) $payment['amount'] === 0 && (string) $payment['subscription'] !== '' ) )
            {
                $purchase->setAttribute( 'state', 'failed' );
                $purchase->save();
                expAppMarketEvent::add( 'amount_mismatch', array( 'ref_id' => $id, 'data' => $payment['amount'] . ' ' . $payment['currency'] ) );
                throw new expAppMarketException( 'The amount paid does not match the purchase; the store will look into it.', 409 );
            }
        }
        $app = $purchase->app();
        $seller = expAppMarketSeller::fetch( (int) $purchase->attribute( 'seller_id' ) );
        $paidAmount = (int) $payment['amount'];
        $split = expAppMarketSplit::compute( $paidAmount, $paidAmount ? (int) $payment['fee'] : 0, $paidAmount ? (int) $purchase->attribute( 'tax' ) : 0,
                                             $seller->commissionRate() );
        $now = expAppMarket::now();
        $purchase->setAttribute( 'gross', $paidAmount ?: (int) $purchase->attribute( 'gross' ) );
        $purchase->setAttribute( 'fee', $split['fee'] );
        $purchase->setAttribute( 'commission', $split['commission'] );
        $purchase->setAttribute( 'commission_rate', $split['commission_rate'] );
        $purchase->setAttribute( 'seller_net', $split['seller_net'] );
        $purchase->setAttribute( 'payment_ref', (string) ( $payment['payment_ref'] ?? '' ) );
        $purchase->setAttribute( 'provider_sub', (string) ( $payment['subscription'] ?? '' ) );
        if ( !empty( $payment['from'] ) )
            $purchase->setAttribute( 'coin_address', (string) $payment['from'] );
        if ( !$paidAmount )
        {
            // trial: nothing was paid; the split of the first renewal is the first money
            foreach ( array( 'gross', 'tax', 'fee', 'commission', 'seller_net' ) as $field )
                $purchase->setAttribute( $field, 0 );
        }
        $purchase->setAttribute( 'paid', $now );
        $periodEnd = 0;
        if ( $app->isRecurring() )
        {
            $periodEnd = (int) ( $payment['period_end'] ?? 0 ) ?: expAppMarketPricing::periodEnd( $now, (string) $app->attribute( 'billing_interval' ) );
            $purchase->setAttribute( 'period_start', $now );
            $purchase->setAttribute( 'period_end', $periodEnd );
        }
        $db->begin();
        $order = (int) $purchase->attribute( 'order_id' ) && class_exists( 'eZOrder' ) ? eZOrder::fetch( (int) $purchase->attribute( 'order_id' ) ) : null;
        if ( $order )
        {
            $order->activate();
            $order->modifyStatus( eZOrderStatus::DELIVERED );
        }
        list( $license, $key ) = expAppMarketLicense::issue( $app, $purchase, $periodEnd );
        $purchase->setAttribute( 'license_id', (int) $license->attribute( 'id' ) );
        self::seal( $purchase, $key );
        $purchase->setAttribute( 'state', 'paid' );
        $purchase->save();
        $buyer = self::buyerData( (int) $purchase->attribute( 'buyer_id' ), (string) $purchase->attribute( 'buyer_country' ) );
        $invoice = expAppMarketInvoice::forSale( $purchase, $seller, $app, $buyer );
        $purchase->setAttribute( 'invoice_id', (int) $invoice->attribute( 'id' ) );
        $purchase->save();
        $db->commit();
        expAppMarketStat::count( (int) $app->attribute( 'id' ), 'purchases' );
        expAppMarketEvent::add( 'purchase', array( 'ref_id' => $id, 'app_id' => (int) $app->attribute( 'id' ), 'seller_id' => (int) $seller->attribute( 'id' ),
                                                   'user_id' => (int) $purchase->attribute( 'buyer_id' ), 'data' => $purchase->attribute( 'provider' ) ) );
        self::mailReceipt( $purchase, $app, $license, $invoice, $key );
        expAppMarketSupport::notifySeller( $purchase, 'New sale: ' . $app->attribute( 'title' ),
            'You sold ' . $app->attribute( 'title' ) . ' for ' . expAppMarketMoney::format( (int) $purchase->attribute( 'gross' ), $currency )
            . '. Your share after fees and commission: ' . expAppMarketMoney::format( (int) $purchase->attribute( 'seller_net' ), $currency )
            . ".\nInvoice " . $invoice->attribute( 'invoice_no' ) . ' was issued in your name.' );
        return true;
    }

    /** @return array the buyer's name, e-mail and country for the invoice */
    public static function buyerData( $userID, $country )
    {
        $out = array( 'name' => '', 'email' => '', 'country' => (string) $country, 'user_id' => (int) $userID );
        if ( expAppMarket::booted() )
        {
            $user = eZUser::fetch( (int) $userID );
            if ( $user )
            {
                $object = $user->attribute( 'contentobject' );
                $out['name'] = $object ? (string) $object->attribute( 'name' ) : (string) $user->attribute( 'login' );
                $out['email'] = (string) $user->attribute( 'email' );
            }
        }
        return $out;
    }

    /** @return string[] the composer commands of a license */
    public static function installCommands( expAppMarketApp $app, $key, $host = null )
    {
        $host = $host ?? expAppMarketIssuer::host();
        return array(
            'composer config repositories.exp-market composer https://' . $host,
            'composer config http-basic.' . $host . ' token ' . $key,
            'composer require ' . $app->attribute( 'package_name' ),
        );
    }

    protected static function mailReceipt( expAppMarketPurchase $purchase, expAppMarketApp $app, expAppMarketLicense $license, expAppMarketInvoice $invoice, $key )
    {
        $currency = (string) $purchase->attribute( 'currency' );
        $body = 'Thank you for buying ' . $app->attribute( 'title' ) . ".\n\n"
              . 'Paid: ' . expAppMarketMoney::format( (int) $purchase->attribute( 'gross' ), $currency ) . ' (invoice ' . $invoice->attribute( 'invoice_no' ) . ")\n"
              . 'License: ' . ( $license->attribute( 'kind' ) === 'subscription' ? 'subscription until ' . gmdate( 'Y-m-d', (int) $license->attribute( 'period_end' ) )
                                                                                 : 'lifetime, every site you own' ) . "\n\n"
              . "Your license key (keep it secret; it is bound to your account):\n\n    $key\n\nInstall with Composer:\n\n    "
              . implode( "\n    ", self::installCommands( $app, $key ) ) . "\n\n"
              . "Warranty, support and guarantees:\n- " . implode( "\n- ", $app->guarantees() ) . "\n\n"
              . 'Support: ' . $app->attribute( 'support_channel' ) . ' (first answer within ' . (int) $app->attribute( 'support_hours' ) . " hours)\n"
              . 'Your purchases, keys and invoices: ' . expAppMarket::url( 'market/account' ) . "\n";
        expAppMarketSupport::notifyBuyer( (int) $purchase->attribute( 'buyer_id' ), 'Your purchase of ' . $app->attribute( 'title' ), $body, true );
    }

    /** A renewal reported by the provider: a new payment row, its split and invoice; the license moves on. */
    public static function renew( array $event )
    {
        $license = expAppMarketLicense::fetchOne( array( 'provider_sub' => (string) $event['subscription'] ) );
        if ( !$license )
            return null;
        if ( $event['ref'] !== '' && expAppMarketPurchase::fetchOne( array( 'provider' => (string) $license->attribute( 'provider' ), 'provider_ref' => (string) $event['ref'] ) ) )
            return $license;
        $first = $license->purchase();
        $app = $license->app();
        $seller = $app->seller();
        $now = expAppMarket::now();
        $split = expAppMarketSplit::compute( (int) $event['amount'], (int) $event['fee'], (int) $first->attribute( 'tax_rate' )
            ? (int) $event['amount'] - (int) round( (int) $event['amount'] * 10000 / ( 10000 + (int) $first->attribute( 'tax_rate' ) ) ) : 0, $seller->commissionRate() );
        $periodEnd = (int) $event['period_end'] ?: expAppMarketPricing::periodEnd( max( $now, (int) $license->attribute( 'period_end' ) ), (string) $license->attribute( 'billing_interval' ) );
        $purchase = new expAppMarketPurchase( array(
            'store' => expAppMarket::store(), 'app_id' => (int) $app->attribute( 'id' ), 'seller_id' => (int) $seller->attribute( 'id' ),
            'buyer_id' => (int) $license->attribute( 'buyer_id' ), 'kind' => 'renewal', 'provider' => (string) $license->attribute( 'provider' ),
            'provider_ref' => (string) $event['ref'], 'payment_ref' => (string) ( $event['payment_ref'] ?? $event['ref'] ),
            'provider_sub' => (string) $event['subscription'], 'currency' => (string) $first->attribute( 'currency' ),
            'price' => $split['gross'] - $split['tax'], 'tax' => $split['tax'], 'tax_label' => (string) $first->attribute( 'tax_label' ),
            'tax_rate' => (int) $first->attribute( 'tax_rate' ), 'gross' => $split['gross'], 'fee' => $split['fee'], 'commission' => $split['commission'],
            'commission_rate' => $split['commission_rate'], 'seller_net' => $split['seller_net'], 'buyer_country' => (string) $first->attribute( 'buyer_country' ),
            'state' => 'paid', 'paid' => $now, 'period_start' => max( $now, (int) $license->attribute( 'period_end' ) ), 'period_end' => $periodEnd,
            'license_id' => (int) $license->attribute( 'id' ),
        ) );
        $purchase->save();
        $invoice = expAppMarketInvoice::forSale( $purchase, $seller, $app, self::buyerData( (int) $license->attribute( 'buyer_id' ), (string) $first->attribute( 'buyer_country' ) ) );
        $purchase->setAttribute( 'invoice_id', (int) $invoice->attribute( 'id' ) );
        $purchase->save();
        $license->extend( $periodEnd );
        expAppMarketSupport::notifyBuyer( (int) $license->attribute( 'buyer_id' ), 'Renewed: ' . $app->attribute( 'title' ),
            'Your subscription is renewed until ' . gmdate( 'Y-m-d', $periodEnd ) . '. Invoice ' . $invoice->attribute( 'invoice_no' ) . ': ' . expAppMarket::url( 'market/account' ) );
        return $license;
    }

    /** The provider ended a subscription: no more renewals; active until the end of the paid period. */
    public static function subscriptionEnded( array $event )
    {
        $license = expAppMarketLicense::fetchOne( array( 'provider_sub' => (string) $event['subscription'] ) );
        if ( $license )
        {
            $license->setAttribute( 'auto_renew', 0 );
            $license->setAttribute( 'cancel_at_end', 1 );
            $license->save();
        }
        return $license;
    }

    /** The buyer cancels: active until the end of the period (decision 22). */
    public static function cancel( expAppMarketLicense $license, $buyerID )
    {
        if ( (int) $license->attribute( 'buyer_id' ) !== (int) $buyerID || $license->attribute( 'kind' ) !== 'subscription' )
            throw new expAppMarketException( 'This is not your subscription.', 403 );
        if ( (string) $license->attribute( 'provider_sub' ) !== '' )
            expAppMarketPaymentProvider::get( (string) $license->attribute( 'provider' ) )->cancelSubscription( (string) $license->attribute( 'provider_sub' ) );
        $license->setAttribute( 'auto_renew', 0 );
        $license->setAttribute( 'cancel_at_end', 1 );
        $license->save();
    }

    /** Applies a provider webhook event. @return string what was done */
    public static function applyEvent( $providerName, array $event )
    {
        switch ( $event['type'] )
        {
            case 'paid':
                $purchase = (int) $event['purchase'] ? expAppMarketPurchase::fetch( (int) $event['purchase'] ) : null;
                if ( !$purchase || $purchase->attribute( 'provider' ) !== $providerName || $purchase->attribute( 'provider_ref' ) !== $event['ref'] )
                    $purchase = expAppMarketPurchase::fetchByRef( $providerName, $event['ref'] );
                if ( !$purchase )
                    return 'unknown purchase';
                self::complete( $purchase, $event + array( 'paid' => true ) );
                return 'completed purchase ' . (int) $purchase->attribute( 'id' );
            case 'renewed':
                return self::renew( $event ) ? 'renewed' : 'unknown subscription';
            case 'subscription_ended':
                return self::subscriptionEnded( $event ) ? 'subscription ended' : 'unknown subscription';
            case 'refunded':
                return 'refund noted';
            case 'account_updated':
                $seller = $event['ref'] !== '' ? expAppMarketSeller::fetchOne( array( 'store' => expAppMarket::store(), 'payout_method' => 'stripe', 'payout_account' => (string) $event['ref'] ) ) : null;
                if ( !$seller )
                    return 'unknown connected account';
                $seller->applyStripeStatus( $event['account'] );
                return 'seller ' . (int) $seller->attribute( 'id' ) . ' Stripe ' . $event['account']['state'];
        }
        return 'ignored';
    }

    /**
     * The daily run (the timer): renewal reminders, lapsed subscriptions, refunds past the seller's days, partner
     * checks, security deadlines, open crypto payments.
     * @return array counts
     */
    public static function daily()
    {
        $now = expAppMarket::now();
        $out = array( 'reminded' => 0, 'lapsed' => 0, 'escalated' => 0, 'delisted' => 0, 'crypto_paid' => 0, 'partner' => array() );
        $remindBefore = $now + expAppMarket::renewalReminderDays() * 86400;
        foreach ( expAppMarketLicense::fetchWhere( array( 'kind' => 'subscription', 'state' => 'active', 'reminded' => 0,
                                                          'period_end' => array( '<=', $remindBefore ) ), null, 0, 1000 ) as $license )
        {
            if ( (int) $license->attribute( 'period_end' ) < $now || (int) $license->attribute( 'cancel_at_end' ) )
                continue;
            $app = $license->app();
            $text = (int) $license->attribute( 'auto_renew' )
                ? 'Your subscription of ' . $app->attribute( 'title' ) . ' renews on ' . gmdate( 'Y-m-d', (int) $license->attribute( 'period_end' ) )
                  . '. Cancel any time before then in your account: ' . expAppMarket::url( 'market/account' )
                : 'Your subscription of ' . $app->attribute( 'title' ) . ' ends on ' . gmdate( 'Y-m-d', (int) $license->attribute( 'period_end' ) )
                  . '. Renew it here: ' . expAppMarket::url( 'market/app/' . (int) $app->attribute( 'id' ) );
            expAppMarketSupport::notifyBuyer( (int) $license->attribute( 'buyer_id' ), 'Your subscription of ' . $app->attribute( 'title' ), $text );
            $license->setAttribute( 'reminded', $now );
            $license->save();
            $out['reminded']++;
        }
        $grace = (int) expAppMarket::setting( 'Subscriptions', 'GraceHours', 48 ) * 3600;
        foreach ( expAppMarketLicense::fetchWhere( array( 'kind' => 'subscription', 'state' => 'active', 'period_end' => array( '<', $now - $grace ) ), null, 0, 1000 ) as $license )
        {
            $license->lapse();
            $out['lapsed']++;
        }
        $out['escalated'] = expAppMarketRefund::escalateDue();
        $out['partner'] = expAppMarketPartner::check();
        // connected Stripe accounts not verified yet: ask Stripe again (Stripe's checks can take days)
        $out['stripe_checked'] = 0;
        foreach ( expAppMarketSeller::fetchWhere( array( 'store' => expAppMarket::store(), 'payout_method' => 'stripe', 'payout_verified' => 0 ), null, 0, 200 ) as $seller )
        {
            if ( !preg_match( '/^acct_/', (string) $seller->attribute( 'payout_account' ) ) )
                continue;
            try
            {
                $seller->applyStripeStatus( expAppMarketPaymentProvider::get( 'stripe' )->connectStatus( (string) $seller->attribute( 'payout_account' ) ) );
                $out['stripe_checked']++;
            }
            catch ( expAppMarketException $e )
            {
                eZDebug::writeWarning( 'exp_app_market: Stripe check of seller ' . (int) $seller->attribute( 'id' ) . ': ' . $e->getMessage(), __METHOD__ );
            }
        }
        $out['delisted'] = self::securityDeadlines();
        foreach ( expAppMarketPurchase::fetchWhere( array( 'provider' => 'tron', 'state' => 'pending', 'created' => array( '>', $now - 7 * 86400 ) ), null, 0, 200 ) as $purchase )
        {
            try
            {
                if ( self::complete( $purchase, expAppMarketPaymentProvider::get( 'tron' )->confirm( $purchase->toArray(), array() ) ) )
                    $out['crypto_paid']++;
            }
            catch ( expAppMarketException $e )
            {
                eZDebug::writeWarning( 'exp_app_market: crypto check of purchase ' . (int) $purchase->attribute( 'id' ) . ': ' . $e->getMessage(), __METHOD__ );
            }
        }
        return $out;
    }

    /**
     * Security reports past their deadline without a fix (decision 16: 14 days, any severity): the app is delisted,
     * the seller gets a strike, the buyers' guarantees apply (refunds or escrow).
     * @return int apps delisted
     */
    public static function securityDeadlines()
    {
        $n = 0;
        foreach ( expAppMarketEvent::fetchWhere( array( 'type' => 'security_open' ), null, 0, 1000 ) as $report )
        {
            $app = expAppMarketApp::fetch( (int) $report->attribute( 'app_id' ) );
            if ( !$app || $app->attribute( 'state' ) === 'delisted' )
                continue;
            if ( expAppMarketEvent::fetchOne( array( 'type' => 'security_fixed', 'ref_id' => (int) $report->attribute( 'id' ) ) ) )
                continue;
            if ( (int) $report->attribute( 'created' ) + (int) $app->attribute( 'security_days' ) * 86400 > expAppMarket::now() )
                continue;
            $app->delist( 'A security fix was not delivered within ' . (int) $app->attribute( 'security_days' ) . ' days.' );
            $seller = $app->seller();
            if ( $seller )
                $seller->addStrike( 'security', 'Security report ' . (int) $report->attribute( 'id' ) . ' not fixed in time', (int) $app->attribute( 'id' ) );
            expAppMarketSupport::staffTicket( 'appmarket-security-' . (int) $report->attribute( 'id' ), 'Security deadline missed: ' . $app->attribute( 'title' ),
                'The app is delisted. Decide on escrow (7x takes over the fixes, another partner, or a free GPL fork) and tell the buyers; their guarantees apply.' );
            $n++;
        }
        return $n;
    }
}
