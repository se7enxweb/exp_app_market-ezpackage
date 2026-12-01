{* One invoice, printable. *}
<article class="expmkt-invoice expmkt-card">
    <header class="expmkt-apphead">
        <div><h1 class="expmkt-h1">{if eq( $invoice.kind, 'commission' )}{'Commission invoice'|i18n( 'extension/exp_app_market' )}{else}{'Invoice'|i18n( 'extension/exp_app_market' )}{/if} {$invoice.invoice_no|wash}</h1>
             <p class="expmkt-muted">{$invoice.issued|l10n( 'shortdate' )}</p></div>
        <div><strong>{$issuer.name|wash}</strong><br />{$issuer.address|wash|nl2br}{if $issuer.country}<br />{$issuer.country|wash}{/if}{if $issuer.tax_id}<br />{'Tax id'|i18n( 'extension/exp_app_market' )}: {$issuer.tax_id|wash}{/if}</div>
    </header>
    <p>{'To'|i18n( 'extension/exp_app_market' )}: {$recipient.name|wash}{if $recipient.email} &lt;{$recipient.email|wash}&gt;{/if}{if $recipient.country}, {$recipient.country|wash}{/if}</p>
    <table class="expmkt-table"><tbody>
        {foreach $items as $item}<tr><td>{$item.text|wash}</td><td class="expmkt-num">{$item.amount|wash}</td></tr>{/foreach}
        {if $discount}<tr><td>{'Discount'|i18n( 'extension/exp_app_market' )}</td><td class="expmkt-num">-{$discount|wash}</td></tr>{/if}
        <tr><td>{'Net'|i18n( 'extension/exp_app_market' )}</td><td class="expmkt-num">{$net|wash}</td></tr>
        <tr><td>{if $tax_label}{$tax_label|wash}{else}{'Tax'|i18n( 'extension/exp_app_market' )}{/if} {$tax_rate} %</td><td class="expmkt-num">{$tax|wash}</td></tr>
        <tr><th scope="row">{'Total'|i18n( 'extension/exp_app_market' )}</th><td class="expmkt-num"><strong>{$total|wash}</strong></td></tr>
    </tbody></table>
    {if $note}<p class="expmkt-muted">{$note|wash}</p>{/if}
    {if $guarantees|count}<h2 class="expmkt-h3">{'Warranty, support and guarantees of this purchase'|i18n( 'extension/exp_app_market' )}</h2><ul class="expmkt-list">{foreach $guarantees as $g}<li>{$g|wash}</li>{/foreach}</ul>{/if}
</article>
