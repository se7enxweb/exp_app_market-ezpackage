{* Security reports, strikes, delistings and download flags *}
<p class="a4-appmarket-muted">{'Open a report with'|i18n( 'extension/exp_app_market' )} <code>./console ext:exp_app_market:security open &lt;app id&gt; --note=...</code>; {'a report without a fix after the app\'s security days delists the app and strikes the seller.'|i18n( 'extension/exp_app_market' )}</p>
<div class="a4-table-wrap"><table class="a4-table a4-appmarket-table">
<thead><tr><th scope="col">#</th><th scope="col">{'When'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'What'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'App'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Seller'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Note'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
<tbody>{foreach $security as $e}<tr><td>{$e.id}</td><td>{$e.created|l10n( 'shortdatetime' )}</td><td><span class="a4-badge">{$e.type|wash}</span></td><td>{$e.app_id}</td><td>{$e.seller_id}</td><td>{$e.data|wash}</td></tr>{/foreach}</tbody>
</table></div>
