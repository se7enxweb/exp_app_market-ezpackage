# Configuration (appmarket.ini)

Every setting with its default is in `settings/appmarket.ini.append.php`; override it in
`settings/override/appmarket.ini.append.php`. Secrets are never in an INI file: the INI names an expSecrets entry.

| Section / setting | Default | |
|---|---|---|
| `[Market] Store` | exponential | `exponential` (sellers are Exponential Partners) or `se7enx` (7x Partners) |
| `StoreName`, `PublicURL` | | shown in mail and invoices; absolute URL of the store |
| `PaidSales` | disabled | paid sales need `enabled`, `LegalApproved=<date>` and all six `LegalText[]` (doc/LAUNCH.md) |
| `TestMode` | disabled | a test store: paid checkouts with providers in test or sandbox mode only |
| `HostingURL` | https://store.se7enx.com/ | the "Get it hosted" button |
| `SupportEmail` | (the `[Mail] Sender`) | the store's support address, shown on an app page until the seller gives one |
| `Operator[]` | | name, address, tax_id of the store's operator (commission invoices) |
| `[Commission] Percent` | 15 | after payment fees; `LevelPercent[<level>]` lower rates by partner level (to be set by the owner) |
| `[Partner] Levels[]` | student ... platinum | as published on exponential.earth/partner, lowest first |
| `Source` | manual | `manual` (staff enter level and end) or `remote` (`RemoteURL`, signed with `[Secrets] PartnerSecret`) |
| `FeaturedLevels[]`, `ReviewDays[]`, `DefaultReviewDays` | silver, gold, platinum; 10 | benefits by level |
| `[Sellers] StrikesToDelist` | 3 | active strikes (a strike counts a year) that delist a seller |
| `PartnerGraceDays` | 30 | after a partner subscription ends: apps hidden after these days |
| `InviteDays` | 14 | days a seller's invite link is valid (1 to 90) |
| `[Tax] StandardRate[<country>]` | the store's table | the standard VAT rate of a country in percent (defaults of the seller's rules, OSS) |
| `[Vies] FailOpen` | enabled | VIES down: accept an EU VAT id of the right form (recorded) or, disabled, refuse the checkout |
| `ValidDays`, `InvalidHours`, `UncheckedMinutes`, `Timeout` | 30, 24, 60, 10 | how long VIES answers are kept; the request timeout in seconds |
| `[Guarantees] WarrantyMinimumDays` | 90 | never below 90 |
| `MoneyBackDays` | 14 | never below 14 |
| `SellerRefundDays` | 3 | the seller's days before the store decides |
| `SecurityFixDays` | 14 | at most 14 |
| `[Payout] HoldbackPercent`, `HoldbackDays` | 10, 30 | |
| `[Subscriptions] ReminderDays`, `GraceHours` | 7, 48 | reminder before renewal; hours after the period end before a lapse |
| `[Checkout] ClaimDays`, `DownloadLinkHours`, `FlagAddressesPerDay` | 7, 24, 10 | |
| `[Registry] Issuer` | local | `local`, `remote` (`KeyURL`, `[Secrets] RegistrySecret`) or `none` |
| `Host` | | the registry host for `composer config http-basic.<host>` |
| `Role` | store | `registry` on the registry's site answers the remote issuer (market/registrykeys) |
| `[Mail] Transport` | expqueue | or `site` |
| `[Support] StaffQueue` | | the ticketsystem category of the store's staff tickets |
| `[Provider_stripe]` | disabled, test | `SecretKeySecret`, `WebhookSecret`, `BaseURL`, `FeePercent`, `FeeFixed` |
| `[Provider_paypal]` | disabled, test | `ClientIDSecret`, `ClientSecretSecret`, `WebhookID`, `BaseURL` (sandbox) |
| `[Provider_tron]` | disabled, test | `Address`, `Coin`, `Contract[]`, `Decimals[]`, `Rate[]`, `BaseURL` (Nile testnet), `ApiKeySecret` |

A provider in `Mode=live` is refused while paid sales are off and on a test store; Stripe in test mode refuses any key
that is not `sk_test_`.

## Which apps a store site lists

The market lists no apps of its own to visitors: an app has its own page (`market/app/<id>`), and the seller dashboard
lists only the seller's own apps. The lists a visitor browses on appstore.se7enx.com and appstore.exponential.earth
(Discover, Categories, Downloads, Search) are the pages of exp_app_store. They pass through its display rules,
`appstore.ini [DisplayRules]`: Exponential extensions only, official status Supported or Approved, the owner-reviewed
allow list, and no package every installation already has. See exp_app_store's doc/DISPLAY_RULES.md.

The market states its own status like every package should: `extra.exponential.status` in composer.json,
`'Official status'` (and `'Replaced by'` for a deprecated package) in ezinfo.php, `<status>` in extension.xml.

## Listing requests

`market/listing` is where a signed-in user asks for a package to be listed in the App Store: `vendor/name` and why.
Each request opens a staff ticket (`[Support] StaffQueue`). The Requests tab of the administration
(`market/admin/requests`, policy market/admin) lists the requests with what the App Store says of each package now, and
records the steps: reviewed (type, status, code, tests; the findings in the note), approved (only after the owner
approved the package and it is on exp_app_store's `ApprovedPackages[]`), refused. The queue is kept in the event record
(`expmkt_event`, types `listing_request` and `listing_step`); there is no table and no setting of its own.
