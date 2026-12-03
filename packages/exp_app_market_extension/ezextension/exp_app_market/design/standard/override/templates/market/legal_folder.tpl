{* The store's Legal folder (override.ini full_expmkt_legal_folder_*): an introduction and the six documents as cards,
   English and German side by side. Styles: .expmkt-legal-* in appmarket-front.css. *}
{def $legal_docs = fetch( 'content', 'list', hash( 'parent_node_id', $node.node_id, 'sort_by', $node.sort_array ) )}
<div class="expmkt expmkt-legal">
    <header class="expmkt-legal-head">
        <p class="expmkt-kicker">{ezini( 'Market', 'StoreName', 'appmarket.ini' )|wash}</p>
        <h1 class="expmkt-h1">{'Legal texts'|i18n( 'extension/exp_app_market' )}</h1>
        <p class="expmkt-lede">{'The agreement for sellers, the terms for buyers and the privacy policy of the store, in English and German. Paid sales in the store follow these texts.'|i18n( 'extension/exp_app_market' )}</p>
    </header>
    <ul class="expmkt-legal-cards">
        {foreach $legal_docs as $legal_doc}
        <li><a class="expmkt-legal-card" href={$legal_doc.url_alias|ezurl}>
            <span class="expmkt-legal-lang">{if $legal_doc.object.remote_id|contains( '_ger' )}{'Deutsch'|i18n( 'extension/exp_app_market' )}{else}{'English'|i18n( 'extension/exp_app_market' )}{/if}</span>
            <span class="expmkt-legal-card-title">{$legal_doc.name|wash}</span>
            <span class="expmkt-muted">{'Updated'|i18n( 'extension/exp_app_market' )} {$legal_doc.object.modified|l10n( 'shortdate' )}</span>
        </a></li>
        {/foreach}
    </ul>
</div>
{undef $legal_docs}
