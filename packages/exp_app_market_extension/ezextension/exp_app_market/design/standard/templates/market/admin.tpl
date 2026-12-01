{* The App Market tab of the store's administration (every admin design): admin4 components and .a4-appmarket-* rules
   (stylesheets/modules/appmarket.css, tokens only). $page is admin/<tab>. *}
<div class="a4-page a4-appmarket">
<header class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'App Market'|i18n( 'extension/exp_app_market' )}</h1>
        <p class="a4-pagehead-sub">{$store_name|wash}: {'sellers, the review queue, refunds, payouts and moderation'|i18n( 'extension/exp_app_market' )}</p>
    </div>
</header>
<nav class="a4-tabs a4-appmarket-tabs" aria-label="{'App Market'|i18n( 'extension/exp_app_market' )}">
{foreach $tabs as $t}<a href={concat( 'market/admin/', $t )|ezurl} {if eq( $t, $tab )}aria-current="page"{/if}>{$t|upfirst|wash}</a>{/foreach}
</nav>
{if $paid_sales|not}<div class="a4-notice is-warn"><strong class="a4-notice-title">{'Paid sales are off'|i18n( 'extension/exp_app_market' )}</strong>{$paid_sales_reason|wash}</div>
{elseif $test_mode}<div class="a4-notice is-info">{'Test store: only test and sandbox payments.'|i18n( 'extension/exp_app_market' )}</div>{/if}
{if is_set( $flash.text )}<div class="a4-notice is-{$flash.tone|wash}" role="status">{$flash.text|wash}</div>{/if}
{include uri=concat( 'design:market/', $page, '.tpl' )}
</div>
