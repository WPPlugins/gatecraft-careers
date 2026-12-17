<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * The hiring workflow, fixed in 1.0: four open stages in order (New, Screening, Interview, Offer) and three ways to
 * finish (Hired, Not suitable, Withdrawn). The rules live here and nowhere else:
 *   - forward one or more stages (Hired counts as the step after Offer), back one stage, or to Not suitable from any
 *     open stage;
 *   - Withdrawn is set only by the applicant's own link;
 *   - Hired, Not suitable and Withdrawn are final. Only a Hiring manager reopens one, with a reason, and it is logged.
 *     Two cases are not final yet: a screen-out answer waiting for review, and a Not suitable whose email has not gone
 *     out (so a mistaken move can be undone in the 24 hours before the email is sent);
 *   - every move is logged with who, from, to, and what happened to the email.
 * Access: Hiring managers see every job; Recruiters only the jobs where they are on the hiring team.
 */

const OPEN_STAGES = ['new', 'screening', 'interview', 'offer'];
const FORWARD_ORDER = ['new', 'screening', 'interview', 'offer', 'hired'];
const EMAIL_STAGES = ['interview', 'not_suitable', 'hired']; // moves that draft an email to the applicant
const STALE_DAYS = 7;
const REJECT_DELAY = DAY_IN_SECONDS;
const CRON_HOURLY = 'gccareers_hourly';

/** A job's title for staff screens, also when the job was deleted after people applied. */
function job_name(int $jobId): string
{
    $t = get_post_type($jobId) === JOB_TYPE ? plain_title($jobId) : '';
    return $t !== '' ? $t : __('Deleted job', 'gatecraft-careers');
}

/** Stage names for staff. */
function stage_labels(): array
{
    return [
        'new' => __('New', 'gatecraft-careers'), 'screening' => __('Screening', 'gatecraft-careers'),
        'interview' => __('Interview', 'gatecraft-careers'), 'offer' => __('Offer', 'gatecraft-careers'),
        'hired' => __('Hired', 'gatecraft-careers'), 'not_suitable' => __('Not suitable', 'gatecraft-careers'),
        'withdrawn' => __('Withdrawn', 'gatecraft-careers'),
    ];
}

/* Access ---------------------------------------------------------------------------------------------------------- */

/** True when the user may see a job's applications: a Hiring manager always, a Recruiter only on its hiring team. */
function can_see_job(int $jobId, ?int $userId = null): bool
{
    $userId ??= get_current_user_id();
    if (!$userId || !user_can($userId, CAP_RECRUIT)) return false;
    if (user_can($userId, CAP_MANAGE)) return true;
    return $jobId > 0 && get_post_type($jobId) === JOB_TYPE && in_array($userId, job_details($jobId)['team'], true);
}

/**
 * The job ids whose applications the user may see, or null for "every job" (Hiring managers).
 * shortcut: reads the team of every job in PHP; fine for one company's jobs, move to a lookup table past a few thousand.
 */
function visible_job_ids(?int $userId = null): ?array
{
    $userId ??= get_current_user_id();
    if (user_can($userId, CAP_MANAGE)) return null;
    if (!user_can($userId, CAP_RECRUIT)) return [];
    $ids = get_posts(['post_type' => JOB_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true]);
    return array_values(array_filter(array_map('intval', $ids), fn($id) => can_see_job($id, $userId)));
}

/** An application row, or null. */
function get_application(int $id): ?array
{
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', tbl('applications'), $id), ARRAY_A);
    return $row ?: null;
}

/** Route access check for /applications/{id}/...: the application exists and its job is one the user may see. */
function application_access(int $id): bool
{
    $app = get_application($id);
    return $app !== null && can_see_job((int)$app['job_id']);
}

/** Address of an application's page in wp-admin. */
function application_link(int $id): string
{
    return admin_link('gccareers-applications', ['r' => '/applications/' . $id]);
}

/** The application for a handler: checked again here, visibly. Stops with 404 when it is not the user's to see. */
function application_or_404(int $id): array
{
    $app = get_application($id);
    if (!$app || !can_see_job((int)$app['job_id'])) abort(404, __('We could not find that application.', 'gatecraft-careers'));
    return $app;
}

/* Rules ----------------------------------------------------------------------------------------------------------- */

/** A Not suitable whose email is still waiting (or was never decided) can still be undone without a reopen. */
function outcome_pending(array $app): bool
{
    global $wpdb;
    if ($app['stage'] !== 'not_suitable' || (int)$app['outcome_sent'] === 1) return false;
    if ((int)$app['review'] === 1) return true;
    return (int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE application_id = %d AND kind = %s AND status = %s', tbl('messages'), (int)$app['id'], 'not_suitable', 'queued')) > 0;
}

function is_final(array $app): bool
{
    return in_array($app['stage'], FINAL_STAGES, true) && !outcome_pending($app);
}

/**
 * '' when the move is allowed, else the reason in plain words. Reopening a final application is a separate step
 * (reopen_problem()); this answers for ordinary moves only.
 */
function move_problem(array $app, string $to): string
{
    $labels = stage_labels();
    $from = (string)$app['stage'];
    if (!isset($labels[$to])) return __('That stage does not exist.', 'gatecraft-careers');
    if ($to === 'withdrawn') return __('Only the applicant can withdraw an application.', 'gatecraft-careers');
    if ($to === $from && !($from === 'not_suitable' && (int)$app['review'] === 1)) return __('The application is already at that stage.', 'gatecraft-careers');
    if (is_final($app)) return __('This application is finished. A Hiring manager can reopen it.', 'gatecraft-careers');
    if (in_array($from, FINAL_STAGES, true)) {
        // Not final yet: a screen-out waiting for review (confirm it, or move it on) or an undo before the email.
        return $to === 'not_suitable' || in_array($to, OPEN_STAGES, true) ? '' : __('Move it back to an open stage first.', 'gatecraft-careers');
    }
    if ($to === 'not_suitable') return '';
    $a = array_search($from, FORWARD_ORDER, true);
    $b = array_search($to, FORWARD_ORDER, true);
    if ($a === false || $b === false) return __('That move is not allowed.', 'gatecraft-careers');
    if ($b > $a || $b === $a - 1) return '';
    return __('An application can go back one stage at a time.', 'gatecraft-careers');
}

/** The stages an application can move to now, in order. */
function allowed_moves(array $app): array
{
    return array_values(array_filter(array_keys(stage_labels()), fn($s) => move_problem($app, $s) === ''));
}

/** '' when the user may reopen the application to that stage with that reason, else the reason why not. */
function reopen_problem(array $app, string $to, string $reason, ?int $userId = null): string
{
    $userId ??= get_current_user_id();
    if (!user_can($userId, CAP_MANAGE)) return __('Only a Hiring manager can reopen an application.', 'gatecraft-careers');
    if (!is_final($app)) return __('This application is still open.', 'gatecraft-careers');
    if (!in_array($to, OPEN_STAGES, true)) return __('Choose an open stage to reopen it in.', 'gatecraft-careers');
    if (mb_strlen(trim($reason)) < 3) return __('Please give a reason for reopening.', 'gatecraft-careers');
    return '';
}

/* Moves ------------------------------------------------------------------------------------------------------------ */

/**
 * Move an application. $email: 'none' (no email for this stage), 'skip', or 'send' with $mail = [subject, body].
 * A Not suitable email waits 24 hours when that setting is on. Returns '' or the reason the move was refused.
 */
function move_application(array $app, string $to, string $email = 'none', array $mail = [], bool $reopen = false, string $reason = ''): string
{
    global $wpdb;
    $problem = $reopen ? reopen_problem($app, $to, $reason) : move_problem($app, $to);
    if ($problem !== '') return $problem;
    $from = (string)$app['stage'];
    $id = (int)$app['id'];
    // Leaving Not suitable cancels an email that has not gone out yet, and the status page goes back to In review.
    if ($from === 'not_suitable' || $reopen) {
        $wpdb->update(tbl('messages'), ['status' => 'cancelled'], ['application_id' => $id, 'status' => 'queued'], ['%s'], ['%d', '%s']);
    }
    $row = ['stage' => $to, 'review' => 0, 'updated_at' => current_time('mysql', true)];
    if ($reopen || $from === 'not_suitable') $row['outcome_sent'] = 0;
    $wpdb->update(tbl('applications'), $row, ['id' => $id], ['%s', '%d', '%s'] + ($reopen || $from === 'not_suitable' ? [3 => '%d'] : []), ['%d']);
    $result = 'none';
    if (in_array($to, EMAIL_STAGES, true)) {
        if ($email === 'send' && count($mail) === 2) {
            $delay = $to === 'not_suitable' && (int)settings()['reject_delay'] === 1 ? REJECT_DELAY : 0;
            $result = queue_message(['id' => $id, 'email' => $app['email']], $to, (string)$mail[0], (string)$mail[1], $delay);
        } else {
            $result = 'skipped';
            record_message($id, $to, (string)$app['email'], '', '', 'skipped');
            // No email will come: the status page may show the outcome now.
            if (in_array($to, ['not_suitable', 'hired'], true)) $wpdb->update(tbl('applications'), ['outcome_sent' => 1], ['id' => $id], ['%d'], ['%d']);
        }
    }
    audit($reopen ? 'application.reopen' : 'application.stage', 'application', $id, ['job' => (int)$app['job_id'], 'from' => $from, 'to' => $to, 'email' => $result] + ($reopen ? ['reason' => mb_substr(trim($reason), 0, 500)] : []));
    return '';
}

/* Ratings and notes ------------------------------------------------------------------------------------------------ */

function rate_application(array $app, int $stars): void
{
    global $wpdb;
    $stars = max(0, min(5, $stars));
    $wpdb->update(tbl('applications'), ['rating' => $stars], ['id' => (int)$app['id']], ['%d'], ['%d']);
    audit('application.rate', 'application', (int)$app['id'], ['job' => (int)$app['job_id'], 'stars' => $stars]);
}

function add_note(array $app, string $body): int
{
    global $wpdb;
    $wpdb->insert(tbl('notes'), ['application_id' => (int)$app['id'], 'user_id' => get_current_user_id(), 'body' => $body, 'created_at' => current_time('mysql', true)], ['%d', '%d', '%s', '%s']);
    $id = (int)$wpdb->insert_id;
    audit('note.add', 'application', (int)$app['id'], ['job' => (int)$app['job_id'], 'note' => $id]);
    return $id;
}

function notes_of(int $appId): array
{
    global $wpdb;
    return (array)$wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE application_id = %d ORDER BY id ASC', tbl('notes'), $appId), ARRAY_A);
}

/** The author of a note, or a Hiring manager, may delete it. */
function can_delete_note(array $note, ?int $userId = null): bool
{
    $userId ??= get_current_user_id();
    return $userId > 0 && ((int)$note['user_id'] === $userId || user_can($userId, CAP_MANAGE));
}

/* Messages to applicants ------------------------------------------------------------------------------------------- */

/** Store a message row. Bodies of emails that hold a private link are never stored. */
function record_message(int $appId, string $kind, string $to, string $subject, string $body, string $status, int $sendAfter = 0): int
{
    global $wpdb;
    $wpdb->insert(tbl('messages'), [
        'application_id' => $appId, 'kind' => $kind, 'to_email' => $to, 'subject' => mb_substr($subject, 0, 200), 'body' => $body,
        'status' => $status, 'send_after' => $sendAfter, 'sent_at' => $status === 'sent' ? current_time('mysql', true) : null,
        'user_id' => get_current_user_id(), 'created_at' => current_time('mysql', true),
    ], ['%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s']);
    return (int)$wpdb->insert_id;
}

/** Send now, or hold for $delay seconds. Returns 'sent', 'queued' or 'failed'. */
function queue_message(array $app, string $kind, string $subject, string $body, int $delay = 0): string
{
    if ($delay > 0) {
        record_message((int)$app['id'], $kind, (string)$app['email'], $subject, $body, 'queued', time() + $delay);
        return 'queued';
    }
    $ok = send_mail([(string)$app['email']], $subject, $body);
    record_message((int)$app['id'], $kind, (string)$app['email'], $subject, $body, $ok ? 'sent' : 'failed');
    if ($ok) mark_outcome_sent((int)$app['id'], $kind);
    return $ok ? 'sent' : 'failed';
}

function mark_outcome_sent(int $appId, string $kind): void
{
    global $wpdb;
    if (in_array($kind, ['not_suitable', 'hired'], true)) $wpdb->update(tbl('applications'), ['outcome_sent' => 1], ['id' => $appId], ['%d'], ['%d']);
}

/** Hourly: send held emails that are due. Returns how many went out. */
function send_due_messages(?int $now = null): int
{
    global $wpdb;
    $now ??= time();
    $sent = 0;
    $due = (array)$wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE status = %s AND send_after <= %d ORDER BY id ASC LIMIT 100', tbl('messages'), 'queued', $now), ARRAY_A);
    foreach ($due as $m) {
        $ok = send_mail([(string)$m['to_email']], (string)$m['subject'], (string)$m['body']);
        $wpdb->update(tbl('messages'), ['status' => $ok ? 'sent' : 'failed', 'sent_at' => current_time('mysql', true)], ['id' => (int)$m['id']], ['%s', '%s'], ['%d']);
        if ($ok) {
            mark_outcome_sent((int)$m['application_id'], (string)$m['kind']);
            $sent++;
        }
    }
    return $sent;
}
add_action(CRON_HOURLY, __NAMESPACE__ . '\\send_due_messages');

function messages_of(int $appId): array
{
    global $wpdb;
    return (array)$wpdb->get_results($wpdb->prepare('SELECT id, kind, to_email, subject, status, send_after, sent_at, user_id, created_at FROM %i WHERE application_id = %d ORDER BY id ASC', tbl('messages'), $appId), ARRAY_A);
}

/* Email templates ------------------------------------------------------------------------------------------------- */

/** The kinds of applicant email with a template, in the order Settings shows them. */
function template_kinds(): array
{
    return [
        'confirmation' => __('Application received', 'gatecraft-careers'),
        'interview' => __('Interview', 'gatecraft-careers'),
        'not_suitable' => __('Not suitable', 'gatecraft-careers'),
        'hired' => __('Hired', 'gatecraft-careers'),
        'withdrawn' => __('Withdrawal confirmed', 'gatecraft-careers'),
    ];
}

function default_templates(): array
{
    return [
        'confirmation' => [
            __('Your application for {job_title} at {company_name}', 'gatecraft-careers'),
            __("Hello {candidate_first_name},\n\nThank you for applying for \"{job_title}\" at {company_name}. We have your application and resume.\n\nYour reference: {reference}\n\nSee where your application stands, withdraw it, or delete your data at any time with your private link:\n{status_link}\n\nKeep this link to yourself: anyone who has it can see your application status.", 'gatecraft-careers'),
        ],
        'interview' => [
            __('Interview for {job_title} at {company_name}', 'gatecraft-careers'),
            __("Hello {candidate_first_name},\n\nThank you for your application for \"{job_title}\". We would like to meet you for an interview. We will be in touch shortly to agree on a time.\n\n{company_name}", 'gatecraft-careers'),
        ],
        'not_suitable' => [
            __('Your application for {job_title} at {company_name}', 'gatecraft-careers'),
            __("Hello {candidate_first_name},\n\nThank you for your interest in \"{job_title}\" and for the time you put into your application. After careful review, we have decided not to move forward with your application for this role.\n\nWe wish you all the best.\n\n{company_name}", 'gatecraft-careers'),
        ],
        'hired' => [
            __('Welcome to {company_name}', 'gatecraft-careers'),
            __("Hello {candidate_first_name},\n\nWe are delighted to confirm that you are joining us as \"{job_title}\". We will be in touch with the next steps.\n\n{company_name}", 'gatecraft-careers'),
        ],
        'withdrawn' => [
            __('Your application for {job_title} is withdrawn', 'gatecraft-careers'),
            __("Hello {candidate_first_name},\n\nYour application for \"{job_title}\" at {company_name} is withdrawn, as you asked. We will not consider it further.\n\nYou can delete your data at any time with your private link.\n\n{company_name}", 'gatecraft-careers'),
        ],
    ];
}

/** The saved template for a kind, or the default: [subject, body]. */
function template(string $kind): array
{
    $saved = settings()['templates'];
    $default = default_templates()[$kind] ?? ['', ''];
    $t = is_array($saved) && isset($saved[$kind]) && is_array($saved[$kind]) ? $saved[$kind] : [];
    return [($t[0] ?? '') !== '' ? (string)$t[0] : $default[0], ($t[1] ?? '') !== '' ? (string)$t[1] : $default[1]];
}

/**
 * Fill the placeholders. Values are plain text on one line; the email is plain text, so nothing in it is HTML.
 * {status_link} is filled only for the confirmation, which is the only email that may carry it.
 */
function fill_template(string $text, array $app, string $statusLink = ''): string
{
    $name = trim(preg_replace('/\s+/', ' ', (string)$app['name']) ?? '');
    $first = explode(' ', $name)[0] ?? '';
    $values = [
        '{candidate_first_name}' => $first, '{candidate_name}' => $name, '{job_title}' => plain_title((int)$app['job_id']),
        '{company_name}' => company_name(), '{reference}' => (string)$app['ref'], '{status_link}' => $statusLink,
    ];
    return strtr($text, array_map(fn($v) => (string)preg_replace('/[\r\n]+/', ' ', $v), $values));
}

/** The draft email for a move: [subject, body]. */
function draft_for(array $app, string $kind): array
{
    [$s, $b] = template($kind);
    return [fill_template($s, $app), fill_template($b, $app)];
}

/* Notifications to staff ------------------------------------------------------------------------------------------- */

const NOTIFY_META = 'gccareers_notify';

function notify_kinds(): array
{
    return [
        'new' => __('A new application arrives', 'gatecraft-careers'),
        'withdrawn' => __('An applicant withdraws', 'gatecraft-careers'),
        'closing' => __('A job closes in 3 days', 'gatecraft-careers'),
    ];
}

/** The user's choices, every kind on by default. */
function notify_prefs(int $userId): array
{
    $saved = get_user_meta($userId, NOTIFY_META, true);
    $out = [];
    foreach (array_keys(notify_kinds()) as $k) $out[$k] = is_array($saved) && isset($saved[$k]) ? (int)$saved[$k] : 1;
    return $out;
}

/** The team for a notification: members who keep it on. Only a job with no team falls back to the notification address. */
function team_for(array $team, string $kind): array
{
    if (!$team) return team_recipients([]);
    $to = [];
    foreach ($team as $uid) {
        $u = get_userdata((int)$uid);
        if ($u && is_email($u->user_email) && notify_prefs((int)$uid)[$kind] === 1) $to[] = $u->user_email;
    }
    return $to;
}

/** Daily: tell the team about open jobs that close in exactly 3 days. Once per close date. */
function remind_closing(?int $now = null): array
{
    $now ??= time();
    $target = wp_date('Y-m-d', $now + 3 * DAY_IN_SECONDS);
    $done = [];
    foreach (get_posts(['post_type' => JOB_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true]) as $id) {
        $d = job_details((int)$id);
        if ($d['state'] !== 'open' || $d['close'] !== $target || get_post_meta((int)$id, '_gccareers_closing_sent', true) === $target) continue;
        update_post_meta((int)$id, '_gccareers_closing_sent', $target);
        $title = plain_title((int)$id);
        /* translators: %s: the job title */
        send_mail(team_for($d['team'], 'closing'), sprintf(__('Closing in 3 days: %s', 'gatecraft-careers'), $title),
            /* translators: 1: the job title, 2: the close date */
            sprintf(__("\"%1\$s\" stops taking applications on %2\$s. Open applications stay open after that.", 'gatecraft-careers'), $title, wp_date((string)get_option('date_format'), (int)strtotime($d['close'] . ' 12:00:00')))
            . "\n\n" . admin_link('gccareers-applications', ['job' => (string)$id]) . "\n");
        $done[] = (int)$id;
    }
    return $done;
}
add_action(CRON_DAILY, function (): void { remind_closing(); });

/* Sign-in confirmation for export and delete ------------------------------------------------------------------- */

const CONFIRM_SECONDS = 15 * MINUTE_IN_SECONDS;

/**
 * True when the user signed in within the last 15 minutes in this session. Confirming means signing in again on the
 * WordPress sign-in page (reauth), so the plugin never handles a password; WordPress keeps each session's login time.
 */
function recently_confirmed(?int $userId = null): bool
{
    $userId ??= get_current_user_id();
    $token = wp_get_session_token();
    if ($userId <= 0 || $token === '') return false;
    $session = \WP_Session_Tokens::get_instance($userId)->get($token);
    return is_array($session) && time() - (int)($session['login'] ?? 0) < CONFIRM_SECONDS;
}

/** The WordPress sign-in page in reauth mode, coming back to $back. */
function confirm_link(string $back): string
{
    return wp_login_url(safe_back($back), true);
}
