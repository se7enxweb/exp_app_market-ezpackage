<?php
/**
 * File containing the expAppMarketScore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The public seller score (owner decision 25: response time, refund rate, ratings), 0 to 100, shown on every app page
 * with its parts. Pure, so the rule is the same in the tests and on the page:
 *
 *   ratings   40 points: the average verified-buyer rating (1-5) scaled; no ratings yet: 30 (neutral)
 *   refunds   30 points: 30 at a refund rate of 0 %, 0 at 20 % or more, linear between
 *   response  20 points: 20 when the median first answer to refund requests is within 24 hours, 0 at 72 hours or
 *             more (the store steps in after 72 hours), linear between; no requests yet: 20
 *   strikes   10 points, minus 5 per active strike
 *
 * Fewer than 5 sales: the score is shown as "new seller" (new = true) with the parts.
 */
class expAppMarketScore
{
    /**
     * @param array $r sales, refunds, ratings (int[] 1-5), response_hours (float[]), strikes
     * @return array score, new, rating, refund_rate (percent, 1 decimal), median_response_hours, parts
     */
    public static function compute( array $r )
    {
        $sales = max( 0, (int) ( $r['sales'] ?? 0 ) );
        $refunds = max( 0, (int) ( $r['refunds'] ?? 0 ) );
        $ratings = array_values( array_filter( array_map( 'intval', (array) ( $r['ratings'] ?? array() ) ), function ( $v ) { return $v >= 1 && $v <= 5; } ) );
        $hours = array_map( 'floatval', (array) ( $r['response_hours'] ?? array() ) );
        sort( $hours );
        $strikes = max( 0, (int) ( $r['strikes'] ?? 0 ) );

        $rating = $ratings ? array_sum( $ratings ) / count( $ratings ) : null;
        $ratingPoints = $rating === null ? 30.0 : ( $rating - 1 ) / 4 * 40;
        $refundRate = $sales ? $refunds / $sales * 100 : 0.0;
        $refundPoints = max( 0.0, 30 - $refundRate * 1.5 );
        $median = null;
        if ( $hours )
        {
            $n = count( $hours );
            $median = $n % 2 ? $hours[intdiv( $n, 2 )] : ( $hours[$n / 2 - 1] + $hours[$n / 2] ) / 2;
        }
        $responsePoints = $median === null ? 20.0 : ( $median <= 24 ? 20.0 : max( 0.0, 20 - ( $median - 24 ) / 48 * 20 ) );
        $strikePoints = max( 0, 10 - 5 * $strikes );
        $score = (int) round( $ratingPoints + $refundPoints + $responsePoints + $strikePoints );
        return array(
            'score' => max( 0, min( 100, $score ) ),
            'new' => $sales < 5,
            'sales' => $sales,
            'rating' => $rating === null ? null : round( $rating, 2 ),
            'ratings' => count( $ratings ),
            'refund_rate' => round( $refundRate, 1 ),
            'median_response_hours' => $median === null ? null : round( $median, 1 ),
            'strikes' => $strikes,
            'parts' => array( 'ratings' => round( $ratingPoints, 1 ), 'refunds' => round( $refundPoints, 1 ),
                              'response' => round( $responsePoints, 1 ), 'strikes' => $strikePoints ),
        );
    }
}
