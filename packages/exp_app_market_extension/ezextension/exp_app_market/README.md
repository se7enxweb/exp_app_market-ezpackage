# Exponential App Market

The paid side of the Exponential App Store, for the store sites only (appstore.exponential.earth for Exponential
Partners, appstore.se7enx.com for 7x Partners). Every other site runs [exp_app_store](https://github.com/se7enxweb/exp_app_store)
to browse and install; the registry is [exp_package_registry](https://github.com/se7enxweb/exp_package_registry).

> **Paid sales are switched off** until the seller agreement, the buyer terms and the privacy update are approved and
> published in English and German. See [doc/LAUNCH.md](doc/LAUNCH.md).

## What it does

- **Pricing:** one-time, subscription (monthly or yearly, auto-renewing, free trials), free with paid support, and
  tiers. The seller sets one price in one currency; the payment provider converts. Sales and launch prices, coupons.
- **Payments:** Stripe Checkout (cards, Apple Pay, Google Pay), PayPal (orders and subscriptions), and crypto on the
  TRON network (TRC-20 USDT, refunds in the same coin). No invoice or bank transfer. Test or sandbox mode until launch.
- **Money:** payment fees come off first, then the store's 15 % commission (lower by partner level when configured, or a
  seller's own rate set by store staff, 0 % included), the
  rest and the tax to the seller. A 10 % payout holdback for 30 days. Monthly payouts through PayPal or Stripe.
- **Invoices:** generated in the seller's name with the seller's tax rules per country; the store invoices its
  commission to the seller with each payout.
- **Licenses:** bound to the buyer's account, unlimited sites, lifetime updates by default (the seller may price major
  upgrades). Delivered as a licensed Composer install from the registry, and as signed, expiring download links.
  Checked only on download; installed apps never phone home. A refund revokes the license; the code keeps running.
- **Warranty and guarantees:** at least 90 days of fixes, a 14-day money-back guarantee (the seller decides first, the
  store after 3 days, finally), works as described, compatibility, security fixes within 14 days (or delisting), escrow.
- **Sellers:** active partners only (Exponential Partner or 7x Partner, levels from the partner subscriptions; store staff
  may waive the requirement for a seller), with a
  public seller score, strikes and delisting, faster review and featured placement by level.
- **Reviews:** verified-buyer reviews and community reviews, kept apart, moderated, with the seller's reply.
- **Support:** the store's ticketsystem (refund tickets, the review queue, escalations), mail, the Katalyst client area.
- **Buying from a site's admin:** the store's checkout with a return to the site, which claims the key once.
- **Data:** the kernel shop's orders for checkout; own tables for sellers, apps, payments, licenses, refunds, payouts,
  reviews, invoices on MySQL/MariaDB, PostgreSQL, SQLite, Oracle and MongoDB. Mail through expqueue.

## Documentation

| | |
|---|---|
| [doc/INSTALL.md](doc/INSTALL.md) | installing on a store site |
| [doc/CONFIGURATION.md](doc/CONFIGURATION.md) | appmarket.ini, secrets, providers |
| [doc/ARCHITECTURE.md](doc/ARCHITECTURE.md) | the parts, the tables, the purchase from start to license |
| [doc/PAYMENTS.md](doc/PAYMENTS.md) | Stripe, PayPal, TRON; webhooks; test mode; the local sandbox |
| [doc/MONEY.md](doc/MONEY.md) | the split, tax, invoices, refunds, payouts and the holdback, with worked examples |
| [doc/LICENSES.md](doc/LICENSES.md) | keys, licensed installs, signed downloads, buying from a site's admin |
| [doc/SELLERS.md](doc/SELLERS.md) | partners, the review queue, strikes, the seller score, reviews, support |
| [doc/COMMANDS.md](doc/COMMANDS.md) | the console commands and the daily timer |
| [doc/TESTING.md](doc/TESTING.md) | the unit tests and the end-to-end test on a throwaway store |
| [doc/LAUNCH.md](doc/LAUNCH.md) | what must happen before paid sales go live |
| [doc/SELLER_HANDBOOK.md](doc/SELLER_HANDBOOK.md) | the seller handbook |
| [doc/seller-guide.md](doc/seller-guide.md) | the seller handbook in short (German: [doc/ger-de/seller-guide.md](doc/ger-de/seller-guide.md)) |
| [doc/licensing.md](doc/licensing.md) | how license keys work, licensed installs with COMPOSER_AUTH (German: [doc/ger-de/licensing.md](doc/ger-de/licensing.md)) |
| [doc/CHANGELOG.md](doc/CHANGELOG.md) | changes |

## License

GNU General Public License v2.0 or later. Copyright (C) 1998 - 2026 Exponential Foundation and 7x.
