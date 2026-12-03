<?php
/**
 * File containing the expAppMarketView class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * What the market's views share: the page result, JSON answers, the current user, posted values, the session's claim
 * tokens and the flash message.
 */
class expAppMarketView
{
    /** @return array the module result of a page template market/<page>.tpl inside market/page.tpl */
    public static function page( $page, array $vars, $title, $admin = false )
    {
        $tpl = eZTemplate::factory();
        $http = eZHTTPTool::instance();
        // only in a session that exists: the default forceStart opened a session, and its cookie, for every visitor
        $flash = $http->hasSessionVariable( 'AppMarketFlash', false ) ? (array) $http->sessionVariable( 'AppMarketFlash' ) : array();
        if ( $flash )
            $http->removeSessionVariable( 'AppMarketFlash' );
        $tpl->setVariable( 'page', $page );
        $tpl->setVariable( 'title', $title );
        $tpl->setVariable( 'flash', $flash );
        $tpl->setVariable( 'store_name', expAppMarket::storeName() );
        $tpl->setVariable( 'paid_sales', expAppMarket::paidSalesEnabled() );
        $tpl->setVariable( 'paid_sales_reason', expAppMarket::paidSalesOffReason() );
        $tpl->setVariable( 'test_mode', expAppMarket::testMode() );
        $tpl->setVariable( 'user_id', self::userID() );
        foreach ( $vars as $name => $value )
            $tpl->setVariable( $name, $value );
        $Result = array();
        $Result['content'] = $tpl->fetch( $admin ? 'design:market/admin.tpl' : 'design:market/page.tpl' );
        $Result['path'] = array( array( 'url' => false, 'text' => expAppMarket::storeName() ), array( 'url' => false, 'text' => $title ) );
        if ( $admin )
        {
            $Result['navigation_part'] = 'expappmarketnavigationpart';
            $Result['content_info'] = array( 'persistent_variable' => array( 'left_menu' => false, 'extra_menu' => false ) );
        }
        return $Result;
    }

    /** Answers JSON and ends the request. */
    public static function json( $data, $status = 200 )
    {
        if ( !headers_sent() )
        {
            http_response_code( (int) $status );
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'Cache-Control: no-store' );
            header( 'X-Content-Type-Options: nosniff' );
        }
        echo json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        eZExecution::cleanExit();
    }

    /**
     * The buyer's account and the seller area check their own policy (they are in PolicyOmitList): a visitor who is
     * not signed in gets pages/signin.tpl, which says what the area is for, with the sign-in form (back to the area
     * afterwards) and the way to register or become a seller; a signed-in user without the policy gets the kernel's
     * access error, as before.
     *
     * @param eZModule $module
     * @param string $function the market policy function the area needs (buy, sell)
     * @param string $area account or seller
     * @return array|null the module result to return, or null when the user may go on
     */
    public static function gate( $module, $function, $area )
    {
        $user = eZUser::currentUser();
        if ( !$user || !$user->isRegistered() )
        {
            $programs = (array) expAppMarket::setting( 'Partner', 'ProgramURL', array() );
            $store = expAppMarket::store();
            return self::page( 'signin', array(
                'area' => $area,
                'redirect' => '/market/' . $area,
                'partner_program' => expAppMarket::partnerProgram(),
                'partner_url' => isset( $programs[$store] ) ? (string) $programs[$store] : '',
            ), $area === 'seller' ? 'Sell in the store' : 'Your apps and licenses' );
        }
        $access = $user->hasAccessTo( 'market', $function );
        if ( !isset( $access['accessWord'] ) || $access['accessWord'] === 'no' )
            return $module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
        return null;
    }

    public static function userID()
    {
        $user = eZUser::currentUser();
        return $user && $user->isRegistered() ? (int) $user->attribute( 'contentobject_id' ) : 0;
    }

    public static function post( $name, $default = '' )
    {
        $http = eZHTTPTool::instance();
        return $http->hasPostVariable( $name ) ? $http->postVariable( $name ) : $default;
    }

    public static function flash( $text, $tone = 'ok' )
    {
        eZHTTPTool::instance()->setSessionVariable( 'AppMarketFlash', array( 'text' => (string) $text, 'tone' => (string) $tone ) );
    }

    /** Keeps the claim token of a purchase in the buyer's session (the return page opens the key with it). */
    public static function rememberToken( $purchaseID, $token )
    {
        $http = eZHTTPTool::instance();
        $tokens = $http->hasSessionVariable( 'AppMarketClaims' ) ? (array) $http->sessionVariable( 'AppMarketClaims' ) : array();
        $tokens[(int) $purchaseID] = (string) $token;
        $http->setSessionVariable( 'AppMarketClaims', array_slice( $tokens, -20, null, true ) );
    }

    public static function token( $purchaseID )
    {
        $http = eZHTTPTool::instance();
        $tokens = $http->hasSessionVariable( 'AppMarketClaims', false ) ? (array) $http->sessionVariable( 'AppMarketClaims' ) : array();
        return isset( $tokens[(int) $purchaseID] ) ? (string) $tokens[(int) $purchaseID] : '';
    }

    /** @return bool whether the current user has a policy function of the market */
    public static function can( $function )
    {
        $user = eZUser::currentUser();
        $access = $user->hasAccessTo( 'market', $function );
        return $access['accessWord'] !== 'no';
    }

    /** @return array headers of the request, lower-case names */
    public static function requestHeaders()
    {
        $out = array();
        foreach ( $_SERVER as $name => $value )
            if ( strpos( $name, 'HTTP_' ) === 0 )
                $out[strtolower( str_replace( '_', '-', substr( $name, 5 ) ) )] = (string) $value;
        return $out;
    }

    /** @return array[] money as templates show it: format() of an amount and its currency */
    public static function money( $minor, $currency )
    {
        return expAppMarketMoney::format( (int) $minor, (string) $currency );
    }
}
