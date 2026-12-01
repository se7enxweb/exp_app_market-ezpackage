<?php /* #?ini charset="utf-8"?

[NavigationPart]
Part[expappmarketnavigationpart]=App Market

# The App Market tab of the store site's administration, in every admin design (admin, admin3, admin4, admin4l draw
# [TopAdminMenu] Tabs[] with the topmenu() operator).
[TopAdminMenu]
Tabs[]=appmarket

[Topmenu_appmarket]
Name=App Market
Tooltip=Sellers, reviews, refunds and payouts of the store
Icon=bank
NavigationPartIdentifier=expappmarketnavigationpart
After=appstore
URL[]
URL[default]=market/admin
URL[browse]=market/admin
Enabled[]
Enabled[default]=true
Enabled[browse]=false
Enabled[edit]=false
Shown[]
Shown[default]=true
Shown[edit]=true
Shown[navigation]=true
Shown[browse]=true
PolicyList[]=market/admin

*/ ?>
