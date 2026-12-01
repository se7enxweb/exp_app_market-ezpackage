{* A list of approved reviews with the seller's reply. $list *}
{if $list|count}
<ul class="expmkt-reviews">
{foreach $list as $r}
    <li class="expmkt-review">
        <p><strong>{$r.rating}/5 {$r.title|wash}</strong> <span class="expmkt-muted">{$r.created|l10n( 'shortdate' )}{if $r.version} &middot; {$r.version|wash}{/if}</span></p>
        <p>{$r.body|wash|nl2br}</p>
        {if $r.reply}<blockquote class="expmkt-reply">{'The seller replied'|i18n( 'extension/exp_app_market' )}: {$r.reply|wash|nl2br}</blockquote>{/if}
    </li>
{/foreach}
</ul>
{else}
<p class="expmkt-muted">{'No reviews yet.'|i18n( 'extension/exp_app_market' )}</p>
{/if}
