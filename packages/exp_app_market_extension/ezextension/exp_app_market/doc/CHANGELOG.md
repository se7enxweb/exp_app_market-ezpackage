# Changelog

## 1.0.3 (2026-12-03)

- Added: listing requests, the way a package gets into the App Store (owner, 2026-12-03): a signed-in user asks for a
  package at market/listing (vendor/name and why, one open request per package, a staff ticket); the staff record the
  review (type, status, code, tests) or a refusal on the new Requests tab of the administration (market/admin/requests),
  which shows what the App Store says of the package now; "approved" is recorded after the owner approved it and the
  package is on exp_app_store's ApprovedPackages[]. Kept in the event record (listing_request, listing_step), no new
  table.
- Added: market/api/app answers the package's Composer type from the local registry, for the App Store's type gate.
- Added: exp_app_market states its official status (Supported) in composer.json (extra.exponential.status), ezinfo.php
  ('Official status', 'Replaced by') and extension.xml (<status>), the fields the App Store's display rules read.
- Updated: doc/CONFIGURATION.md says where the store's lists are filtered: the market lists no apps of its own to visitors
  (an app has its own page, market/app/<id>; the seller dashboard lists only the seller's own apps); Discover,
  Categories, Downloads and Search on a store site are exp_app_store's pages and pass through its display rules
  (exp_app_store 1.1.1, appstore.ini [DisplayRules], doc/DISPLAY_RULES.md there).

## 1.0.2 (2026-12-03)

- Added: An invite link for a seller record that waits for its owner (`seller invite <seller id> [--days=]`, or the
  Market admin's Sellers page): signed (HMAC with the market's signing secret), single use (only its hash is kept),
  expiring (`[Sellers] InviteDays`, 14). Opening it lets the owner create an account or sign in and take over the seller
  record with one button; the account gets the role "App Market Seller" (made when missing). No staff step.
- Added: Store backing while a seller completes the profile (`seller provisional <seller id> yes|no`, or the Sellers
  page): the seller's listed apps stay on sale while only the owner's parts are open (address and country, the payout
  account, the seller agreement, the owner's account); sales are recorded to the seller and payouts wait until the
  payout account is verified. Recorded in the event record.
- Added: Stripe Connect onboarding from the seller profile: "Connect Stripe" opens an Express connected account in the
  seller's country (with the recipient service agreement when that is not the platform's country) and Stripe's hosted
  onboarding (Account Link); on the return the market reads the account and the payout account counts as verified when
  Stripe can pay it out (payouts enabled, transfers active). The daily run, `seller stripe-refresh`, the admin's "Ask
  Stripe again" and the `account.updated` webhook keep the state current. Staff no longer tick "payout verified" for a
  Stripe connected account.
- Added: The VIES check of EU VAT ids at checkout (and in `preview`): only a confirmed id makes a buyer a business
  (reverse charge); an unknown id stops the checkout with a clear message. Answers are kept in the new table
  expmkt_vatcheck (valid 30 days, invalid 24 hours). When VIES does not answer, an id of the right form is accepted
  (fail-open), recorded as `vies_unavailable` and written to the log, and the tax line says the id was not confirmed;
  `[Vies] FailOpen=disabled` refuses instead.
- Added: Default tax rules from the seller's country, made for the seller and made again when the country changes:
  domestic VAT, EU business buyers by reverse charge, EU consumers the VAT of their country (one-stop shop), no tax
  elsewhere. A seller without rules no longer charges every buyer 0.
- Added: The app page shows the long description, a German summary and description (the visitor's choice, the
  siteaccess's language, or the browser's language), and screenshots kept in the store's storage through the cluster
  file handler and served by `market/screenshot/<app>/<n>`; `app --summary-de= --description-de-file=
  --screenshot=<file> --caption= --caption-de= --screenshots-clear`.
- Added: The app page shows the seller's support address, or the store's (`[Market] SupportEmail`, else the mail
  sender) until the seller gives one; the profile has a support e-mail.
- Updated: The tax rules take one rule or a list of rules per key, and the rate `"buyer"` (the standard VAT of the
  buyer's country, `[Tax] StandardRate[]` overrides one), so OSS for consumers and reverse charge for businesses live
  side by side under "EU". Rules of 1.0.1 read as before.
- Updated: The seller profile is simple: details, support e-mail, the seller agreement, the tax rules in words (the JSON
  behind "Tax rules"), PayPal only as an alternative, and the Stripe connection.
- Updated: The checkout offers only payment methods the store has keys for; with none it says the store is still
  setting them up. `status` marks an enabled provider without keys.
- Updated: Table upgrade: expmkt_seller.invite_hash, invite_expires, provisional, support_email, stripe_state,
  stripe_checked; expmkt_app.summary_de, description_de, screenshots; the table expmkt_vatcheck (`install-schema`).
- Updated: `preview --seller-country=<XX>` shows a checkout as if the seller were in that country (nothing stored).
- Fixed: A screenshot is sent without closing the output buffers (Velocity held the worker until its request timeout).
- Fixed: A seller whose country Stripe refuses for the store's platform (cross-border payouts not enabled) gets a clear
  message, and the store's staff a ticket.


## 1.0.1 (2026-12-02)

- Added: A seller's own commission, set by store staff only (Market admin > Sellers, or `seller commission <seller id>
  <percent>|level`): 0 to 100 %, used before the partner level's rate at checkout, on renewals and in the payouts;
  0 % means the store takes nothing (payment fees still apply), a refund then gives nothing back from the store, and a
  month without commission gets no commission invoice. Each change is recorded in the event record.
- Added: The partner requirement waived for one seller, set by store staff only (Market admin > Sellers, or `seller
  waive-partner <seller id> yes|no`): the seller sells without a partner subscription and the daily partner check does
  not hide the seller's apps. Each change is recorded.
- Added: A seller record that waits for its owner's account (`seller new`, then `seller owner <seller id> <user id>`),
  and `app --seller-id=<seller id>` and `--description-file=` for listing an app of such a seller.
- Added: `preview <vendor/name> --country=<XX> [--vat-id=] [--fee=]`, what a checkout would charge a buyer and how it
  would be divided (the tax line, the fee, the commission and its rate, the seller's share), without a purchase or a
  payment, drafts included.
- Added: The seller dashboard's overview shows the store commission that applies to the seller.
- Updated: `status` lists the sellers (commission and whether it is their own, the partner requirement, what keeps
  them from selling) and the apps by id, without personal data, for the staff commands that name them.
- Updated: Table upgrade: the columns expmkt_seller.commission_override, commission_set and partner_waived
  (`install-schema` adds them; sql/<engine>/upgrade.sql). Existing sellers keep the level's rate.
- Updated: MONEY.md, SELLERS.md, COMMANDS.md and the seller guide in English and German describe the own commission,
  the waiver, the preview, and what Stripe Connect payouts do automatically and what store staff do by hand.
- Updated: The unit tests use their own stand-in for the persistent objects even when a vendor autoloader knows the
  kernel's class, so a stored row is recorded instead of reaching for a database.

## 1.0.0 (2026-12-02)

- Added: The App Market for the store sites: pricing models (one-time, subscription, free with paid support, tiers),
  promotions, Stripe, PayPal and TRON payments in test mode, the split with fees first and the commission, tax rules
  per country, invoices in the seller's name and commission invoices, licenses with registry keys, licensed installs,
  signed downloads, buying from a site's admin (claim API), refunds with the seller first and the store after 3 days,
  payouts with a holdback, partner levels, strikes, security deadlines, the seller score, verified-buyer and community
  reviews, mail through expqueue, support tickets, the seller dashboard, the App Market tab of the administration.
- Added: Tables on MySQL/MariaDB, PostgreSQL, SQLite, Oracle and MongoDB; console commands; the daily timer.
- Added: Unit tests and a local sandbox of the payment providers for end-to-end tests.
- Renamed: The mail table's column `sensitive` is `is_sensitive`: SENSITIVE is a reserved word in MariaDB and MySQL,
  so the table could not be created there (the schema test now checks those reserved words).
- Updated: The console commands find the installation when the extension is a symbolic link to a folder outside it
  (a site repository's extension folder): they use the folder the command runs in.
- Added: bundles (promotion 24): an app lists the other packages one purchase opens (expmkt_app.bundle, app --bundle=a/b,c/d);
  its license key covers all of them, the app page and market/api/app show them, and the claim names them so a
  buyer's App Store keeps the key for each. An installation that ran a pre-release copy adds the column
  expmkt_app.bundle with sql/<engine>/upgrade.sql.
- Added: market/api/app, the public lookup of what the store sells of a package, for a site's Buy button.
- Updated: the return to a buyer's site puts the claim token where its address names {claim}.
- Added: a seller guide and a licensing page in English and German (doc/seller-guide.md, doc/licensing.md and their
  doc/ger-de copies), linked from the README.
