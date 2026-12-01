# Commands

`./console ext:exp_app_market:<command>` (or `php bin/php/console ...`); every command prints PASS/FAIL and exits 1 on
a failure.

| Command | |
|---|---|
| `install-schema [--check] [--print=<engine>] [--write-files]` | create or upgrade the tables (idempotent) |
| `daily` | reminders, lapses, refunds to the store, partner checks, security deadlines, crypto payments |
| `payouts <YYYY-MM> [--pay]` | compute a month's payouts; pay the ready ones |
| `seller <user id> [--legal-name= ...]` | set up or change a seller (staff) |
| `app <vendor/name> --seller=<user id> [--price= ...] [--state=listed --reviewed=<version>]` | list an app (staff) |
| `refund-sent <refund id> <transaction id>` | record a crypto refund the operator sent (checked on the chain) |
| `security open <app id> --note=` / `security fixed <report id> --version=` | security reports and their deadline |
| `status` | the store at a glance |

## The daily timer

    cp share/systemd/exp-appmarket-daily@.* /etc/systemd/system/
    systemctl daemon-reload
    systemctl enable --now exp-appmarket-daily@$(systemd-escape --path /var/www/vhosts/<site>/doc/<host>).timer
