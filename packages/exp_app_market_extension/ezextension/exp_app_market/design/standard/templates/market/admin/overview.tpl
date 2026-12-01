{* Overview of the store *}
<div class="a4-card"><div class="a4-card-body">
<dl class="a4-facts">
    <div><dt>{'Store'|i18n( 'extension/exp_app_market' )}</dt><dd>{$store|wash} ({if eq( $program, '7x' )}7x Partners{else}Exponential Partners{/if})</dd></div>
    <div><dt>{'Sellers'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.sellers}</dd></div>
    <div><dt>{'Apps on sale'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.listed}</dd></div>
    <div><dt>{'Waiting for review'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.review}</dd></div>
    <div><dt>{'Refunds to decide'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.escalated}</dd></div>
    <div><dt>{'Reviews to moderate'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.pending_reviews}</dd></div>
    <div><dt>{'Sales'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.sales}</dd></div>
    <div><dt>{'Download flags'|i18n( 'extension/exp_app_market' )}</dt><dd>{$counts.flags}</dd></div>
    <div><dt>{'Payment providers'|i18n( 'extension/exp_app_market' )}</dt><dd>{foreach $providers as $p}<span class="a4-badge is-{if $p.live}ok{else}warn{/if}">{$p.name|wash} {if $p.live}live{else}test{/if}</span> {/foreach}</dd></div>
    <div><dt>{'Legal texts missing'|i18n( 'extension/exp_app_market' )}</dt><dd>{if $missing_legal|count}{$missing_legal|implode( ', ' )|wash}{else}{'none'|i18n( 'extension/exp_app_market' )}{/if}</dd></div>
</dl>
</div></div>
