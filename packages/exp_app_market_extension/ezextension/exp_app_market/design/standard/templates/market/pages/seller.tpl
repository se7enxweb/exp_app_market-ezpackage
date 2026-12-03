{* The seller dashboard. $tab: overview, apps, sales, payouts, refunds, reviews, profile *}
<h1 class="expmkt-h1">{$title|wash}</h1>
<nav class="expmkt-tabs" aria-label="{'Seller dashboard'|i18n( 'extension/exp_app_market' )}">
{foreach array( 'overview', 'apps', 'sales', 'payouts', 'refunds', 'reviews', 'profile' ) as $t}
    <a href={concat( 'market/seller/', $t )|ezurl} {if eq( $t, $tab )}aria-current="page"{/if}>{$t|upfirst|wash}</a>
{/foreach}
</nav>
{if $missing|count}
{if and( $seller, $seller.can_sell )}<p class="expmkt-notice is-info">{'Your apps are on sale; the store backs your sales until your profile is complete. Still open'|i18n( 'extension/exp_app_market' )}: {$missing|implode( ', ' )|wash}.</p>
{else}<p class="expmkt-notice is-warn">{'Before you can sell'|i18n( 'extension/exp_app_market' )}: {$missing|implode( ', ' )|wash}.</p>{/if}
{/if}

{switch match=$tab}
{case match='overview'}
    {if $seller}
    <dl class="expmkt-facts expmkt-card">
        <div><dt>{'Views (30 days)'|i18n( 'extension/exp_app_market' )}</dt><dd>{$stats.views}</dd></div>
        <div><dt>{'Checkouts'|i18n( 'extension/exp_app_market' )}</dt><dd>{$stats.checkouts}</dd></div>
        <div><dt>{'Purchases'|i18n( 'extension/exp_app_market' )}</dt><dd>{$stats.purchases}</dd></div>
        <div><dt>{'Conversion'|i18n( 'extension/exp_app_market' )}</dt><dd>{$stats.conversion} %</dd></div>
        <div><dt>{'Downloads'|i18n( 'extension/exp_app_market' )}</dt><dd>{$stats.downloads}</dd></div>
        <div><dt>{'Open refund requests'|i18n( 'extension/exp_app_market' )}</dt><dd>{$open_refunds|count}</dd></div>
        <div><dt>{'Seller score'|i18n( 'extension/exp_app_market' )}</dt><dd>{$score.score}/100</dd></div>
        <div><dt>{'Partner level'|i18n( 'extension/exp_app_market' )}</dt><dd>{$seller.level_name|wash}{if $seller.partner_until} ({'until'|i18n( 'extension/exp_app_market' )} {$seller.partner_until|l10n( 'shortdate' )}){/if}{if $seller.partner_is_waived} ({'not required for you'|i18n( 'extension/exp_app_market' )}){/if}</dd></div>
        <div><dt>{'Store commission'|i18n( 'extension/exp_app_market' )}</dt><dd>{$seller.commission_percent|wash} %</dd></div>
    </dl>
    <table class="expmkt-table"><thead><tr><th scope="col">{'Currency'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Sales'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Gross'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Your share'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Refunded'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
    <tbody>{foreach $revenue as $r}<tr><td>{$r.currency|wash}</td><td>{$r.sales}</td><td>{$r.gross|wash}</td><td>{$r.net|wash}</td><td>{$r.refunded|wash}</td></tr>{/foreach}</tbody></table>
    <p class="expmkt-muted">{'Support tickets of your buyers are in the store\'s help desk, in your queue.'|i18n( 'extension/exp_app_market' )}</p>
    {else}
    <p>{'Fill in your profile to start selling.'|i18n( 'extension/exp_app_market' )} <a href={'market/seller/profile'|ezurl}>{'Profile'|i18n( 'extension/exp_app_market' )}</a></p>
    {/if}
{/case}
{case match='apps'}
    {if $seller}{foreach $apps as $a}
    <form class="expmkt-form expmkt-card" method="post" action={'market/seller/apps'|ezurl}>
        <input type="hidden" name="SellerAction" value="SaveApp" /><input type="hidden" name="AppID" value="{$a.id}" />
        <h2 class="expmkt-h2">{$a.package_name|wash} <span class="expmkt-tag">{$a.state|wash}</span> <span class="expmkt-tag">{'review'|i18n( 'extension/exp_app_market' )}: {$a.review_state|wash}</span></h2>
        <label>{'Title'|i18n( 'extension/exp_app_market' )} <input type="text" name="Title" value="{$a.title|wash}" /></label>
        <label>{'Summary'|i18n( 'extension/exp_app_market' )} <input type="text" name="Summary" value="{$a.summary|wash}" /></label>
        <label>{'Pricing'|i18n( 'extension/exp_app_market' )} <select name="Model">{foreach $models as $m}<option value="{$m}" {if eq( $m, $a.pricing_model )}selected{/if}>{$m|wash}</option>{/foreach}</select></label>
        <label>{'Price'|i18n( 'extension/exp_app_market' )} <input type="text" name="Price" value="{$a.price|div( 100 )}" /></label>
        <label>{'Currency'|i18n( 'extension/exp_app_market' )} <input type="text" name="Currency" value="{$a.currency|wash}" maxlength="3" /></label>
        <label>{'Renews'|i18n( 'extension/exp_app_market' )} <select name="Interval"><option value="">{'once'|i18n( 'extension/exp_app_market' )}</option><option value="month" {if eq( $a.billing_interval, 'month' )}selected{/if}>{'monthly'|i18n( 'extension/exp_app_market' )}</option><option value="year" {if eq( $a.billing_interval, 'year' )}selected{/if}>{'yearly'|i18n( 'extension/exp_app_market' )}</option></select></label>
        <label>{'Free trial days'|i18n( 'extension/exp_app_market' )} <input type="number" name="Trial" value="{$a.trial_days}" min="0" /></label>
        <label>{'Tiers (JSON)'|i18n( 'extension/exp_app_market' )} <input type="text" name="Tiers" value="{$a.tiers|wash}" /></label>
        <label>{'Warranty days (90 or more)'|i18n( 'extension/exp_app_market' )} <input type="number" name="Warranty" value="{$a.warranty_days}" min="90" /></label>
        <label>{'Support channel'|i18n( 'extension/exp_app_market' )} <input type="text" name="Support" value="{$a.support_channel|wash}" /></label>
        <label>{'First answer within (hours)'|i18n( 'extension/exp_app_market' )} <input type="number" name="SupportHours" value="{$a.support_hours}" min="1" /></label>
        <label>{'Security fixes within (days, 14 at most)'|i18n( 'extension/exp_app_market' )} <input type="number" name="Security" value="{$a.security_days}" min="1" max="14" /></label>
        <label>{'Major upgrades'|i18n( 'extension/exp_app_market' )} <select name="Upgrade">{foreach $policies as $p}<option value="{$p}" {if eq( $p, $a.upgrade_policy )}selected{/if}>{$p|wash}</option>{/foreach}</select></label>
        <label>{'Upgrade discount %'|i18n( 'extension/exp_app_market' )} <input type="number" name="UpgradePercent" value="{$a.upgrade_percent}" min="0" max="100" /></label>
        <label>{'Compatibility (JSON: exponential, php, databases)'|i18n( 'extension/exp_app_market' )} <input type="text" name="Compat" value="{$a.compat|wash}" /></label>
        <label>{'Your own guarantee (optional)'|i18n( 'extension/exp_app_market' )} <textarea name="Guarantee" rows="2">{$a.guarantee|wash}</textarea></label>
        <label class="expmkt-check"><input type="checkbox" name="SubmitForReview" value="1" /> {'Send to the 7x review'|i18n( 'extension/exp_app_market' )}</label>
        <button class="expmkt-btn is-primary" type="submit">{'Save'|i18n( 'extension/exp_app_market' )}</button>
    </form>
    {/foreach}
    <p class="expmkt-muted">{'An app is added from its package in the registry (the seller side next to the package), then priced and sent to review here.'|i18n( 'extension/exp_app_market' )}</p>
    {/if}
{/case}
{case match='sales'}
    <table class="expmkt-table"><thead><tr><th scope="col">#</th><th scope="col">{'Date'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Kind'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Paid with'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Gross'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Fee'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Tax'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Commission'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Your share'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Invoice'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
    <tbody>{foreach $sales as $s}<tr><td>{$s.id}</td><td>{$s.paid|l10n( 'shortdate' )}</td><td>{$s.kind|wash} {if ne( $s.state, 'paid' )}({$s.state|wash}){/if}</td><td>{$s.provider|wash}</td><td>{$s.gross|wash}</td><td>{$s.fee|wash}</td><td>{$s.tax|wash}</td><td>{$s.commission|wash}</td><td>{$s.net|wash}</td><td>{if $s.invoice_id}<a href={concat( 'market/invoice/', $s.invoice_id )|ezurl}>{'open'|i18n( 'extension/exp_app_market' )}</a>{/if}</td></tr>{/foreach}</tbody></table>
{/case}
{case match='payouts'}
    <table class="expmkt-table"><thead><tr><th scope="col">{'Month'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Gross'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Fees'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Commission'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Refunds'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Net'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Held back'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Released'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Payable'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
    <tbody>{foreach $payouts as $p}<tr><td>{$p.period|wash}</td><td>{$p.gross|wash}</td><td>{$p.fees|wash}</td><td>{$p.commission|wash}{if $p.commission_inv} (<a href={concat( 'market/invoice/', $p.commission_inv )|ezurl}>{'invoice'|i18n( 'extension/exp_app_market' )}</a>){/if}</td><td>{$p.refunds|wash}</td><td>{$p.net|wash}</td><td>{$p.holdback|wash} {'until'|i18n( 'extension/exp_app_market' )} {$p.held_until|l10n( 'shortdate' )}</td><td>{$p.released|wash}</td><td>{$p.payable|wash}</td><td>{$p.state|wash}</td></tr>{/foreach}</tbody></table>
{/case}
{case match='refunds'}
    {foreach $refunds as $r}
    <form class="expmkt-form expmkt-card" method="post" action={'market/seller/refunds'|ezurl}>
        <input type="hidden" name="SellerAction" value="DecideRefund" /><input type="hidden" name="RefundID" value="{$r.id}" />
        <p><strong>#{$r.id} {$r.reason_type|wash}</strong> <span class="expmkt-tag">{$r.state|wash}</span> {if eq( $r.state, 'requested' )}{'answer by'|i18n( 'extension/exp_app_market' )} {$r.seller_due|l10n( 'shortdatetime' )}{/if}</p>
        <p>{$r.reason|wash}</p>
        {if eq( $r.state, 'requested' )}
        <label>{'Note to the buyer'|i18n( 'extension/exp_app_market' )} <input type="text" name="Note" /></label>
        <button class="expmkt-btn is-primary" type="submit" name="Decision" value="approve">{'Refund'|i18n( 'extension/exp_app_market' )}</button>
        <button class="expmkt-btn" type="submit" name="Decision" value="refuse">{'Refuse'|i18n( 'extension/exp_app_market' )}</button>
        {else}<p class="expmkt-muted">{$r.decision_note|wash}</p>{/if}
    </form>
    {/foreach}
{/case}
{case match='reviews'}
    {foreach $reviews as $r}
    <form class="expmkt-form expmkt-card" method="post" action={'market/seller/reviews'|ezurl}>
        <input type="hidden" name="SellerAction" value="Reply" /><input type="hidden" name="ReviewID" value="{$r.id}" />
        <p><strong>{$r.rating}/5 {$r.title|wash}</strong> <span class="expmkt-tag">{$r.kind|wash}</span></p><p>{$r.body|wash}</p>
        <label>{'Your reply'|i18n( 'extension/exp_app_market' )} <textarea name="Reply" rows="2">{$r.reply|wash}</textarea></label>
        <button class="expmkt-btn" type="submit">{'Reply'|i18n( 'extension/exp_app_market' )}</button>
    </form>
    {/foreach}
{/case}
{case}
    {def $has_stripe = and( $seller, eq( $seller.payout_method, 'stripe' ), $seller.payout_account|begins_with( 'acct_' ) )}
    <ol class="expmkt-steps">
        <li {if and( $seller, $seller.legal_name, $seller.address, $seller.country )}class="is-done"{/if}>{'Your details: legal name, address and country, tax id, e-mail addresses.'|i18n( 'extension/exp_app_market' )}</li>
        <li {if and( $seller, $seller.terms_accepted )}class="is-done"{/if}>{'The seller agreement.'|i18n( 'extension/exp_app_market' )}</li>
        <li {if and( $seller, $seller.payout_verified )}class="is-done"{/if}>{'Connect Stripe for your payouts.'|i18n( 'extension/exp_app_market' )}</li>
    </ol>
    <form class="expmkt-form expmkt-card" method="post" action={'market/seller/profile'|ezurl}>
        <input type="hidden" name="SellerAction" value="SaveProfile" />
        <h2 class="expmkt-h2">{'Your details'|i18n( 'extension/exp_app_market' )}</h2>
        <label>{'Legal name (company or your full name)'|i18n( 'extension/exp_app_market' )} <input type="text" name="LegalName" value="{if $seller}{$seller.legal_name|wash}{/if}" autocomplete="organization" required /></label>
        <label>{'Address'|i18n( 'extension/exp_app_market' )} <textarea name="Address" rows="3" autocomplete="street-address" required>{if $seller}{$seller.address|wash}{/if}</textarea></label>
        <label>{'Country'|i18n( 'extension/exp_app_market' )}
            {if $countries|count}
            <select name="Country" autocomplete="country" required><option value="">{'Choose'|i18n( 'extension/exp_app_market' )}</option>{foreach $countries as $c}<option value="{$c.code|wash}" {if and( $seller, eq( $seller.country, $c.code ) )}selected{/if}>{$c.name|wash}</option>{/foreach}</select>
            {else}
            <input type="text" name="Country" maxlength="2" pattern="[A-Za-z]{ldelim}2{rdelim}" value="{if $seller}{$seller.country|wash}{/if}" placeholder="DE" required />
            {/if}
        </label>
        <label>{'Tax id (VAT id or tax number)'|i18n( 'extension/exp_app_market' )} <input type="text" name="TaxID" value="{if $seller}{$seller.tax_id|wash}{/if}" /></label>
        <label>{'E-mail for sales and refunds (only the store writes to it)'|i18n( 'extension/exp_app_market' )} <input type="email" name="Email" value="{if $seller}{$seller.email|wash}{/if}" autocomplete="email" required /></label>
        <label>{'Support e-mail (buyers see it on your app pages)'|i18n( 'extension/exp_app_market' )} <input type="email" name="SupportEmail" value="{if $seller}{$seller.support_email|wash}{/if}" />
            <span class="expmkt-hint">{'Empty: buyers see the store\'s support address.'|i18n( 'extension/exp_app_market' )}</span></label>
        <label class="expmkt-check"><input type="checkbox" name="AcceptTerms" value="1" {if and( $seller, $seller.terms_accepted )}checked disabled{/if} /> {'I accept the seller agreement'|i18n( 'extension/exp_app_market' )} (<a href={'/legal'|ezurl}>{'read it'|i18n( 'extension/exp_app_market' )}</a>)</label>
        <details>
            <summary>{'Tax rules: made for you from your country'|i18n( 'extension/exp_app_market' )}</summary>
            {if is_set( $tax_summary )}<ul class="expmkt-taxlist">{foreach $tax_summary as $line}<li>{$line|wash}</li>{/foreach}</ul>{/if}
            <p class="expmkt-hint">{'Nothing to set up: the rules follow your country. Change them only if your tax adviser tells you so (JSON per country, see the seller guide); leave the field empty to get the store\'s rules back.'|i18n( 'extension/exp_app_market' )}</p>
            <label>{'Tax rules (JSON)'|i18n( 'extension/exp_app_market' )} <textarea name="TaxRules" rows="5">{if $seller}{$tax_rules|wash}{/if}</textarea></label>
            <label>{'Payouts by PayPal instead of Stripe (PayPal e-mail, checked by the store)'|i18n( 'extension/exp_app_market' )} <input type="email" name="PayoutPaypal" value="{if and( $seller, eq( $seller.payout_method, 'paypal' ) )}{$seller.payout_account|wash}{/if}" /></label>
        </details>
        <button class="expmkt-btn is-primary" type="submit">{'Save'|i18n( 'extension/exp_app_market' )}</button>
    </form>

    {if $seller}
    <section class="expmkt-card" aria-labelledby="expmkt-stripe-title">
        <h2 class="expmkt-h2" id="expmkt-stripe-title">{'Payouts with Stripe'|i18n( 'extension/exp_app_market' )}</h2>
        {if $seller.payout_verified}
            <p class="expmkt-stripe"><span class="expmkt-tag is-ok">{'connected'|i18n( 'extension/exp_app_market' )}</span> {if $has_stripe}{'Your payouts go to your Stripe account.'|i18n( 'extension/exp_app_market' )}{else}{'Your payout account is verified.'|i18n( 'extension/exp_app_market' )}{/if}</p>
        {elseif $stripe_ready|not}
            <p class="expmkt-notice is-info">{'The store is finishing its Stripe set-up. Your sales are recorded for you meanwhile, and your payouts are kept until Stripe is connected. You do not need to do anything now.'|i18n( 'extension/exp_app_market' )}</p>
        {elseif or( $seller.legal_name|not, $seller.country|not )}
            <p class="expmkt-muted">{'Save your details first; then connect Stripe here.'|i18n( 'extension/exp_app_market' )}</p>
        {else}
            {if eq( $seller.stripe_state, 'pending' )}<p class="expmkt-notice is-info">{'Stripe is checking your details. Your payouts start as soon as Stripe confirms them.'|i18n( 'extension/exp_app_market' )}</p>{/if}
            {if eq( $seller.stripe_state, 'restricted' )}<p class="expmkt-notice is-bad">{'Stripe has put your account on hold. Continue with Stripe to see what it needs.'|i18n( 'extension/exp_app_market' )}</p>{/if}
            <p class="expmkt-muted">{'Stripe asks for your bank account and identity on its own secure page; the store never sees them. Sales are recorded for you meanwhile, and payouts start once Stripe has confirmed your account.'|i18n( 'extension/exp_app_market' )}</p>
            <form class="expmkt-form" method="post" action={'market/seller/connect'|ezurl}>
                <button class="expmkt-btn is-primary" type="submit" name="ConnectStripe" value="1">{if $has_stripe}{'Continue with Stripe'|i18n( 'extension/exp_app_market' )}{else}{'Connect Stripe'|i18n( 'extension/exp_app_market' )}{/if}</button>
            </form>
        {/if}
    </section>
    {/if}
    {undef $has_stripe}
{/case}
{/switch}
