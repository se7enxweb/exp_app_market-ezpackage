{* A message page. $message, $tone (ok, warn, bad) *}
<h1 class="expmkt-h1">{$title|wash}</h1>
<p class="expmkt-notice is-{$tone|wash}">{$message|wash}</p>
<p><a class="expmkt-btn" href={'market/account'|ezurl}>{'Your apps and licenses'|i18n( 'extension/exp_app_market' )}</a></p>
