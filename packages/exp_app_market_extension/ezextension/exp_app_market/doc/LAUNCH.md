# Before paid sales go live

Paid sales are off by default and stay off until all of this is done (owner decisions: final 7, 8, 17).

1. The legal texts, drafted in English and German for the owner's (or the owner's lawyer's) approval: the seller
   agreement, the buyer terms and the privacy update. Their open points are listed with the drafts.
2. The approved texts published on the store; `[Market] LegalText[seller-agreement.eng]` ... `[privacy.ger]` point to
   them; `[Market] LegalApproved=<date>`.
3. The commission per partner level decided (`[Commission] LevelPercent[]`; 15 % for every level until then).
4. Live provider accounts: Stripe (with Connect for payouts), PayPal (with Payouts), the store's TRON receiving
   address; their secrets in Setup > Secrets; webhooks registered; `Mode=live`.
5. `[Market] TestMode=disabled`, `PaidSales=enabled`.
6. Before that, only product pages on se7enx.com/products.

`./console ext:exp_app_market:status` says whether paid sales are on, and why not.
