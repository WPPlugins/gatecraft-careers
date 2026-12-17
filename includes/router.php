<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * One route table per side: [method, pattern, handler, capability, access]. A null capability means public, on purpose.
 * access (optional) names a function that gets the {id} and answers whether this user may reach that record, such as
 * an application of a job they are not on the hiring team of; a no is a 404, so ids cannot be probed.
 * dispatch() checks every request once before the handler runs: the nonce and the origin on every POST, then the
 * capability. Handlers check the nonce and the capability again themselves, visibly, as the first lines.
 * Only {id} and {token} parts reach a handler, from fixed patterns.
 */
const ROUTE_PARAMS = [
    '{id}' => '(\d{1,10})',
    '{token}' => '([a-f0-9]{64})',
];

function route_regex(string $pattern): string
{
    return '#^' . strtr(preg_quote($pattern, '#'), [preg_quote('{id}', '#') => ROUTE_PARAMS['{id}'], preg_quote('{token}', '#') => ROUTE_PARAMS['{token}']]) . '$#';
}

function route_known(array $routes, string $method, string $path): bool
{
    foreach ($routes as $r) {
        if ($r[0] === $method && preg_match(route_regex($r[1]), $path)) return true;
    }
    return false;
}

/** Stop the request with a plain message. */
function abort(int $code, string $message = ''): never
{
    wp_die(esc_html($message !== '' ? $message : __('Something went wrong.', 'gatecraft-careers')), '', ['response' => absint($code), 'back_link' => true]);
    exit;
}

function abort_expired(): never
{
    abort(403, __('This form has expired. Go back, reload the page and try again.', 'gatecraft-careers'));
}

/** A cross-site POST is refused by its Origin header when the browser sends one. */
function origin_ok(): bool
{
    $origin = server('HTTP_ORIGIN');
    if ($origin === '' || $origin === 'null') return true;
    $o = wp_parse_url($origin);
    foreach ([home_url(), admin_url(), site_url()] as $u) {
        $b = wp_parse_url($u);
        if (($o['host'] ?? '') === ($b['host'] ?? '') && ($o['scheme'] ?? '') === ($b['scheme'] ?? '') && ($o['port'] ?? null) === ($b['port'] ?? null)) return true;
    }
    return false;
}

function dispatch(array $routes, string $path): void
{
    $method = method();
    $allowed = [];
    foreach ($routes as $route) {
        [$m, $pattern, $handler, $cap] = $route;
        if (!preg_match(route_regex($pattern), $path, $mm)) continue;
        if ($m !== $method) { $allowed[] = $m; continue; }
        if ($method === 'POST') {
            if (!nonce_ok()) abort_expired();
            if (!origin_ok()) abort(403, __('This request came from another site and was refused.', 'gatecraft-careers'));
        }
        if ($cap !== null && !current_user_can($cap)) abort(403, __('Your account does not have access to this page.', 'gatecraft-careers'));
        preg_match_all('/\{([a-z]+)\}/', $pattern, $names);
        $args = [];
        foreach (array_slice($mm, 1) as $i => $v) $args[] = ($names[1][$i] ?? '') === 'id' ? (int)$v : $v;
        if (!empty($route[4]) && !(__NAMESPACE__ . '\\' . $route[4])(...$args)) abort(404, __('We could not find that page.', 'gatecraft-careers'));
        (__NAMESPACE__ . '\\' . $handler)(...$args);
        return;
    }
    if ($allowed) {
        if (!headers_sent()) header('Allow: ' . implode(', ', array_unique($allowed)));
        abort(405, __('That action is not allowed here.', 'gatecraft-careers'));
    }
    abort(404, __('We could not find that page.', 'gatecraft-careers'));
}
