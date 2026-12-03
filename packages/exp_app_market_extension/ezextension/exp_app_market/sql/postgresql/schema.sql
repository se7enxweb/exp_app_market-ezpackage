-- exp_app_market: the tables expmkt_seller, expmkt_app, expmkt_purchase, expmkt_license, expmkt_refund, expmkt_payout, expmkt_review, expmkt_invoice, expmkt_strike, expmkt_stat, expmkt_mail, expmkt_vatcheck, expmkt_event (postgresql).
-- Generated from expAppMarketSchema::definition() by bin/php/install-schema.php --write-files with the kernel's
-- schema handler; ./console ext:exp_app_market:install-schema creates the same tables in a running installation.

CREATE SEQUENCE IF NOT EXISTS expmkt_seller_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_seller (
  address character varying(1000) DEFAULT ''::character varying NOT NULL,
  commission_override integer DEFAULT 0 NOT NULL,
  commission_set integer DEFAULT 0 NOT NULL,
  country character varying(2) DEFAULT ''::character varying NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  email character varying(255) DEFAULT ''::character varying NOT NULL,
  holdback_percent integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_seller_id_seq'::text) NOT NULL,
  invite_expires integer DEFAULT 0 NOT NULL,
  invite_hash character varying(64) DEFAULT ''::character varying NOT NULL,
  invoice_prefix character varying(16) DEFAULT ''::character varying NOT NULL,
  invoice_seq integer DEFAULT 0 NOT NULL,
  legal_name character varying(255) DEFAULT ''::character varying NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  partner_checked integer DEFAULT 0 NOT NULL,
  partner_level character varying(32) DEFAULT ''::character varying NOT NULL,
  partner_until integer DEFAULT 0 NOT NULL,
  partner_waived integer DEFAULT 0 NOT NULL,
  payout_account character varying(255) DEFAULT ''::character varying NOT NULL,
  payout_method character varying(16) DEFAULT ''::character varying NOT NULL,
  payout_verified integer DEFAULT 0 NOT NULL,
  provisional integer DEFAULT 0 NOT NULL,
  score integer DEFAULT 0 NOT NULL,
  score_data text,
  state character varying(16) DEFAULT 'pending'::character varying NOT NULL,
  store character varying(32) DEFAULT ''::character varying NOT NULL,
  strikes integer DEFAULT 0 NOT NULL,
  stripe_checked integer DEFAULT 0 NOT NULL,
  stripe_state character varying(16) DEFAULT ''::character varying NOT NULL,
  support_email character varying(255) DEFAULT ''::character varying NOT NULL,
  tax_id character varying(64) DEFAULT ''::character varying NOT NULL,
  tax_rules text,
  terms_accepted integer DEFAULT 0 NOT NULL,
  terms_version character varying(32) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);

CREATE UNIQUE INDEX expmkt_seller_user ON expmkt_seller USING btree ( store, user_id );
CREATE INDEX expmkt_seller_state ON expmkt_seller USING btree ( store, state );
ALTER TABLE ONLY expmkt_seller ADD CONSTRAINT expmkt_seller_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_app_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_app (
  billing_interval character varying(8) DEFAULT ''::character varying NOT NULL,
  bundle text,
  compat text,
  coupons text,
  created integer DEFAULT 0 NOT NULL,
  currency character varying(3) DEFAULT 'USD'::character varying NOT NULL,
  description text,
  description_de text,
  featured integer DEFAULT 0 NOT NULL,
  guarantee text,
  hidden_reason character varying(255) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmkt_app_id_seq'::text) NOT NULL,
  listed integer DEFAULT 0 NOT NULL,
  major_version integer DEFAULT 0 NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  package_name character varying(191) DEFAULT ''::character varying NOT NULL,
  price integer DEFAULT 0 NOT NULL,
  pricing_model character varying(16) DEFAULT 'one_time'::character varying NOT NULL,
  private_source integer DEFAULT 0 NOT NULL,
  review_state character varying(16) DEFAULT 'none'::character varying NOT NULL,
  reviewed integer DEFAULT 0 NOT NULL,
  reviewed_version character varying(64) DEFAULT ''::character varying NOT NULL,
  sale_price integer DEFAULT 0 NOT NULL,
  sale_until integer DEFAULT 0 NOT NULL,
  screenshots text,
  security_days integer DEFAULT 0 NOT NULL,
  seller_id integer DEFAULT 0 NOT NULL,
  slug character varying(191) DEFAULT ''::character varying NOT NULL,
  source_url character varying(500) DEFAULT ''::character varying NOT NULL,
  state character varying(16) DEFAULT 'draft'::character varying NOT NULL,
  store character varying(32) DEFAULT ''::character varying NOT NULL,
  summary character varying(500) DEFAULT ''::character varying NOT NULL,
  summary_de character varying(500) DEFAULT ''::character varying NOT NULL,
  support_channel character varying(255) DEFAULT ''::character varying NOT NULL,
  support_hours integer DEFAULT 0 NOT NULL,
  tiers text,
  title character varying(255) DEFAULT ''::character varying NOT NULL,
  trial_days integer DEFAULT 0 NOT NULL,
  upgrade_percent integer DEFAULT 0 NOT NULL,
  upgrade_policy character varying(16) DEFAULT 'free'::character varying NOT NULL,
  warranty_days integer DEFAULT 0 NOT NULL
);

CREATE UNIQUE INDEX expmkt_app_pkg ON expmkt_app USING btree ( store, package_name );
CREATE INDEX expmkt_app_slug ON expmkt_app USING btree ( store, slug );
CREATE INDEX expmkt_app_seller ON expmkt_app USING btree ( seller_id );
CREATE INDEX expmkt_app_state ON expmkt_app USING btree ( store, state );
ALTER TABLE ONLY expmkt_app ADD CONSTRAINT expmkt_app_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_purchase_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_purchase (
  app_id integer DEFAULT 0 NOT NULL,
  buyer_country character varying(2) DEFAULT ''::character varying NOT NULL,
  buyer_id integer DEFAULT 0 NOT NULL,
  claim_box character varying(500) DEFAULT ''::character varying NOT NULL,
  claim_hash character varying(64) DEFAULT ''::character varying NOT NULL,
  coin character varying(16) DEFAULT ''::character varying NOT NULL,
  coin_address character varying(64) DEFAULT ''::character varying NOT NULL,
  coin_amount character varying(64) DEFAULT ''::character varying NOT NULL,
  commission integer DEFAULT 0 NOT NULL,
  commission_rate integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  currency character varying(3) DEFAULT ''::character varying NOT NULL,
  discount integer DEFAULT 0 NOT NULL,
  fee integer DEFAULT 0 NOT NULL,
  gross integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_purchase_id_seq'::text) NOT NULL,
  invoice_id integer DEFAULT 0 NOT NULL,
  kind character varying(16) DEFAULT 'purchase'::character varying NOT NULL,
  license_id integer DEFAULT 0 NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  order_id integer DEFAULT 0 NOT NULL,
  paid integer DEFAULT 0 NOT NULL,
  payment_ref character varying(191) DEFAULT ''::character varying NOT NULL,
  period_end integer DEFAULT 0 NOT NULL,
  period_start integer DEFAULT 0 NOT NULL,
  price integer DEFAULT 0 NOT NULL,
  provider character varying(16) DEFAULT ''::character varying NOT NULL,
  provider_ref character varying(191) DEFAULT ''::character varying NOT NULL,
  provider_sub character varying(191) DEFAULT ''::character varying NOT NULL,
  refunded integer DEFAULT 0 NOT NULL,
  refunded_amount integer DEFAULT 0 NOT NULL,
  return_url character varying(500) DEFAULT ''::character varying NOT NULL,
  seller_id integer DEFAULT 0 NOT NULL,
  seller_net integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT 'pending'::character varying NOT NULL,
  store character varying(32) DEFAULT ''::character varying NOT NULL,
  tax integer DEFAULT 0 NOT NULL,
  tax_label character varying(64) DEFAULT ''::character varying NOT NULL,
  tax_rate integer DEFAULT 0 NOT NULL,
  tier character varying(64) DEFAULT ''::character varying NOT NULL
);

CREATE INDEX expmkt_purchase_ref ON expmkt_purchase USING btree ( provider, provider_ref );
CREATE INDEX expmkt_purchase_buyer ON expmkt_purchase USING btree ( buyer_id );
CREATE INDEX expmkt_purchase_seller ON expmkt_purchase USING btree ( seller_id, paid );
CREATE INDEX expmkt_purchase_app ON expmkt_purchase USING btree ( app_id );
ALTER TABLE ONLY expmkt_purchase ADD CONSTRAINT expmkt_purchase_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_license_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_license (
  app_id integer DEFAULT 0 NOT NULL,
  auto_renew integer DEFAULT 0 NOT NULL,
  billing_interval character varying(8) DEFAULT ''::character varying NOT NULL,
  buyer_id integer DEFAULT 0 NOT NULL,
  cancel_at_end integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  escrow integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_license_id_seq'::text) NOT NULL,
  key_prefix character varying(16) DEFAULT ''::character varying NOT NULL,
  key_ref character varying(64) DEFAULT ''::character varying NOT NULL,
  kind character varying(16) DEFAULT 'lifetime'::character varying NOT NULL,
  max_major integer DEFAULT 0 NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  period_end integer DEFAULT 0 NOT NULL,
  provider character varying(16) DEFAULT ''::character varying NOT NULL,
  provider_sub character varying(191) DEFAULT ''::character varying NOT NULL,
  purchase_id integer DEFAULT 0 NOT NULL,
  registry character varying(255) DEFAULT ''::character varying NOT NULL,
  reminded integer DEFAULT 0 NOT NULL,
  revoke_reason character varying(255) DEFAULT ''::character varying NOT NULL,
  revoked integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT 'active'::character varying NOT NULL,
  store character varying(32) DEFAULT ''::character varying NOT NULL
);

CREATE INDEX expmkt_license_buyer ON expmkt_license USING btree ( buyer_id );
CREATE INDEX expmkt_license_app ON expmkt_license USING btree ( app_id );
CREATE INDEX expmkt_license_period ON expmkt_license USING btree ( state, period_end );
ALTER TABLE ONLY expmkt_license ADD CONSTRAINT expmkt_license_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_refund_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_refund (
  amount integer DEFAULT 0 NOT NULL,
  buyer_id integer DEFAULT 0 NOT NULL,
  coin_amount character varying(64) DEFAULT ''::character varying NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  decided integer DEFAULT 0 NOT NULL,
  decided_by integer DEFAULT 0 NOT NULL,
  decision_note character varying(1000) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmkt_refund_id_seq'::text) NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  provider_ref character varying(191) DEFAULT ''::character varying NOT NULL,
  purchase_id integer DEFAULT 0 NOT NULL,
  reason character varying(1000) DEFAULT ''::character varying NOT NULL,
  reason_type character varying(32) DEFAULT ''::character varying NOT NULL,
  refund_address character varying(64) DEFAULT ''::character varying NOT NULL,
  seller_due integer DEFAULT 0 NOT NULL,
  seller_id integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT 'requested'::character varying NOT NULL,
  ticket_id integer DEFAULT 0 NOT NULL
);

CREATE INDEX expmkt_refund_due ON expmkt_refund USING btree ( state, seller_due );
CREATE INDEX expmkt_refund_purchase ON expmkt_refund USING btree ( purchase_id );
ALTER TABLE ONLY expmkt_refund ADD CONSTRAINT expmkt_refund_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_payout_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_payout (
  commission integer DEFAULT 0 NOT NULL,
  commission_inv integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  currency character varying(3) DEFAULT ''::character varying NOT NULL,
  fees integer DEFAULT 0 NOT NULL,
  gross integer DEFAULT 0 NOT NULL,
  held_until integer DEFAULT 0 NOT NULL,
  holdback integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_payout_id_seq'::text) NOT NULL,
  method character varying(16) DEFAULT ''::character varying NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  net integer DEFAULT 0 NOT NULL,
  paid integer DEFAULT 0 NOT NULL,
  payable integer DEFAULT 0 NOT NULL,
  period_key character varying(16) DEFAULT ''::character varying NOT NULL,
  provider_ref character varying(191) DEFAULT ''::character varying NOT NULL,
  refunds integer DEFAULT 0 NOT NULL,
  released integer DEFAULT 0 NOT NULL,
  seller_id integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT 'open'::character varying NOT NULL,
  store character varying(32) DEFAULT ''::character varying NOT NULL,
  tax integer DEFAULT 0 NOT NULL
);

CREATE UNIQUE INDEX expmkt_payout_period ON expmkt_payout USING btree ( seller_id, period_key, currency );
CREATE INDEX expmkt_payout_state ON expmkt_payout USING btree ( state, held_until );
ALTER TABLE ONLY expmkt_payout ADD CONSTRAINT expmkt_payout_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_review_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_review (
  app_id integer DEFAULT 0 NOT NULL,
  body text,
  created integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_review_id_seq'::text) NOT NULL,
  kind character varying(16) DEFAULT 'community'::character varying NOT NULL,
  moderated_by integer DEFAULT 0 NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  rating integer DEFAULT 0 NOT NULL,
  replied integer DEFAULT 0 NOT NULL,
  reply text,
  state character varying(16) DEFAULT 'pending'::character varying NOT NULL,
  title character varying(255) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL,
  "version" character varying(64) DEFAULT ''::character varying NOT NULL
);

CREATE UNIQUE INDEX expmkt_review_user ON expmkt_review USING btree ( app_id, user_id, kind );
CREATE INDEX expmkt_review_app ON expmkt_review USING btree ( app_id, kind, state );
ALTER TABLE ONLY expmkt_review ADD CONSTRAINT expmkt_review_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_invoice_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_invoice (
  buyer_id integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  currency character varying(3) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmkt_invoice_id_seq'::text) NOT NULL,
  invoice_no character varying(64) DEFAULT ''::character varying NOT NULL,
  issued integer DEFAULT 0 NOT NULL,
  issuer text,
  kind character varying(16) DEFAULT 'sale'::character varying NOT NULL,
  line_items text,
  net integer DEFAULT 0 NOT NULL,
  payout_id integer DEFAULT 0 NOT NULL,
  purchase_id integer DEFAULT 0 NOT NULL,
  recipient text,
  seller_id integer DEFAULT 0 NOT NULL,
  store character varying(32) DEFAULT ''::character varying NOT NULL,
  tax integer DEFAULT 0 NOT NULL,
  total integer DEFAULT 0 NOT NULL
);

CREATE UNIQUE INDEX expmkt_invoice_no ON expmkt_invoice USING btree ( store, invoice_no );
CREATE INDEX expmkt_invoice_buyer ON expmkt_invoice USING btree ( buyer_id );
CREATE INDEX expmkt_invoice_seller ON expmkt_invoice USING btree ( seller_id );
ALTER TABLE ONLY expmkt_invoice ADD CONSTRAINT expmkt_invoice_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_strike_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_strike (
  app_id integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  created_by integer DEFAULT 0 NOT NULL,
  expires integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_strike_id_seq'::text) NOT NULL,
  note character varying(1000) DEFAULT ''::character varying NOT NULL,
  reason_type character varying(32) DEFAULT ''::character varying NOT NULL,
  seller_id integer DEFAULT 0 NOT NULL
);

CREATE INDEX expmkt_strike_seller ON expmkt_strike USING btree ( seller_id );
ALTER TABLE ONLY expmkt_strike ADD CONSTRAINT expmkt_strike_pkey PRIMARY KEY ( id );
CREATE TABLE IF NOT EXISTS expmkt_stat (
  app_id integer DEFAULT 0 NOT NULL,
  checkouts integer DEFAULT 0 NOT NULL,
  day_key integer DEFAULT 0 NOT NULL,
  downloads integer DEFAULT 0 NOT NULL,
  purchases integer DEFAULT 0 NOT NULL,
  views integer DEFAULT 0 NOT NULL
);

ALTER TABLE ONLY expmkt_stat ADD CONSTRAINT expmkt_stat_pkey PRIMARY KEY ( app_id, day_key );
CREATE SEQUENCE IF NOT EXISTS expmkt_mail_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_mail (
  attempts integer DEFAULT 0 NOT NULL,
  body text,
  created integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_mail_id_seq'::text) NOT NULL,
  is_sensitive integer DEFAULT 0 NOT NULL,
  job_id integer DEFAULT 0 NOT NULL,
  last_error character varying(500) DEFAULT ''::character varying NOT NULL,
  recipient character varying(255) DEFAULT ''::character varying NOT NULL,
  sent integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT 'queued'::character varying NOT NULL,
  subject character varying(255) DEFAULT ''::character varying NOT NULL
);

CREATE INDEX expmkt_mail_state ON expmkt_mail USING btree ( state, created );
ALTER TABLE ONLY expmkt_mail ADD CONSTRAINT expmkt_mail_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_vatcheck_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_vatcheck (
  checked integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmkt_vatcheck_id_seq'::text) NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT ''::character varying NOT NULL,
  vat_id character varying(32) DEFAULT ''::character varying NOT NULL
);

CREATE UNIQUE INDEX expmkt_vatcheck_id ON expmkt_vatcheck USING btree ( vat_id );
ALTER TABLE ONLY expmkt_vatcheck ADD CONSTRAINT expmkt_vatcheck_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expmkt_event_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expmkt_event (
  app_id integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  data character varying(1000) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmkt_event_id_seq'::text) NOT NULL,
  ip_hash character varying(64) DEFAULT ''::character varying NOT NULL,
  ref_id integer DEFAULT 0 NOT NULL,
  seller_id integer DEFAULT 0 NOT NULL,
  "type" character varying(32) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);

CREATE INDEX expmkt_event_type ON expmkt_event USING btree ( "type", created );
CREATE INDEX expmkt_event_ref ON expmkt_event USING btree ( ref_id, "type" );
ALTER TABLE ONLY expmkt_event ADD CONSTRAINT expmkt_event_pkey PRIMARY KEY ( id );
