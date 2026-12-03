-- exp_app_market: the tables expmkt_seller, expmkt_app, expmkt_purchase, expmkt_license, expmkt_refund, expmkt_payout, expmkt_review, expmkt_invoice, expmkt_strike, expmkt_stat, expmkt_mail, expmkt_vatcheck, expmkt_event (sqlite).
-- Generated from expAppMarketSchema::definition() by bin/php/install-schema.php --write-files with the kernel's
-- schema handler; ./console ext:exp_app_market:install-schema creates the same tables in a running installation.

CREATE TABLE expmkt_seller (
  address varchar(1000) NOT NULL DEFAULT '',
  commission_override INTEGER(11) NOT NULL DEFAULT '0',
  commission_set INTEGER(11) NOT NULL DEFAULT '0',
  country varchar(2) NOT NULL DEFAULT '',
  created INTEGER(11) NOT NULL DEFAULT '0',
  email varchar(255) NOT NULL DEFAULT '',
  holdback_percent INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  invite_expires INTEGER(11) NOT NULL DEFAULT '0',
  invite_hash varchar(64) NOT NULL DEFAULT '',
  invoice_prefix varchar(16) NOT NULL DEFAULT '',
  invoice_seq INTEGER(11) NOT NULL DEFAULT '0',
  legal_name varchar(255) NOT NULL DEFAULT '',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  partner_checked INTEGER(11) NOT NULL DEFAULT '0',
  partner_level varchar(32) NOT NULL DEFAULT '',
  partner_until INTEGER(11) NOT NULL DEFAULT '0',
  partner_waived INTEGER(11) NOT NULL DEFAULT '0',
  payout_account varchar(255) NOT NULL DEFAULT '',
  payout_method varchar(16) NOT NULL DEFAULT '',
  payout_verified INTEGER(11) NOT NULL DEFAULT '0',
  provisional INTEGER(11) NOT NULL DEFAULT '0',
  score INTEGER(11) NOT NULL DEFAULT '0',
  score_data longtext,
  state varchar(16) NOT NULL DEFAULT 'pending',
  store varchar(32) NOT NULL DEFAULT '',
  strikes INTEGER(11) NOT NULL DEFAULT '0',
  stripe_checked INTEGER(11) NOT NULL DEFAULT '0',
  stripe_state varchar(16) NOT NULL DEFAULT '',
  support_email varchar(255) NOT NULL DEFAULT '',
  tax_id varchar(64) NOT NULL DEFAULT '',
  tax_rules longtext,
  terms_accepted INTEGER(11) NOT NULL DEFAULT '0',
  terms_version varchar(32) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expmkt_seller_state ON expmkt_seller  ( store, state );
CREATE  UNIQUE INDEX expmkt_seller_user ON expmkt_seller  ( store, user_id );
CREATE TABLE expmkt_app (
  billing_interval varchar(8) NOT NULL DEFAULT '',
  bundle longtext,
  compat longtext,
  coupons longtext,
  created INTEGER(11) NOT NULL DEFAULT '0',
  currency varchar(3) NOT NULL DEFAULT 'USD',
  description longtext,
  description_de longtext,
  featured INTEGER(11) NOT NULL DEFAULT '0',
  guarantee longtext,
  hidden_reason varchar(255) NOT NULL DEFAULT '',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  listed INTEGER(11) NOT NULL DEFAULT '0',
  major_version INTEGER(11) NOT NULL DEFAULT '0',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  package_name varchar(191) NOT NULL DEFAULT '',
  price INTEGER(11) NOT NULL DEFAULT '0',
  pricing_model varchar(16) NOT NULL DEFAULT 'one_time',
  private_source INTEGER(11) NOT NULL DEFAULT '0',
  review_state varchar(16) NOT NULL DEFAULT 'none',
  reviewed INTEGER(11) NOT NULL DEFAULT '0',
  reviewed_version varchar(64) NOT NULL DEFAULT '',
  sale_price INTEGER(11) NOT NULL DEFAULT '0',
  sale_until INTEGER(11) NOT NULL DEFAULT '0',
  screenshots longtext,
  security_days INTEGER(11) NOT NULL DEFAULT '0',
  seller_id INTEGER(11) NOT NULL DEFAULT '0',
  slug varchar(191) NOT NULL DEFAULT '',
  source_url varchar(500) NOT NULL DEFAULT '',
  state varchar(16) NOT NULL DEFAULT 'draft',
  store varchar(32) NOT NULL DEFAULT '',
  summary varchar(500) NOT NULL DEFAULT '',
  summary_de varchar(500) NOT NULL DEFAULT '',
  support_channel varchar(255) NOT NULL DEFAULT '',
  support_hours INTEGER(11) NOT NULL DEFAULT '0',
  tiers longtext,
  title varchar(255) NOT NULL DEFAULT '',
  trial_days INTEGER(11) NOT NULL DEFAULT '0',
  upgrade_percent INTEGER(11) NOT NULL DEFAULT '0',
  upgrade_policy varchar(16) NOT NULL DEFAULT 'free',
  warranty_days INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  UNIQUE INDEX expmkt_app_pkg ON expmkt_app  ( store, package_name );
CREATE  INDEX expmkt_app_seller ON expmkt_app  ( seller_id );
CREATE  INDEX expmkt_app_slug ON expmkt_app  ( store, slug );
CREATE  INDEX expmkt_app_state ON expmkt_app  ( store, state );
CREATE TABLE expmkt_purchase (
  app_id INTEGER(11) NOT NULL DEFAULT '0',
  buyer_country varchar(2) NOT NULL DEFAULT '',
  buyer_id INTEGER(11) NOT NULL DEFAULT '0',
  claim_box varchar(500) NOT NULL DEFAULT '',
  claim_hash varchar(64) NOT NULL DEFAULT '',
  coin varchar(16) NOT NULL DEFAULT '',
  coin_address varchar(64) NOT NULL DEFAULT '',
  coin_amount varchar(64) NOT NULL DEFAULT '',
  commission INTEGER(11) NOT NULL DEFAULT '0',
  commission_rate INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  currency varchar(3) NOT NULL DEFAULT '',
  discount INTEGER(11) NOT NULL DEFAULT '0',
  fee INTEGER(11) NOT NULL DEFAULT '0',
  gross INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  invoice_id INTEGER(11) NOT NULL DEFAULT '0',
  kind varchar(16) NOT NULL DEFAULT 'purchase',
  license_id INTEGER(11) NOT NULL DEFAULT '0',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  order_id INTEGER(11) NOT NULL DEFAULT '0',
  paid INTEGER(11) NOT NULL DEFAULT '0',
  payment_ref varchar(191) NOT NULL DEFAULT '',
  period_end INTEGER(11) NOT NULL DEFAULT '0',
  period_start INTEGER(11) NOT NULL DEFAULT '0',
  price INTEGER(11) NOT NULL DEFAULT '0',
  provider varchar(16) NOT NULL DEFAULT '',
  provider_ref varchar(191) NOT NULL DEFAULT '',
  provider_sub varchar(191) NOT NULL DEFAULT '',
  refunded INTEGER(11) NOT NULL DEFAULT '0',
  refunded_amount INTEGER(11) NOT NULL DEFAULT '0',
  return_url varchar(500) NOT NULL DEFAULT '',
  seller_id INTEGER(11) NOT NULL DEFAULT '0',
  seller_net INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT 'pending',
  store varchar(32) NOT NULL DEFAULT '',
  tax INTEGER(11) NOT NULL DEFAULT '0',
  tax_label varchar(64) NOT NULL DEFAULT '',
  tax_rate INTEGER(11) NOT NULL DEFAULT '0',
  tier varchar(64) NOT NULL DEFAULT ''
);

CREATE  INDEX expmkt_purchase_app ON expmkt_purchase  ( app_id );
CREATE  INDEX expmkt_purchase_buyer ON expmkt_purchase  ( buyer_id );
CREATE  INDEX expmkt_purchase_ref ON expmkt_purchase  ( provider, provider_ref );
CREATE  INDEX expmkt_purchase_seller ON expmkt_purchase  ( seller_id, paid );
CREATE TABLE expmkt_license (
  app_id INTEGER(11) NOT NULL DEFAULT '0',
  auto_renew INTEGER(11) NOT NULL DEFAULT '0',
  billing_interval varchar(8) NOT NULL DEFAULT '',
  buyer_id INTEGER(11) NOT NULL DEFAULT '0',
  cancel_at_end INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  escrow INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  key_prefix varchar(16) NOT NULL DEFAULT '',
  key_ref varchar(64) NOT NULL DEFAULT '',
  kind varchar(16) NOT NULL DEFAULT 'lifetime',
  max_major INTEGER(11) NOT NULL DEFAULT '0',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  period_end INTEGER(11) NOT NULL DEFAULT '0',
  provider varchar(16) NOT NULL DEFAULT '',
  provider_sub varchar(191) NOT NULL DEFAULT '',
  purchase_id INTEGER(11) NOT NULL DEFAULT '0',
  registry varchar(255) NOT NULL DEFAULT '',
  reminded INTEGER(11) NOT NULL DEFAULT '0',
  revoke_reason varchar(255) NOT NULL DEFAULT '',
  revoked INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT 'active',
  store varchar(32) NOT NULL DEFAULT ''
);

CREATE  INDEX expmkt_license_app ON expmkt_license  ( app_id );
CREATE  INDEX expmkt_license_buyer ON expmkt_license  ( buyer_id );
CREATE  INDEX expmkt_license_period ON expmkt_license  ( state, period_end );
CREATE TABLE expmkt_refund (
  amount INTEGER(11) NOT NULL DEFAULT '0',
  buyer_id INTEGER(11) NOT NULL DEFAULT '0',
  coin_amount varchar(64) NOT NULL DEFAULT '',
  created INTEGER(11) NOT NULL DEFAULT '0',
  decided INTEGER(11) NOT NULL DEFAULT '0',
  decided_by INTEGER(11) NOT NULL DEFAULT '0',
  decision_note varchar(1000) NOT NULL DEFAULT '',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  modified INTEGER(11) NOT NULL DEFAULT '0',
  provider_ref varchar(191) NOT NULL DEFAULT '',
  purchase_id INTEGER(11) NOT NULL DEFAULT '0',
  reason varchar(1000) NOT NULL DEFAULT '',
  reason_type varchar(32) NOT NULL DEFAULT '',
  refund_address varchar(64) NOT NULL DEFAULT '',
  seller_due INTEGER(11) NOT NULL DEFAULT '0',
  seller_id INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT 'requested',
  ticket_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expmkt_refund_due ON expmkt_refund  ( state, seller_due );
CREATE  INDEX expmkt_refund_purchase ON expmkt_refund  ( purchase_id );
CREATE TABLE expmkt_payout (
  commission INTEGER(11) NOT NULL DEFAULT '0',
  commission_inv INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  currency varchar(3) NOT NULL DEFAULT '',
  fees INTEGER(11) NOT NULL DEFAULT '0',
  gross INTEGER(11) NOT NULL DEFAULT '0',
  held_until INTEGER(11) NOT NULL DEFAULT '0',
  holdback INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  method varchar(16) NOT NULL DEFAULT '',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  net INTEGER(11) NOT NULL DEFAULT '0',
  paid INTEGER(11) NOT NULL DEFAULT '0',
  payable INTEGER(11) NOT NULL DEFAULT '0',
  period_key varchar(16) NOT NULL DEFAULT '',
  provider_ref varchar(191) NOT NULL DEFAULT '',
  refunds INTEGER(11) NOT NULL DEFAULT '0',
  released INTEGER(11) NOT NULL DEFAULT '0',
  seller_id INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT 'open',
  store varchar(32) NOT NULL DEFAULT '',
  tax INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  UNIQUE INDEX expmkt_payout_period ON expmkt_payout  ( seller_id, period_key, currency );
CREATE  INDEX expmkt_payout_state ON expmkt_payout  ( state, held_until );
CREATE TABLE expmkt_review (
  app_id INTEGER(11) NOT NULL DEFAULT '0',
  body longtext,
  created INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  kind varchar(16) NOT NULL DEFAULT 'community',
  moderated_by INTEGER(11) NOT NULL DEFAULT '0',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  rating INTEGER(11) NOT NULL DEFAULT '0',
  replied INTEGER(11) NOT NULL DEFAULT '0',
  reply longtext,
  state varchar(16) NOT NULL DEFAULT 'pending',
  title varchar(255) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0',
  version varchar(64) NOT NULL DEFAULT ''
);

CREATE  INDEX expmkt_review_app ON expmkt_review  ( app_id, kind, state );
CREATE  UNIQUE INDEX expmkt_review_user ON expmkt_review  ( app_id, user_id, kind );
CREATE TABLE expmkt_invoice (
  buyer_id INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  currency varchar(3) NOT NULL DEFAULT '',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  invoice_no varchar(64) NOT NULL DEFAULT '',
  issued INTEGER(11) NOT NULL DEFAULT '0',
  issuer longtext,
  kind varchar(16) NOT NULL DEFAULT 'sale',
  line_items longtext,
  net INTEGER(11) NOT NULL DEFAULT '0',
  payout_id INTEGER(11) NOT NULL DEFAULT '0',
  purchase_id INTEGER(11) NOT NULL DEFAULT '0',
  recipient longtext,
  seller_id INTEGER(11) NOT NULL DEFAULT '0',
  store varchar(32) NOT NULL DEFAULT '',
  tax INTEGER(11) NOT NULL DEFAULT '0',
  total INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expmkt_invoice_buyer ON expmkt_invoice  ( buyer_id );
CREATE  UNIQUE INDEX expmkt_invoice_no ON expmkt_invoice  ( store, invoice_no );
CREATE  INDEX expmkt_invoice_seller ON expmkt_invoice  ( seller_id );
CREATE TABLE expmkt_strike (
  app_id INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  created_by INTEGER(11) NOT NULL DEFAULT '0',
  expires INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  note varchar(1000) NOT NULL DEFAULT '',
  reason_type varchar(32) NOT NULL DEFAULT '',
  seller_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expmkt_strike_seller ON expmkt_strike  ( seller_id );
CREATE TABLE expmkt_stat (
  app_id INTEGER(11) NOT NULL DEFAULT '0',
  checkouts INTEGER(11) NOT NULL DEFAULT '0',
  day_key INTEGER(11) NOT NULL DEFAULT '0',
  downloads INTEGER(11) NOT NULL DEFAULT '0',
  purchases INTEGER(11) NOT NULL DEFAULT '0',
  views INTEGER(11) NOT NULL DEFAULT '0',
  PRIMARY KEY ( app_id, day_key )
);

CREATE TABLE expmkt_mail (
  attempts INTEGER(11) NOT NULL DEFAULT '0',
  body longtext,
  created INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  is_sensitive INTEGER(11) NOT NULL DEFAULT '0',
  job_id INTEGER(11) NOT NULL DEFAULT '0',
  last_error varchar(500) NOT NULL DEFAULT '',
  recipient varchar(255) NOT NULL DEFAULT '',
  sent INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT 'queued',
  subject varchar(255) NOT NULL DEFAULT ''
);

CREATE  INDEX expmkt_mail_state ON expmkt_mail  ( state, created );
CREATE TABLE expmkt_vatcheck (
  checked INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  modified INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT '',
  vat_id varchar(32) NOT NULL DEFAULT ''
);

CREATE  UNIQUE INDEX expmkt_vatcheck_id ON expmkt_vatcheck  ( vat_id );
CREATE TABLE expmkt_event (
  app_id INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  data varchar(1000) NOT NULL DEFAULT '',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ip_hash varchar(64) NOT NULL DEFAULT '',
  ref_id INTEGER(11) NOT NULL DEFAULT '0',
  seller_id INTEGER(11) NOT NULL DEFAULT '0',
  type varchar(32) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expmkt_event_ref ON expmkt_event  ( ref_id, type );
CREATE  INDEX expmkt_event_type ON expmkt_event  ( type, created );
