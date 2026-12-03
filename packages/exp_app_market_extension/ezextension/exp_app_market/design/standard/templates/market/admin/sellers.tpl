{* Sellers: partner level and its end from the partner subscription, the payout account (a Stripe connected account is
   verified by Stripe itself; PayPal by staff), the seller's own commission, the partner waiver and the store backing
   while the owner completes the profile (staff only, recorded), state; an invite link for a record waiting for its owner *}
<div class="a4-table-wrap"><table class="a4-table a4-appmarket-table">
<thead><tr><th scope="col">#</th><th scope="col">{'Seller'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Missing'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Score'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Strikes'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Partner level, until, payout, commission, state'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
<tbody>
{foreach $sellers as $s}
{def $stripe_connected = and( eq( $s.payout_method, 'stripe' ), $s.payout_account|begins_with( 'acct_' ) )}
<tr><td>{$s.id}</td><td>{$s.legal_name|wash}<br /><span class="a4-appmarket-muted">{$s.email|wash} &middot; {$s.payout_method|wash} {$s.payout_account|wash}{if $s.stripe_state} ({'Stripe'|i18n( 'extension/exp_app_market' )}: {$s.stripe_state|wash}){/if}</span>
        {if $s.user_id|not}<br /><span class="a4-badge is-warn">{'waits for its owner'|i18n( 'extension/exp_app_market' )}</span>{if $s.invite_open} <span class="a4-appmarket-muted">{'invite open until'|i18n( 'extension/exp_app_market' )} {$s.invite_expires|l10n( 'shortdate' )}</span>{/if}{/if}</td>
    <td>{if $s.missing|count}{$s.missing|implode( ', ' )|wash}{if $s.can_sell} <span class="a4-badge is-info">{'on sale, store-backed'|i18n( 'extension/exp_app_market' )}</span>{/if}{else}<span class="a4-badge is-ok">{'can sell'|i18n( 'extension/exp_app_market' )}</span>{/if}</td>
    <td>{$s.score}</td><td>{$s.strikes}</td>
    <td><form class="a4-appmarket-inline" method="post" action={'market/admin/sellers'|ezurl}>
        <input type="hidden" name="AdminAction" value="SaveSeller" /><input type="hidden" name="SellerID" value="{$s.id}" />
        <select class="a4-input" name="Level" aria-label="{'Partner level'|i18n( 'extension/exp_app_market' )}"><option value="">-</option>{foreach $levels as $id => $name}<option value="{$id|wash}" {if eq( $id, $s.partner_level )}selected{/if}>{$name|wash}</option>{/foreach}</select>
        <input class="a4-input" type="date" name="Until" value="{if $s.partner_until}{$s.partner_until|datetime( 'custom', '%Y-%m-%d' )}{/if}" aria-label="{'Until'|i18n( 'extension/exp_app_market' )}" />
        {if $stripe_connected}<span class="a4-badge {if $s.payout_verified}is-ok{else}is-warn{/if}">{if $s.payout_verified}{'payout verified by Stripe'|i18n( 'extension/exp_app_market' )}{else}{'Stripe not verified yet'|i18n( 'extension/exp_app_market' )}{/if}</span>
        {else}<label><input type="checkbox" name="Verified" value="1" {if $s.payout_verified}checked{/if} /> {'payout verified'|i18n( 'extension/exp_app_market' )}</label>{/if}
        <input class="a4-input" type="text" inputmode="decimal" name="Commission" value="{if $s.has_own_commission}{$s.commission_percent|wash}{/if}" placeholder="{'level rate'|i18n( 'extension/exp_app_market' )}" aria-label="{'Own commission in percent (empty: the level rate)'|i18n( 'extension/exp_app_market' )}" />
        <label><input type="checkbox" name="PartnerWaived" value="1" {if $s.partner_is_waived}checked{/if} /> {'partner requirement waived'|i18n( 'extension/exp_app_market' )}</label>
        <label><input type="checkbox" name="Provisional" value="1" {if $s.is_provisional}checked{/if} /> {'store-backed until the profile is complete'|i18n( 'extension/exp_app_market' )}</label>
        <select class="a4-input" name="State" aria-label="{'State'|i18n( 'extension/exp_app_market' )}">{foreach array( 'pending', 'active', 'suspended', 'delisted' ) as $st}<option value="{$st}" {if eq( $st, $s.state )}selected{/if}>{$st}</option>{/foreach}</select>
        <button class="a4-btn a4-btn-small" type="submit">{'Save'|i18n( 'extension/exp_app_market' )}</button>
    </form>
    {if $s.user_id|not}<form class="a4-appmarket-inline" method="post" action={'market/admin/sellers'|ezurl}>
        <input type="hidden" name="AdminAction" value="InviteSeller" /><input type="hidden" name="SellerID" value="{$s.id}" />
        <button class="a4-btn a4-btn-small" type="submit">{if $s.invite_open}{'New invite link (replaces the open one)'|i18n( 'extension/exp_app_market' )}{else}{'Invite link for the owner'|i18n( 'extension/exp_app_market' )}{/if}</button>
    </form>{/if}
    {if $stripe_connected}<form class="a4-appmarket-inline" method="post" action={'market/admin/sellers'|ezurl}>
        <input type="hidden" name="AdminAction" value="StripeRefresh" /><input type="hidden" name="SellerID" value="{$s.id}" />
        <button class="a4-btn a4-btn-small" type="submit">{'Ask Stripe again'|i18n( 'extension/exp_app_market' )}</button>
    </form>{/if}</td></tr>
{undef $stripe_connected}
{/foreach}
</tbody></table></div>
