<?php /* #?ini charset="utf-8"?

# The providers' webhooks, the claim API of a buyer's site, signed downloads and the registry side of the remote key
# issuer authenticate with signatures and tokens, not site users: those views need no role. The app pages are the
# public store front. Everything else keeps its policy (market/read, buy, sell, admin).
[RoleSettings]
PolicyOmitList[]=market/webhook
PolicyOmitList[]=market/api
PolicyOmitList[]=market/download
PolicyOmitList[]=market/registrykeys
PolicyOmitList[]=market/app

[RegionalSettings]
TranslationExtensions[]=exp_app_market

*/ ?>
