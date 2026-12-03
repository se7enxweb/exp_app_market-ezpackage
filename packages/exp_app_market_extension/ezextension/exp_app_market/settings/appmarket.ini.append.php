<?php /* #?ini charset="utf-8"?

# exp_app_market: the paid side of the App Store, for the store sites only (appstore.exponential.earth,
# appstore.se7enx.com). doc/CONFIGURATION.md explains every setting.

[Market]
# exponential (sellers are Exponential Partners) or se7enx (sellers are 7x Partners)
Store=exponential
StoreName=Exponential App Store
# The store's absolute URL (no trailing slash); empty: the request's host
PublicURL=
# PAID SALES ARE OFF until the owner approves the legal texts. To switch them on, all three are needed:
# PaidSales=enabled, LegalApproved=<the approval date>, and every LegalText[] below set to the published page.
PaidSales=disabled
LegalApproved=
LegalText[]
#LegalText[seller-agreement.eng]=/legal/seller-agreement
#LegalText[seller-agreement.ger]=/legal/verkaeufervertrag
#LegalText[buyer-terms.eng]=/legal/buyer-terms
#LegalText[buyer-terms.ger]=/legal/kaeuferbedingungen
#LegalText[privacy.eng]=/legal/privacy
#LegalText[privacy.ger]=/legal/datenschutz
# A test installation: paid checkouts work, but only with providers in test or sandbox mode. Never on a live store.
TestMode=disabled
# The "Get it hosted" button of every app page: the 7x hosting product
HostingURL=https://store.se7enx.com/
# The store's support address, shown on an app page until its seller gives one; empty: [Mail] Sender
SupportEmail=
# The store's operator, for the commission invoices to sellers
Operator[]
Operator[name]=
Operator[address]=
Operator[tax_id]=
PartnerProgram[]
PartnerProgram[exponential]=exponential
PartnerProgram[se7enx]=7x

[Commission]
# 15 % of each sale after the payment fees (owner decision). Lower rates for higher partner levels go here, e.g.
# LevelPercent[platinum]=10; a level without an entry pays Percent.
Percent=15
LevelPercent[]

[Partner]
# Levels as published on https://exponential.earth/partner (lowest first); the market reads the seller's level from
# the partner subscription and never invents prices.
Levels[]
Levels[student]=Student
Levels[now]=Now
Levels[starter]=Starter
Levels[basic]=Basic
Levels[professional]=Professional
Levels[silver]=Silver
Levels[gold]=Gold
Levels[platinum]=Platinum
# The partner program's page per store: the seller area's sign-in page links to it ("become a seller")
ProgramURL[]
ProgramURL[exponential]=https://exponential.earth/partner
ProgramURL[se7enx]=https://se7enx.com/partner
# manual: staff confirm the level and its end from the subscription; remote: RemoteURL answers (signed, PartnerSecret)
Source=manual
RemoteURL=
# Featured placement on Discover
FeaturedLevels[]
FeaturedLevels[]=silver
FeaturedLevels[]=gold
FeaturedLevels[]=platinum
# Days of the human review of a paid release by level (faster review at higher levels)
DefaultReviewDays=10
ReviewDays[]
ReviewDays[professional]=7
ReviewDays[silver]=5
ReviewDays[gold]=3
ReviewDays[platinum]=2

[Sellers]
StrikesToDelist=3
# After a partner subscription ends: no new sales at once, apps hidden after these days
PartnerGraceDays=30
# Days a seller's invite link (seller invite, or Market admin > Sellers) is valid, 1 to 90
InviteDays=14

[Tax]
# The standard VAT rate of a country in percent, over the store's table (expAppMarketTax::STANDARD_RATES): the
# default rules of a seller's country and the VAT of EU consumers (OSS). Example: StandardRate[DE]=19
StandardRate[]

[Vies]
# The check of EU VAT ids at checkout. FailOpen: when VIES does not answer, accept an id of the right form as a
# business id (recorded as vies_unavailable); disabled refuses the checkout instead.
FailOpen=enabled
ValidDays=30
InvalidHours=24
UncheckedMinutes=60
Timeout=10

[Guarantees]
# The store's minimums; a seller may offer more on the app
WarrantyMinimumDays=90
MoneyBackDays=14
# A refund request goes to the seller first; after these days the store decides
SellerRefundDays=3
SecurityFixDays=14

[Payout]
HoldbackPercent=10
HoldbackDays=30

[Subscriptions]
ReminderDays=7
# Hours after the period end before a subscription without renewal lapses (a renewal can arrive late)
GraceHours=48

[Checkout]
# Days a purchase's key can be claimed by the buyer's site (buying from a site's admin)
ClaimDays=7
# Hours a signed download link stays valid
DownloadLinkHours=24
# Countries offered at checkout (ISO codes); empty: any
Countries[]

[Registry]
# local: exp_package_registry runs in this installation; remote: it runs elsewhere (KeyURL); none: no keys
Issuer=local
# The registry's host for composer (packages.exponential.earth); empty: the local registry's
Host=
KeyURL=
# Set Role=registry on the registry's site to answer the remote issuer (market/registrykeys)
Role=store

[Secrets]
# NAMES of expSecrets entries (Setup > Secrets), never values
SigningSecret=appmarket_signing
RegistrySecret=appmarket_registry
PartnerSecret=appmarket_partner

[Mail]
# expqueue (the default: retries, through the queue) or site (the site's mail transport, at once)
Transport=expqueue
Sender=

[Support]
# The ticketsystem queue (category) of the store's staff tickets: reviews, escalated refunds, crypto refunds
StaffQueue=

# Payment providers. Mode=test uses the providers' test or sandbox APIs; live is refused while paid sales are off.
[Provider_stripe]
Enabled=disabled
Mode=test
BaseURL=https://api.stripe.com
SecretKeySecret=appmarket_stripe_key
WebhookSecret=appmarket_stripe_webhook
WebhookTolerance=300
FeePercent=2.9
FeeFixed=30

[Provider_paypal]
Enabled=disabled
Mode=test
BaseURL=https://api-m.sandbox.paypal.com
ClientIDSecret=appmarket_paypal_client_id
ClientSecretSecret=appmarket_paypal_client_secret
WebhookID=
FeePercent=3.49
FeeFixed=49

[Provider_tron]
Enabled=disabled
Mode=test
# Nile testnet; live: https://api.trongrid.io
BaseURL=https://nile.trongrid.io
Address=
Coin=USDT
Contract[]
# USDT on the Nile testnet; mainnet: TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t
Contract[USDT]=TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf
Decimals[]
Decimals[USDT]=6
# USD per unit of the price currency, for a USD stablecoin
Rate[]
Rate[USD]=1
ApiKeySecret=
FeePercent=0
FeeFixed=0

*/ ?>
