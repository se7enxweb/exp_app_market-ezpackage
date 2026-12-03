{* Ask for a package to be listed in the App Store (market/listing). $signed_in, $mine (the user's requests: id, package,
   state, created, steps), $checks (what the review looks at). Styles: appmarket-front.css; no inline CSS. *}
<h1 class="expmkt-h1">{'Ask for a package'|i18n( 'extension/exp_app_market' )}</h1>
<p class="expmkt-lede">{'The App Store shows only the packages the owner has approved. Name a package you would like to see here: the store reviews it, and the owner decides.'|i18n( 'extension/exp_app_market' )}</p>
<section class="expmkt-card">
    <h2 class="expmkt-h2">{'What the review looks at'|i18n( 'extension/exp_app_market' )}</h2>
    <ul class="expmkt-list">{foreach $checks as $check}<li>{$check|i18n( 'extension/exp_app_market' )|wash}</li>{/foreach}
        <li>{'not installed by default in Exponential'|i18n( 'extension/exp_app_market' )}</li></ul>
</section>
{if $signed_in}
<form class="expmkt-form expmkt-card" method="post" action={'market/listing'|ezurl}>
    <label for="expmkt-listing-package">{'Package (vendor/name)'|i18n( 'extension/exp_app_market' )}</label>
    <input id="expmkt-listing-package" type="text" name="Package" required maxlength="128" placeholder="se7enxweb/ticketsystem" />
    <label for="expmkt-listing-note">{'Why should it be in the store?'|i18n( 'extension/exp_app_market' )}</label>
    <textarea id="expmkt-listing-note" name="Note" rows="3" maxlength="600"></textarea>
    <button class="expmkt-btn" type="submit" name="ListingButton">{'Send the request'|i18n( 'extension/exp_app_market' )}</button>
</form>
{if $mine|count}
<h2 class="expmkt-h2">{'Your requests'|i18n( 'extension/exp_app_market' )}</h2>
<table class="expmkt-table">
    <thead><tr><th scope="col">#</th><th scope="col">{'Package'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'Asked'|i18n( 'extension/exp_app_market' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_market' )}</th></tr></thead>
    <tbody>{foreach $mine as $r}<tr><td>{$r.id}</td><td>{$r.package|wash}</td><td>{$r.created|l10n( 'shortdate' )}</td><td><span class="expmkt-tag">{$r.state|i18n( 'extension/exp_app_market' )|wash}</span></td></tr>{/foreach}</tbody>
</table>
{/if}
{else}
<p class="expmkt-notice is-warn">{'Sign in to ask for a package.'|i18n( 'extension/exp_app_market' )} <a class="expmkt-btn" href={'user/login'|ezurl}>{'Sign in'|i18n( 'extension/exp_app_market' )}</a></p>
{/if}
