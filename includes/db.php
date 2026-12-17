<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Database rules. Every query is written as $wpdb->prepare() with a literal SQL string, right where it runs, so the
 * WordPress.org checks can see it is prepared (a shared query wrapper hides that from them). Tables come only from the
 * fixed list below and go in as %i identifiers: $wpdb->prepare('SELECT hits FROM %i WHERE k = %s', tbl('rate_limits'), $key).
 * Inserts and updates use $wpdb->insert(), update() and delete() with formats. Sort columns come from fixed lists.
 * Standard SQL only (no isolation levels or other MySQL-only statements), so WordPress Playground's SQLite works.
 */

const TABLES = ['audit', 'rate_limits', 'applications', 'files', 'notes', 'messages'];

/** Full table name, for a table from the fixed list only. */
function tbl(string $name): string
{
    global $wpdb;
    if (!in_array($name, TABLES, true)) throw new \InvalidArgumentException('Unknown table.');
    return $wpdb->prefix . 'gccareers_' . $name;
}
