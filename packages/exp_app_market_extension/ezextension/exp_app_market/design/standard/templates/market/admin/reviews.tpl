{* Moderation of reviews: verified buyers and community kept apart *}
{if $pending_reviews|count|not}<div class="a4-empty">{'No review waits for moderation.'|i18n( 'extension/exp_app_market' )}</div>{/if}
{foreach $pending_reviews as $r}
<form class="a4-card" method="post" action={'market/admin/reviews'|ezurl}>
    <div class="a4-card-body">
        <input type="hidden" name="AdminAction" value="Moderate" /><input type="hidden" name="ReviewID" value="{$r.id}" />
        <p><span class="a4-badge is-{if eq( $r.kind, 'verified' )}ok{else}info{/if}">{$r.kind|wash}</span> {'app'|i18n( 'extension/exp_app_market' )} {$r.app_id} &middot; <strong>{$r.rating}/5 {$r.title|wash}</strong></p>
        <p>{$r.body|wash}</p>
    </div>
    <div class="a4-card-foot">
        <button class="a4-btn a4-btn-primary" type="submit" name="Decision" value="approve">{'Approve'|i18n( 'extension/exp_app_market' )}</button>
        <button class="a4-btn a4-btn-outline-danger" type="submit" name="Decision" value="reject">{'Reject'|i18n( 'extension/exp_app_market' )}</button>
    </div>
</form>
{/foreach}
