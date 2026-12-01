{* Refunds the store decides (the seller did not answer in 3 days, or the buyer escalated); the decision is final.
   Also approved crypto refunds waiting for the operator's transfer, and failed refunds. *}
{if $escalated|count|not}<div class="a4-empty">{'No refund waits for the store.'|i18n( 'extension/exp_app_market' )}</div>{/if}
{foreach $escalated as $r}
<form class="a4-card a4-form" method="post" action={'market/admin/refunds'|ezurl}>
    <div class="a4-card-head"><h2 class="a4-card-title">#{$r.id} {$r.reason_type|wash} <span class="a4-badge is-{if eq( $r.state, 'escalated' )}warn{else}info{/if}">{$r.state|wash}</span></h2></div>
    <div class="a4-card-body">
        <input type="hidden" name="AdminAction" value="DecideRefund" /><input type="hidden" name="RefundID" value="{$r.id}" />
        <p>{'Purchase'|i18n( 'extension/exp_app_market' )} {$r.purchase_id}{if $r.ticket_id}, {'ticket'|i18n( 'extension/exp_app_market' )} {$r.ticket_id}{/if}</p>
        <p>{$r.reason|wash}</p><p class="a4-appmarket-muted">{$r.decision_note|wash}</p>
        {if eq( $r.state, 'approved' )}<p class="a4-appmarket-muted">{'Crypto refund: send'|i18n( 'extension/exp_app_market' )} {$r.coin_amount|wash} {'to'|i18n( 'extension/exp_app_market' )} <code>{$r.refund_address|wash}</code>, {'then'|i18n( 'extension/exp_app_market' )} <code>./console ext:exp_app_market:refund-sent {$r.id} &lt;transaction id&gt;</code></p>{/if}
        {if eq( $r.state, 'escalated' )}<div class="a4-formrow"><label class="a4-label" for="rn{$r.id}">{'Decision note'|i18n( 'extension/exp_app_market' )}</label><input class="a4-input" id="rn{$r.id}" type="text" name="Note" required /></div>{/if}
    </div>
    {if eq( $r.state, 'escalated' )}
    <div class="a4-card-foot">
        <button class="a4-btn a4-btn-primary" type="submit" name="Decision" value="approve">{'Refund (final)'|i18n( 'extension/exp_app_market' )}</button>
        <button class="a4-btn a4-btn-outline-danger" type="submit" name="Decision" value="deny">{'Deny (final)'|i18n( 'extension/exp_app_market' )}</button>
    </div>
    {/if}
</form>
{/foreach}
