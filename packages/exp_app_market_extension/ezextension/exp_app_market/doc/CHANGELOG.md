# Changelog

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
