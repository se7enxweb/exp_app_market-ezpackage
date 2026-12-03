-- exp_app_market upgrade statements for tables that exist already, cumulative, oldest first;
-- ./console ext:exp_app_market:install-schema runs the ones whose column or index is missing (new tables
-- come from schema.sql). Never edit a released statement; add the next release's below it.

-- 1.0.0: the first schema; nothing to upgrade.

-- 1.0.1: bundles: expmkt_app.bundle, the other packages a purchase of the app opens (JSON list)
ALTER TABLE expmkt_app ADD bundle text;

-- 1.0.1: a seller's own commission and the waived partner requirement, set by store staff:
-- expmkt_seller.commission_override (basis points), commission_set (when set; 0: the level's rate), partner_waived (when waived)
ALTER TABLE expmkt_seller ADD COLUMN commission_override integer;
ALTER TABLE expmkt_seller ALTER commission_override SET DEFAULT 0;
UPDATE expmkt_seller SET commission_override = 0 WHERE commission_override IS NULL;
ALTER TABLE expmkt_seller ALTER commission_override SET NOT NULL;
ALTER TABLE expmkt_seller ADD COLUMN commission_set integer;
ALTER TABLE expmkt_seller ALTER commission_set SET DEFAULT 0;
UPDATE expmkt_seller SET commission_set = 0 WHERE commission_set IS NULL;
ALTER TABLE expmkt_seller ALTER commission_set SET NOT NULL;
ALTER TABLE expmkt_seller ADD COLUMN partner_waived integer;
ALTER TABLE expmkt_seller ALTER partner_waived SET DEFAULT 0;
UPDATE expmkt_seller SET partner_waived = 0 WHERE partner_waived IS NULL;
ALTER TABLE expmkt_seller ALTER partner_waived SET NOT NULL;

-- 1.0.2: the seller's invite (expmkt_seller.invite_hash, invite_expires), the store's backing while the profile is
-- incomplete (provisional), the support address (support_email), the Stripe Connect state (stripe_state, stripe_checked);
-- the German summary and description and the screenshots of an app (expmkt_app.summary_de, description_de, screenshots).
-- The new table expmkt_vatcheck (the VIES answers) comes from schema.sql.
ALTER TABLE expmkt_seller ADD COLUMN invite_expires integer;
ALTER TABLE expmkt_seller ALTER invite_expires SET DEFAULT 0 ;
UPDATE expmkt_seller SET invite_expires = 0 WHERE invite_expires IS NULL;
ALTER TABLE expmkt_seller ALTER invite_expires SET NOT NULL ;
ALTER TABLE expmkt_seller ADD COLUMN invite_hash character varying(64);
ALTER TABLE expmkt_seller ALTER invite_hash SET DEFAULT ''::character varying ;
UPDATE expmkt_seller SET invite_hash = ''::character varying WHERE invite_hash IS NULL;
ALTER TABLE expmkt_seller ALTER invite_hash SET NOT NULL ;
ALTER TABLE expmkt_seller ADD COLUMN provisional integer;
ALTER TABLE expmkt_seller ALTER provisional SET DEFAULT 0 ;
UPDATE expmkt_seller SET provisional = 0 WHERE provisional IS NULL;
ALTER TABLE expmkt_seller ALTER provisional SET NOT NULL ;
ALTER TABLE expmkt_seller ADD COLUMN stripe_checked integer;
ALTER TABLE expmkt_seller ALTER stripe_checked SET DEFAULT 0 ;
UPDATE expmkt_seller SET stripe_checked = 0 WHERE stripe_checked IS NULL;
ALTER TABLE expmkt_seller ALTER stripe_checked SET NOT NULL ;
ALTER TABLE expmkt_seller ADD COLUMN stripe_state character varying(16);
ALTER TABLE expmkt_seller ALTER stripe_state SET DEFAULT ''::character varying ;
UPDATE expmkt_seller SET stripe_state = ''::character varying WHERE stripe_state IS NULL;
ALTER TABLE expmkt_seller ALTER stripe_state SET NOT NULL ;
ALTER TABLE expmkt_seller ADD COLUMN support_email character varying(255);
ALTER TABLE expmkt_seller ALTER support_email SET DEFAULT ''::character varying ;
UPDATE expmkt_seller SET support_email = ''::character varying WHERE support_email IS NULL;
ALTER TABLE expmkt_seller ALTER support_email SET NOT NULL ;
ALTER TABLE expmkt_app ADD COLUMN description_de text;
ALTER TABLE expmkt_app ADD COLUMN screenshots text;
ALTER TABLE expmkt_app ADD COLUMN summary_de character varying(500);
ALTER TABLE expmkt_app ALTER summary_de SET DEFAULT ''::character varying ;
UPDATE expmkt_app SET summary_de = ''::character varying WHERE summary_de IS NULL;
ALTER TABLE expmkt_app ALTER summary_de SET NOT NULL ;
