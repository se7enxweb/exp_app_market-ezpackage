{* One legal text of the store (override.ini full_expmkt_legal_document_*): a readable column with the list of the
   documents beside it (above it on small screens). Styles: .expmkt-legal-* and .expmkt-prose in appmarket-front.css. *}
<div class="expmkt expmkt-legal">
    <div class="expmkt-legal-layout">
        <aside class="expmkt-legal-side">
            {include uri='design:market/legal_nav.tpl' folder=$node.parent current=$node.node_id}
        </aside>
        <article class="expmkt-legal-doc" aria-labelledby="expmkt-legal-title">
            <header class="expmkt-legal-head">
                <p class="expmkt-kicker">{ezini( 'Market', 'StoreName', 'appmarket.ini' )|wash} · {'Legal'|i18n( 'extension/exp_app_market' )}</p>
                <h1 class="expmkt-h1" id="expmkt-legal-title">{$node.name|wash}</h1>
                <p class="expmkt-muted">{'Updated'|i18n( 'extension/exp_app_market' )} {$node.object.modified|l10n( 'shortdate' )}</p>
            </header>
            <div class="expmkt-prose">
                {attribute_view_gui attribute=$node.data_map.body}
            </div>
        </article>
    </div>
</div>
