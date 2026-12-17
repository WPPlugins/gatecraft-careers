<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/**
 * The visitor's address. REMOTE_ADDR only, unless GCCAREERS_TRUSTED_PROXIES in wp-config.php names the proxies in
 * front of the site (addresses or ranges, comma separated). X-Forwarded-For is never trusted otherwise.
 */
function client_ip(): string
{
    $ip = server('REMOTE_ADDR');
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return '0.0.0.0';
    $trusted = defined('GCCAREERS_TRUSTED_PROXIES') ? array_filter(array_map('trim', explode(',', (string)GCCAREERS_TRUSTED_PROXIES))) : [];
    if ($trusted && ip_in_list($ip, $trusted) && server('HTTP_X_FORWARDED_FOR') !== '') {
        // Walk back from the nearest hop and stop at the first address that is not one of our proxies.
        // Addresses further left can be set by the visitor.
        foreach (array_slice(array_reverse(array_map('trim', explode(',', server('HTTP_X_FORWARDED_FOR')))), 0, 10) as $hop) {
            if (!filter_var($hop, FILTER_VALIDATE_IP)) break;
            $ip = $hop;
            if (!ip_in_list($hop, $trusted)) break;
        }
    }
    return $ip;
}

/** True when $ip is in the list of addresses and ranges (10.0.0.0/8, 2001:db8::/32). */
function ip_in_list(string $ip, array $list): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
    $ipb = (string)inet_pton($ip);
    foreach ($list as $entry) {
        [$net, $bits] = str_contains($entry, '/') ? explode('/', $entry, 2) : [$entry, null];
        if (!filter_var($net, FILTER_VALIDATE_IP)) continue;
        $netb = (string)inet_pton($net);
        if (strlen($netb) !== strlen($ipb)) continue;
        $bits = $bits === null ? strlen($ipb) * 8 : (ctype_digit($bits) ? (int)$bits : -1);
        if ($bits < 0 || $bits > strlen($ipb) * 8) continue;
        $bytes = intdiv($bits, 8);
        $rem = $bits % 8;
        if (strncmp($ipb, $netb, $bytes) !== 0) continue;
        if ($rem === 0) return true;
        $mask = (0xFF << (8 - $rem)) & 0xFF;
        if ((ord($ipb[$bytes]) & $mask) === (ord($netb[$bytes]) & $mask)) return true;
    }
    return false;
}

/** An IPv6 address counts as its /64 network: one visitor usually holds a whole /64. */
function ip_bucket(string $ip): string
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) return $ip;
    return bin2hex(substr((string)inet_pton($ip), 0, 8)) . '::/64';
}

/** Fixed-window rate limit. False when this hit goes over $max in the current window. */
function rate_limit(string $bucket, string $id, int $max, int $window): bool
{
    global $wpdb;
    $table = tbl('rate_limits');
    $key = hash('sha256', $bucket . '|' . ip_bucket($id));
    $now = time();
    $start = $now - ($now % $window);
    // Standard SQL only: count up in the current window, or start a new one.
    if ((int)$wpdb->query($wpdb->prepare('UPDATE %i SET hits = hits + 1 WHERE k = %s AND window_start = %d', $table, $key, $start)) === 0) {
        $wpdb->delete($table, ['k' => $key], ['%s']);
        $quiet = $wpdb->suppress_errors(true);
        $inserted = $wpdb->insert($table, ['k' => $key, 'hits' => 1, 'window_start' => $start], ['%s', '%d', '%d']);
        $wpdb->suppress_errors($quiet);
        // Another request started the same window at the same moment: count this hit in it.
        if (!$inserted) $wpdb->query($wpdb->prepare('UPDATE %i SET hits = hits + 1 WHERE k = %s AND window_start = %d', $table, $key, $start));
    }
    return (int)$wpdb->get_var($wpdb->prepare('SELECT hits FROM %i WHERE k = %s', $table, $key)) <= $max;
}

/*
 * Bot protection for public forms, with no outside service: a hidden field only bots fill in, and a signed time stamp,
 * so a form sent faster than a person can fill it in, or hours later, is refused.
 */
const FORM_MIN_SECONDS = 3;
const FORM_MAX_SECONDS = 7200;

function form_sign(string $value): string
{
    return hash_hmac('sha256', 'gccareers-form|' . $value, wp_salt('nonce'));
}

/** Print the trap field and the signed time stamp, for every public form. */
function form_guard_print(): void
{
    // A form shown again after a send that passed the guard keeps its first time, so fixing one field is not "too fast".
    $stamp = method() === 'POST' ? (string)post_field('gccareers_ts', 'line', 100) : '';
    if ($stamp === '' || form_guard_error() !== '') {
        $t = (string)time();
        $stamp = $t . '.' . form_sign($t);
    }
    echo '<input type="hidden" name="gccareers_ts" value="' . esc_attr($stamp) . '">';
    echo '<div class="gccareers-trap" aria-hidden="true"><label>' . esc_html__('Leave this empty', 'gatecraft-careers') . ' <input type="text" name="gccareers_website" value="" tabindex="-1" autocomplete="off"></label></div>';
}

/** '' when the form passes, else a plain message for the visitor. */
function form_guard_error(?int $now = null): string
{
    $now ??= time();
    $retry = __('Please wait a moment and send the form again.', 'gatecraft-careers');
    if ((string)post_field('gccareers_website') !== '') return $retry;
    $stamp = (string)post_field('gccareers_ts', 'line', 100);
    if (!preg_match('/^(\d{10})\.([a-f0-9]{64})$/', $stamp, $m) || !hash_equals(form_sign($m[1]), $m[2])) return $retry;
    $age = $now - (int)$m[1];
    if ($age < FORM_MIN_SECONDS) return $retry;
    if ($age > FORM_MAX_SECONDS) return __('This form was open for too long. Please reload the page and send it again.', 'gatecraft-careers');
    return '';
}

/** A secret for private links: 64 hex characters. Only its hash is stored. */
function new_token(): string
{
    return bin2hex(random_bytes(32));
}

function token_hash(string $token): string
{
    return hash_hmac('sha256', $token, wp_salt('auth'));
}

function token_matches(string $token, string $storedHash): bool
{
    return preg_match('/^[a-f0-9]{64}$/', $token) === 1 && hash_equals($storedHash, token_hash($token));
}

/** Headers for private pages (status links, downloads): never cached, never indexed, no referrer. */
function private_headers(): void
{
    if (headers_sent()) return;
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
}

/** Write one line to the audit log. $details must never hold resume content or answers. */
function audit(string $action, string $objectType = '', int $objectId = 0, array $details = []): void
{
    global $wpdb;
    $wpdb->insert(tbl('audit'), [
        'user_id' => get_current_user_id(),
        'action' => mb_substr($action, 0, 64),
        'object_type' => mb_substr($objectType, 0, 32),
        'object_id' => $objectId,
        'details' => $details ? wp_json_encode($details, JSON_UNESCAPED_UNICODE) : null,
        'ip' => PHP_SAPI === 'cli' ? 'cli' : client_ip(),
        'created_at' => current_time('mysql', true),
    ], ['%d', '%s', '%s', '%d', '%s', '%s', '%s']);
}

/** A spreadsheet cell that cannot run as a formula. */
function csv_safe($value): string
{
    $v = (string)$value;
    return $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'" . $v : $v;
}
