{* The human review queue of paid apps (first release and each major version): checklist, approve or reject with notes *}
{if $queue|count|not}<div class="a4-empty">{'Nothing waits for review.'|i18n( 'extension/exp_app_market' )}</div>{/if}
{foreach $queue as $a}
<form class="a4-card a4-form" method="post" action={'market/admin/review'|ezurl}>
    <div class="a4-card-head"><h2 class="a4-card-title">{$a.title|wash} <code>{$a.package_name|wash}</code></h2></div>
    <div class="a4-card-body">
        <input type="hidden" name="AdminAction" value="ReviewApp" /><input type="hidden" name="AppID" value="{$a.id}" />
        <p>{$a.price_text|wash} &middot; {'warranty'|i18n( 'extension/exp_app_market' )} {$a.warranty_days} d &middot; {'security fixes'|i18n( 'extension/exp_app_market' )} {$a.security_days} d &middot; {'support'|i18n( 'extension/exp_app_market' )} {$a.support_hours} h</p>
        <fieldset><legend>{'Checklist'|i18n( 'extension/exp_app_market' )}</legend>
        {foreach hash( 'security', 'Security', 'gpl', 'GPL (or the private-package exception)', 'docs', 'Docs: install guide, user docs, changelog', 'compatibility', 'Compatibility statement current' ) as $k => $label}
            <label><input type="checkbox" name="Checklist[]" value="{$k}" /> {$label|wash}</label>
        {/foreach}</fieldset>
        <div class="a4-formrow"><label class="a4-label" for="v{$a.id}">{'Version reviewed'|i18n( 'extension/exp_app_market' )}</label><input class="a4-input" id="v{$a.id}" type="text" name="Version" required /></div>
        <div class="a4-formrow"><label class="a4-label" for="n{$a.id}">{'Notes to the seller'|i18n( 'extension/exp_app_market' )}</label><textarea class="a4-input" id="n{$a.id}" name="Notes" rows="2"></textarea></div>
    </div>
    <div class="a4-card-foot">
        <button class="a4-btn a4-btn-primary" type="submit" name="Decision" value="approve">{'Approve and list'|i18n( 'extension/exp_app_market' )}</button>
        <button class="a4-btn a4-btn-outline-danger" type="submit" name="Decision" value="reject">{'Reject'|i18n( 'extension/exp_app_market' )}</button>
    </div>
</form>
{/foreach}
