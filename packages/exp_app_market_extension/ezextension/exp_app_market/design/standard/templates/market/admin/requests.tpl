{* Listing requests (expAppMarketListing): a package someone asked for, what the App Store says of it now, and its steps.
   The staff record the review (type, status, code, tests) and a refusal; "approved" is recorded only after the owner
   approved the package and it is on appstore.ini [DisplayRules] ApprovedPackages[]. $requests: id, package, note,
   user_id, created, state, steps, check (shown, rule, reason, status, type, approved). *}
<p class="a4-muted">{'A package shows in the App Store only after: a request here, the review (type, status, code, tests), the approval of the owner, and the package on ApprovedPackages[] of appstore.ini [DisplayRules].'|i18n( 'extension/exp_app_market' )}</p>
{if $requests|count|eq( 0 )}<div class="a4-empty">{'No listing requests.'|i18n( 'extension/exp_app_market' )}</div>{/if}
{foreach $requests as $r}
<section class="a4-card">
    <div class="a4-card-head"><h2 class="a4-card-title">#{$r.id} {$r.package|wash}
        <span class="a4-badge is-{if eq( $r.state, 'approved' )}ok{elseif eq( $r.state, 'refused' )}bad{elseif eq( $r.state, 'reviewed' )}info{else}warn{/if}">{$r.state|wash}</span></h2></div>
    <div class="a4-card-body">
        <dl class="a4-facts is-rows">
            <div><dt>{'Asked'|i18n( 'extension/exp_app_market' )}</dt><dd>{$r.created|l10n( 'shortdatetime' )} ({'user'|i18n( 'extension/exp_app_market' )} {$r.user_id})</dd></div>
            {if $r.note}<div><dt>{'Note'|i18n( 'extension/exp_app_market' )}</dt><dd>{$r.note|wash}</dd></div>{/if}
            {if $r.check}<div><dt>{'App Store now'|i18n( 'extension/exp_app_market' )}</dt><dd>{if $r.check.shown}<span class="a4-badge is-ok">{'shown'|i18n( 'extension/exp_app_market' )}</span>{else}<span class="a4-badge">{'hidden'|i18n( 'extension/exp_app_market' )}</span> {$r.check.rule|wash}: {$r.check.reason|wash}{/if}
                · {'type'|i18n( 'extension/exp_app_market' )} {if $r.check.type}{$r.check.type|wash}{else}–{/if} · {'status'|i18n( 'extension/exp_app_market' )} {if $r.check.status}{$r.check.status|wash}{else}–{/if}
                · {if $r.check.approved}{'on ApprovedPackages[]'|i18n( 'extension/exp_app_market' )}{else}{'not on ApprovedPackages[]'|i18n( 'extension/exp_app_market' )}{/if}</dd></div>{/if}
            {foreach $r.steps as $s}<div><dt>{$s.state|wash}</dt><dd>{$s.created|l10n( 'shortdatetime' )} ({'user'|i18n( 'extension/exp_app_market' )} {$s.user_id}){if $s.note}: {$s.note|wash}{/if}</dd></div>{/foreach}
        </dl>
        {if or( eq( $r.state, 'requested' ), eq( $r.state, 'reviewed' ) )}
        <form class="a4-form" method="post" action={'market/admin/requests'|ezurl}>
            <input type="hidden" name="AdminAction" value="ListingStep" /><input type="hidden" name="RequestID" value="{$r.id}" />
            <div class="a4-formrow"><label class="a4-label" for="ln{$r.id}">{'Findings or reason'|i18n( 'extension/exp_app_market' )}</label><textarea class="a4-input" id="ln{$r.id}" name="Note" rows="2"></textarea></div>
            <div class="a4-toolbar">
                <button class="a4-btn" type="submit" name="State" value="reviewed">{'Reviewed'|i18n( 'extension/exp_app_market' )}</button>
                <button class="a4-btn a4-btn-primary" type="submit" name="State" value="approved">{'Approved by the owner'|i18n( 'extension/exp_app_market' )}</button>
                <button class="a4-btn a4-btn-outline-danger" type="submit" name="State" value="refused">{'Refused'|i18n( 'extension/exp_app_market' )}</button>
            </div>
        </form>
        {/if}
    </div>
</section>
{/foreach}
