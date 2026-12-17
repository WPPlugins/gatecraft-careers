<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/** Admin routes: [method, path, handler, capability]. Paths are relative to the plugin's admin area. */
function admin_routes(): array
{
    return [
        ['GET', '/', 'admin_overview', CAP_RECRUIT],
        ['GET', '/settings', 'admin_settings', CAP_MANAGE],
        ['POST', '/settings', 'admin_settings_save', CAP_MANAGE],
        ['GET', '/activity', 'admin_activity', CAP_MANAGE],
        ['GET', '/setup', 'admin_setup', CAP_MANAGE],
        ['POST', '/setup', 'admin_setup_save', CAP_MANAGE],
        ['GET', '/jobs/{id}/duplicate', 'admin_duplicate', CAP_MANAGE],
        ['POST', '/jobs/{id}/duplicate', 'admin_duplicate_save', CAP_MANAGE],
        ['GET', '/applications', 'admin_inbox', CAP_RECRUIT],
        ['GET', '/board', 'admin_board', CAP_RECRUIT],
        ['GET', '/applications/{id}', 'admin_application', CAP_RECRUIT, 'application_access'],
        ['POST', '/applications/{id}/resume', 'admin_resume', CAP_RECRUIT, 'application_access'],
        ['GET', '/applications/{id}/move', 'admin_move_form', CAP_RECRUIT, 'application_access'],
        ['POST', '/applications/{id}/move', 'admin_move', CAP_RECRUIT, 'application_access'],
        ['GET', '/applications/{id}/reopen', 'admin_reopen_form', CAP_MANAGE, 'application_access'],
        ['POST', '/applications/{id}/reopen', 'admin_reopen', CAP_MANAGE, 'application_access'],
        ['POST', '/applications/{id}/rate', 'admin_rate', CAP_RECRUIT, 'application_access'],
        ['POST', '/applications/{id}/notes', 'admin_note_add', CAP_RECRUIT, 'application_access'],
        ['POST', '/applications/{id}/notes/delete', 'admin_note_delete', CAP_RECRUIT, 'application_access'],
        ['POST', '/bulk', 'admin_bulk', CAP_RECRUIT],
        ['POST', '/export', 'admin_export', CAP_MANAGE],
        ['GET', '/confirm', 'admin_confirm_form', CAP_MANAGE],
        ['GET', '/notifications', 'admin_notifications', CAP_RECRUIT],
        ['POST', '/notifications', 'admin_notifications_save', CAP_RECRUIT],
    ];
}

/** Menu pages: slug => [label, capability, route]. */
function admin_pages(): array
{
    return [
        'gccareers' => [__('Overview', 'gatecraft-careers'), CAP_RECRUIT, '/'],
        'gccareers-applications' => [__('Applications', 'gatecraft-careers'), CAP_RECRUIT, '/applications'],
        'gccareers-settings' => [__('Settings', 'gatecraft-careers'), CAP_MANAGE, '/settings'],
        'gccareers-activity' => [__('Activity', 'gatecraft-careers'), CAP_MANAGE, '/activity'],
    ];
}

/** The menu page being shown, or '' when it is not one of ours. */
function admin_page_slug(): string
{
    if (!is_admin()) return '';
    $page = sanitize_key(get_str('page', 60));
    return isset(admin_pages()[$page]) ? $page : '';
}

/**
 * The route for this request. ?page= picks the menu page; ?r= may pick another registered route of the same method
 * (a strict allowlist). The route only selects a screen: a POST still passes the nonce and capability checks.
 */
function admin_route(): string
{
    $slug = admin_page_slug();
    $route = $slug !== '' ? admin_pages()[$slug][2] : '/';
    $r = get_str('r', 120);
    if ($r !== '' && preg_match('#^/[a-z0-9/_-]{1,120}$#', $r) && route_known(admin_routes(), method(), $r)) $route = $r;
    return $route;
}

/** Address of an admin screen. */
function admin_link(string $page, array $query = []): string
{
    return add_query_arg(array_map('rawurlencode', $query), admin_url('admin.php?page=' . rawurlencode($page)));
}

const MENU_ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjcuNSA3LjUgODUgODUiPjxjaXJjbGUgY3g9IjMyIiBjeT0iMTQiIHI9IjYuNSIgZmlsbD0iYmxhY2siIGZpbGwtb3BhY2l0eT0iMC40MiIvPjxjaXJjbGUgY3g9IjUwIiBjeT0iMTQiIHI9IjYuNSIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSI2OCIgY3k9IjE0IiByPSI2LjUiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iMTQiIGN5PSIzMiIgcj0iNi41IiBmaWxsPSJibGFjayIvPjxjaXJjbGUgY3g9IjMyIiBjeT0iMzIiIHI9IjYuNSIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSI1MCIgY3k9IjMyIiByPSI2LjUiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iNjgiIGN5PSIzMiIgcj0iNi41IiBmaWxsPSJibGFjayIvPjxjaXJjbGUgY3g9Ijg2IiBjeT0iMzIiIHI9IjYuNSIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSIxNCIgY3k9IjUwIiByPSI2LjUiIGZpbGw9ImJsYWNrIiBmaWxsLW9wYWNpdHk9IjAuNDIiLz48Y2lyY2xlIGN4PSIzMiIgY3k9IjUwIiByPSI2LjUiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iNjgiIGN5PSI1MCIgcj0iNi41IiBmaWxsPSJibGFjayIvPjxjaXJjbGUgY3g9Ijg2IiBjeT0iNTAiIHI9IjYuNSIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSIxNCIgY3k9IjY4IiByPSI2LjUiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iMzIiIGN5PSI2OCIgcj0iNi41IiBmaWxsPSJibGFjayIvPjxjaXJjbGUgY3g9IjY4IiBjeT0iNjgiIHI9IjYuNSIgZmlsbD0iYmxhY2siIGZpbGwtb3BhY2l0eT0iMC40MiIvPjxjaXJjbGUgY3g9Ijg2IiBjeT0iNjgiIHI9IjYuNSIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSIxNCIgY3k9Ijg2IiByPSI2LjUiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iMzIiIGN5PSI4NiIgcj0iNi41IiBmaWxsPSJibGFjayIvPjxjaXJjbGUgY3g9IjY4IiBjeT0iODYiIHI9IjYuNSIgZmlsbD0iYmxhY2siLz48Y2lyY2xlIGN4PSI4NiIgY3k9Ijg2IiByPSI2LjUiIGZpbGw9ImJsYWNrIi8+PGNpcmNsZSBjeD0iNTAiIGN5PSI3OCIgcj0iOSIgZmlsbD0iYmxhY2siLz48L3N2Zz4=';

add_action('admin_menu', function (): void {
    add_menu_page(__('Gatecraft Careers', 'gatecraft-careers'), __('Gatecraft Careers', 'gatecraft-careers'), CAP_RECRUIT, 'gccareers', __NAMESPACE__ . '\\admin_render', MENU_ICON, 27);
    foreach (admin_pages() as $slug => [$label, $cap]) {
        add_submenu_page('gccareers', $label . ' | ' . __('Gatecraft Careers', 'gatecraft-careers'), $label, $cap, $slug, __NAMESPACE__ . '\\admin_render');
    }
    add_submenu_page('gccareers', __('Add job', 'gatecraft-careers'), __('Add job', 'gatecraft-careers'), 'edit_gccareers_jobs', 'post-new.php?post_type=' . JOB_TYPE);
    add_submenu_page('gccareers', __('Departments', 'gatecraft-careers'), __('Departments', 'gatecraft-careers'), CAP_MANAGE, 'edit-tags.php?taxonomy=' . TAX_DEPARTMENT . '&post_type=' . JOB_TYPE);
    add_submenu_page('gccareers', __('Locations', 'gatecraft-careers'), __('Locations', 'gatecraft-careers'), CAP_MANAGE, 'edit-tags.php?taxonomy=' . TAX_LOCATION . '&post_type=' . JOB_TYPE);
}, 20);

// Order under the menu: Overview, Jobs, Add job, Departments, Locations, Activity, Settings.
add_action('admin_menu', function (): void {
    global $submenu;
    if (empty($submenu['gccareers'])) return;
    $order = ['gccareers', 'gccareers-applications', 'edit.php?post_type=' . JOB_TYPE, 'post-new.php?post_type=' . JOB_TYPE, 'edit-tags.php?taxonomy=' . TAX_DEPARTMENT . '&post_type=' . JOB_TYPE, 'edit-tags.php?taxonomy=' . TAX_LOCATION . '&post_type=' . JOB_TYPE, 'gccareers-activity', 'gccareers-settings'];
    usort($submenu['gccareers'], fn($a, $b) => (array_search($a[2], $order, true) === false ? 99 : array_search($a[2], $order, true)) <=> (array_search($b[2], $order, true) === false ? 99 : array_search($b[2], $order, true)));
}, 999);

// Keep the Gatecraft Careers menu open on the job and term screens.
add_filter('parent_file', function (string $file): string {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && ($screen->post_type === JOB_TYPE || in_array($screen->taxonomy, [TAX_DEPARTMENT, TAX_LOCATION], true)) ? 'gccareers' : $file;
});
add_filter('submenu_file', function (?string $file): ?string {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) return $file;
    if (in_array($screen->taxonomy, [TAX_DEPARTMENT, TAX_LOCATION], true)) return 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=' . JOB_TYPE;
    if ($screen->post_type === JOB_TYPE) return $screen->base === 'post' && $screen->action === 'add' ? 'post-new.php?post_type=' . JOB_TYPE : 'edit.php?post_type=' . JOB_TYPE;
    return $file;
});

// POSTs run before wp-admin prints anything, so they can redirect. Only for our own pages.
add_action('admin_init', function (): void {
    if (admin_page_slug() === '' || wp_doing_ajax() || method() !== 'POST') return;
    dispatch(admin_routes(), admin_route());
    exit;
});

function admin_render(): void
{
    dispatch(admin_routes(), admin_route());
}

/** True on the job list, the job editor and the Departments and Locations screens. */
function on_job_screen(): bool
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && ($screen->post_type === JOB_TYPE || in_array($screen->taxonomy, [TAX_DEPARTMENT, TAX_LOCATION], true));
}

add_action('admin_enqueue_scripts', function (): void {
    $ours = admin_page_slug() !== '';
    if (!$ours && !on_job_screen()) return;
    wp_enqueue_style('gccareers-admin', GCCAREERS_URL . 'assets/css/admin.css', [], GCCAREERS_VERSION);
    wp_enqueue_script('gccareers-admin', GCCAREERS_URL . 'assets/js/admin.js', [], GCCAREERS_VERSION, true);
    wp_localize_script('gccareers-admin', 'gccareersAdmin', [
        'logoTitle' => __('Choose a logo', 'gatecraft-careers'), 'logoButton' => __('Use this logo', 'gatecraft-careers'),
        'moveUrl' => admin_link('gccareers-applications', ['r' => '/applications/0/move']), 'nonce' => wp_create_nonce(NONCE_ACTION),
        'moved' => __('Moved.', 'gatecraft-careers'), 'notMoved' => __('That move is not allowed.', 'gatecraft-careers'),
    ]);
    if ($ours && current_user_can(CAP_MANAGE) && current_user_can('upload_files')) wp_enqueue_media();
});

/** Print a template from templates/. $v holds the values it uses; templates escape everything they print. */
function render(string $name, array $v = []): void
{
    $file = GCCAREERS_DIR . 'templates/' . $name . '.php';
    if (!preg_match('#^[a-z/_-]+$#', $name) || !is_file($file)) abort(500);
    include $file;
}

/* Handlers. Each one checks the nonce (POST) and the capability itself, first, even though dispatch() did too. */

function admin_overview(): void
{
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    if (current_user_can(CAP_MANAGE) && !settings()['setup_done']) {
        render('admin/setup', ['s' => settings()]);
        return;
    }
    render('admin/overview', ['can_manage' => current_user_can(CAP_MANAGE), 'can_add' => current_user_can('edit_gccareers_jobs'), 'c' => job_counts(), 'a' => application_counts(), 'saved' => get_str('setup') === '1']);
}

function admin_setup(): void
{
    if (!current_user_can(CAP_MANAGE)) abort(403);
    render('admin/setup', ['s' => settings()]);
}

function admin_setup_save(): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_MANAGE)) abort(403);
    $skip = (int)post_field('skip', 'flag') === 1;
    $new = $skip ? [] : settings_from_post(['company_name', 'logo_id', 'notify_email']);
    if (!$skip && (int)post_field('create_page', 'flag') === 1 && current_user_can('publish_pages')) {
        $page = create_careers_page();
        if ($page) $new['careers_page'] = $page;
    }
    save_settings($new + ['setup_done' => 1], 'setup.save');
    wp_safe_redirect(admin_link('gccareers', ['setup' => '1']));
    exit;
}

function admin_settings(): void
{
    if (!current_user_can(CAP_MANAGE)) abort(403);
    render('admin/settings', ['s' => settings(), 'saved' => get_str('updated') === '1', 'info' => support_info()]);
}

/**
 * The version as people see it: GC.YEAR.MAJOR.MINOR.PATCH. Only the label carries the prefix; the plugin header, the
 * constant and readme.txt keep the plain number so WordPress can compare versions.
 */
function version_label(): string
{
    return 'GC.' . GCCAREERS_VERSION;
}

/** What a support question needs in one screenshot. Managers only (Settings). */
function support_info(): array
{
    global $wpdb;
    $theme = wp_get_theme();
    return [
        __('Gatecraft Careers', 'gatecraft-careers') => version_label(),
        'WordPress' => get_bloginfo('version'),
        'PHP' => PHP_VERSION,
        __('Database', 'gatecraft-careers') => (string)$wpdb->db_server_info(),
        __('Database schema', 'gatecraft-careers') => (string)get_option(OPT_DB_VERSION, ''),
        __('Site time zone', 'gatecraft-careers') => wp_timezone_string(),
        __('Theme', 'gatecraft-careers') => $theme->get('Name') . ' ' . $theme->get('Version'),
        __('Resume encryption', 'gatecraft-careers') => file_key() !== '' ? __('On', 'gatecraft-careers') : __('Off', 'gatecraft-careers'),
    ];
}

function admin_settings_save(): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_MANAGE)) abort(403);
    save_settings(settings_from_post(['company_name', 'logo_id', 'notify_email', 'careers_page', 'consent_text', 'resume_max_mb', 'accent', 'delete_data', 'reject_delay', 'templates']), 'settings.save');
    wp_safe_redirect(admin_link('gccareers-settings', ['updated' => '1']));
    exit;
}

/** Read and check the named settings from the posted form. A bad email or colour stops with a message. */
function settings_from_post(array $keys): array
{
    $out = [];
    foreach ($keys as $k) {
        switch ($k) {
            case 'company_name':
                $out[$k] = (string)post_field('company_name', 'line', 120);
                break;
            case 'logo_id':
                $id = (int)post_field('logo_id', 'int');
                $out[$k] = $id > 0 && wp_attachment_is_image($id) ? $id : 0;
                break;
            case 'notify_email':
                $raw = (string)post_field('notify_email', 'line', 254);
                $email = (string)post_field('notify_email', 'email');
                if ($raw !== '' && $email === '') abort(422, __('The notification email is not a valid address. Go back and check it.', 'gatecraft-careers'));
                $out[$k] = $email;
                break;
            case 'retention_months':
                $m = (int)post_field('retention_months', 'int');
                $out[$k] = in_array($m, RETENTION_CHOICES, true) ? $m : 12;
                break;
            case 'careers_page':
                $id = (int)post_field('careers_page', 'int');
                $out[$k] = $id > 0 && get_post_type($id) === 'page' ? $id : 0;
                break;
            case 'consent_text':
                $out[$k] = (string)post_field('consent_text', 'text', 1000);
                break;
            case 'resume_max_mb':
                $mb = (int)post_field('resume_max_mb', 'int');
                $out[$k] = $mb >= 1 && $mb <= RESUME_MAX_MB ? $mb : RESUME_MAX_MB;
                break;
            case 'accent':
                $raw = (string)post_field('accent', 'line', 7);
                $hex = (string)sanitize_hex_color($raw);
                if ($raw !== '' && $hex === '') abort(422, __('The accent colour must look like #1a73e8. Go back and check it.', 'gatecraft-careers'));
                $out[$k] = $hex;
                break;
            case 'templates':
                // Plain text with placeholders; an empty field means the default wording.
                $subjects = (array)(post_field('tpl_subject', 'list', 200) ?? []);
                $bodies = (array)(post_field('tpl_body', 'list', 5000) ?? []);
                $out[$k] = [];
                foreach (array_keys(template_kinds()) as $kind) {
                    $out[$k][$kind] = [trim(preg_replace('/[\r\n\t]+/', ' ', (string)($subjects[$kind] ?? '')) ?? ''), trim((string)($bodies[$kind] ?? ''))];
                }
                break;
            default: // the on/off switches
                $out[$k] = (int)post_field($k, 'flag');
        }
    }
    return $out;
}

/** Store settings and log which ones changed (names only, never values). */
function save_settings(array $new, string $action): void
{
    $old = settings();
    update_option(OPT_SETTINGS, $new + $old, true);
    $flat = fn(array $a) => array_map(fn($x) => is_array($x) ? (string)wp_json_encode($x) : (string)$x, $a);
    $changed = array_keys(array_diff_assoc($flat($new), $flat(array_intersect_key($old, $new))));
    if ($changed) audit($action, 'settings', 0, ['changed' => $changed]);
}

const RETENTION_CHOICES = [3, 6, 12, 24];

/** A published "Careers" page holding the Job list block. Returns its id, or 0. */
function create_careers_page(): int
{
    $id = wp_insert_post([
        'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __('Careers', 'gatecraft-careers'),
        'post_content' => '<!-- wp:gatecraft-careers/job-list /-->',
    ], true);
    if (is_wp_error($id) || !$id) return 0;
    audit('page.create', 'page', (int)$id);
    return (int)$id;
}
const ACCENT_DEFAULT = '#0b0b0c';

/** The accent colour for public pages: the saved one, or the Gatecraft default. Always a valid hex colour. */
function accent_color(): string
{
    return (string)(sanitize_hex_color((string)settings()['accent']) ?: ACCENT_DEFAULT);
}

function admin_duplicate(int $id): void
{
    if (!current_user_can(CAP_MANAGE)) abort(403);
    $post = get_post($id);
    if (!$post || $post->post_type !== JOB_TYPE) abort(404, __('We could not find that job.', 'gatecraft-careers'));
    if (!current_user_can('edit_post', $id)) abort(403);
    render('admin/duplicate', ['post' => $post]);
}

function admin_duplicate_save(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_MANAGE)) abort(403);
    $post = get_post($id);
    if (!$post || $post->post_type !== JOB_TYPE) abort(404, __('We could not find that job.', 'gatecraft-careers'));
    if (!current_user_can('edit_post', $id)) abort(403);
    $newId = duplicate_job($id);
    if (!$newId) abort(500, __('The copy could not be made. Try again.', 'gatecraft-careers'));
    wp_safe_redirect(admin_url('post.php?post=' . $newId . '&action=edit'));
    exit;
}

const ACTIVITY_PER_PAGE = 50;

function admin_activity(): void
{
    if (!current_user_can(CAP_MANAGE)) abort(403);
    global $wpdb;
    $page = max(1, get_int('paged', 1));
    $total = (int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', tbl('audit')));
    $rows = (array)$wpdb->get_results($wpdb->prepare('SELECT id, user_id, action, object_type, object_id, ip, created_at FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', tbl('audit'), ACTIVITY_PER_PAGE, ($page - 1) * ACTIVITY_PER_PAGE), ARRAY_A);
    render('admin/activity', ['rows' => $rows, 'page' => $page, 'pages' => max(1, (int)ceil($total / ACTIVITY_PER_PAGE))]);
}

/** Plain words for an audit action. */
function action_label(string $action): string
{
    $labels = [
        'settings.save' => __('Settings changed', 'gatecraft-careers'),
        'setup.save' => __('First setup finished', 'gatecraft-careers'),
        'job.state' => __('Job status changed', 'gatecraft-careers'),
        'job.duplicate' => __('Job copied', 'gatecraft-careers'),
        'job.autoclose' => __('Job closed on its close date', 'gatecraft-careers'),
        'page.create' => __('Careers page created', 'gatecraft-careers'),
        'application.new' => __('Application received', 'gatecraft-careers'),
        'application.withdraw' => __('Application withdrawn by the applicant', 'gatecraft-careers'),
        'application.erase_request' => __('Applicant asked to delete their data', 'gatecraft-careers'),
        'application.erase' => __('Application deleted', 'gatecraft-careers'),
        'apply.site_limit' => __('Hourly application limit reached', 'gatecraft-careers'),
        'application.stage' => __('Stage changed', 'gatecraft-careers'),
        'application.reopen' => __('Application reopened', 'gatecraft-careers'),
        'application.rate' => __('Rating changed', 'gatecraft-careers'),
        'note.add' => __('Note added', 'gatecraft-careers'),
        'note.delete' => __('Note deleted', 'gatecraft-careers'),
        'resume.download' => __('Resume downloaded', 'gatecraft-careers'),
        'export.csv' => __('Applications exported', 'gatecraft-careers'),
    ];
    return $labels[$action] ?? $action;
}
