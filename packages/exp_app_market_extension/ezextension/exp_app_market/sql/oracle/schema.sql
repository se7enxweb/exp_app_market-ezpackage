-- exp_app_market: the tables expmkt_seller, expmkt_app, expmkt_purchase, expmkt_license, expmkt_refund, expmkt_payout, expmkt_review, expmkt_invoice, expmkt_strike, expmkt_stat, expmkt_mail, expmkt_vatcheck, expmkt_event (oracle).
-- Generated from expAppMarketSchema::definition() by bin/php/install-schema.php --write-files with the kernel's
-- schema handler; ./console ext:exp_app_market:install-schema creates the same tables in a running installation.

BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_seller';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_seller (
  address VARCHAR2(1000),
  commission_override INTEGER DEFAULT 0 NOT NULL,
  commission_set INTEGER DEFAULT 0 NOT NULL,
  country VARCHAR2(2),
  created INTEGER DEFAULT 0 NOT NULL,
  email VARCHAR2(255),
  holdback_percent INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  invite_expires INTEGER DEFAULT 0 NOT NULL,
  invite_hash VARCHAR2(64),
  invoice_prefix VARCHAR2(16),
  invoice_seq INTEGER DEFAULT 0 NOT NULL,
  legal_name VARCHAR2(255),
  modified INTEGER DEFAULT 0 NOT NULL,
  partner_checked INTEGER DEFAULT 0 NOT NULL,
  partner_level VARCHAR2(32),
  partner_until INTEGER DEFAULT 0 NOT NULL,
  partner_waived INTEGER DEFAULT 0 NOT NULL,
  payout_account VARCHAR2(255),
  payout_method VARCHAR2(16),
  payout_verified INTEGER DEFAULT 0 NOT NULL,
  provisional INTEGER DEFAULT 0 NOT NULL,
  score INTEGER DEFAULT 0 NOT NULL,
  score_data CLOB,
  state VARCHAR2(16) DEFAULT 'pending',
  store VARCHAR2(32),
  strikes INTEGER DEFAULT 0 NOT NULL,
  stripe_checked INTEGER DEFAULT 0 NOT NULL,
  stripe_state VARCHAR2(16),
  support_email VARCHAR2(255),
  tax_id VARCHAR2(64),
  tax_rules CLOB,
  terms_accepted INTEGER DEFAULT 0 NOT NULL,
  terms_version VARCHAR2(32),
  user_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_seller_id_tr
BEFORE INSERT ON expmkt_seller FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_seller.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_seller_state ON expmkt_seller ( store, state );
CREATE UNIQUE INDEX expmkt_seller_user ON expmkt_seller ( store, user_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_app';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_app (
  billing_interval VARCHAR2(8),
  bundle CLOB,
  compat CLOB,
  coupons CLOB,
  created INTEGER DEFAULT 0 NOT NULL,
  currency VARCHAR2(3) DEFAULT 'USD',
  description CLOB,
  description_de CLOB,
  featured INTEGER DEFAULT 0 NOT NULL,
  guarantee CLOB,
  hidden_reason VARCHAR2(255),
  id INTEGER NOT NULL,
  listed INTEGER DEFAULT 0 NOT NULL,
  major_version INTEGER DEFAULT 0 NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  package_name VARCHAR2(191),
  price INTEGER DEFAULT 0 NOT NULL,
  pricing_model VARCHAR2(16) DEFAULT 'one_time',
  private_source INTEGER DEFAULT 0 NOT NULL,
  review_state VARCHAR2(16) DEFAULT 'none',
  reviewed INTEGER DEFAULT 0 NOT NULL,
  reviewed_version VARCHAR2(64),
  sale_price INTEGER DEFAULT 0 NOT NULL,
  sale_until INTEGER DEFAULT 0 NOT NULL,
  screenshots CLOB,
  security_days INTEGER DEFAULT 0 NOT NULL,
  seller_id INTEGER DEFAULT 0 NOT NULL,
  slug VARCHAR2(191),
  source_url VARCHAR2(500),
  state VARCHAR2(16) DEFAULT 'draft',
  store VARCHAR2(32),
  summary VARCHAR2(500),
  summary_de VARCHAR2(500),
  support_channel VARCHAR2(255),
  support_hours INTEGER DEFAULT 0 NOT NULL,
  tiers CLOB,
  title VARCHAR2(255),
  trial_days INTEGER DEFAULT 0 NOT NULL,
  upgrade_percent INTEGER DEFAULT 0 NOT NULL,
  upgrade_policy VARCHAR2(16) DEFAULT 'free',
  warranty_days INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_app_id_tr
BEFORE INSERT ON expmkt_app FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_app.nextval INTO :new.id FROM dual;
END;
/

CREATE UNIQUE INDEX expmkt_app_pkg ON expmkt_app ( store, package_name );
CREATE INDEX expmkt_app_seller ON expmkt_app ( seller_id );
CREATE INDEX expmkt_app_slug ON expmkt_app ( store, slug );
CREATE INDEX expmkt_app_state ON expmkt_app ( store, state );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_purchase';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_purchase (
  app_id INTEGER DEFAULT 0 NOT NULL,
  buyer_country VARCHAR2(2),
  buyer_id INTEGER DEFAULT 0 NOT NULL,
  claim_box VARCHAR2(500),
  claim_hash VARCHAR2(64),
  coin VARCHAR2(16),
  coin_address VARCHAR2(64),
  coin_amount VARCHAR2(64),
  commission INTEGER DEFAULT 0 NOT NULL,
  commission_rate INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  currency VARCHAR2(3),
  discount INTEGER DEFAULT 0 NOT NULL,
  fee INTEGER DEFAULT 0 NOT NULL,
  gross INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  invoice_id INTEGER DEFAULT 0 NOT NULL,
  kind VARCHAR2(16) DEFAULT 'purchase',
  license_id INTEGER DEFAULT 0 NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  order_id INTEGER DEFAULT 0 NOT NULL,
  paid INTEGER DEFAULT 0 NOT NULL,
  payment_ref VARCHAR2(191),
  period_end INTEGER DEFAULT 0 NOT NULL,
  period_start INTEGER DEFAULT 0 NOT NULL,
  price INTEGER DEFAULT 0 NOT NULL,
  provider VARCHAR2(16),
  provider_ref VARCHAR2(191),
  provider_sub VARCHAR2(191),
  refunded INTEGER DEFAULT 0 NOT NULL,
  refunded_amount INTEGER DEFAULT 0 NOT NULL,
  return_url VARCHAR2(500),
  seller_id INTEGER DEFAULT 0 NOT NULL,
  seller_net INTEGER DEFAULT 0 NOT NULL,
  state VARCHAR2(16) DEFAULT 'pending',
  store VARCHAR2(32),
  tax INTEGER DEFAULT 0 NOT NULL,
  tax_label VARCHAR2(64),
  tax_rate INTEGER DEFAULT 0 NOT NULL,
  tier VARCHAR2(64),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_purchase_id_tr
BEFORE INSERT ON expmkt_purchase FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_purchase.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_purchase_app ON expmkt_purchase ( app_id );
CREATE INDEX expmkt_purchase_buyer ON expmkt_purchase ( buyer_id );
CREATE INDEX expmkt_purchase_ref ON expmkt_purchase ( provider, provider_ref );
CREATE INDEX expmkt_purchase_seller ON expmkt_purchase ( seller_id, paid );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_license';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_license (
  app_id INTEGER DEFAULT 0 NOT NULL,
  auto_renew INTEGER DEFAULT 0 NOT NULL,
  billing_interval VARCHAR2(8),
  buyer_id INTEGER DEFAULT 0 NOT NULL,
  cancel_at_end INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  escrow INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  key_prefix VARCHAR2(16),
  key_ref VARCHAR2(64),
  kind VARCHAR2(16) DEFAULT 'lifetime',
  max_major INTEGER DEFAULT 0 NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  period_end INTEGER DEFAULT 0 NOT NULL,
  provider VARCHAR2(16),
  provider_sub VARCHAR2(191),
  purchase_id INTEGER DEFAULT 0 NOT NULL,
  registry VARCHAR2(255),
  reminded INTEGER DEFAULT 0 NOT NULL,
  revoke_reason VARCHAR2(255),
  revoked INTEGER DEFAULT 0 NOT NULL,
  state VARCHAR2(16) DEFAULT 'active',
  store VARCHAR2(32),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_license_id_tr
BEFORE INSERT ON expmkt_license FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_license.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_license_app ON expmkt_license ( app_id );
CREATE INDEX expmkt_license_buyer ON expmkt_license ( buyer_id );
CREATE INDEX expmkt_license_period ON expmkt_license ( state, period_end );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_refund';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_refund (
  amount INTEGER DEFAULT 0 NOT NULL,
  buyer_id INTEGER DEFAULT 0 NOT NULL,
  coin_amount VARCHAR2(64),
  created INTEGER DEFAULT 0 NOT NULL,
  decided INTEGER DEFAULT 0 NOT NULL,
  decided_by INTEGER DEFAULT 0 NOT NULL,
  decision_note VARCHAR2(1000),
  id INTEGER NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  provider_ref VARCHAR2(191),
  purchase_id INTEGER DEFAULT 0 NOT NULL,
  reason VARCHAR2(1000),
  reason_type VARCHAR2(32),
  refund_address VARCHAR2(64),
  seller_due INTEGER DEFAULT 0 NOT NULL,
  seller_id INTEGER DEFAULT 0 NOT NULL,
  state VARCHAR2(16) DEFAULT 'requested',
  ticket_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_refund_id_tr
BEFORE INSERT ON expmkt_refund FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_refund.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_refund_due ON expmkt_refund ( state, seller_due );
CREATE INDEX expmkt_refund_purchase ON expmkt_refund ( purchase_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_payout';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_payout (
  commission INTEGER DEFAULT 0 NOT NULL,
  commission_inv INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  currency VARCHAR2(3),
  fees INTEGER DEFAULT 0 NOT NULL,
  gross INTEGER DEFAULT 0 NOT NULL,
  held_until INTEGER DEFAULT 0 NOT NULL,
  holdback INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  method VARCHAR2(16),
  modified INTEGER DEFAULT 0 NOT NULL,
  net INTEGER DEFAULT 0 NOT NULL,
  paid INTEGER DEFAULT 0 NOT NULL,
  payable INTEGER DEFAULT 0 NOT NULL,
  period_key VARCHAR2(16),
  provider_ref VARCHAR2(191),
  refunds INTEGER DEFAULT 0 NOT NULL,
  released INTEGER DEFAULT 0 NOT NULL,
  seller_id INTEGER DEFAULT 0 NOT NULL,
  state VARCHAR2(16) DEFAULT 'open',
  store VARCHAR2(32),
  tax INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_payout_id_tr
BEFORE INSERT ON expmkt_payout FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_payout.nextval INTO :new.id FROM dual;
END;
/

CREATE UNIQUE INDEX expmkt_payout_period ON expmkt_payout ( seller_id, period_key, currency );
CREATE INDEX expmkt_payout_state ON expmkt_payout ( state, held_until );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_review';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_review (
  app_id INTEGER DEFAULT 0 NOT NULL,
  body CLOB,
  created INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  kind VARCHAR2(16) DEFAULT 'community',
  moderated_by INTEGER DEFAULT 0 NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  rating INTEGER DEFAULT 0 NOT NULL,
  replied INTEGER DEFAULT 0 NOT NULL,
  reply CLOB,
  state VARCHAR2(16) DEFAULT 'pending',
  title VARCHAR2(255),
  user_id INTEGER DEFAULT 0 NOT NULL,
  version VARCHAR2(64),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_review_id_tr
BEFORE INSERT ON expmkt_review FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_review.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_review_app ON expmkt_review ( app_id, kind, state );
CREATE UNIQUE INDEX expmkt_review_user ON expmkt_review ( app_id, user_id, kind );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_invoice';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_invoice (
  buyer_id INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  currency VARCHAR2(3),
  id INTEGER NOT NULL,
  invoice_no VARCHAR2(64),
  issued INTEGER DEFAULT 0 NOT NULL,
  issuer CLOB,
  kind VARCHAR2(16) DEFAULT 'sale',
  line_items CLOB,
  net INTEGER DEFAULT 0 NOT NULL,
  payout_id INTEGER DEFAULT 0 NOT NULL,
  purchase_id INTEGER DEFAULT 0 NOT NULL,
  recipient CLOB,
  seller_id INTEGER DEFAULT 0 NOT NULL,
  store VARCHAR2(32),
  tax INTEGER DEFAULT 0 NOT NULL,
  total INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_invoice_id_tr
BEFORE INSERT ON expmkt_invoice FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_invoice.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_invoice_buyer ON expmkt_invoice ( buyer_id );
CREATE UNIQUE INDEX expmkt_invoice_no ON expmkt_invoice ( store, invoice_no );
CREATE INDEX expmkt_invoice_seller ON expmkt_invoice ( seller_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_strike';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_strike (
  app_id INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  created_by INTEGER DEFAULT 0 NOT NULL,
  expires INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  note VARCHAR2(1000),
  reason_type VARCHAR2(32),
  seller_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_strike_id_tr
BEFORE INSERT ON expmkt_strike FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_strike.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_strike_seller ON expmkt_strike ( seller_id );
CREATE TABLE expmkt_stat (
  app_id INTEGER DEFAULT 0 NOT NULL,
  checkouts INTEGER DEFAULT 0 NOT NULL,
  day_key INTEGER DEFAULT 0 NOT NULL,
  downloads INTEGER DEFAULT 0 NOT NULL,
  purchases INTEGER DEFAULT 0 NOT NULL,
  views INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( app_id, day_key )
);

BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_mail';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_mail (
  attempts INTEGER DEFAULT 0 NOT NULL,
  body CLOB,
  created INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  is_sensitive INTEGER DEFAULT 0 NOT NULL,
  job_id INTEGER DEFAULT 0 NOT NULL,
  last_error VARCHAR2(500),
  recipient VARCHAR2(255),
  sent INTEGER DEFAULT 0 NOT NULL,
  state VARCHAR2(16) DEFAULT 'queued',
  subject VARCHAR2(255),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_mail_id_tr
BEFORE INSERT ON expmkt_mail FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_mail.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_mail_state ON expmkt_mail ( state, created );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_vatcheck';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_vatcheck (
  checked INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  state VARCHAR2(16),
  vat_id VARCHAR2(32),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_vatcheck_id_tr
BEFORE INSERT ON expmkt_vatcheck FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_vatcheck.nextval INTO :new.id FROM dual;
END;
/

CREATE UNIQUE INDEX expmkt_vatcheck_id ON expmkt_vatcheck ( vat_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expmkt_event';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expmkt_event (
  app_id INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  data VARCHAR2(1000),
  id INTEGER NOT NULL,
  ip_hash VARCHAR2(64),
  ref_id INTEGER DEFAULT 0 NOT NULL,
  seller_id INTEGER DEFAULT 0 NOT NULL,
  type VARCHAR2(32),
  user_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expmkt_event_id_tr
BEFORE INSERT ON expmkt_event FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expmkt_event.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expmkt_event_ref ON expmkt_event ( ref_id, type );
CREATE INDEX expmkt_event_type ON expmkt_event ( type, created );
