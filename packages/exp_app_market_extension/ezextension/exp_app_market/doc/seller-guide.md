# Selling apps: the seller guide in short

A summary for partners who sell apps in an Exponential App Store. The full text is the
[seller handbook](SELLER_HANDBOOK.md); the seller agreement is the binding text. Paid sales open when the seller
agreement, the buyer terms and the privacy update are published in English and German
([LAUNCH.md](LAUNCH.md)).

German: [ger-de/seller-guide.md](ger-de/seller-guide.md).

## 1. Becoming a seller

- **Partner status.** Selling needs an active partner subscription of the store's program:
  - **appstore.exponential.earth**: Exponential Partner;
  - **appstore.se7enx.com**: 7x Partner.

  The levels and prices are published on https://exponential.earth/partner. You can join both programs and list an app
  in both stores. Higher levels bring a lower commission (as published by the store), featured placement on Discover
  (Silver, Gold, Platinum) and faster human review. If your partner subscription ends, new sales stop at once and your
  apps are hidden after 30 days; your buyers keep their licenses, updates and guarantees. Store staff may waive the
  partner requirement for a seller by agreement; the dashboard then shows "not required for you" next to the level.
- **Seller terms.** Fill in your profile in the seller dashboard (`market/seller/profile`): your legal name and address
  (they go on your invoices), your country, your tax id, an e-mail for sales and refunds, a support e-mail for your
  buyers, and accept the seller agreement. Then press **Connect Stripe**: Stripe asks for your bank account and identity
  on its own page, and your payout account counts as verified as soon as Stripe confirms it (no step of the store).
  PayPal is possible instead (the store checks the address). Until the profile is complete the dashboard lists what is
  missing ("Before you can sell").
- **Tax rules are made for you** from your country: your domestic VAT for buyers of your country, the reverse charge
  for businesses elsewhere in the EU (their VAT id is checked in VIES at checkout), the VAT of the buyer's country for
  consumers in the EU (one-stop shop), no tax elsewhere. Change them only if your tax adviser tells you so (the JSON
  behind "Tax rules" on the profile; see MONEY.md in the extension).
- **An invite from the store.** When the store prepared a seller profile for you (an app listed in your name), it sends
  you an invite link: open it, create an account or sign in, and the profile is yours. The link works once and for 14
  days. If the store backs your sales meanwhile, your app stays on sale while you complete the profile; your sales are
  kept for you and paid out once Stripe is connected.

## 2. Listing an app

1. **Put the package in the registry**: submit its git repository on packages.exponential.earth or
   packages.se7enx.com (see the registry page,
   [exp_package_registry doc/registry.md](https://github.com/se7enxweb/exp_package_registry/blob/main/doc/registry.md)).
   Every release passes the registry's automated checks. Keep the source GPLv2+ (publishing it is your choice);
   private packages are the store's exception, by agreement.
2. **Add it to the store** from its package in the registry (the seller side next to the package, section 8).
3. **Describe and price it** in the dashboard's Apps tab (`market/seller/apps`): title, summary, pricing model, price,
   currency, renewal (once, monthly, yearly), free trial days, tiers, warranty days (90 or more), support channel,
   first answer within (hours), security fixes within (days, 14 at most), major upgrades and the upgrade discount, the
   compatibility (Exponential, PHP, databases) and, optionally, your own guarantee.
4. **Send it to the 7x review.** The 7x team reviews the first release and each major version (security, GPL or the
   private-package exception, docs, compatibility) and approves or rejects with notes. An approved app is listed.

## 3. Pricing models

- **One-time** purchase: lifetime updates of every version by default.
- **Subscription**: monthly or yearly, renewing by itself, with an optional free trial.
- **Free with paid support.**
- **Tiers.**

You set one price in one currency; buyers pay in your currency and their payment provider converts. Sale and launch
prices and coupons are yours to set. For **major versions** choose one of three, stated on the app page before
purchase: free upgrades (the default), a discount for owners of the previous major version, or full price.

## 4. Bundles

A bundle is one license for several packages: an app lists the other packages one purchase opens. The license key
then covers all of them, the app page and the store's lookup show them, and a buyer's App Store keeps the key for each
package of the bundle. The store's staff set the bundle when they list the app:

```bash
./console ext:exp_app_market:app <vendor/name> --seller=<user id> --bundle=a/b,c/d
```

## 5. Warranty, support, guarantees

- **Warranty:** at least 90 days of defect fixes (more if you like).
- **Support:** a stated first-response time, your queue in the store's help desk, an install guide, user docs, a
  changelog and a compatibility statement (Exponential, PHP and database versions) kept current. Buyers also reach you
  by mail and through the Katalyst client area.
- **Guarantees**, shown before purchase and stored with each license:
  - 14-day money back: a request comes to you first; you have 3 days to refund or refuse, then the store decides
    from the ticket record, finally;
  - works as described and compatibility: a refund or a fix, also after 14 days;
  - security fixes within 14 days, any severity, during the warranty; a missed deadline delists the app;
  - escrow: if you disappear, the store takes over the security fixes, hands the app to another partner or releases it
    as a free GPL community fork.

Upheld claims and missed security deadlines are strikes; three strikes within a year delist you and your apps. Your
public seller score (0-100) is made of your verified buyers' ratings, your refund rate, how fast you answer refund
requests and your strikes; below 5 sales it shows as "new seller".

## 6. Money in brief

Payment fees come off first, then the store's commission (15 %, lower at higher partner levels when published); the
rest is yours, with the tax. Example: USD 99.00, no tax, card fee 3.17: commission 14.37, you get 81.46. By agreement
store staff may set an own commission for a seller (down to 0 %); the dashboard's overview shows the store commission
that applies to you, and each sale records its rate. With 0 % the same example pays you 95.83. Invoices are
issued in your name, in your number series; you remit the tax. Payouts are monthly, per currency, through PayPal or
Stripe, with 10 % held back for 30 days after the month. Details: [MONEY.md](MONEY.md).

## 7. The seller dashboard (market/seller)

| Tab | |
|---|---|
| Overview | views (30 days), checkouts, purchases, conversion, downloads, open refund requests, seller score, partner level and its end, revenue per currency (sales, gross, your share, refunded) |
| Apps | each app's state and review state, its description, pricing, warranty, support and guarantees; Send to the 7x review |
| Sales | each payment: date, kind, paid with, gross, fee, tax, commission, your share, invoice |
| Payouts | per month: gross, fees, commission, refunds, net, held back, released, payable, state, the commission invoice |
| Refunds | refund requests to answer within 3 days |
| Reviews | verified-buyer and community reviews, and your replies |
| Profile | legal name, address and country, tax id, sales and support e-mail, the seller agreement, Connect Stripe, the tax rules made from your country |

## 8. The registry's seller side

On the registry (packages.exponential.earth, packages.se7enx.com), signed in as a maintainer of a package:

- **Your packages** (`registry/seller`): your packages with the license keys that open them, by state (with their
  uses and last use), the downloads, the checks of the newest release, and a link to the store's seller dashboard.
- **Licenses** on a package's page (`registry/package/<vendor>/<name>`), for its maintainers and the administrators:
  the same for that one package.

## See also

- [SELLER_HANDBOOK.md](SELLER_HANDBOOK.md): the full seller handbook
- [SELLERS.md](SELLERS.md): partners, review, strikes, the seller score, reviews, support
- [MONEY.md](MONEY.md) and [PAYMENTS.md](PAYMENTS.md): the split, tax, invoices, payouts; the payment providers
- [licensing.md](licensing.md): how license keys work
