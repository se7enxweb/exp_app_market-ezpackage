{* Payouts: compute a month, pay the ready ones through the seller's method *}
<form class="a4-toolbar a4-appmarket-inline" method="post" action={'market/admin/payouts'|ezurl}>
    <input type="hidden" name="AdminAction" value="RunPayouts" />
    <label class="a4-label" for="period">{'Month'|i18n( 'extension/exp_app_market' )}</label><input class="a4-input" id="period" type="month" name="Period" value="{$last_month|wash}" />
    <button class="a4-btn" type="submit">{'Compute payouts'|i18n( 'extension/exp_app_market' )}</button>
</form>
<div class="a4-table-wrap"><table class="a4-table a4-appmarket-table">
<thead><tr><th scope="col">#</th><th scope="col">{'Seller'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Month'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Gross'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Commission'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Net'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Held back'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Payable'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_market' )}</th><th scope="col"></th></tr></thead>
<tbody>{foreach $payouts as $p}<tr><td>{$p.id}</td><td>{$p.seller_id}</td><td>{$p.period|wash}</td><td>{$p.gross|wash}</td><td>{$p.commission|wash}</td><td>{$p.net|wash}</td><td>{$p.holdback|wash}</td><td>{$p.payable|wash}</td><td><span class="a4-badge">{$p.state|wash}</span></td>
<td>{if eq( $p.state, 'ready' )}<form method="post" action={'market/admin/payouts'|ezurl}><input type="hidden" name="AdminAction" value="PayPayout" /><input type="hidden" name="PayoutID" value="{$p.id}" /><button class="a4-btn a4-btn-small" type="submit">{'Pay via'|i18n( 'extension/exp_app_market' )} {$p.method|wash}</button></form>{/if}</td></tr>{/foreach}</tbody>
</table></div>
