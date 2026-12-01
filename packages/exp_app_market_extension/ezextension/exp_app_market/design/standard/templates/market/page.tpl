{* The frame of the store's public pages (app page, checkout, account, seller dashboard). $page names pages/<page>.tpl.
   Styles: stylesheets/appmarket-front.css (.expmkt-*, tokens with dark values); no inline CSS or script. *}
<div class="expmkt">
    <header class="expmkt-top">
        <a class="expmkt-brand" href={'market/account'|ezurl}>{$store_name|wash}</a>
        <nav class="expmkt-nav" aria-label="{'Store'|i18n( 'extension/exp_app_market' )}">
            <a href={'market/account'|ezurl}>{'Your apps'|i18n( 'extension/exp_app_market' )}</a>
            <a href={'market/seller'|ezurl}>{'Sell'|i18n( 'extension/exp_app_market' )}</a>
        </nav>
    </header>
    {if $test_mode}
    <p class="expmkt-notice is-warn" role="status">{'Test store: payments run in the providers\' test or sandbox mode. No real money moves.'|i18n( 'extension/exp_app_market' )}</p>
    {/if}
    {if is_set( $flash.text )}
    <p class="expmkt-notice is-{$flash.tone|wash}" role="status">{$flash.text|wash}</p>
    {/if}
    <main class="expmkt-main">
        {include uri=concat( 'design:market/pages/', $page, '.tpl' )}
    </main>
</div>
