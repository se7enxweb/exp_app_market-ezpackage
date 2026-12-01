# Seller handbook

For partners who sell apps in an Exponential App Store: appstore.exponential.earth (Exponential Partners) or
appstore.se7enx.com (7x Partners). The seller agreement is the binding text; this handbook explains how the store
works. Paid sales open when the legal texts are published.

## 1. Before you start

- **Be a partner.** Selling on exponential.earth needs an active Exponential Partner subscription; selling in the 7x
  store needs an active 7x Partner subscription (https://exponential.earth/partner lists the levels and prices). You can
  join both programs and list an app in both stores. If your subscription ends, new sales stop at once and your apps
  are hidden after 30 days; your buyers keep their licenses, updates and guarantees.
- **Fill in your profile** (Seller dashboard > Profile): your legal name and address (they go on your invoices), your
  tax id, an e-mail for sales and refunds, your payout account (PayPal e-mail or a Stripe connected account `acct_...`),
  your tax rules, and accept the seller agreement. The store verifies your payout account before the first payout; a
  changed account is verified again.
- **Your level's benefits:** a lower commission at higher levels (as published by the store), featured placement on
  Discover (Silver, Gold, Platinum), faster human review.

## 2. Your app

- The app is a package in the registry (packages.exponential.earth or packages.se7enx.com), submitted from its git
  repository. Every release passes the automated scan: PHP syntax on the supported versions, known vulnerable
  dependencies, obfuscated or encoded code, license, README and changelog, and Exponential's code, API, design and
  architecture standards. Keep your source GPLv2+ (publishing it is your choice); private packages are the store's
  exception, by agreement.
- **Price it** (Seller dashboard > Apps): one-time, subscription (monthly or yearly, with an optional free trial), free
  with paid support, or tiers. One price in one currency; buyers pay in your currency and their payment provider
  converts. Sale or launch prices and coupons are yours to set.
- **Major versions:** free upgrades (the default: lifetime updates of every version), a discount for owners of the
  previous major, or full price. The app page states your choice before purchase.
- **Warranty and support:** at least 90 days of defect fixes (more if you like), a stated first-response time, the
  store's ticket queue, an install guide, user docs, a changelog and a compatibility statement (Exponential, PHP and
  database versions) kept current.
- **Review:** send the app to review. The 7x team checks security, GPL (or the private-package exception), docs and
  compatibility for the first release and each major version, and approves or rejects with notes.

## 3. Guarantees you give

Every app carries the store's guarantees, shown before purchase and stored with each license:

- **14-day money back.** A request comes to you first; you have 3 days to refund or refuse. After that, or when the
  buyer escalates your refusal, the store decides from the ticket record, and its decision is final.
- **Works as described, compatibility:** a refund (or a fix) even after 14 days if the app does not do what its page
  says or does not work with the versions you state.
- **Security fixes within 14 days**, any severity, during the warranty. A missed deadline delists the app and the
  buyers' guarantees apply.
- **Escrow:** if you disappear, the store takes over security fixes for your buyers or hands the app to another
  partner, or releases it as a free GPL community fork.

Upheld claims and missed security deadlines are strikes; three strikes in a year delist you and your apps. Your public
seller score (0-100) is made of your verified buyers' ratings, your refund rate, how fast you answer refund requests
and your strikes.

## 4. Money

Payment fees come off first; then the store's commission (15 %, lower at higher partner levels when published); the
rest is yours, with the tax. Example: USD 99.00, no tax, card fee 3.17: commission 14.37, you get 81.46.

**Tax:** you are responsible for sales tax and VAT. Enter your rules per country in your profile, as JSON:

    {"DE": {"rate": 19, "label": "USt."},
     "EU": {"rate": 0, "label": "Reverse charge", "business_only": true},
     "*":  {"rate": 0, "label": ""}}

The buyer's country picks the rule, then `EU` for EU countries, then `*`. `business_only` applies only when the buyer
gives a VAT id; `"inclusive": true` means your price already contains the tax. The store adds the tax at checkout and
prints it on the invoice, which is issued **in your name** in your own number series; you remit the tax.

**Payouts:** monthly, per currency, through PayPal or Stripe. 10 % of each month's share is held back for 30 days
after the month and paid with a later payout. Refunds in a month are taken from that month's payout (your share; the
original payment fee is not returned by the providers). With each payout the store sends its commission invoice.

## 5. Your buyers

- Licenses are bound to the buyer's account and work on every site they own. Buyers install with Composer and their
  key; the app never phones home, and the key is checked only when an update is downloaded. Lapsed subscriptions keep
  the last version working; refunds revoke the license, and the installed GPL code keeps running.
- Answer support tickets in your queue of the store's help desk; buyers also reach you by mail and through the Katalyst
  client area.
- Reply to reviews in your dashboard. Verified-buyer reviews and community reviews are shown apart.
- Your dashboard shows views, checkouts, purchases, conversion, downloads, revenue, refunds and payouts.

## 6. Hosting

The store does not host apps. Each app page has a "Get it hosted" button to 7x's hosting.
