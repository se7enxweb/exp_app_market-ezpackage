-- exp_app_market upgrade statements for tables that exist already, cumulative, oldest first;
-- ./console ext:exp_app_market:install-schema runs the ones whose column or index is missing (new tables
-- come from schema.sql). Never edit a released statement; add the next release's below it.

-- 1.0.0: the first schema; nothing to upgrade.

-- 1.0.1: bundles: expmkt_app.bundle, the other packages a purchase of the app opens (JSON list)
ALTER TABLE expmkt_app ADD bundle CLOB;

-- 1.0.1: a seller's own commission and the waived partner requirement, set by store staff:
-- expmkt_seller.commission_override (basis points), commission_set (when set; 0: the level's rate), partner_waived (when waived)
ALTER TABLE expmkt_seller ADD commission_override INTEGER DEFAULT 0 NOT NULL;
ALTER TABLE expmkt_seller ADD commission_set INTEGER DEFAULT 0 NOT NULL;
ALTER TABLE expmkt_seller ADD partner_waived INTEGER DEFAULT 0 NOT NULL;

-- 1.0.2: the seller's invite (expmkt_seller.invite_hash, invite_expires), the store's backing while the profile is
-- incomplete (provisional), the support address (support_email), the Stripe Connect state (stripe_state, stripe_checked);
-- the German summary and description and the screenshots of an app (expmkt_app.summary_de, description_de, screenshots).
-- The new table expmkt_vatcheck (the VIES answers) comes from schema.sql.
ALTER TABLE expmkt_seller ADD invite_expires INTEGER DEFAULT 0 NOT NULL;
ALTER TABLE expmkt_seller ADD invite_hash VARCHAR2(64);
ALTER TABLE expmkt_seller ADD provisional INTEGER DEFAULT 0 NOT NULL;
ALTER TABLE expmkt_seller ADD stripe_checked INTEGER DEFAULT 0 NOT NULL;
ALTER TABLE expmkt_seller ADD stripe_state VARCHAR2(16);
ALTER TABLE expmkt_seller ADD support_email VARCHAR2(255);
ALTER TABLE expmkt_app ADD description_de CLOB;
ALTER TABLE expmkt_app ADD screenshots CLOB;
ALTER TABLE expmkt_app ADD summary_de VARCHAR2(500);
