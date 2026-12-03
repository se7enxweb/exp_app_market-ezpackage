-- exp_app_market upgrade statements for tables that exist already, cumulative, oldest first;
-- ./console ext:exp_app_market:install-schema runs the ones whose column or index is missing (new tables
-- come from schema.sql). Never edit a released statement; add the next release's below it.

-- 1.0.0: the first schema; nothing to upgrade.

-- 1.0.1: bundles: expmkt_app.bundle, the other packages a purchase of the app opens (JSON list)
ALTER TABLE expmkt_app ADD COLUMN bundle longtext;

-- 1.0.1: a seller's own commission and the waived partner requirement, set by store staff:
-- expmkt_seller.commission_override (basis points), commission_set (when set; 0: the level's rate), partner_waived (when waived)
ALTER TABLE expmkt_seller ADD COLUMN commission_override INTEGER(11) NOT NULL DEFAULT '0';
ALTER TABLE expmkt_seller ADD COLUMN commission_set INTEGER(11) NOT NULL DEFAULT '0';
ALTER TABLE expmkt_seller ADD COLUMN partner_waived INTEGER(11) NOT NULL DEFAULT '0';
