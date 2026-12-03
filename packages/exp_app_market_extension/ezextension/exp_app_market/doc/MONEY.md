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

The rules are the seller's, per country. A key holds one rule or a list tried in order:

    {"DE": {"rate": 19, "label": "VAT"},
     "EU": [{"rate": 0, "label": "Reverse charge", "business_only": true},
            {"rate": "buyer", "label": "VAT"}],
     "*":  {"rate": 0, "label": ""}}

The buyer's country picks the key, then the EU group, then `*`; within a key the first rule that fits wins.
`business_only` applies only to a business buyer; `"buyer"` is the standard VAT rate of the buyer's country (the EU
one-stop shop, OSS; `[Tax] StandardRate[<country>]` overrides the store's table); `inclusive` when the price contains
the tax. The tax is added at checkout and printed on the invoice.

**Defaults.** A seller does not need to write rules: the store makes them from the seller's country (the example above
is a German seller's) and makes them again when the country changes, as long as the seller did not write own rules.
Domestic VAT applies to every buyer of the seller's own country (businesses too), EU businesses elsewhere get the
reverse charge, EU consumers pay the VAT of their country, everyone else pays no tax. A seller outside the EU gets no
domestic rule (US sales tax is not handled), but the EU rules (non-Union OSS). Without a country yet, the EU rules
apply. Rules of 1.0.1 (one rule per key) read as before.

**VIES.** An EU buyer is a business only with a VAT id the EU's VIES confirms at checkout; an id VIES does not know
stops the checkout ("correct it, or leave it empty to buy as a consumer"). The answers are kept in expmkt_vatcheck
(valid ids 30 days, unknown ids 24 hours, `[Vies] ValidDays`, `InvalidHours`). **VIES down: fail-open with a record.**
When VIES or the member state's service does not answer, an id of the right form is accepted as a business id so no
buyer is kept from paying by an outage; the case is written to the event record (`vies_unavailable`) and the log, the
answer is kept only 60 minutes (`UncheckedMinutes`), and the tax line reads "Reverse charge (VAT id not yet confirmed
by VIES)" so staff can check it later. `[Vies] FailOpen=disabled` refuses such a checkout instead. Ids outside the EU
are not checked (VIES knows only EU ids).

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
`payouts <YYYY-MM> --pay` or the admin page. The seller connects the account from the profile ("Connect Stripe"): the
market opens an Express connected account in the seller's country (the "recipient" service agreement when that is not
the platform's country, as Stripe requires for cross-border payouts), sends the seller to Stripe's hosted onboarding
(Account Link) and, on the return, reads the account: the payout account is verified when Stripe can pay it out
(`payouts_enabled` and the `transfers` capability active), with no staff step. The daily run asks Stripe again for
accounts not verified yet, and `account.updated` events do the same when the platform sends them to the market's
webhook. A payout is refused while the account is not verified; sales made before are kept and paid with the first
payout after it. PayPal payouts are verified by store staff ("payout verified").

`./console ext:exp_app_market:payouts <YYYY-MM>` per seller and currency: gross, fees, tax, commission, refunds (the
seller's share given back in that month), net, the holdback (10 %, held 30 days after the month), holdbacks of earlier
months that became due (released), payable. A negative month pays 0. A payout is `open` while the month runs, `ready`
after it (with the commission invoice), `paid` through the seller's method (`--pay` or the admin page), `settled` once
its holdback is released with a later payout.
