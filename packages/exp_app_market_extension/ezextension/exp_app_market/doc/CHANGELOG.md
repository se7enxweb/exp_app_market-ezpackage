# Changelog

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
