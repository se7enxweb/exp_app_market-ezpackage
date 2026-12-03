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

-- 1.0.2: the seller's invite (expmkt_seller.invite_hash, invite_expires), the store's backing while the profile is
-- incomplete (provisional), the support address (support_email), the Stripe Connect state (stripe_state, stripe_checked);
-- the German summary and description and the screenshots of an app (expmkt_app.summary_de, description_de, screenshots).
-- The new table expmkt_vatcheck (the VIES answers) comes from schema.sql.
ALTER TABLE expmkt_seller ADD COLUMN invite_expires INTEGER(11) NOT NULL DEFAULT '0';
ALTER TABLE expmkt_seller ADD COLUMN invite_hash varchar(64) NOT NULL DEFAULT '';
ALTER TABLE expmkt_seller ADD COLUMN provisional INTEGER(11) NOT NULL DEFAULT '0';
ALTER TABLE expmkt_seller ADD COLUMN stripe_checked INTEGER(11) NOT NULL DEFAULT '0';
ALTER TABLE expmkt_seller ADD COLUMN stripe_state varchar(16) NOT NULL DEFAULT '';
ALTER TABLE expmkt_seller ADD COLUMN support_email varchar(255) NOT NULL DEFAULT '';
ALTER TABLE expmkt_app ADD COLUMN description_de longtext;
ALTER TABLE expmkt_app ADD COLUMN screenshots longtext;
ALTER TABLE expmkt_app ADD COLUMN summary_de varchar(500) NOT NULL DEFAULT '';
