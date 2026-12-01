{* The crypto payment page: address and exact amount; javascript/appmarket.js asks (check)/1 until the transfer is confirmed. *}
<h1 class="expmkt-h1">{$title|wash}</h1>
{if $test}<p class="expmkt-notice is-warn">{'TRON test network (Nile): send test coins only.'|i18n( 'extension/exp_app_market' )}</p>{/if}
<section class="expmkt-card" data-expmkt-pay="{concat( 'market/pay/', $purchase.id, '/(check)/1' )|ezurl( 'no' )}">
    <p>{$app.title|wash}: {$gross_text|wash}</p>
    <dl class="expmkt-facts">
        <div><dt>{'Send exactly'|i18n( 'extension/exp_app_market' )}</dt><dd><code>{$amount|wash} {$coin|wash}</code> (TRC-20)</dd></div>
        <div><dt>{'To the address'|i18n( 'extension/exp_app_market' )}</dt><dd><code>{$address|wash}</code></dd></div>
    </dl>
    <p class="expmkt-muted">{'The last digits make the amount yours: send it exactly, from a wallet you control (a refund goes back to it, in the same coin).'|i18n( 'extension/exp_app_market' )}</p>
    <p class="expmkt-muted" data-expmkt-pay-state="1" role="status">{'Waiting for the transfer'|i18n( 'extension/exp_app_market' )} ({$purchase.state|wash})</p>
</section>
<script src={'javascript/appmarket.js'|ezdesign}></script>
