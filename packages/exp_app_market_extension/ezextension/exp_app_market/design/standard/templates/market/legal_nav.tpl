{* The list of the store's legal documents, English and German side by side (the folder's children; remote ids end in
   _eng or _ger). Parameters: folder (the Legal folder node), current (node id or 0). *}
{def $legal_docs = fetch( 'content', 'list', hash( 'parent_node_id', $folder.node_id, 'sort_by', $folder.sort_array ) )}
<nav class="expmkt-legal-nav" aria-label="{'Legal texts'|i18n( 'extension/exp_app_market' )}">
    <a class="expmkt-legal-nav-head{if $current|eq( $folder.node_id )} is-current{/if}" href={$folder.url_alias|ezurl}>{'All legal texts'|i18n( 'extension/exp_app_market' )}</a>
    <ul class="expmkt-legal-list">
        {foreach $legal_docs as $legal_doc}
        <li><a href={$legal_doc.url_alias|ezurl}{if $current|eq( $legal_doc.node_id )} aria-current="page"{/if}>
            <span class="expmkt-legal-lang">{if $legal_doc.object.remote_id|contains( '_ger' )}DE{else}EN{/if}</span>
            <span>{$legal_doc.name|wash}</span></a></li>
        {/foreach}
    </ul>
</nav>
{undef $legal_docs}
