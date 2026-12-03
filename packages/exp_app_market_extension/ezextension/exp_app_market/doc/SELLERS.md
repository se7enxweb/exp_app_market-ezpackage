# Sellers, review, strikes, reviews, support

## Who may sell

A seller of a store has a legal name and address, a verified payout account (PayPal or Stripe), the seller agreement
accepted, and an active partner level of the store's program: Exponential Partner on exponential.earth, 7x Partner on
se7enx.com. The levels and prices are those published on https://exponential.earth/partner; the market reads the
seller's level and its end from the partner subscription (`[Partner] Source=manual`: the staff confirm it in the App
Market tab; `remote`: a signed lookup). When a partner subscription ends, sales stop at once and the apps are hidden
after 30 days; buyers keep their licenses, updates and guarantees.

Benefits by level: a lower commission (`[Commission] LevelPercent[]`), featured placement (`FeaturedLevels[]`), faster
human review (`ReviewDays[]`).

Set by store staff only, for one seller, and recorded in the event record: an own commission (0 to 100 %, before the
level's rate) and a waived partner requirement (the seller sells without a subscription and the daily check hides
nothing); see [MONEY.md](MONEY.md). A seller record may wait for its owner's account (`seller new`), and is handed
over by an invite link the owner opens (`seller invite <seller id>`: signed, single use, 14 days; the owner creates an
account or signs in and takes the record, and gets the role "App Market Seller") or by staff (`seller owner`). While the
owner completes the profile, staff may back the sales (`seller provisional <seller id> yes`): the apps stay on sale while
only the owner's parts are open (address and country, the payout account, the seller agreement), sales are recorded to
the seller, payouts wait for the verified payout account, and the app page shows the store's support address until the
seller gives one.

## Review

Every release passes the registry's automated scan (exp_package_registry). Paid apps also get a human review by the
7x team for the first release and each major version: the seller sends the app to review in the dashboard; a staff
ticket opens; the App Market tab's Review page has the checklist (security, GPL, docs, compatibility); approve lists
the app, reject sends the notes to the seller.

## Strikes, delisting, escrow

A strike for an upheld guarantee claim and for a missed security deadline (14 days from the report, any severity:
`./console ext:exp_app_market:security open <app> --note=...`, closed with `security fixed <report> --version=...`).
A missed deadline also delists the app at once. Three active strikes (a strike counts a year) delist the seller and
all their apps. The guarantees of the buyers then apply: refunds, or escrow (7x takes over the security fixes or hands
the app to another partner, or it is released as a free GPL community fork).

## The seller score

Public on every app page, 0-100: ratings of verified buyers (40), refund rate (30), the median first answer to refund
requests (20), strikes (10). Below 5 sales it shows as "new seller".

## Reviews

Verified-buyer reviews (a paid, not refunded purchase) and community reviews (any signed-in user) are kept apart and
shown separately; both are moderated in the App Market tab; the seller can reply.

## Support

Each store runs its own ticketsystem: refund requests open a ticket for the buyer, escalations and the review queue
open staff tickets; sellers answer their own queues there. Mail goes to the seller and the buyer. The Katalyst client
area shows the same tickets.
