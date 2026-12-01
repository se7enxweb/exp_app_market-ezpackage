<?php /* #?ini charset="utf-8"?

# The store's mail (receipts, license keys, reminders) as jobs of extension/expqueue ([Mail] Transport=expqueue).
[JobType_appmarket.mail]
Handler=expAppMarketQueueHandler
MaxAttempts=5
Timeout=120
Description=App Market: sends one mail of the store's outbox

*/ ?>
