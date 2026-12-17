<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Jobs: a post type edited in the block editor, two term lists (Departments, Locations), the job details, the hiring
 * team and the custom questions. Details live in hidden post meta (leading underscore, never in REST). Published jobs
 * are Open, Paused or Closed (JOB_STATES); a draft is WordPress's own draft.
 * Each job has a public page at /jobs/<name>/ (includes/http/public.php adds the facts and the apply form).
 */

const JOB_TYPE = 'gccareers_job';
const TAX_DEPARTMENT = 'gccareers_department';
const TAX_LOCATION = 'gccareers_location';
const CRON_DAILY = 'gccareers_daily';
const MAX_QUESTIONS = 20;
const MAX_CHOICES = 20;

/** Keys stay English in the database; labels are translated where they are shown. */
function job_states(): array
{
    return ['open' => __('Open', 'gatecraft-careers'), 'paused' => __('Paused', 'gatecraft-careers'), 'closed' => __('Closed', 'gatecraft-careers')];
}

/** Employment types, the same set Google for Jobs uses. */
function job_types(): array
{
    return [
        'full_time' => __('Full time', 'gatecraft-careers'), 'part_time' => __('Part time', 'gatecraft-careers'),
        'contract' => __('Contract', 'gatecraft-careers'), 'temporary' => __('Temporary', 'gatecraft-careers'),
        'intern' => __('Internship', 'gatecraft-careers'), 'volunteer' => __('Volunteer', 'gatecraft-careers'),
        'other' => __('Other', 'gatecraft-careers'),
    ];
}

function job_workplaces(): array
{
    return ['onsite' => __('On-site', 'gatecraft-careers'), 'hybrid' => __('Hybrid', 'gatecraft-careers'), 'remote' => __('Remote', 'gatecraft-careers')];
}

function salary_periods(): array
{
    return ['hour' => __('per hour', 'gatecraft-careers'), 'day' => __('per day', 'gatecraft-careers'), 'month' => __('per month', 'gatecraft-careers'), 'year' => __('per year', 'gatecraft-careers')];
}

function question_types(): array
{
    return [
        'short' => __('Short answer', 'gatecraft-careers'), 'long' => __('Long answer', 'gatecraft-careers'),
        'yesno' => __('Yes or no', 'gatecraft-careers'), 'choice' => __('Choose one', 'gatecraft-careers'),
        'number' => __('Number', 'gatecraft-careers'), 'url' => __('Web address', 'gatecraft-careers'),
    ];
}

add_action('init', function (): void {
    register_post_type(JOB_TYPE, [
        'labels' => [
            'name' => __('Jobs', 'gatecraft-careers'), 'singular_name' => __('Job', 'gatecraft-careers'),
            'add_new' => __('Add job', 'gatecraft-careers'), 'add_new_item' => __('Add job', 'gatecraft-careers'),
            'edit_item' => __('Edit job', 'gatecraft-careers'), 'new_item' => __('New job', 'gatecraft-careers'),
            'search_items' => __('Search jobs', 'gatecraft-careers'), 'not_found' => __('No jobs yet.', 'gatecraft-careers'),
            'not_found_in_trash' => __('No jobs in the trash.', 'gatecraft-careers'), 'all_items' => __('Jobs', 'gatecraft-careers'),
            'menu_name' => __('Jobs', 'gatecraft-careers'),
        ],
        'public' => true,
        'exclude_from_search' => true, // the careers list has its own search
        'show_ui' => true,
        'show_in_menu' => 'gccareers',
        'show_in_rest' => true, // the block editor needs it; details and questions are never in REST
        'rest_base' => 'gccareers-jobs',
        'supports' => ['title', 'editor', 'excerpt', 'revisions'],
        'capability_type' => ['gccareers_job', 'gccareers_jobs'],
        'map_meta_cap' => true,
        'has_archive' => false,
        'rewrite' => ['slug' => 'jobs', 'with_front' => false, 'feeds' => false, 'pages' => false],
        'query_var' => 'gccareers_job',
        'delete_with_user' => false,
    ]);
    $termCaps = ['manage_terms' => CAP_MANAGE, 'edit_terms' => CAP_MANAGE, 'delete_terms' => CAP_MANAGE, 'assign_terms' => CAP_MANAGE];
    register_taxonomy(TAX_DEPARTMENT, JOB_TYPE, [
        'labels' => ['name' => __('Departments', 'gatecraft-careers'), 'singular_name' => __('Department', 'gatecraft-careers'),
            'add_new_item' => __('Add department', 'gatecraft-careers'), 'edit_item' => __('Edit department', 'gatecraft-careers'),
            'search_items' => __('Search departments', 'gatecraft-careers'), 'not_found' => __('No departments yet.', 'gatecraft-careers')],
        'public' => false, 'show_ui' => true, 'show_in_menu' => false, 'show_in_rest' => true, 'hierarchical' => true,
        'rewrite' => false, 'query_var' => false, 'capabilities' => $termCaps, 'show_admin_column' => true,
    ]);
    register_taxonomy(TAX_LOCATION, JOB_TYPE, [
        'labels' => ['name' => __('Locations', 'gatecraft-careers'), 'singular_name' => __('Location', 'gatecraft-careers'),
            'add_new_item' => __('Add location', 'gatecraft-careers'), 'edit_item' => __('Edit location', 'gatecraft-careers'),
            'search_items' => __('Search locations', 'gatecraft-careers'), 'not_found' => __('No locations yet.', 'gatecraft-careers')],
        'public' => false, 'show_ui' => true, 'show_in_menu' => false, 'show_in_rest' => true, 'hierarchical' => true,
        'rewrite' => false, 'query_var' => false, 'capabilities' => $termCaps, 'show_admin_column' => true,
    ]);
});

/* Details ------------------------------------------------------------------------------------------------------- */

/** The saved details of a job, with defaults. */
function job_details(int $jobId): array
{
    $d = [];
    foreach (array_keys(details_defaults()) as $k) {
        $d[$k] = get_post_meta($jobId, '_gccareers_' . $k, true);
    }
    $team = get_post_meta($jobId, '_gccareers_team', true);
    $questions = get_post_meta($jobId, '_gccareers_questions', true);
    return clean_details(array_filter($d, fn($v) => $v !== '')) + ['team' => is_array($team) ? array_map('intval', $team) : [], 'questions' => is_array($questions) ? $questions : []];
}

function details_defaults(): array
{
    return ['state' => 'open', 'type' => 'full_time', 'workplace' => 'onsite', 'salary_min' => '', 'salary_max' => '', 'currency' => '', 'period' => 'year', 'close' => ''];
}

/** Check every detail against its fixed list or shape. Anything that does not fit falls back to its default. */
function clean_details(array $in): array
{
    $d = details_defaults();
    $pick = fn(string $k, array $allowed) => isset($in[$k]) && is_string($in[$k]) && isset($allowed[$in[$k]]) ? $in[$k] : $d[$k];
    $out = [
        'state' => $pick('state', job_states()),
        'type' => $pick('type', job_types()),
        'workplace' => $pick('workplace', job_workplaces()),
        'period' => $pick('period', salary_periods()),
        'salary_min' => '', 'salary_max' => '', 'currency' => '', 'close' => '',
    ];
    foreach (['salary_min', 'salary_max'] as $k) {
        $digits = preg_replace('/[^0-9]/', '', (string)($in[$k] ?? ''));
        if ($digits !== '' && strlen($digits) <= 10) $out[$k] = (string)(int)$digits;
    }
    if ($out['salary_min'] !== '' && $out['salary_max'] !== '' && (int)$out['salary_max'] < (int)$out['salary_min']) $out['salary_max'] = '';
    $cur = strtoupper(trim((string)($in['currency'] ?? '')));
    if (preg_match('/^[A-Z]{3}$/', $cur)) $out['currency'] = $cur;
    $close = (string)($in['close'] ?? '');
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $close, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) $out['close'] = $close;
    return $out;
}

/** True when the close date is before today in the site's time zone. */
function close_date_passed(string $close, ?int $now = null): bool
{
    return $close !== '' && $close < wp_date('Y-m-d', $now ?? time());
}

/** The hiring team: only users who hold the recruit capability can be on it. */
function clean_team(array $ids): array
{
    $out = [];
    foreach ($ids as $id) {
        $id = (int)$id;
        if ($id > 0 && user_can($id, CAP_RECRUIT)) $out[$id] = $id;
    }
    return array_values($out);
}

/** Users who can be put on a hiring team. */
function team_candidates(): array
{
    return get_users(['capability' => CAP_RECRUIT, 'orderby' => 'display_name', 'fields' => ['ID', 'display_name', 'user_email'], 'number' => 500]);
}

/**
 * Custom questions from the editor, checked and rebuilt. Rows with an unknown type or no label are dropped; a choice
 * question needs at least two choices. Every question keeps a stable id, so answers stay linked when questions move.
 */
function clean_questions($rows, array $existingIds = []): array
{
    if (!is_array($rows)) return [];
    $types = question_types();
    $out = [];
    $seen = [];
    foreach ($rows as $row) {
        if (count($out) >= MAX_QUESTIONS) break;
        if (!is_array($row)) continue;
        $type = (string)($row['type'] ?? '');
        $label = trim(sanitize_text_field((string)($row['label'] ?? '')));
        if (!isset($types[$type]) || $label === '') continue;
        $q = ['id' => '', 'type' => $type, 'label' => mb_substr($label, 0, 200), 'required' => !empty($row['required']) ? 1 : 0, 'choices' => [], 'knockout' => ''];
        if ($type === 'choice') {
            $choices = [];
            foreach (preg_split('/\R/', (string)($row['choices'] ?? '')) ?: [] as $c) {
                $c = mb_substr(trim(sanitize_text_field($c)), 0, 100);
                if ($c !== '' && !in_array($c, $choices, true)) $choices[] = $c;
            }
            if (count($choices) < 2) continue;
            $q['choices'] = array_slice($choices, 0, MAX_CHOICES);
        }
        if ($type === 'yesno' && in_array($row['knockout'] ?? '', ['yes', 'no'], true)) $q['knockout'] = $row['knockout'];
        $id = (string)($row['id'] ?? '');
        $q['id'] = preg_match('/^q[a-f0-9]{8}$/', $id) && !isset($seen[$id]) ? $id : 'q' . bin2hex(random_bytes(4));
        $seen[$q['id']] = true;
        $out[] = $q;
    }
    return $out;
}

/* Editor boxes and saving ---------------------------------------------------------------------------------------- */

add_action('add_meta_boxes_' . JOB_TYPE, function (): void {
    add_meta_box('gccareers-details', __('Job details', 'gatecraft-careers'), __NAMESPACE__ . '\\box_details', JOB_TYPE, 'side', 'high');
    add_meta_box('gccareers-team', __('Hiring team', 'gatecraft-careers'), __NAMESPACE__ . '\\box_team', JOB_TYPE, 'side');
    add_meta_box('gccareers-questions', __('Questions for applicants', 'gatecraft-careers'), __NAMESPACE__ . '\\box_questions', JOB_TYPE, 'normal');
});

function box_details(\WP_Post $post): void
{
    // The one nonce for all three boxes, printed in the first.
    wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false);
    render('admin/box-details', ['d' => job_details($post->ID)]);
}

function box_team(\WP_Post $post): void
{
    render('admin/box-team', ['team' => job_details($post->ID)['team'], 'users' => team_candidates()]);
}

function box_questions(\WP_Post $post): void
{
    render('admin/box-questions', ['questions' => job_details($post->ID)['questions']]);
}

/** Saves the three boxes. The block editor sends them in a second request after the post itself is saved. */
function save_job(int $postId, \WP_Post $post): void
{
    if (!nonce_ok()) return;
    if (!current_user_can('edit_post', $postId)) return;
    if (wp_is_post_revision($postId) || wp_is_post_autosave($postId) || $post->post_type !== JOB_TYPE) return;

    $old = job_details($postId);
    $in = [];
    foreach (array_keys(details_defaults()) as $k) $in[$k] = (string)post_field('gccareers_' . $k, 'line', 40);
    $d = clean_details($in);
    foreach ($d as $k => $v) update_post_meta($postId, '_gccareers_' . $k, $v);
    if ((int)post_field('gccareers_team_sent', 'int') === 1) {
        update_post_meta($postId, '_gccareers_team', clean_team((array)(post_field('gccareers_team', 'list', 12) ?? [])));
    }
    if ((int)post_field('gccareers_questions_sent', 'int') === 1) {
        update_post_meta($postId, '_gccareers_questions', clean_questions(post_field('gccareers_q', 'list', 2000) ?? []));
    }
    if ($old['state'] !== $d['state']) audit('job.state', 'job', $postId, ['from' => $old['state'], 'to' => $d['state']]);
}
add_action('save_post_' . JOB_TYPE, __NAMESPACE__ . '\\save_job', 10, 2);

// Job titles are plain text: markup is removed when a job is saved, however it is saved (editor, import, WP-CLI),
// because themes print post titles as HTML.
add_filter('wp_insert_post_data', function (array $data): array {
    if (($data['post_type'] ?? '') === JOB_TYPE) $data['post_title'] = wp_strip_all_tags((string)$data['post_title']);
    return $data;
});

/* Location details (term meta) ------------------------------------------------------------------------------------ */

function location_fields(?\WP_Term $term = null): array
{
    $v = [];
    foreach (['locality', 'region', 'country'] as $k) $v[$k] = $term ? (string)get_term_meta($term->term_id, '_gccareers_' . $k, true) : '';
    return $v;
}

add_action(TAX_LOCATION . '_add_form_fields', function (): void {
    wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false);
    render('admin/location-fields', ['v' => location_fields(), 'table' => false]);
});
add_action(TAX_LOCATION . '_edit_form_fields', function (\WP_Term $term): void {
    wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false);
    render('admin/location-fields', ['v' => location_fields($term), 'table' => true]);
});

function save_location(int $termId): void
{
    if (!nonce_ok()) return;
    if (!current_user_can(CAP_MANAGE)) return;
    $locality = mb_substr((string)post_field('gccareers_locality', 'line', 100), 0, 100);
    $region = mb_substr((string)post_field('gccareers_region', 'line', 100), 0, 100);
    $country = strtoupper((string)post_field('gccareers_country', 'line', 2));
    update_term_meta($termId, '_gccareers_locality', $locality);
    update_term_meta($termId, '_gccareers_region', $region);
    update_term_meta($termId, '_gccareers_country', preg_match('/^[A-Z]{2}$/', $country) ? $country : '');
}
add_action('created_' . TAX_LOCATION, __NAMESPACE__ . '\\save_location');
add_action('edited_' . TAX_LOCATION, __NAMESPACE__ . '\\save_location');

/* The job list ------------------------------------------------------------------------------------------------- */

add_filter('manage_' . JOB_TYPE . '_posts_columns', function (array $cols): array {
    $out = [];
    foreach ($cols as $k => $label) {
        $out[$k] = $label;
        if ($k === 'title') {
            $out['gccareers_state'] = __('Status', 'gatecraft-careers');
            $out['gccareers_close'] = __('Closes', 'gatecraft-careers');
        }
    }
    return $out;
});

add_action('manage_' . JOB_TYPE . '_posts_custom_column', function (string $col, int $postId): void {
    if ($col === 'gccareers_state') {
        echo esc_html(get_post_status($postId) === 'publish' ? job_states()[job_details($postId)['state']] : __('Draft', 'gatecraft-careers'));
    } elseif ($col === 'gccareers_close') {
        $close = job_details($postId)['close'];
        echo esc_html($close !== '' ? wp_date((string)get_option('date_format'), (int)strtotime($close . ' 12:00:00')) : '');
    }
}, 10, 2);

add_filter('post_row_actions', function (array $actions, \WP_Post $post): array {
    if ($post->post_type === JOB_TYPE && current_user_can(CAP_MANAGE) && current_user_can('edit_post', $post->ID)) {
        $actions['gccareers_duplicate'] = '<a href="' . esc_url(admin_link('gccareers', ['r' => '/jobs/' . $post->ID . '/duplicate'])) . '">' . esc_html__('Duplicate', 'gatecraft-careers') . '</a>';
    }
    return $actions;
}, 10, 2);

/* Duplicate ------------------------------------------------------------------------------------------------------ */

/** A copy of a job as a new draft: text, terms, details, team and questions; no close date. Returns the new id. */
function duplicate_job(int $jobId): int
{
    $src = get_post($jobId);
    if (!$src || $src->post_type !== JOB_TYPE) return 0;
    /* translators: %s: the job title */
    $title = sprintf(__('%s (copy)', 'gatecraft-careers'), $src->post_title);
    $newId = wp_insert_post(['post_type' => JOB_TYPE, 'post_status' => 'draft', 'post_title' => $title, 'post_content' => $src->post_content, 'post_excerpt' => $src->post_excerpt], true);
    if (is_wp_error($newId) || !$newId) return 0;
    foreach ([TAX_DEPARTMENT, TAX_LOCATION] as $tax) {
        $terms = wp_get_object_terms($jobId, $tax, ['fields' => 'ids']);
        if (is_array($terms)) wp_set_object_terms($newId, $terms, $tax);
    }
    $d = job_details($jobId);
    foreach (array_keys(details_defaults()) as $k) update_post_meta($newId, '_gccareers_' . $k, $k === 'close' ? '' : ($k === 'state' ? 'open' : $d[$k]));
    update_post_meta($newId, '_gccareers_team', $d['team']);
    update_post_meta($newId, '_gccareers_questions', $d['questions']);
    audit('job.duplicate', 'job', (int)$newId, ['from' => $jobId]);
    return (int)$newId;
}

/* Auto-close ---------------------------------------------------------------------------------------------------- */

/** Daily: close open jobs whose close date has passed, log it and tell the hiring team. Returns the ids closed. */
function auto_close(?int $now = null): array
{
    $closed = [];
    $ids = get_posts(['post_type' => JOB_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true]);
    foreach ($ids as $id) {
        $d = job_details((int)$id);
        if ($d['state'] !== 'open' || !close_date_passed($d['close'], $now)) continue;
        update_post_meta((int)$id, '_gccareers_state', 'closed');
        audit('job.autoclose', 'job', (int)$id, ['close' => $d['close']]);
        mail_job_closed((int)$id, $d);
        $closed[] = (int)$id;
    }
    return $closed;
}
add_action(CRON_DAILY, function (): void { auto_close(); });

/** Plain-text email to the hiring team (or the notification address): the job title and a link, nothing more. */
function mail_job_closed(int $jobId, array $d): void
{
    $to = team_recipients($d['team']);
    if (!$to) return;
    $title = plain_title($jobId);
    /* translators: %s: the job title */
    $subject = sprintf(__('Job closed: %s', 'gatecraft-careers'), $title);
    $body = sprintf(
        /* translators: 1: the job title, 2: the close date */
        __("\"%1\$s\" passed its close date of %2\$s and no longer takes applications.\nApplications already received stay open for your team.", 'gatecraft-careers'),
        $title,
        wp_date((string)get_option('date_format'), (int)strtotime($d['close'] . ' 12:00:00'))
    ) . "\n\n" . admin_url('post.php?post=' . $jobId . '&action=edit') . "\n";
    send_mail($to, $subject, $body);
}

/* Counts for the Overview ------------------------------------------------------------------------------------- */

function job_counts(): array
{
    $c = ['open' => 0, 'paused' => 0, 'closed' => 0, 'draft' => 0, 'closing' => []];
    $ids = get_posts(['post_type' => JOB_TYPE, 'post_status' => ['publish', 'draft', 'pending', 'future'], 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true]);
    $soon = wp_date('Y-m-d', time() + 7 * DAY_IN_SECONDS);
    foreach ($ids as $id) {
        if (get_post_status((int)$id) !== 'publish') { $c['draft']++; continue; }
        $d = job_details((int)$id);
        $c[$d['state']]++;
        if ($d['state'] === 'open' && $d['close'] !== '' && !close_date_passed($d['close']) && $d['close'] <= $soon) $c['closing'][] = ['id' => (int)$id, 'close' => $d['close']];
    }
    usort($c['closing'], fn($a, $b) => strcmp($a['close'], $b['close']));
    return $c;
}
