<?php /* #?ini charset="utf-8"?

# The store's legal texts (seller agreement, buyer terms, privacy; English and German) as a reading page with the list
# of the six documents. They are content: a folder "Legal" under the store's root and its documentation pages, made by
# the store's setup with the remote ids appstore_<store>_legal (ee: appstore.exponential.earth, 7x: appstore.se7enx.com)
# and appstore_<store>_legal_<text>_<language>. exp_app_market is active on the store siteaccesses only, so these rules
# apply there only. Styles: .expmkt-legal-* in appmarket-front.css.

[full_expmkt_legal_folder_ee]
Source=node/view/full.tpl
MatchFile=market/legal_folder.tpl
Subdir=templates
Match[remote_id]=appstore_ee_legal

[full_expmkt_legal_folder_7x]
Source=node/view/full.tpl
MatchFile=market/legal_folder.tpl
Subdir=templates
Match[remote_id]=appstore_7x_legal

[full_expmkt_legal_document_ee]
Source=node/view/full.tpl
MatchFile=market/legal_document.tpl
Subdir=templates
Match[parent_object_remote_id]=appstore_ee_legal

[full_expmkt_legal_document_7x]
Source=node/view/full.tpl
MatchFile=market/legal_document.tpl
Subdir=templates
Match[parent_object_remote_id]=appstore_7x_legal

*/ ?>
