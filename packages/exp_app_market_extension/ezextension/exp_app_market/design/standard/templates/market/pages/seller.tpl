{* The seller dashboard. $tab: overview, apps, sales, payouts, refunds, reviews, profile *}
<h1 class="expmkt-h1">{$title|wash}</h1>
<nav class="expmkt-tabs" aria-label="{'Seller dashboard'|i18n( 'extension/exp_app_market' )}">
{foreach array( 'overview', 'apps', 'sales', 'payouts', 'refunds', 'reviews', 'profile' ) as $t}
    <a href={concat( 'market/seller/', $t )|ezurl} {if eq( $t, $tab )}aria-current="page"{/if}>{$t|upfirst|wash}</a>
{/foreach}
</nav>
{if $missing|count}<p class="expmkt-notice is-warn">{'Before you can sell'|i18n( 'extension/exp_app_market' )}: {$missing|implode( ', ' )|wash}.</p>{/if}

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
    <form class="expmkt-form expmkt-card" method="post" action={'market/seller/profile'|ezurl}>
        <input type="hidden" name="SellerAction" value="SaveProfile" />
        <label>{'Legal name'|i18n( 'extension/exp_app_market' )} <input type="text" name="LegalName" value="{if $seller}{$seller.legal_name|wash}{/if}" required /></label>
        <label>{'Address'|i18n( 'extension/exp_app_market' )} <textarea name="Address" rows="3" required>{if $seller}{$seller.address|wash}{/if}</textarea></label>
        <label>{'Country (ISO code)'|i18n( 'extension/exp_app_market' )} <input type="text" name="Country" maxlength="2" value="{if $seller}{$seller.country|wash}{/if}" required /></label>
        <label>{'Tax id'|i18n( 'extension/exp_app_market' )} <input type="text" name="TaxID" value="{if $seller}{$seller.tax_id|wash}{/if}" /></label>
        <label>{'E-mail for sales and refunds'|i18n( 'extension/exp_app_market' )} <input type="email" name="Email" value="{if $seller}{$seller.email|wash}{/if}" required /></label>
        <label>{'Payouts through'|i18n( 'extension/exp_app_market' )} <select name="PayoutMethod"><option value="paypal" {if and( $seller, eq( $seller.payout_method, 'paypal' ) )}selected{/if}>PayPal</option><option value="stripe" {if and( $seller, eq( $seller.payout_method, 'stripe' ) )}selected{/if}>Stripe</option></select></label>
        <label>{'Payout account (PayPal e-mail or Stripe acct_ id)'|i18n( 'extension/exp_app_market' )} <input type="text" name="PayoutAccount" value="{if $seller}{$seller.payout_account|wash}{/if}" /></label>
        <label>{'Tax rules (JSON per country, see the seller handbook)'|i18n( 'extension/exp_app_market' )} <textarea name="TaxRules" rows="3">{if $seller}{$tax_rules|wash}{/if}</textarea></label>
        <label class="expmkt-check"><input type="checkbox" name="AcceptTerms" value="1" {if and( $seller, $seller.terms_accepted )}checked disabled{/if} /> {'I accept the seller agreement'|i18n( 'extension/exp_app_market' )}</label>
        <button class="expmkt-btn is-primary" type="submit">{'Save'|i18n( 'extension/exp_app_market' )}</button>
    </form>
{/case}
{/switch}
