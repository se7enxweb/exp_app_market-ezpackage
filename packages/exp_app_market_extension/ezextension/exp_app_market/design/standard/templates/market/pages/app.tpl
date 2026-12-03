{* An app's page: price, the long description in English and German (the visitor's language: (lang)/en|de, else the
   siteaccess's, and javascript/appmarket.js follows the browser's language), screenshots, warranty, support, guarantees,
   compatibility, quality, seller score, reviews (verified buyers and community kept apart), Buy, "Get it hosted". *}
<article class="expmkt-app" data-expmkt-lang="{$lang|wash}">
    <header class="expmkt-apphead">
        <div>
            <h1 class="expmkt-h1">{$app.title|wash}</h1>
            <p class="expmkt-muted" lang="en" data-expmkt-lang-text="en" {if and( eq( $shown_lang, 'de' ), $app.summary_de )}hidden{/if}>{$app.summary|wash}</p>
            {if $app.summary_de}<p class="expmkt-muted" lang="de" data-expmkt-lang-text="de" {if eq( $shown_lang, 'en' )}hidden{/if}>{$app.summary_de|wash}</p>{/if}
            <p class="expmkt-muted">{'Package'|i18n( 'extension/exp_app_market' )}: <code>{$app.package_name|wash}</code>
               {if $seller}&middot; {'Sold by'|i18n( 'extension/exp_app_market' )} {$seller.legal_name|wash}{if $seller.level_name} ({$seller.level_name|wash} {if eq( $seller.store, 'se7enx' )}7x{else}Exponential{/if} Partner){/if}{/if}</p>
        </div>
        <div class="expmkt-buybox">
            <p class="expmkt-price">{$price_text|wash}{if $list_text} <del class="expmkt-muted">{$list_text|wash}</del>{/if}</p>
            {if $quote.trial_days}<p class="expmkt-muted">{$quote.trial_days} {'days free trial'|i18n( 'extension/exp_app_market' )}</p>{/if}
            {if $owned}
                <p class="expmkt-tag is-ok">{'You own this app'|i18n( 'extension/exp_app_market' )}</p>
                <a class="expmkt-btn" href={'market/account'|ezurl}>{'Your license'|i18n( 'extension/exp_app_market' )}</a>
            {elseif $on_sale}
                <a class="expmkt-btn is-primary" href={concat( 'market/buy/', $app.id )|ezurl}>{'Buy'|i18n( 'extension/exp_app_market' )}</a>
            {else}
                <p class="expmkt-notice is-warn">{if $paid_sales|not}{$paid_sales_reason|wash}{else}{'Not on sale right now.'|i18n( 'extension/exp_app_market' )}{/if}</p>
            {/if}
            <a class="expmkt-btn" href="{$hosting_url|wash}" rel="noopener">{'Get it hosted'|i18n( 'extension/exp_app_market' )}</a>
        </div>
    </header>

    {if or( $app.description_html, $app.has_german )}
    <section class="expmkt-card" aria-labelledby="expmkt-about-title">
        <div class="expmkt-cardhead">
            <h2 class="expmkt-h2" id="expmkt-about-title">{'About this app'|i18n( 'extension/exp_app_market' )}</h2>
            {if $app.has_german}
            <nav class="expmkt-langswitch" aria-label="{'Language of the description'|i18n( 'extension/exp_app_market' )}">
                <a href={concat( 'market/app/', $app.id, '/(lang)/en' )|ezurl} lang="en" hreflang="en" data-expmkt-lang-link="en" {if eq( $shown_lang, 'en' )}aria-current="true"{/if}>English</a>
                <a href={concat( 'market/app/', $app.id, '/(lang)/de' )|ezurl} lang="de" hreflang="de" data-expmkt-lang-link="de" {if eq( $shown_lang, 'de' )}aria-current="true"{/if}>Deutsch</a>
            </nav>
            {/if}
        </div>
        <div class="expmkt-prose" lang="en" data-expmkt-lang-text="en" {if eq( $shown_lang, 'de' )}hidden{/if}>{$app.description_html}</div>
        {if $app.has_german}<div class="expmkt-prose" lang="de" data-expmkt-lang-text="de" {if eq( $shown_lang, 'en' )}hidden{/if}>{$app.description_de_html}</div>{/if}
    </section>
    {/if}

    {if $app.screenshot_list|count}
    <section class="expmkt-card" aria-labelledby="expmkt-shots-title">
        <h2 class="expmkt-h2" id="expmkt-shots-title">{'Screenshots'|i18n( 'extension/exp_app_market' )}</h2>
        <ul class="expmkt-shots">
        {foreach $app.screenshot_list as $s}
            <li><figure class="expmkt-shot">
                <a href={$s.url|ezurl}><img src={$s.url|ezurl} width="{$s.width}" height="{$s.height}" alt="{$s.caption|wash}" loading="lazy" decoding="async" /></a>
                {if $s.caption}<figcaption><span lang="en" data-expmkt-lang-text="en" {if and( eq( $shown_lang, 'de' ), $s.caption_de )}hidden{/if}>{$s.caption|wash}</span>{if $s.caption_de}<span lang="de" data-expmkt-lang-text="de" {if eq( $shown_lang, 'en' )}hidden{/if}>{$s.caption_de|wash}</span>{/if}</figcaption>{/if}
            </figure></li>
        {/foreach}
        </ul>
    </section>
    {/if}

    {if $tiers|count}
    <section class="expmkt-card">
        <h2 class="expmkt-h2">{'Tiers'|i18n( 'extension/exp_app_market' )}</h2>
        <ul class="expmkt-list">{foreach $tiers as $tier}<li>{$tier.name|wash}: {$tier.price_text|wash}{if $tier.sites} ({$tier.sites} {'sites'|i18n( 'extension/exp_app_market' )}){/if}</li>{/foreach}</ul>
    </section>
    {/if}

    {if $app.bundle_list|count}
    <section class="expmkt-card">
        <h2 class="expmkt-h2">{'A bundle: one license for'|i18n( 'extension/exp_app_market' )}</h2>
        <ul class="expmkt-list"><li><code>{$app.package_name|wash}</code></li>{foreach $app.bundle_list as $b}<li><code>{$b|wash}</code></li>{/foreach}</ul>
        <p class="expmkt-muted">{'The license key opens every package of the bundle; each installs on its own.'|i18n( 'extension/exp_app_market' )}</p>
    </section>
    {/if}

    <section class="expmkt-card">
        <h2 class="expmkt-h2">{'Warranty, support and guarantees'|i18n( 'extension/exp_app_market' )}</h2>
        <ul class="expmkt-list">{foreach $guarantees as $g}<li>{$g|wash}</li>{/foreach}</ul>
        <dl class="expmkt-facts">
            <div><dt>{'Support'|i18n( 'extension/exp_app_market' )}</dt><dd>{$app.support_channel|wash}{if $support_address}: <a href="mailto:{$support_address|wash}">{$support_address|wash}</a>{if $store_support} ({'the store\'s support'|i18n( 'extension/exp_app_market' )}){/if}{/if}, {'first answer within'|i18n( 'extension/exp_app_market' )} {$app.support_hours} h</dd></div>
            <div><dt>{'Updates'|i18n( 'extension/exp_app_market' )}</dt><dd>{$upgrade_text|wash}</dd></div>
            <div><dt>{'License'|i18n( 'extension/exp_app_market' )}</dt><dd>{'Bound to your account, every site you own; installed with Composer and your key. The app never phones home.'|i18n( 'extension/exp_app_market' )}</dd></div>
            <div><dt>{'Source'|i18n( 'extension/exp_app_market' )}</dt><dd>{if $app.private_source}{'Private package (licensed downloads only)'|i18n( 'extension/exp_app_market' )}{else}GPLv2+{/if}</dd></div>
        </dl>
    </section>

    <section class="expmkt-card">
        <h2 class="expmkt-h2">{'Quality'|i18n( 'extension/exp_app_market' )}</h2>
        <dl class="expmkt-facts">
            <div><dt>{'Works with'|i18n( 'extension/exp_app_market' )}</dt><dd>Exponential {$compat.exponential|wash}, PHP {$compat.php|wash}{if is_set( $compat.databases )}, {$compat.databases|wash}{/if}</dd></div>
            <div><dt>{'Automated scan'|i18n( 'extension/exp_app_market' )}</dt><dd>{if $quality.scan}<span class="expmkt-tag is-{if eq( $quality.scan.state, 'passed' )}ok{else}warn{/if}">{$quality.scan.state|wash}</span> {$quality.scan.version|wash}{if $quality.scan.date}, {$quality.scan.date|l10n( 'shortdate' )}{/if}{else}{'not yet'|i18n( 'extension/exp_app_market' )}{/if}</dd></div>
            <div><dt>{'Human review'|i18n( 'extension/exp_app_market' )}</dt><dd>{if $quality.review}<span class="expmkt-tag is-ok">{$quality.review.state|wash}</span> {$quality.review.version|wash}, {$quality.review.date|l10n( 'shortdate' )}{else}{'not yet'|i18n( 'extension/exp_app_market' )}{/if}</dd></div>
            <div><dt>{'Installs'|i18n( 'extension/exp_app_market' )}</dt><dd>{$quality.installs}</dd></div>
            <div><dt>{'Seller score'|i18n( 'extension/exp_app_market' )}</dt><dd>{if $score.new}{'New seller'|i18n( 'extension/exp_app_market' )} ({$score.score}/100){else}{$score.score}/100{/if}{if is_set( $score.refund_rate )}; {'refund rate'|i18n( 'extension/exp_app_market' )} {$score.refund_rate}&nbsp;%{/if}{if $score.median_response_hours}; {'answers in'|i18n( 'extension/exp_app_market' )} {$score.median_response_hours}&nbsp;h{/if}</dd></div>
        </dl>
        {if $quality.matrix|count}
        <table class="expmkt-table"><thead><tr><th scope="col">Exponential</th><th scope="col">PHP</th><th scope="col">{'Database'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Result'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
        <tbody>{foreach $quality.matrix as $m}<tr><td>{$m.exponential|wash}</td><td>{$m.php|wash}</td><td>{$m.database|wash}</td><td>{$m.status|wash}</td></tr>{/foreach}</tbody></table>
        {/if}
    </section>

    <section class="expmkt-card">
        <h2 class="expmkt-h2">{'Reviews of verified buyers'|i18n( 'extension/exp_app_market' )} ({$review_counts.verified.count}{if $review_counts.verified.average}, {$review_counts.verified.average}/5{/if})</h2>
        {include uri='design:market/parts/reviews.tpl' list=$reviews.verified}
    </section>
    <section class="expmkt-card">
        <h2 class="expmkt-h2">{'Reviews of the community'|i18n( 'extension/exp_app_market' )} ({$review_counts.community.count}{if $review_counts.community.average}, {$review_counts.community.average}/5{/if})</h2>
        {include uri='design:market/parts/reviews.tpl' list=$reviews.community}
    </section>

    {if $user_id}
    <section class="expmkt-card">
        <h2 class="expmkt-h2">{if $is_verified_buyer}{'Review as a verified buyer'|i18n( 'extension/exp_app_market' )}{else}{'Write a community review'|i18n( 'extension/exp_app_market' )}{/if}</h2>
        <form class="expmkt-form" method="post" action={'market/action'|ezurl}>
            <input type="hidden" name="MarketAction" value="Review" /><input type="hidden" name="AppID" value="{$app.id}" />
            <label>{'Rating'|i18n( 'extension/exp_app_market' )} <select name="Rating">{for 5 to 1 as $r}<option value="{$r}">{$r}</option>{/for}</select></label>
            <label>{'Title'|i18n( 'extension/exp_app_market' )} <input type="text" name="Title" maxlength="255" /></label>
            <label>{'Version'|i18n( 'extension/exp_app_market' )} <input type="text" name="Version" maxlength="64" /></label>
            <label>{'Your review'|i18n( 'extension/exp_app_market' )} <textarea name="Body" rows="4" required></textarea></label>
            <button class="expmkt-btn" type="submit">{'Send for moderation'|i18n( 'extension/exp_app_market' )}</button>
        </form>
    </section>
    {/if}
</article>
{if $app.has_german}<script src={'javascript/appmarket.js'|ezdesign}></script>{/if}
