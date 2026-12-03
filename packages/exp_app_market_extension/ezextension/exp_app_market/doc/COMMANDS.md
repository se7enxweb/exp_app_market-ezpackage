# Commands

`./console ext:exp_app_market:<command>` (or `php bin/php/console ...`); every command prints PASS/FAIL and exits 1 on
a failure.

| Command | |
|---|---|
| `install-schema [--check] [--print=<engine>] [--write-files]` | create or upgrade the tables (idempotent) |
| `daily` | reminders, lapses, refunds to the store, partner checks, security deadlines, crypto payments |
| `payouts <YYYY-MM> [--pay]` | compute a month's payouts; pay the ready ones |
| `seller <user id> [--legal-name= ...]` | set up or change a seller (staff) |
| `seller new [--legal-name= ...]` | a seller record that waits for its owner's account (user 0, one per store) |
| `seller owner <seller id> <user id>` | hand a seller record to its owner's account (recorded) |
| `seller commission <seller id> <percent>\|level [--note=]` | the seller's own commission, 0 to 100 %, before the level's rate; `level` removes it (recorded) |
| `seller waive-partner <seller id> yes\|no [--note=]` | sell without a partner subscription (recorded) |
| `seller invite <seller id> [--days=14]` | a signed, single-use, expiring link that hands a record waiting for its owner to the owner's account (prints the link) |
| `seller provisional <seller id> yes\|no [--note=]` | the store backs the sales while the owner completes the profile (recorded) |
| `seller stripe-refresh <seller id>` | read the seller's Stripe connected account; verified when Stripe can pay it out |
| `app <vendor/name> --seller=<user id>\|--seller-id=<seller id> [--price= ...] [--description-file=] [--summary-de=] [--description-de-file=] [--screenshot=<file> --caption= --caption-de=] [--screenshots-clear] [--state=listed --reviewed=<version>]` | list an app (staff); screenshots go to the store's storage |
| `preview <vendor/name> --country=<XX> [--vat-id=] [--fee=] [--seller-country=<XX>]` | what a checkout would charge and how it would be divided, no payment (drafts too); the VAT id is checked in VIES |
| `refund-sent <refund id> <transaction id>` | record a crypto refund the operator sent (checked on the chain) |
| `security open <app id> --note=` / `security fixed <report id> --version=` | security reports and their deadline |
| `status` | the store at a glance, with the sellers (commission, partner, what is missing) and apps by id |

## The daily timer

    cp share/systemd/exp-appmarket-daily@.* /etc/systemd/system/
    systemctl daemon-reload
    systemctl enable --now exp-appmarket-daily@$(systemd-escape --path /var/www/vhosts/<site>/doc/<host>).timer
