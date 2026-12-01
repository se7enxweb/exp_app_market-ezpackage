<?php
/**
 * File containing the expAppMarketPricing class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * What a buyer pays for an app (pure; the app's fields as an array):
 *
 *   one_time      price once; a lifetime license (updates for every version unless the upgrade policy says otherwise)
 *   subscription  price per billing_interval (month or year), auto-renewing; free trial days before the first charge
 *   free_support  the app is free; price buys the paid support plan (per billing_interval when one is set, else once)
 *   tiers         tiers [{"id":"pro","name":"Pro","price":19900,"sites":0}] chosen at checkout (sites is informational:
 *                 a license is never bound to a number of sites, owner decision 12)
 *
 * Promotions: a sale or launch price (sale_price until sale_until), coupons [{"code":"LAUNCH","percent":20,"until":0,
 * "max_uses":0}] (checked against the kernel's xrowcoupon when it is installed and configured instead), trials. Bundles
 * are a seller's own app with several packages (scope) and need nothing here.
 *
 * Major upgrades of a lifetime license: upgrade_policy free (the default: lifetime updates of every version), discount
 * (upgrade_percent off the price for a buyer of the previous major) or full.
 */
class expAppMarketPricing
{
    /** @return array[] the app's tiers, cleaned: id, name, price, sites */
    public static function tiers( array $app )
    {
        $tiers = is_array( $app['tiers'] ?? null ) ? $app['tiers'] : json_decode( (string) ( $app['tiers'] ?? '' ), true );
        $out = array();
        foreach ( (array) $tiers as $tier )
        {
            if ( !is_array( $tier ) || !isset( $tier['id'], $tier['price'] ) || !preg_match( '/^[a-z0-9_-]{1,32}$/', (string) $tier['id'] ) )
                continue;
            $out[(string) $tier['id']] = array( 'id' => (string) $tier['id'], 'name' => (string) ( $tier['name'] ?? $tier['id'] ),
                                                'price' => max( 0, (int) $tier['price'] ), 'sites' => max( 0, (int) ( $tier['sites'] ?? 0 ) ) );
        }
        return $out;
    }

    /** @return bool whether the app costs anything */
    public static function isPaid( array $app )
    {
        if ( ( $app['pricing_model'] ?? '' ) === 'tiers' )
        {
            foreach ( self::tiers( $app ) as $tier )
                if ( $tier['price'] > 0 )
                    return true;
            return false;
        }
        return (int) ( $app['price'] ?? 0 ) > 0;
    }

    /** @return bool whether a purchase starts a renewing period (subscription, or a support plan with an interval) */
    public static function isRecurring( array $app )
    {
        $model = $app['pricing_model'] ?? '';
        $interval = $app['billing_interval'] ?? '';
        return in_array( $interval, expAppMarket::INTERVALS, true ) && ( $model === 'subscription' || $model === 'free_support' || $model === 'tiers' );
    }

    /** @return int the list price (tier price for tiers), before promotions */
    public static function listPrice( array $app, $tier = '' )
    {
        if ( ( $app['pricing_model'] ?? '' ) === 'tiers' )
        {
            $tiers = self::tiers( $app );
            if ( !isset( $tiers[$tier] ) )
                throw new expAppMarketException( 'Choose one of the tiers of this app.' );
            return $tiers[$tier]['price'];
        }
        return max( 0, (int) ( $app['price'] ?? 0 ) );
    }

    /** @return array|null the coupon of the code, cleaned, or null when it does not exist or is spent */
    public static function coupon( array $app, $code, $used = 0, $now = null )
    {
        $code = strtoupper( trim( (string) $code ) );
        if ( $code === '' )
            return null;
        $now = $now ?? expAppMarket::now();
        $coupons = is_array( $app['coupons'] ?? null ) ? $app['coupons'] : json_decode( (string) ( $app['coupons'] ?? '' ), true );
        foreach ( (array) $coupons as $coupon )
        {
            if ( !is_array( $coupon ) || strtoupper( (string) ( $coupon['code'] ?? '' ) ) !== $code )
                continue;
            $percent = (int) ( $coupon['percent'] ?? 0 );
            $until = (int) ( $coupon['until'] ?? 0 );
            $max = (int) ( $coupon['max_uses'] ?? 0 );
            if ( $percent < 1 || $percent > 100 || ( $until && $until < $now ) || ( $max && $used >= $max ) )
                return null;
            return array( 'code' => $code, 'percent' => $percent, 'until' => $until, 'max_uses' => $max );
        }
        return null;
    }

    /**
     * The price of a checkout.
     * @param array $o tier, coupon (code), coupon_used (how often it was used), upgrade_from_major (int: the buyer holds a
     *                 lifetime license of an earlier major), now
     * @return array list, price (before tax), discount, sale (bool), coupon (code or ''), trial_days, recurring, interval
     */
    public static function quote( array $app, array $o = array() )
    {
        $now = $o['now'] ?? expAppMarket::now();
        $list = self::listPrice( $app, $o['tier'] ?? '' );
        $price = $list;
        $sale = false;
        $salePrice = (int) ( $app['sale_price'] ?? 0 );
        $saleUntil = (int) ( $app['sale_until'] ?? 0 );
        if ( $salePrice > 0 && $salePrice < $price && ( !$saleUntil || $saleUntil >= $now ) && ( $app['pricing_model'] ?? '' ) !== 'tiers' )
        {
            $price = $salePrice;
            $sale = true;
        }
        if ( isset( $o['upgrade_from_major'] ) && ( $app['pricing_model'] ?? '' ) === 'one_time' )
        {
            $policy = $app['upgrade_policy'] ?? 'free';
            if ( $policy === 'free' )
                $price = 0;
            elseif ( $policy === 'discount' )
                $price -= expAppMarketMoney::percentOf( $price, max( 0, min( 100, (int) ( $app['upgrade_percent'] ?? 0 ) ) ) * 100 );
        }
        $couponCode = '';
        if ( !empty( $o['coupon'] ) )
        {
            $coupon = self::coupon( $app, $o['coupon'], (int) ( $o['coupon_used'] ?? 0 ), $now );
            if ( !$coupon )
                throw new expAppMarketException( 'This coupon is not valid for this app.' );
            $price -= expAppMarketMoney::percentOf( $price, $coupon['percent'] * 100 );
            $couponCode = $coupon['code'];
        }
        $recurring = self::isRecurring( $app );
        return array(
            'list' => $list,
            'price' => max( 0, $price ),
            'discount' => max( 0, $list - max( 0, $price ) ),
            'sale' => $sale,
            'coupon' => $couponCode,
            'trial_days' => $recurring ? max( 0, (int) ( $app['trial_days'] ?? 0 ) ) : 0,
            'recurring' => $recurring,
            'interval' => $recurring ? (string) $app['billing_interval'] : '',
        );
    }

    /** @return int the end of a period that starts at $start */
    public static function periodEnd( $start, $interval )
    {
        $date = new DateTimeImmutable( '@' . (int) $start );
        return $date->modify( $interval === 'year' ? '+1 year' : '+1 month' )->getTimestamp();
    }

    /**
     * Checks an app's commercial fields against the store's minimums.
     * @return string[] problems ('' fields are fine)
     */
    public static function validate( array $app )
    {
        $problems = array();
        $model = $app['pricing_model'] ?? '';
        if ( !in_array( $model, expAppMarket::PRICING_MODELS, true ) )
            $problems['pricing_model'] = 'Choose one-time, subscription, free with paid support or tiers.';
        if ( !expAppMarketMoney::validCurrency( $app['currency'] ?? '' ) )
            $problems['currency'] = 'The currency is a three-letter ISO code (USD, EUR ...).';
        if ( $model === 'subscription' && !in_array( $app['billing_interval'] ?? '', expAppMarket::INTERVALS, true ) )
            $problems['billing_interval'] = 'A subscription renews monthly or yearly.';
        if ( $model === 'tiers' && !self::tiers( $app ) )
            $problems['tiers'] = 'Add at least one tier.';
        if ( in_array( $model, array( 'one_time', 'subscription', 'free_support' ), true ) && (int) ( $app['price'] ?? 0 ) <= 0 )
            $problems['price'] = 'Set a price above zero.';
        if ( (int) ( $app['warranty_days'] ?? 0 ) < expAppMarket::warrantyMinimumDays() )
            $problems['warranty_days'] = 'The warranty is at least ' . expAppMarket::warrantyMinimumDays() . ' days.';
        if ( (int) ( $app['security_days'] ?? 0 ) < 1 || (int) ( $app['security_days'] ?? 0 ) > expAppMarket::securityFixDays() )
            $problems['security_days'] = 'Security fixes come within ' . expAppMarket::securityFixDays() . ' days at most.';
        if ( (int) ( $app['support_hours'] ?? 0 ) <= 0 )
            $problems['support_hours'] = 'State the first-response time of support in hours.';
        if ( trim( (string) ( $app['support_channel'] ?? '' ) ) === '' )
            $problems['support_channel'] = 'Name the support channel (the store\'s ticket queue is always there).';
        if ( !in_array( $app['upgrade_policy'] ?? 'free', expAppMarket::UPGRADE_POLICIES, true ) )
            $problems['upgrade_policy'] = 'Major upgrades are free, discounted or full price.';
        $compat = is_array( $app['compat'] ?? null ) ? $app['compat'] : json_decode( (string) ( $app['compat'] ?? '' ), true );
        if ( empty( $compat['exponential'] ) || empty( $compat['php'] ) )
            $problems['compat'] = 'State the Exponential and PHP versions the app works with.';
        return $problems;
    }
}
