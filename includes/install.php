<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

const OPT_DB_VERSION = 'gccareers_db_version';
const OPT_SETTINGS = 'gccareers_settings';
const OPT_FLUSH = 'gccareers_flush_rewrite';

/** Settings with their defaults. Every value is checked again where it is used. */
function settings(): array
{
    $saved = get_option(OPT_SETTINGS, []);
    return (is_array($saved) ? $saved : []) + [
        'company_name' => '',
        'logo_id' => 0,
        'notify_email' => '',
        'retention_months' => 12, // stored for automatic deletion (planned); not shown or promised until it is built
        'accent' => '',
        'delete_data' => 0,
        'setup_done' => 0,
        'careers_page' => 0,
        'consent_text' => '',
        'resume_max_mb' => 5,
        'reject_delay' => 1,
        'templates' => [],
    ];
}

/** The tables, in dbDelta's format. */
function schema(): array
{
    global $wpdb;
    $cs = $wpdb->get_charset_collate();
    $p = $wpdb->prefix . 'gccareers_';
    return [
        "CREATE TABLE {$p}audit (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(64) NOT NULL,
  object_type varchar(32) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  details text NULL,
  ip varchar(45) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY object (object_type,object_id),
  KEY created_at (created_at)
) $cs;",
        "CREATE TABLE {$p}applications (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  job_id bigint(20) unsigned NOT NULL,
  ref varchar(9) NOT NULL,
  name varchar(120) NOT NULL,
  email varchar(254) NOT NULL,
  phone varchar(40) NOT NULL DEFAULT '',
  answers longtext NULL,
  stage varchar(20) NOT NULL DEFAULT 'new',
  review tinyint(1) NOT NULL DEFAULT 0,
  knockout tinyint(1) NOT NULL DEFAULT 0,
  duplicate_of bigint(20) unsigned NOT NULL DEFAULT 0,
  rating tinyint(1) NOT NULL DEFAULT 0,
  outcome_sent tinyint(1) NOT NULL DEFAULT 0,
  token_hash char(64) NOT NULL,
  erase_hash char(64) NOT NULL DEFAULT '',
  erase_expires int(10) unsigned NOT NULL DEFAULT 0,
  consent_text text NULL,
  consent_at datetime NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  delete_after date NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token_hash (token_hash),
  UNIQUE KEY ref (ref),
  KEY job_stage (job_id,stage),
  KEY email (email(100))
) $cs;",
        "CREATE TABLE {$p}files (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  application_id bigint(20) unsigned NOT NULL DEFAULT 0,
  job_id bigint(20) unsigned NOT NULL DEFAULT 0,
  keep_hash char(64) NOT NULL DEFAULT '',
  file_name varchar(64) NOT NULL,
  original varchar(100) NOT NULL DEFAULT '',
  size int(10) unsigned NOT NULL DEFAULT 0,
  sha256 char(64) NOT NULL,
  encrypted tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY application_id (application_id),
  KEY keep_hash (keep_hash)
) $cs;",
        "CREATE TABLE {$p}notes (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  application_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  body text NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY application_id (application_id)
) $cs;",
        "CREATE TABLE {$p}messages (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  application_id bigint(20) unsigned NOT NULL,
  kind varchar(20) NOT NULL,
  to_email varchar(254) NOT NULL DEFAULT '',
  subject varchar(200) NOT NULL DEFAULT '',
  body text NULL,
  status varchar(10) NOT NULL,
  send_after int(10) unsigned NOT NULL DEFAULT 0,
  sent_at datetime NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY application_id (application_id),
  KEY status_due (status,send_after)
) $cs;",
        "CREATE TABLE {$p}rate_limits (
  k char(64) NOT NULL,
  hits int(10) unsigned NOT NULL DEFAULT 0,
  window_start int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (k)
) $cs;",
    ];
}

/** Activation, and every update that raises GCCAREERS_DB_VERSION. */
function install(): void
{
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta(schema());
    ensure_roles();
    if (!wp_next_scheduled(CRON_DAILY)) wp_schedule_event(time() + 300, 'daily', CRON_DAILY);
    if (!wp_next_scheduled(CRON_HOURLY)) wp_schedule_event(time() + 600, 'hourly', CRON_HOURLY);
    update_option(OPT_FLUSH, 1, false); // job and status addresses: rebuilt on the next request, once they are registered
    update_option(OPT_DB_VERSION, GCCAREERS_DB_VERSION, false);
}

/** Deactivation: stop the daily task. Data, roles and settings stay. */
function deactivate(): void
{
    wp_clear_scheduled_hook(CRON_DAILY);
    wp_clear_scheduled_hook(CRON_HOURLY);
    flush_rewrite_rules();
}

add_action('init', function (): void {
    if (!get_option(OPT_FLUSH)) return;
    delete_option(OPT_FLUSH);
    flush_rewrite_rules();
}, 99);

// Database steps run once, on the first admin page after an update.
add_action('admin_init', function (): void {
    if ((int)get_option(OPT_DB_VERSION, 0) < GCCAREERS_DB_VERSION) install();
});
