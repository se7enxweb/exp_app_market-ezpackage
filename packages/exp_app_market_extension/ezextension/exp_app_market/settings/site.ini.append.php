<?php /* #?ini charset="utf-8"?

# The providers' webhooks, the claim API of a buyer's site, signed downloads and the registry side of the remote key
# issuer authenticate with signatures and tokens, not site users: those views need no role. The app pages are the
# public store front. The buyer's account and the seller area check their policy (market/buy, market/sell) in the
# view itself, so a visitor who is not signed in gets a page that explains them, with the sign-in, instead of an
# access error. Everything else keeps its policy (market/read, buy, sell, admin).
[RoleSettings]
PolicyOmitList[]=market/webhook
PolicyOmitList[]=market/api
PolicyOmitList[]=market/download
PolicyOmitList[]=market/registrykeys
PolicyOmitList[]=market/app
PolicyOmitList[]=market/account
PolicyOmitList[]=market/seller
# the invite works for a visitor who is not signed in yet (signed, single use); screenshots are public like app pages
PolicyOmitList[]=market/invite
PolicyOmitList[]=market/screenshot

[RegionalSettings]
TranslationExtensions[]=exp_app_market

*/ ?>
