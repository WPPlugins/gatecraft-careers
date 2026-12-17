<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Applications live in their own table, never in posts, so they stay out of REST, search and exports of posts.
 * The applicant holds a private link: only the hash of its token is stored. Stages are fixed (phase 5 adds the moves).
 */

const STAGES = ['new', 'screening', 'interview', 'offer', 'hired', 'not_suitable', 'withdrawn'];
const FINAL_STAGES = ['hired', 'not_suitable', 'withdrawn'];
const ERASE_SECONDS = DAY_IN_SECONDS;
const STATUS_COOKIE = 'gccareers_status';
const ERASE_COOKIE = 'gccareers_erase';
const COOKIE_SECONDS = HOUR_IN_SECONDS;

// Abuse limits for the public form.
const LIMIT_IP_HOUR = 20;     // form sends from one address, failed ones included
const LIMIT_EMAIL_DAY = 5;    // applications from one email address
const LIMIT_JOB_HOUR = 60;    // applications to one job
const LIMIT_SITE_HOUR = 200;  // applications to the whole site; managers get one email when it is hit

/**
 * What the applicant sees. Internal stage names never reach the status page, and a rejection never shows there before
 * the team has sent its email.
 */
function public_stage(array $app): array
{
    $labels = [
        'received' => __('Received', 'gatecraft-careers'), 'review' => __('In review', 'gatecraft-careers'),
        'interview' => __('Interview', 'gatecraft-careers'), 'closed' => __('Closed', 'gatecraft-careers'),
        'withdrawn' => __('Withdrawn', 'gatecraft-careers'),
    ];
    $stage = (string)$app['stage'];
    $key = match (true) {
        $stage === 'withdrawn' => 'withdrawn',
        $stage === 'interview' => 'interview',
        $stage === 'hired' => 'closed',
        $stage === 'not_suitable' => (int)$app['outcome_sent'] === 1 ? 'closed' : ((int)$app['review'] === 1 ? 'received' : 'review'),
        in_array($stage, ['screening', 'offer'], true) => 'review',
        default => 'received',
    };
    return [$key, $labels[$key]];
}

/** A reference code people can read out: 4+4 letters and digits, no look-alikes. */
function new_ref(): string
{
    global $wpdb;
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $r = '';
        for ($i = 0; $i < 8; $i++) $r .= $abc[random_int(0, strlen($abc) - 1)];
        $r = substr($r, 0, 4) . '-' . substr($r, 4);
    } while ((int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE ref = %s', tbl('applications'), $r)) > 0);
    return $r;
}

/**
 * Check the applicant's answers against the job's questions. Returns [answers, errors, knockout]: answers keyed by
 * question id with the label as it was asked, errors keyed by question id.
 */
function clean_answers(array $questions, array $raw): array
{
    $answers = [];
    $errors = [];
    $knockout = false;
    foreach ($questions as $q) {
        $v = isset($raw[$q['id']]) && is_string($raw[$q['id']]) ? trim($raw[$q['id']]) : '';
        $bad = '';
        switch ($q['type']) {
            case 'short':
                $v = mb_substr(sanitize_text_field($v), 0, 200);
                break;
            case 'long':
                $v = mb_substr(sanitize_textarea_field($v), 0, 5000);
                break;
            case 'yesno':
                if (!in_array($v, ['', 'yes', 'no'], true)) $v = '';
                break;
            case 'choice':
                if ($v !== '' && !in_array($v, $q['choices'], true)) { $v = ''; $bad = __('Please choose one of the options.', 'gatecraft-careers'); }
                break;
            case 'number':
                if ($v !== '' && !preg_match('/^-?\d{1,12}([.,]\d{1,4})?$/', $v)) { $bad = __('Please enter a number.', 'gatecraft-careers'); $v = ''; }
                break;
            case 'url':
                $v = mb_substr($v, 0, 500);
                if ($v !== '' && (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $v))) { $bad = __('Please enter a full web address, starting with https://', 'gatecraft-careers'); $v = ''; }
                break;
            default:
                continue 2;
        }
        if ($bad === '' && $v === '' && (int)$q['required'] === 1) $bad = __('Please answer this question.', 'gatecraft-careers');
        if ($bad !== '') $errors[$q['id']] = $bad;
        $answers[$q['id']] = ['label' => $q['label'], 'type' => $q['type'], 'value' => $v];
        if ($q['type'] === 'yesno' && $q['knockout'] !== '' && $v === $q['knockout']) $knockout = true;
    }
    return [$answers, $errors, $knockout];
}

/** The earlier application from the same email to the same job, or 0. */
function first_application_id(int $jobId, string $email): int
{
    global $wpdb;
    return (int)$wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE job_id = %d AND email = %s AND duplicate_of = 0 ORDER BY id ASC LIMIT 1', tbl('applications'), $jobId, $email));
}

/**
 * Save an application. A second one from the same email to the same job is kept and linked to the first, never merged:
 * anyone can type anyone's email. A screen-out answer files it as Not suitable, flagged for review.
 * Returns [id, ref, token], or id 0 when the database refused the row.
 */
function create_application(int $jobId, array $f, array $answers, bool $knockout, string $consent): array
{
    global $wpdb;
    $token = new_token();
    $ref = new_ref();
    $now = current_time('mysql', true);
    $ok = $wpdb->insert(tbl('applications'), [
        'job_id' => $jobId, 'ref' => $ref, 'name' => $f['name'], 'email' => $f['email'], 'phone' => $f['phone'],
        'answers' => wp_json_encode($answers, JSON_UNESCAPED_UNICODE), 'stage' => $knockout ? 'not_suitable' : 'new',
        'review' => $knockout ? 1 : 0, 'knockout' => $knockout ? 1 : 0, 'duplicate_of' => first_application_id($jobId, $f['email']),
        'token_hash' => token_hash($token), 'consent_text' => $consent, 'consent_at' => $now, 'created_at' => $now, 'updated_at' => $now,
    ], ['%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s']);
    if (!$ok) return [0, '', ''];
    $id = (int)$wpdb->insert_id;
    audit('application.new', 'application', $id, ['job' => $jobId]);
    return [$id, $ref, $token];
}

function application_by_token(string $token): ?array
{
    global $wpdb;
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE token_hash = %s', tbl('applications'), token_hash($token)), ARRAY_A);
    return $row && hash_equals((string)$row['token_hash'], token_hash($token)) ? $row : null;
}

/** The application an erase link belongs to, while the link is still valid. */
function application_by_erase_token(string $token): ?array
{
    global $wpdb;
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE erase_hash = %s AND erase_expires > %d', tbl('applications'), token_hash($token), time()), ARRAY_A);
    return $row && hash_equals((string)$row['erase_hash'], token_hash($token)) ? $row : null;
}

/** The applicant withdraws. False when the application is already finished. */
function withdraw_application(array $app): bool
{
    global $wpdb;
    if (in_array($app['stage'], FINAL_STAGES, true) && !((int)$app['review'] === 1 && $app['stage'] === 'not_suitable')) return false;
    $wpdb->update(tbl('applications'), ['stage' => 'withdrawn', 'review' => 0, 'updated_at' => current_time('mysql', true)], ['id' => (int)$app['id']], ['%s', '%d', '%s'], ['%d']);
    $wpdb->update(tbl('messages'), ['status' => 'cancelled'], ['application_id' => (int)$app['id'], 'status' => 'queued'], ['%s'], ['%d', '%s']);
    audit('application.withdraw', 'application', (int)$app['id'], ['job' => (int)$app['job_id'], 'from' => $app['stage']]);
    $title = plain_title((int)$app['job_id']);
    /* translators: %s: the job title */
    send_mail(team_for(job_details((int)$app['job_id'])['team'], 'withdrawn'), sprintf(__('Application withdrawn: %s', 'gatecraft-careers'), $title),
        /* translators: 1: reference code, 2: the job title */
        sprintf(__("The applicant with reference %1\$s withdrew their application for \"%2\$s\".", 'gatecraft-careers'), $app['ref'], $title) . "\n\n" . application_link((int)$app['id']) . "\n");
    [$subject, $body] = template('withdrawn');
    queue_message($app, 'withdrawn', fill_template($subject, $app), fill_template($body, $app) . "\n");
    return true;
}

/** Start "delete my data": a one-day link to the applicant's own address. */
function request_erase(array $app): void
{
    global $wpdb;
    $token = new_token();
    $wpdb->update(tbl('applications'), ['erase_hash' => token_hash($token), 'erase_expires' => time() + ERASE_SECONDS], ['id' => (int)$app['id']], ['%s', '%d'], ['%d']);
    $title = plain_title((int)$app['job_id']);
    $body = sprintf(
        /* translators: 1: the job title, 2: the company name */
        __("You asked to delete your application for \"%1\$s\" at %2\$s, with your resume and answers.\nOpen this link within 24 hours and confirm. If you did not ask for this, ignore this email and nothing changes.", 'gatecraft-careers'),
        $title, company_name()
    ) . "\n\n" . add_query_arg('d', $token, status_url()) . "\n";
    /* translators: %s: the company name */
    send_mail([(string)$app['email']], sprintf(__('Confirm deleting your application at %s', 'gatecraft-careers'), company_name()), $body);
    audit('application.erase_request', 'application', (int)$app['id']);
}

/** Delete an application and its resume for good. The log keeps only that it happened, without IP addresses. */
function erase_application(array $app, string $by): void
{
    global $wpdb;
    delete_resumes_of((int)$app['id']);
    $wpdb->delete(tbl('notes'), ['application_id' => (int)$app['id']], ['%d']);
    $wpdb->delete(tbl('messages'), ['application_id' => (int)$app['id']], ['%d']);
    $wpdb->delete(tbl('applications'), ['id' => (int)$app['id']], ['%d']);
    audit('application.erase', 'application', (int)$app['id'], ['job' => (int)$app['job_id'], 'by' => $by]);
    // The log keeps what happened, not where from: the applicant's IP address goes with the application.
    $wpdb->update(tbl('audit'), ['ip' => ''], ['object_type' => 'application', 'object_id' => (int)$app['id']], ['%s'], ['%s', '%d']);
}

/** The applicant's private page. Pretty address when the site has them, else a query string on the home page. */
function status_url(): string
{
    return get_option('permalink_structure') ? home_url('/careers-status/') : add_query_arg('gccareers_status', '1', home_url('/'));
}

/** Path for the private cookies: only the status page receives them. */
function status_cookie_path(): string
{
    $path = (string)wp_parse_url(status_url(), PHP_URL_PATH);
    return $path !== '' ? $path : '/';
}

function set_private_cookie(string $name, string $value, int $seconds): void
{
    if (headers_sent()) return;
    setcookie($name, $value, ['expires' => $value === '' ? time() - YEAR_IN_SECONDS : time() + $seconds, 'path' => status_cookie_path(), 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
}
