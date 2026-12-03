# Money: the split, tax, invoices, refunds, payouts

All amounts are integers in the currency's minor unit.

## The split of a payment

Payment fees come off first; then the store takes its commission (15 %, or the seller's partner level's rate); the
rest goes to the seller, together with the tax, which the seller remits.

    base        = gross - tax - fee
    commission  = round(base x rate)
    seller_net  = base - commission + tax

Example (EXP MCP, USD 99.00 a year, buyer in the US, no tax, Stripe fee 2.9 % + 0.30 = 3.17):
base 95.83, commission 14.37, seller 81.46. Check: 3.17 + 14.37 + 81.46 = 99.00.

Example with tax (buyer in Germany, the seller's rule DE 19 %): gross 117.81, tax 18.81, fee 3.72: base 95.28,
commission 14.29, seller 80.99 + 18.81 = 99.80. Check: 3.72 + 14.29 + 99.80 = 117.81.

### A seller's own commission (set by store staff)

The rate is chosen in this order: the seller's own commission, when store staff set one; otherwise the rate of the
seller's active partner level (`[Commission] LevelPercent[<level>]`); otherwise `[Commission] Percent` (15). An own
commission may be anything from 0 to 100 % (two decimals) and is set only by store staff: in the administration
(Market admin > Sellers, the commission field; empty means the level's rate) or on the command line:

    ./console ext:exp_app_market:seller commission <seller id> 0 --note="why"
    ./console ext:exp_app_market:seller commission <seller id> level      # back to the level's rate

Every change is kept in the market's event record (`seller_commission`: before, after, who, the note). The rate of a
payment is stored on the payment (`commission_rate`), so a later change never alters a sale that was made.

Example with an own commission of 0 % (USD 99.00 a year, buyer in the US, no tax, Stripe fee 3.17): base 95.83,
commission 0.00, seller 95.83. Check: 3.17 + 0.00 + 95.83 = 99.00. The payment fees still apply. A refund then gives
nothing back from the store (its commission was 0): the seller returns the whole refunded amount. A month without
commission gets no commission invoice.

### The partner requirement waived (set by store staff)

Store staff may waive the partner subscription for one seller (Market admin > Sellers, "partner requirement waived",
or `./console ext:exp_app_market:seller waive-partner <seller id> yes|no --note="why"`). The seller then sells without
an active partner subscription, and the daily partner check does not hide the seller's apps. The other conditions stay:
legal name and address, a verified payout account, the accepted seller agreement, an active seller record. The change is
recorded (`seller_partner_waiver`).

### Checking a listing before it sells

`./console ext:exp_app_market:preview <vendor/name> --country=<XX> [--vat-id=...] [--fee=<minor units>]` prints what a
checkout would charge a buyer of that country (price, the tax line, gross) and how it would be divided (fee, commission
with its rate and whether it is the seller's own, the seller's share), without a purchase, an order or a payment; it
works on drafts too. The fee is the provider's `FeePercent`/`FeeFixed` estimate unless `--fee` is given.

## Tax

The seller enters rules per country (`{"DE": {"rate": 19, "label": "USt."}, "EU": {"rate": 0, "label": "Reverse
charge", "business_only": true}, "*": {"rate": 0}}`). The buyer's country picks the rule, then the EU group, then `*`;
`business_only` applies only with a VAT id; `inclusive` when the price contains the tax. The tax is added at checkout
and printed on the invoice.

## Invoices

Every payment gets an invoice in the seller's name (the seller's own number series `<prefix>-<year>-<00001>`, the
seller's legal name, address and tax id, the buyer, the line, the discount, the tax, the total, the guarantees of the
purchase). Issuer, recipient and lines are frozen in the invoice. With each payout the store issues its commission
invoice to the seller (`C-<year>-<payout id>`).

## Refunds

Paid back the way they were paid. The seller gives back their share; the commission goes back proportionally (none
when the payment's commission was 0); the
provider's fee of the original payment is not returned by the providers and stays with the seller's share. A full
refund revokes the license.

## Payouts

What is automatic and what is manual with Stripe Connect: the payout of a ready month is a Stripe transfer
(`POST /v1/transfers`, `destination` = the seller's connected account `acct_...`) from the store's Stripe balance, made by
`payouts <YYYY-MM> --pay` or the admin page. The store does not onboard the seller's account and does not ask Stripe
about it: the seller connects their Stripe account to the store's platform account (Stripe Connect, outside the store),
enters the `acct_...` in the profile, and store staff tick "payout verified" after checking the account in the Stripe
dashboard. A payout is refused while the account is not verified, and a changed account must be verified again.

`./console ext:exp_app_market:payouts <YYYY-MM>` per seller and currency: gross, fees, tax, commission, refunds (the
seller's share given back in that month), net, the holdback (10 %, held 30 days after the month), holdbacks of earlier
months that became due (released), payable. A negative month pays 0. A payout is `open` while the month runs, `ready`
after it (with the commission invoice), `paid` through the seller's method (`--pay` or the admin page), `settled` once
its holdback is released with a later payout.
