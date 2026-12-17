<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * The hiring team's screens: the inbox (list and board), one application, moves with their emails, ratings, notes,
 * bulk actions, export and the password confirmation. Every handler checks the nonce (POST) and the capability itself,
 * then loads the application through application_or_404(), which checks the job's hiring team again.
 */

const INBOX_PER_PAGE = 50;
const BOARD_LIMIT = 500;
const SORTS = ['date' => 'created_at', 'name' => 'name', 'rating' => 'rating', 'stage' => 'stage'];

/** The inbox filters from the address, each checked against its fixed list or shape. */
function inbox_filters(): array
{
    $job = get_int('job');
    $stage = get_str('stage', 20);
    $from = get_str('from', 10);
    $to = get_str('to', 10);
    $sort = get_str('sort', 10);
    return [
        'job' => $job > 0 && can_see_job($job) ? $job : 0,
        'stage' => isset(stage_labels()[$stage]) || $stage === 'stale' ? $stage : '',
        'rating' => max(0, min(5, get_int('rating'))),
        'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : '',
        'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : '',
        'sort' => isset(SORTS[$sort]) ? $sort : 'date',
        'dir' => get_str('dir', 4) === 'asc' ? 'asc' : 'desc',
        'paged' => max(1, get_int('paged', 1)),
    ];
}

/**
 * Applications for the filters, limited to the jobs the user may see. Returns [rows, total].
 * One literal query: every filter is a placeholder that switches itself off at its empty value, the job list is an
 * IN() of %d placeholders, and the sort column is a %i identifier from SORTS.
 */
function list_applications(array $f, int $limit, int $offset, ?int $userId = null): array
{
    global $wpdb;
    $visible = visible_job_ids($userId);
    $all = $visible === null ? 1 : 0;
    $ids = $visible ?: [0];
    $stage = $f['stage'] === 'stale' ? '' : $f['stage'];
    $stale = $f['stage'] === 'stale' ? 1 : 0;
    $staleBefore = gmdate('Y-m-d H:i:s', time() - STALE_DAYS * DAY_IN_SECONDS);
    $fromUtc = $f['from'] !== '' ? get_gmt_from_date($f['from'] . ' 00:00:00') : '1970-01-01 00:00:00';
    $toUtc = $f['to'] !== '' ? get_gmt_from_date($f['to'] . ' 23:59:59') : '9999-12-31 23:59:59';
    $col = SORTS[$f['sort']];
    $args = array_merge([tbl('applications'), $all], $ids, [$f['job'], $f['job'], $stage, $stage, $stale, $staleBefore, $f['rating'], $fromUtc, $toUtc]);
    $total = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i WHERE (%d = 1 OR job_id IN (" . implode(',', array_fill(0, count($ids), '%d')) . ")) AND (%d = 0 OR job_id = %d) AND (%s = '' OR stage = %s) AND (%d = 0 OR (stage = 'new' AND created_at < %s)) AND rating >= %d AND created_at >= %s AND created_at <= %s", $args));
    $rows = $f['dir'] === 'asc'
        ? $wpdb->get_results($wpdb->prepare("SELECT id, job_id, ref, name, email, stage, review, knockout, duplicate_of, rating, created_at FROM %i WHERE (%d = 1 OR job_id IN (" . implode(',', array_fill(0, count($ids), '%d')) . ")) AND (%d = 0 OR job_id = %d) AND (%s = '' OR stage = %s) AND (%d = 0 OR (stage = 'new' AND created_at < %s)) AND rating >= %d AND created_at >= %s AND created_at <= %s ORDER BY %i ASC, id ASC LIMIT %d OFFSET %d", array_merge($args, [$col, $limit, $offset])), ARRAY_A)
        : $wpdb->get_results($wpdb->prepare("SELECT id, job_id, ref, name, email, stage, review, knockout, duplicate_of, rating, created_at FROM %i WHERE (%d = 1 OR job_id IN (" . implode(',', array_fill(0, count($ids), '%d')) . ")) AND (%d = 0 OR job_id = %d) AND (%s = '' OR stage = %s) AND (%d = 0 OR (stage = 'new' AND created_at < %s)) AND rating >= %d AND created_at >= %s AND created_at <= %s ORDER BY %i DESC, id DESC LIMIT %d OFFSET %d", array_merge($args, [$col, $limit, $offset])), ARRAY_A);
    return [(array)$rows, $total];
}

function is_stale(array $app): bool
{
    return $app['stage'] === 'new' && strtotime((string)$app['created_at'] . ' UTC') < time() - STALE_DAYS * DAY_IN_SECONDS;
}

/** Jobs for the filter menu: the ones the user may see. */
function filter_jobs(): array
{
    $visible = visible_job_ids();
    $ids = $visible ?? array_map('intval', get_posts(['post_type' => JOB_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true]));
    $out = [];
    foreach ($ids as $id) $out[$id] = job_name($id);
    asort($out);
    return $out;
}

/** Counts for the Overview and the dashboard widget, for the jobs the user may see. */
function application_counts(?int $userId = null): array
{
    $base = ['job' => 0, 'stage' => '', 'rating' => 0, 'from' => '', 'to' => '', 'sort' => 'date', 'dir' => 'desc'];
    return [
        'new' => list_applications(['stage' => 'new'] + $base, 1, 0, $userId)[1],
        'week' => list_applications(['from' => wp_date('Y-m-d', time() - 6 * DAY_IN_SECONDS)] + $base, 1, 0, $userId)[1],
        'stale' => list_applications(['stage' => 'stale'] + $base, 1, 0, $userId)[1],
    ];
}

/* Screens ---------------------------------------------------------------------------------------------------------- */

function admin_inbox(): void
{
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $f = inbox_filters();
    [$rows, $total] = list_applications($f, INBOX_PER_PAGE, ($f['paged'] - 1) * INBOX_PER_PAGE);
    render('admin/inbox', [
        'f' => $f, 'rows' => $rows, 'total' => $total, 'pages' => max(1, (int)ceil($total / INBOX_PER_PAGE)), 'jobs' => filter_jobs(),
        'can_manage' => current_user_can(CAP_MANAGE), 'confirmed' => recently_confirmed(), 'done' => get_str('done', 20), 'n' => get_int('n'),
    ]);
}

function admin_board(): void
{
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $f = ['stage' => '', 'sort' => 'date', 'dir' => 'asc'] + inbox_filters();
    [$rows, $total] = list_applications($f, BOARD_LIMIT, 0);
    $cols = array_fill_keys(array_keys(stage_labels()), []);
    foreach ($rows as $r) $cols[$r['stage']][] = $r;
    render('admin/board', ['f' => $f, 'cols' => $cols, 'total' => $total, 'jobs' => filter_jobs()]);
}

function admin_application(int $id): void
{
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    global $wpdb;
    $prev = (int)$wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE job_id = %d AND id < %d ORDER BY id DESC LIMIT 1', tbl('applications'), (int)$app['job_id'], $id));
    $next = (int)$wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE job_id = %d AND id > %d ORDER BY id ASC LIMIT 1', tbl('applications'), (int)$app['job_id'], $id));
    $file = $wpdb->get_row($wpdb->prepare('SELECT id, original, size FROM %i WHERE application_id = %d ORDER BY id DESC LIMIT 1', tbl('files'), $id), ARRAY_A);
    $history = (array)$wpdb->get_results($wpdb->prepare('SELECT user_id, action, details, created_at FROM %i WHERE object_type = %s AND object_id = %d ORDER BY id ASC', tbl('audit'), 'application', $id), ARRAY_A);
    $answers = json_decode((string)$app['answers'], true);
    render('admin/application', [
        'app' => $app, 'answers' => is_array($answers) ? $answers : [], 'file' => $file ?: null, 'notes' => notes_of($id),
        'messages' => messages_of($id), 'history' => $history, 'moves' => allowed_moves($app), 'final' => is_final($app),
        'pending' => outcome_pending($app), 'prev' => $prev, 'next' => $next, 'can_manage' => current_user_can(CAP_MANAGE),
        'error' => shown_error(), 'done' => get_str('done', 20),
    ]);
}

/** The error kept by back_to() for this user, shown once. */
function shown_error(): string
{
    if (get_str('error', 1) !== '1') return '';
    $key = 'gccareers_error_' . get_current_user_id();
    $msg = (string)get_transient($key);
    delete_transient($key);
    return $msg;
}

/** Back to the application with a message for the next screen. */
function back_to(int $id, array $query = []): never
{
    // An error message is kept for this user for a minute, not put in the address, so a link cannot set its text.
    if (isset($query['error'])) {
        set_transient('gccareers_error_' . get_current_user_id(), (string)$query['error'], MINUTE_IN_SECONDS);
        $query['error'] = '1';
    }
    wp_safe_redirect(add_query_arg(array_map('rawurlencode', $query), application_link($id)));
    exit;
}

/** The resume as a download, never shown in the page. POST, so the download is logged without a GET changing data. */
function admin_resume(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    global $wpdb;
    $file = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE application_id = %d ORDER BY id DESC LIMIT 1', tbl('files'), $id), ARRAY_A);
    $bytes = $file ? read_resume($file) : null;
    if ($bytes === null) abort(404, __('The resume could not be read. It may have been changed or the encryption key is missing.', 'gatecraft-careers'));
    audit('resume.download', 'application', $id, ['job' => (int)$app['job_id']]);
    $name = sanitize_file_name((string)$file['original']);
    if (!preg_match('/\.pdf$/i', $name)) $name = 'resume-' . $app['ref'] . '.pdf';
    private_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
    header('Content-Security-Policy: sandbox');
    header('Content-Length: ' . strlen($bytes));
    file_put_contents('php://output', $bytes); // binary PDF bytes, sent as an attachment under a sandbox CSP: never HTML
    exit;
}

/** The move screen: for a stage that emails the applicant, the draft to check, change or skip. Changes nothing. */
function admin_move_form(int $id): void
{
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    $to = get_str('to', 20);
    $problem = move_problem($app, $to);
    if ($problem !== '') abort(409, $problem);
    render('admin/move', ['app' => $app, 'to' => $to, 'draft' => in_array($to, EMAIL_STAGES, true) ? draft_for($app, $to) : null, 'delay' => $to === 'not_suitable' && (int)settings()['reject_delay'] === 1]);
}

function admin_move(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    $to = (string)post_field('to', 'line', 20);
    $ajax = (int)post_field('ajax', 'flag') === 1;
    // From the board: a stage that drafts an email is never moved without the team member seeing the email first.
    if ($ajax && in_array($to, EMAIL_STAGES, true)) wp_send_json(['ok' => false, 'confirm' => add_query_arg('to', rawurlencode($to), admin_link('gccareers-applications', ['r' => '/applications/' . $id . '/move']))]);
    $email = in_array($to, EMAIL_STAGES, true) ? ((string)post_field('email', 'line', 10) === 'send' ? 'send' : 'skip') : 'none';
    $mail = $email === 'send' ? [(string)post_field('subject', 'line', 200), (string)post_field('body', 'text', 5000)] : [];
    if ($email === 'send' && ($mail[0] === '' || $mail[1] === '')) back_to($id, ['error' => __('The email needs a subject and a message, or choose to move without an email.', 'gatecraft-careers')]);
    $problem = move_application($app, $to, $email, $mail);
    if ($ajax) wp_send_json(['ok' => $problem === '', 'message' => $problem]);
    back_to($id, $problem === '' ? ['done' => 'moved'] : ['error' => $problem]);
}

function admin_reopen_form(int $id): void
{
    if (!current_user_can(CAP_MANAGE)) abort(403);
    $app = application_or_404($id);
    if (!is_final($app)) abort(409, __('This application is still open.', 'gatecraft-careers'));
    render('admin/reopen', ['app' => $app]);
}

function admin_reopen(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_MANAGE)) abort(403);
    $app = application_or_404($id);
    $problem = move_application($app, (string)post_field('to', 'line', 20), 'none', [], true, (string)post_field('reason', 'text', 500));
    back_to($id, $problem === '' ? ['done' => 'reopened'] : ['error' => $problem]);
}

function admin_rate(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    rate_application($app, (int)post_field('stars', 'int'));
    back_to($id, ['done' => 'rated']);
}

function admin_note_add(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    $body = trim((string)post_field('note', 'text', 5000));
    if ($body === '') back_to($id, ['error' => __('The note is empty.', 'gatecraft-careers')]);
    add_note($app, $body);
    back_to($id, ['done' => 'noted']);
}

function admin_note_delete(int $id): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $app = application_or_404($id);
    global $wpdb;
    $note = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND application_id = %d', tbl('notes'), (int)post_field('note_id', 'int'), $id), ARRAY_A);
    if (!$note) back_to($id, ['error' => __('That note is already gone.', 'gatecraft-careers')]);
    if (!can_delete_note($note)) abort(403, __('Only the author or a Hiring manager can delete a note.', 'gatecraft-careers'));
    $wpdb->delete(tbl('notes'), ['id' => (int)$note['id']], ['%d']);
    audit('note.delete', 'application', $id, ['job' => (int)$app['job_id'], 'note' => (int)$note['id'], 'author' => (int)$note['user_id']]);
    back_to($id, ['done' => 'note_deleted']);
}

/* Bulk actions and export ------------------------------------------------------------------------------------------ */

/** The checked application ids from a bulk form, each one an application the user may see. */
function posted_applications(): array
{
    $out = [];
    foreach ((array)(post_field('ids', 'list', 12) ?? []) as $raw) {
        $app = ctype_digit((string)$raw) ? get_application((int)$raw) : null;
        if ($app && can_see_job((int)$app['job_id'])) $out[(int)$app['id']] = $app;
    }
    return array_values($out);
}

/** Back to the inbox with its filters, which the bulk form sends along as one value. */
function back_to_inbox(array $query): never
{
    $back = (string)post_field('back', 'line', 1000);
    $url = wp_validate_redirect($back, admin_link('gccareers-applications'));
    if (!str_starts_with($url, admin_url())) $url = admin_link('gccareers-applications');
    wp_safe_redirect(add_query_arg(array_map('rawurlencode', $query), $url));
    exit;
}

function admin_bulk(): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $action = (string)post_field('bulk', 'line', 30);
    $apps = posted_applications();
    if (!$apps) back_to_inbox(['done' => 'none']);
    $n = 0;
    if ($action === 'delete') {
        if (!current_user_can(CAP_MANAGE)) abort(403, __('Only a Hiring manager can delete applications.', 'gatecraft-careers'));
        if (!recently_confirmed()) back_to_inbox(['done' => 'confirm']);
        foreach ($apps as $app) { erase_application($app, 'team'); $n++; }
        back_to_inbox(['done' => 'deleted', 'n' => (string)$n]);
    }
    if ($action === 'reject') {
        foreach ($apps as $app) {
            if (move_problem($app, 'not_suitable') !== '') continue;
            if (move_application($app, 'not_suitable', 'send', draft_for($app, 'not_suitable')) === '') $n++;
        }
        back_to_inbox(['done' => 'rejected', 'n' => (string)$n]);
    }
    if (str_starts_with($action, 'move:') && in_array(substr($action, 5), OPEN_STAGES, true)) {
        foreach ($apps as $app) {
            if (move_application($app, substr($action, 5)) === '') $n++;
        }
        back_to_inbox(['done' => 'moved', 'n' => (string)$n]);
    }
    back_to_inbox(['done' => 'none']);
}

/** A CSV of the applications in the current filter. Answers as text; resumes never. Every cell made formula-safe. */
function admin_export(): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_MANAGE)) abort(403);
    if (!recently_confirmed()) back_to_inbox(['done' => 'confirm']);
    $f = [
        'job' => (int)post_field('job', 'int'), 'stage' => (string)post_field('stage', 'line', 20), 'rating' => max(0, min(5, (int)post_field('rating', 'int'))),
        'from' => (string)post_field('from', 'line', 10), 'to' => (string)post_field('to', 'line', 10), 'sort' => 'date', 'dir' => 'asc',
    ];
    if (!isset(stage_labels()[$f['stage']]) && $f['stage'] !== 'stale') $f['stage'] = '';
    foreach (['from', 'to'] as $k) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) $f[$k] = '';
    if ($f['job'] > 0 && !can_see_job($f['job'])) $f['job'] = 0;
    [$rows] = list_applications($f, 100000, 0);
    audit('export.csv', 'export', 0, ['rows' => count($rows), 'job' => $f['job'], 'stage' => $f['stage']]);
    private_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="applications-' . gmdate('Y-m-d') . '.csv"');
    file_put_contents('php://output', "\xEF\xBB\xBF"); // so spreadsheet programs read Japanese correctly
    $out = fopen('php://output', 'wb');
    if (!$out) exit;
    $labels = stage_labels();
    fputcsv($out, array_map(__NAMESPACE__ . '\\csv_safe', [__('Reference', 'gatecraft-careers'), __('Name', 'gatecraft-careers'), __('Email', 'gatecraft-careers'), __('Phone', 'gatecraft-careers'), __('Job', 'gatecraft-careers'), __('Stage', 'gatecraft-careers'), __('Rating', 'gatecraft-careers'), __('Applied', 'gatecraft-careers'), __('Answers', 'gatecraft-careers')]), ',', '"', '');
    foreach ($rows as $r) {
        $app = get_application((int)$r['id']);
        if (!$app) continue;
        $answers = json_decode((string)$app['answers'], true);
        $text = [];
        foreach (is_array($answers) ? $answers : [] as $a) $text[] = (string)($a['label'] ?? '') . ': ' . (string)($a['value'] ?? '');
        fputcsv($out, array_map(__NAMESPACE__ . '\\csv_safe', [
            $app['ref'], $app['name'], $app['email'], $app['phone'], job_name((int)$app['job_id']), $labels[$app['stage']] ?? $app['stage'],
            (string)$app['rating'], get_date_from_gmt((string)$app['created_at'], 'Y-m-d H:i'), implode(' | ', $text),
        ]), ',', '"', '');
    }
    exit; // PHP closes the output stream
}

/* Password confirmation ------------------------------------------------------------------------------------------- */

/** A local admin address to return to, or the inbox. */
function safe_back(string $back): string
{
    $url = wp_validate_redirect($back, admin_link('gccareers-applications'));
    return str_starts_with($url, admin_url()) ? $url : admin_link('gccareers-applications');
}

function admin_confirm_form(): void
{
    if (!current_user_can(CAP_MANAGE)) abort(403);
    render('admin/confirm', ['back' => safe_back(get_str('back', 1000))]);
}

/* My notifications ------------------------------------------------------------------------------------------------- */

function admin_notifications(): void
{
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    render('admin/notifications', ['prefs' => notify_prefs(get_current_user_id()), 'saved' => get_str('updated') === '1']);
}

function admin_notifications_save(): void
{
    check_admin_referer(NONCE_ACTION, NONCE_FIELD);
    if (!current_user_can(CAP_RECRUIT)) abort(403);
    $posted = (array)(post_field('notify', 'list', 1) ?? []);
    $prefs = [];
    foreach (array_keys(notify_kinds()) as $k) $prefs[$k] = !empty($posted[$k]) ? 1 : 0;
    update_user_meta(get_current_user_id(), NOTIFY_META, $prefs);
    wp_safe_redirect(admin_link('gccareers', ['r' => '/notifications', 'updated' => '1']));
    exit;
}

/* Dashboard widget ------------------------------------------------------------------------------------------------- */

add_action('wp_dashboard_setup', function (): void {
    if (!current_user_can(CAP_RECRUIT)) return;
    wp_add_dashboard_widget('gccareers_dashboard', __('Gatecraft Careers', 'gatecraft-careers'), function (): void {
        if (!current_user_can(CAP_RECRUIT)) return;
        render('admin/widget', ['jobs' => job_counts()['open'], 'c' => application_counts()]);
    });
});
