{* The buyer's page: licenses with their payments and invoices, refunds, subscriptions, download links. *}
<h1 class="expmkt-h1">{$title|wash}</h1>
{if $katalyst}<p class="expmkt-muted">{'Your purchases, licenses and invoices are also in your Katalyst client area; support tickets are in the help desk.'|i18n( 'extension/exp_app_market' )}</p>{/if}
{if $rows|count|not}<p class="expmkt-muted">{'No apps bought yet.'|i18n( 'extension/exp_app_market' )}</p>{/if}
{foreach $rows as $row}
<section class="expmkt-card">
    <h2 class="expmkt-h2"><a href={concat( 'market/app/', $row.app.id )|ezurl}>{$row.app.title|wash}</a>
        <span class="expmkt-tag is-{if $row.active}ok{else}warn{/if}">{$row.license.state|wash}</span></h2>
    <dl class="expmkt-facts">
        <div><dt>{'License'|i18n( 'extension/exp_app_market' )}</dt><dd>{if eq( $row.license.kind, 'subscription' )}{'Subscription until'|i18n( 'extension/exp_app_market' )} {$row.license.period_end|l10n( 'shortdate' )}{if $row.license.cancel_at_end} ({'cancelled, no renewal'|i18n( 'extension/exp_app_market' )}){/if}{else}{'Lifetime'|i18n( 'extension/exp_app_market' )}{if $row.license.max_major} ({'up to version'|i18n( 'extension/exp_app_market' )} {$row.license.max_major}.x){/if}{/if}</dd></div>
        <div><dt>{'Key'|i18n( 'extension/exp_app_market' )}</dt><dd><code>{$row.license.key_prefix|wash}…</code> {'(in your receipt mail)'|i18n( 'extension/exp_app_market' )}</dd></div>
        <div><dt>{'Install'|i18n( 'extension/exp_app_market' )}</dt><dd><code>composer require {$row.app.package_name|wash}</code> {'with'|i18n( 'extension/exp_app_market' )} <code>http-basic.{$row.host|wash}</code></dd></div>
    </dl>
    <table class="expmkt-table"><thead><tr><th scope="col">{'Payment'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Date'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Amount'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Invoice'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Refund'|i18n( 'extension/exp_app_market' )}</th></tr></thead><tbody>
    {foreach $row.payments as $p}
        <tr><td>{$p.kind|wash}</td><td>{$p.paid|l10n( 'shortdate' )}</td><td>{$p.gross|wash}</td>
            <td>{if $p.invoice_id}<a href={concat( 'market/invoice/', $p.invoice_id )|ezurl}>{$p.invoice_no|wash}</a>{/if}</td><td>{$p.state|wash}</td>
            <td>{if $p.refundable}
                <form class="expmkt-inline" method="post" action={'market/action'|ezurl}>
                    <input type="hidden" name="MarketAction" value="RequestRefund" /><input type="hidden" name="PurchaseID" value="{$p.id}" />
                    <select name="ReasonType" aria-label="{'Reason'|i18n( 'extension/exp_app_market' )}">{foreach $reasons as $reason}{if or( eq( $p.window, 'money_back' ), ne( $reason, 'money_back' ) )}<option value="{$reason}">{$reason|wash}</option>{/if}{/foreach}</select>
                    <input type="text" name="Reason" required placeholder="{'What went wrong?'|i18n( 'extension/exp_app_market' )}" />
                    <button class="expmkt-btn" type="submit">{'Ask for a refund'|i18n( 'extension/exp_app_market' )}</button>
                </form>{/if}</td></tr>
    {/foreach}
    </tbody></table>
    {if $row.active}
    <form class="expmkt-inline" method="post" action={'market/action'|ezurl}>
        <input type="hidden" name="MarketAction" value="DownloadLink" /><input type="hidden" name="LicenseID" value="{$row.license.id}" />
        <input type="text" name="Version" required placeholder="1.0.0" aria-label="{'Version'|i18n( 'extension/exp_app_market' )}" />
        <button class="expmkt-btn" type="submit">{'Download (signed link)'|i18n( 'extension/exp_app_market' )}</button>
    </form>
    {/if}
    {if and( eq( $row.license.kind, 'subscription' ), $row.license.cancel_at_end|not, $row.active )}
    <form class="expmkt-inline" method="post" action={'market/action'|ezurl}>
        <input type="hidden" name="MarketAction" value="CancelSubscription" /><input type="hidden" name="LicenseID" value="{$row.license.id}" />
        <button class="expmkt-btn" type="submit">{'Cancel the subscription (active to the end of the period)'|i18n( 'extension/exp_app_market' )}</button>
    </form>
    {/if}
</section>
{/foreach}
{if $refunds|count}
<section class="expmkt-card">
    <h2 class="expmkt-h2">{'Refund requests'|i18n( 'extension/exp_app_market' )}</h2>
    <table class="expmkt-table"><thead><tr><th scope="col">#</th><th scope="col">{'Reason'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Note'|i18n( 'extension/exp_app_market' )}</th><th scope="col"></th></tr></thead><tbody>
    {foreach $refunds as $r}<tr><td>{$r.id}</td><td>{$r.reason_type|wash}</td><td>{$r.state|wash}</td><td>{$r.decision_note|wash}</td>
        <td>{if eq( $r.state, 'refused' )}<form method="post" action={'market/action'|ezurl}><input type="hidden" name="MarketAction" value="Escalate" /><input type="hidden" name="RefundID" value="{$r.id}" /><button class="expmkt-btn" type="submit">{'Ask the store to decide'|i18n( 'extension/exp_app_market' )}</button></form>{/if}</td></tr>{/foreach}
    </tbody></table>
</section>
{/if}
