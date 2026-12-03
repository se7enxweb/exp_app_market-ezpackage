{* The buyer's account or the seller area for a visitor who is not signed in (expAppMarketView::gate()): what the area
   is for, the sign-in form (back to the area afterwards, RedirectURI), and the way in: register (buyers) or the
   partner program (sellers). Styles: .expmkt-gate-* in appmarket-front.css; no inline CSS.
   Variables: $area (account or seller), $redirect, $partner_program (exponential or 7x), $partner_url, $store_name. *}
{def $gate_seller = $area|eq( 'seller' )
     $gate_partner = cond( $partner_program|eq( '7x' ), '7x Partner'|i18n( 'extension/exp_app_market' ), 'Exponential Partner'|i18n( 'extension/exp_app_market' ) )}
<section class="expmkt-gate" aria-labelledby="expmkt-gate-title">
    <div class="expmkt-gate-text">
        <p class="expmkt-kicker">{$store_name|wash}</p>
        <h1 class="expmkt-h1" id="expmkt-gate-title">{if $gate_seller}{'The seller area'|i18n( 'extension/exp_app_market' )}{else}{'Your apps and licenses'|i18n( 'extension/exp_app_market' )}{/if}</h1>
        {if $gate_seller}
        <p class="expmkt-lede">{'This is where partners sell their apps in the %store: list apps and prices, follow sales and downloads, answer refund requests and reviews, and get paid.'|i18n( 'extension/exp_app_market', '', hash( '%store', $store_name ) )|wash}</p>
        <ul class="expmkt-gate-points">
            <li>{'Selling is open to every %partner with an active partner subscription.'|i18n( 'extension/exp_app_market', '', hash( '%partner', $gate_partner ) )|wash}</li>
            <li>{'You set the price: one-time, subscription, free with paid support, or tiers. The store keeps 15% after the payment fees.'|i18n( 'extension/exp_app_market' )}</li>
            <li>{'Payouts every month by PayPal or Stripe; every paid app carries a 90-day warranty and a 14-day money-back guarantee.'|i18n( 'extension/exp_app_market' )}</li>
        </ul>
        <h2 class="expmkt-h2">{'How to become a seller'|i18n( 'extension/exp_app_market' )}</h2>
        <ol class="expmkt-gate-steps">
            <li>{'Become a %partner: choose a partner tier.'|i18n( 'extension/exp_app_market', '', hash( '%partner', $gate_partner ) )|wash}</li>
            <li>{'Sign in here with the same account.'|i18n( 'extension/exp_app_market' )}</li>
            <li>{'Fill in your legal details and payout account and accept the seller agreement.'|i18n( 'extension/exp_app_market' )}</li>
        </ol>
        <p class="expmkt-gate-actions">
            {if $partner_url}<a class="expmkt-btn is-primary" href="{$partner_url|wash}">{'Partner tiers and how to apply'|i18n( 'extension/exp_app_market' )}</a>{/if}
            <a class="expmkt-btn" href={'/legal'|ezurl}>{'Read the seller agreement'|i18n( 'extension/exp_app_market' )}</a>
        </p>
        {else}
        <p class="expmkt-lede">{'Your account in the %store keeps everything you bought in one place.'|i18n( 'extension/exp_app_market', '', hash( '%store', $store_name ) )|wash}</p>
        <ul class="expmkt-gate-points">
            <li><strong>{'Purchases and invoices'|i18n( 'extension/exp_app_market' )}</strong> {'every order, its invoice, and refund requests within the money-back period.'|i18n( 'extension/exp_app_market' )}</li>
            <li><strong>{'Licenses'|i18n( 'extension/exp_app_market' )}</strong> {'your license keys, lifetime or subscription, and subscriptions you can cancel at any time.'|i18n( 'extension/exp_app_market' )}</li>
            <li><strong>{'Downloads'|i18n( 'extension/exp_app_market' )}</strong> {'the Composer command for licensed installs and signed download links for every version you may use.'|i18n( 'extension/exp_app_market' )}</li>
        </ul>
        <p class="expmkt-gate-actions">
            <a class="expmkt-btn" href={'user/register'|ezurl}>{'Create an account'|i18n( 'extension/exp_app_market' )}</a>
            <a class="expmkt-btn" href={'appstore/view/discover'|ezurl}>{'Browse the apps'|i18n( 'extension/exp_app_market' )}</a>
        </p>
        {/if}
    </div>

    <div class="expmkt-card expmkt-gate-signin">
        <h2 class="expmkt-h2">{'Sign in'|i18n( 'extension/exp_app_market' )}</h2>
        <p class="expmkt-muted">{if $gate_seller}{'Sign in with your partner account to open the seller area.'|i18n( 'extension/exp_app_market' )}{else}{'Sign in to see your apps and licenses.'|i18n( 'extension/exp_app_market' )}{/if}</p>
        <form class="expmkt-form" method="post" action={'user/login'|ezurl}>
            <label for="expmkt-login">{'Username or e-mail'|i18n( 'extension/exp_app_market' )}
                <input id="expmkt-login" type="text" name="Login" autocomplete="username" required="required" /></label>
            <label for="expmkt-password">{'Password'|i18n( 'extension/exp_app_market' )}
                <input id="expmkt-password" type="password" name="Password" autocomplete="current-password" required="required" /></label>
            <input type="hidden" name="RedirectURI" value="{$redirect|wash}" />
            <button class="expmkt-btn is-primary expmkt-btn-block" type="submit" name="LoginButton">{'Sign in'|i18n( 'extension/exp_app_market' )}</button>
        </form>
        <p class="expmkt-gate-small"><a href={'user/forgotpassword'|ezurl}>{'Forgot your password?'|i18n( 'extension/exp_app_market' )}</a>
            {if $gate_seller}· <a href={'user/register'|ezurl}>{'Create an account'|i18n( 'extension/exp_app_market' )}</a>{/if}</p>
    </div>
</section>
{undef $gate_seller $gate_partner}
