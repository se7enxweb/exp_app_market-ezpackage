{* The checkout form. A site admin's Buy button arrives with $return_url: the key goes back to that site. *}
<h1 class="expmkt-h1">{$title|wash}</h1>
{if $on_sale|not}
<p class="expmkt-notice is-warn">{if $paid_sales|not}{$paid_sales_reason|wash}{else}{'This app is not on sale right now.'|i18n( 'extension/exp_app_market' )}{/if}</p>
{elseif $providers|count|not}
<p class="expmkt-notice is-warn">{'The store is still setting up its payment methods. Please come back soon.'|i18n( 'extension/exp_app_market' )}</p>
{else}
<form class="expmkt-form expmkt-card" method="post" action={'market/checkout'|ezurl}>
    <input type="hidden" name="AppID" value="{$app.id}" />
    <input type="hidden" name="ReturnURL" value="{$return_url|wash}" />
    <p class="expmkt-price">{$price_text|wash}</p>
    {if $return_url}<p class="expmkt-notice is-info">{'After paying you go back to your site, which stores the key and installs the app.'|i18n( 'extension/exp_app_market' )}</p>{/if}
    {if $tiers|count}
    <fieldset><legend>{'Tier'|i18n( 'extension/exp_app_market' )}</legend>
    {foreach $tiers as $t}<label><input type="radio" name="Tier" value="{$t.id|wash}" {if or( eq( $tier, $t.id ), and( $tier|not, eq( $t, $tiers[0] ) ) )}checked{/if} /> {$t.name|wash}: {$t.price_text|wash}</label>{/foreach}
    </fieldset>
    {/if}
    <fieldset><legend>{'Pay with'|i18n( 'extension/exp_app_market' )}</legend>
    {foreach $providers as $p}<label><input type="radio" name="Provider" value="{$p.name|wash}" {if eq( $p, $providers[0] )}checked{/if} /> {$p.label|wash}{if $p.test} <span class="expmkt-tag is-warn">{'test mode'|i18n( 'extension/exp_app_market' )}</span>{/if}{if and( $app.is_recurring, $p.renews|not )} <span class="expmkt-muted">({'you renew each period by hand'|i18n( 'extension/exp_app_market' )})</span>{/if}</label>{/foreach}
    </fieldset>
    <label>{'Country'|i18n( 'extension/exp_app_market' )} <input type="text" name="Country" maxlength="2" pattern="[A-Za-z]{ldelim}2{rdelim}" required placeholder="DE" /></label>
    <label>{'VAT id (businesses)'|i18n( 'extension/exp_app_market' )} <input type="text" name="VatID" maxlength="32" autocomplete="off" />
        <span class="expmkt-muted">{'An EU VAT id is checked in the EU\'s VIES; with a valid one, a business in another EU country than the seller pays no VAT here (reverse charge). Leave it empty to buy as a consumer.'|i18n( 'extension/exp_app_market' )}</span></label>
    <label>{'Coupon'|i18n( 'extension/exp_app_market' )} <input type="text" name="Coupon" maxlength="32" /></label>
    <details><summary>{'Warranty, support and guarantees'|i18n( 'extension/exp_app_market' )}</summary><ul class="expmkt-list">{foreach $guarantees as $g}<li>{$g|wash}</li>{/foreach}</ul></details>
    <label class="expmkt-check"><input type="checkbox" name="AcceptTerms" value="1" required /> {'I accept the buyer terms and ask for the download at once.'|i18n( 'extension/exp_app_market' )}</label>
    <p class="expmkt-muted">{'The seller\'s tax for your country is added on the payment page and on the invoice, which the seller issues.'|i18n( 'extension/exp_app_market' )}</p>
    <button class="expmkt-btn is-primary" type="submit">{'Continue to payment'|i18n( 'extension/exp_app_market' )}</button>
</form>
{/if}
