{* The store's outbox (bodies with a license key are removed after sending) *}
<div class="a4-table-wrap"><table class="a4-table a4-appmarket-table">
<thead><tr><th scope="col">#</th><th scope="col">{'Created'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'To'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Subject'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Queue job'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
<tbody>{foreach $mail as $m}<tr><td>{$m.id}</td><td>{$m.created|l10n( 'shortdatetime' )}</td><td>{$m.recipient|wash}</td><td>{$m.subject|wash}</td><td><span class="a4-badge is-{if eq( $m.state, 'sent' )}ok{elseif eq( $m.state, 'failed' )}bad{else}info{/if}">{$m.state|wash}</span>{if $m.last_error} {$m.last_error|wash}{/if}</td><td>{$m.job_id}</td></tr>{/foreach}</tbody>
</table></div>
