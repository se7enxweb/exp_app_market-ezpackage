{* The seller's invite (modules/market/invite.php): a visitor who is not signed in creates an account or signs in and
   comes back to this link; a signed-in visitor takes over the seller profile with one button. Styles: .expmkt-gate-*
   and the shared parts of appmarket-front.css; no inline CSS.
   Variables: $problem ('' when the invite is good), $seller_name, $invite_path, $expires, $signed_in, $support. *}
<section class="expmkt-gate" aria-labelledby="expmkt-invite-title">
    <div class="expmkt-gate-text">
        <p class="expmkt-kicker">{$store_name|wash}</p>
        <h1 class="expmkt-h1" id="expmkt-invite-title">{'Your seller profile'|i18n( 'extension/exp_app_market' )}{if $seller_name} &middot; {$seller_name|wash}{/if}</h1>
        {if $problem}
        <p class="expmkt-notice is-bad" role="alert">{$problem|wash}</p>
        {if $support}<p class="expmkt-muted">{'Questions'|i18n( 'extension/exp_app_market' )}: <a href="mailto:{$support|wash}">{$support|wash}</a></p>{/if}
        {else}
        <p class="expmkt-lede">{'The store has prepared a seller profile for you. Three short steps, and nothing to set up:'|i18n( 'extension/exp_app_market' )}</p>
        <ol class="expmkt-gate-steps">
            <li>{'Create an account, or sign in with the one you have.'|i18n( 'extension/exp_app_market' )}</li>
            <li>{'Enter your legal name, address, tax id and support e-mail. The tax rules are filled in for you from your country.'|i18n( 'extension/exp_app_market' )}</li>
            <li>{'Press "Connect Stripe": Stripe asks for your bank details on its own page, and your payouts start once Stripe has checked them.'|i18n( 'extension/exp_app_market' )}</li>
        </ol>
        <p class="expmkt-muted">{'This link works once and until %date.'|i18n( 'extension/exp_app_market', '', hash( '%date', $expires|l10n( 'shortdate' ) ) )|wash}</p>
        {/if}
    </div>

    {if $problem|not}
    <div class="expmkt-card expmkt-gate-signin">
        {if $signed_in}
        <h2 class="expmkt-h2">{'Take over the seller profile'|i18n( 'extension/exp_app_market' )}</h2>
        <p class="expmkt-muted">{'The profile is linked to the account you are signed in with now.'|i18n( 'extension/exp_app_market' )}</p>
        <form class="expmkt-form" method="post" action={$invite_path|ezurl}>
            <button class="expmkt-btn is-primary expmkt-btn-block" type="submit" name="ClaimSeller" value="1">{'Continue to my seller profile'|i18n( 'extension/exp_app_market' )}</button>
        </form>
        <p class="expmkt-gate-small">{'Not your account?'|i18n( 'extension/exp_app_market' )} <a href={'user/logout'|ezurl}>{'Sign out'|i18n( 'extension/exp_app_market' )}</a>{', then open this link again.'|i18n( 'extension/exp_app_market' )}</p>
        {else}
        <h2 class="expmkt-h2">{'New here?'|i18n( 'extension/exp_app_market' )}</h2>
        <p><a class="expmkt-btn is-primary expmkt-btn-block" href={'user/register'|ezurl}>{'Create an account'|i18n( 'extension/exp_app_market' )}</a></p>
        <p class="expmkt-gate-small">{'If the store asks you to confirm your e-mail address first, do that, then open this link again.'|i18n( 'extension/exp_app_market' )}</p>
        <h2 class="expmkt-h2">{'Have an account?'|i18n( 'extension/exp_app_market' )}</h2>
        <form class="expmkt-form" method="post" action={'user/login'|ezurl}>
            <label for="expmkt-login">{'Username or e-mail'|i18n( 'extension/exp_app_market' )}
                <input id="expmkt-login" type="text" name="Login" autocomplete="username" required="required" /></label>
            <label for="expmkt-password">{'Password'|i18n( 'extension/exp_app_market' )}
                <input id="expmkt-password" type="password" name="Password" autocomplete="current-password" required="required" /></label>
            <input type="hidden" name="RedirectURI" value="/{$invite_path|wash}" />
            <button class="expmkt-btn is-primary expmkt-btn-block" type="submit" name="LoginButton">{'Sign in'|i18n( 'extension/exp_app_market' )}</button>
        </form>
        <p class="expmkt-gate-small"><a href={'user/forgotpassword'|ezurl}>{'Forgot your password?'|i18n( 'extension/exp_app_market' )}</a></p>
        {/if}
    </div>
    {/if}
</section>
