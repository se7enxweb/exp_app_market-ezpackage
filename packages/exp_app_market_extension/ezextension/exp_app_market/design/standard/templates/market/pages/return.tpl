{* Back from the provider. $purchase, $app, $error, $key (shown once), $commands, $return_to (a site admin's return) *}
<h1 class="expmkt-h1">{$title|wash}</h1>
{if $error}<p class="expmkt-notice is-bad">{$error|wash}</p>{/if}
{if eq( $purchase.state, 'paid' )}
    <p class="expmkt-notice is-ok">{'Paid'|i18n( 'extension/exp_app_market' )}: {$gross_text|wash} &middot; {$app.title|wash}</p>
    {if $return_to}
        <p><a class="expmkt-btn is-primary" href="{$return_to|wash}">{'Back to your site: it stores the key and installs the app'|i18n( 'extension/exp_app_market' )}</a></p>
    {elseif $key}
        <section class="expmkt-card">
            <h2 class="expmkt-h2">{'Your license key'|i18n( 'extension/exp_app_market' )}</h2>
            <p class="expmkt-notice is-warn">{'Shown once and mailed to you. It is bound to your account: keep it secret.'|i18n( 'extension/exp_app_market' )}</p>
            <pre class="expmkt-pre">{$key|wash}</pre>
            <h3 class="expmkt-h3">{'Install with Composer'|i18n( 'extension/exp_app_market' )}</h3>
            <pre class="expmkt-pre">{foreach $commands as $c}{$c|wash}
{/foreach}</pre>
        </section>
    {else}
        <p>{'Your key was sent by mail and is listed in your account.'|i18n( 'extension/exp_app_market' )}</p>
    {/if}
    <p><a class="expmkt-btn" href={'market/account'|ezurl}>{'Your apps and licenses'|i18n( 'extension/exp_app_market' )}</a></p>
{elseif eq( $purchase.state, 'pending' )}
    <p class="expmkt-notice is-info">{'The payment is not confirmed yet. This page and your account show it as soon as the provider confirms it.'|i18n( 'extension/exp_app_market' )}</p>
{else}
    <p class="expmkt-notice is-bad">{'This purchase is'|i18n( 'extension/exp_app_market' )} {$purchase.state|wash}.</p>
{/if}
