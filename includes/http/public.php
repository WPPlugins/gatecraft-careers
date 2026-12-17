<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * The applicant side: the careers list (block and shortcode), the job page (the theme's own page for the job, with the
 * facts and the apply form added), JobPosting data for search engines, and the private status page.
 * Every POST here checks the nonce first, then the origin, then the form guard; no GET ever changes data.
 */

/* Addresses ------------------------------------------------------------------------------------------------------ */

add_action('init', function (): void {
    add_rewrite_rule('^careers-status/?$', 'index.php?gccareers_status=1', 'top');
});
add_filter('query_vars', fn(array $v): array => array_merge($v, ['gccareers_status']));

// Block themes: a plain job template (title, facts, description, form), without the blog post's author, date and
// "more posts". A theme's own single-gccareers_job template still wins.
add_action('init', function (): void {
    if (!function_exists('register_block_template')) return;
    register_block_template('gatecraft-careers//single-gccareers_job', [
        'title' => __('Job', 'gatecraft-careers'),
        'description' => __('A single job, with its facts and the apply form.', 'gatecraft-careers'),
        'post_types' => [JOB_TYPE],
        'content' => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
            . '<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} --><main class="wp-block-group">'
            . '<!-- wp:post-title {"level":1} /--><!-- wp:post-content {"layout":{"type":"constrained"}} /-->'
            . '</main><!-- /wp:group -->'
            . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
    ]);
});

// Classic themes show a custom post type with their blog layout (author, date, comments, a second title in a page
// header). A job gets the plain template instead. A theme's own single-gccareers_job.php still wins, and so does a page
// builder that sets its own template later (Elementor Pro's Theme Builder runs after this).
add_filter('template_include', function (string $template): string {
    if (!is_singular(JOB_TYPE) || wp_is_block_theme() || locate_template(['single-' . JOB_TYPE . '.php']) !== '') return $template;
    return GCCAREERS_DIR . 'templates/public/single-job.php';
});
// OceanWP prints the title again in a title bar above every page; the job page has its own title.
add_filter('ocean_display_page_header', fn($show) => is_singular(JOB_TYPE) ? false : $show);

/** The job page being shown, or 0. */
function current_job_id(): int
{
    return is_singular(JOB_TYPE) ? (int)get_queried_object_id() : 0;
}

/** True when the job takes applications: published and Open. */
function job_open(int $jobId): bool
{
    return get_post_status($jobId) === 'publish' && job_details($jobId)['state'] === 'open';
}

add_action('template_redirect', function (): void {
    if (get_query_var('gccareers_status')) {
        status_page();
        exit;
    }
    $jobId = current_job_id();
    if (!$jobId) return;
    // The apply form is the only form that posts to a job page; handle_apply() checks the nonce first.
    if (method() === 'POST') handle_apply($jobId);
    if (job_open($jobId)) {
        // The form carries a nonce and a signed time: a cached copy would go stale.
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        nocache_headers();
    }
});

// Closed jobs stay readable for people with the link, but search engines are asked to drop them.
add_filter('wp_robots', function (array $robots): array {
    $jobId = current_job_id();
    if ($jobId && job_details($jobId)['state'] === 'closed') $robots['noindex'] = true;
    return $robots;
});

/* Assets -------------------------------------------------------------------------------------------------------- */

add_action('wp_enqueue_scripts', function (): void {
    wp_register_style('gccareers-public', GCCAREERS_URL . 'assets/css/public.css', [], GCCAREERS_VERSION);
    // The accent is checked when saved and again here, where it is printed.
    wp_add_inline_style('gccareers-public', '.gccareers-public{--gccareers-accent:' . sanitize_hex_color(accent_color()) . '}');
    wp_register_script('gccareers-public', GCCAREERS_URL . 'assets/js/public.js', [], GCCAREERS_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('gccareers-public', 'gccareersPublic', [
        'maxBytes' => resume_max_bytes(),
        /* translators: %d: size limit in megabytes */
        'tooBig' => sprintf(__('This file is larger than %d MB. Please choose a smaller PDF.', 'gatecraft-careers'), (int)(resume_max_bytes() / 1048576)),
        'notPdf' => __('This file is not a PDF. Please choose a PDF file.', 'gatecraft-careers'),
    ]);
    if (current_job_id()) public_assets();
});

function public_assets(): void
{
    wp_enqueue_style('gccareers-public');
    wp_enqueue_script('gccareers-public');
}

/* The job page ---------------------------------------------------------------------------------------------------- */

/** Facts for one job, as label => text, in the order shown. */
function job_facts(int $jobId): array
{
    $d = job_details($jobId);
    $facts = [];
    $locs = wp_get_post_terms($jobId, TAX_LOCATION, ['fields' => 'names']);
    if (is_array($locs) && $locs) $facts['location'] = implode(', ', $locs);
    $depts = wp_get_post_terms($jobId, TAX_DEPARTMENT, ['fields' => 'names']);
    if (is_array($depts) && $depts) $facts['department'] = implode(', ', $depts);
    $facts['type'] = job_types()[$d['type']];
    $facts['workplace'] = job_workplaces()[$d['workplace']];
    $salary = salary_text($d);
    if ($salary !== '') $facts['salary'] = $salary;
    if ($d['close'] !== '') {
        /* translators: %s: a date */
        $facts['close'] = sprintf(__('Apply by %s', 'gatecraft-careers'), wp_date((string)get_option('date_format'), (int)strtotime($d['close'] . ' 12:00:00')));
    }
    return $facts;
}

function salary_text(array $d): string
{
    $cur = $d['currency'] !== '' ? ' ' . $d['currency'] : '';
    $per = salary_periods()[$d['period']];
    $min = $d['salary_min'] !== '' ? number_format_i18n((int)$d['salary_min']) : '';
    $max = $d['salary_max'] !== '' ? number_format_i18n((int)$d['salary_max']) : '';
    /* translators: 1: lowest pay, 2: highest pay, 3: currency code with a leading space, or nothing, 4: per hour, per year... */
    if ($min !== '' && $max !== '') return sprintf(__('%1$s to %2$s%3$s %4$s', 'gatecraft-careers'), $min, $max, $cur, $per);
    /* translators: 1: lowest pay, 2: currency code with a leading space, or nothing, 3: per hour, per year... */
    if ($min !== '') return sprintf(__('From %1$s%2$s %3$s', 'gatecraft-careers'), $min, $cur, $per);
    /* translators: 1: highest pay, 2: currency code with a leading space, or nothing, 3: per hour, per year... */
    if ($max !== '') return sprintf(__('Up to %1$s%2$s %3$s', 'gatecraft-careers'), $max, $cur, $per);
    return '';
}

/** True once a job's facts and form are on this page, so they are never shown twice. $set marks it. */
function job_parts_shown(int $jobId, bool $set = false): bool
{
    static $shown = [];
    if ($set) $shown[$jobId] = true;
    return isset($shown[$jobId]);
}

/**
 * The job page: facts above the description, the apply form (or why there is none) below. Once per request, and not
 * when a page builder widget already showed them (print_job_parts()).
 */
add_filter('the_content', function (string $content): string {
    $jobId = current_job_id();
    if (!$jobId || (int)get_the_ID() !== $jobId || !is_main_query() || job_parts_shown($jobId)) return $content;
    job_parts_shown($jobId, true);
    public_assets();
    ob_start();
    render('public/job-facts', ['facts' => job_facts($jobId)]);
    $before = (string)ob_get_clean();
    ob_start();
    render('public/apply', apply_view($jobId));
    return $before . $content . (string)ob_get_clean();
}, 20);

/**
 * A job's parts where a page builder places them (the Elementor job widget): a linked title, the facts, the
 * description and the apply form. The form posts to the job's own page, which shows any errors and the thank-you.
 * Only one apply form per page: the form's field ids are fixed.
 */
function print_job_parts(int $jobId, array $show): void
{
    static $form = false;
    public_assets();
    job_parts_shown($jobId, true);
    if (!empty($show['title'])) echo '<h2 class="gccareers-public gccareers-job-heading"><a href="' . esc_url((string)get_permalink($jobId)) . '">' . esc_html(plain_title($jobId)) . '</a></h2>';
    if (!empty($show['facts'])) render('public/job-facts', ['facts' => job_facts($jobId)]);
    if (!empty($show['description'])) {
        $text = (string)get_post_field('post_content', $jobId);
        echo '<div class="gccareers-job-description">' . wp_kses_post(has_blocks($text) ? do_blocks($text) : wpautop($text)) . '</div>';
    }
    if (!empty($show['form']) && !$form) {
        $form = true;
        // The form carries a nonce and a signed time: a page cache must not keep a copy of this page.
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        render('public/apply', apply_view($jobId));
    }
}

/** Everything the apply section needs: the form with the last answers and errors, a thank-you, or a closed notice. */
function apply_view(int $jobId): array
{
    $ref = get_str('applied', 9);
    $state = apply_state();
    $d = job_details($jobId);
    return [
        'job' => $jobId,
        'mode' => preg_match('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $ref) && !$state ? 'thanks' : (job_open($jobId) ? 'form' : $d['state']),
        'ref' => $ref,
        'questions' => $d['questions'],
        'state' => $state + ['errors' => [], 'values' => [], 'keep' => '', 'kept_name' => ''],
        'consent' => consent_text(),
        'privacy' => (string)get_privacy_policy_url(),
        'max_mb' => (int)(resume_max_bytes() / 1048576),
        'list' => (int)settings()['careers_page'] > 0 && get_post_status((int)settings()['careers_page']) === 'publish' ? (string)get_permalink((int)settings()['careers_page']) : '',
    ];
}

/** Print the error and focus attributes of a form field. */
function field_attrs(string $key, array $errors, string $focus): void
{
    if (isset($errors[$key])) echo ' aria-invalid="true" aria-describedby="' . esc_attr('gccareers-err-' . $key) . '"';
    if ($focus === $key) echo ' autofocus';
}

/** Print the error under a form field. */
function field_error(string $key, array $errors): void
{
    if (isset($errors[$key])) echo '<p class="gccareers-error" id="' . esc_attr('gccareers-err-' . $key) . '">' . esc_html($errors[$key]) . '</p>';
}

/** The consent wording shown on the form and stored with each application. */
function consent_text(): string
{
    $own = trim((string)settings()['consent_text']);
    return $own !== '' ? $own : consent_text_default();
}

function consent_text_default(): string
{
    /* translators: %s: the company name */
    return sprintf(__('I agree that %s keeps my application and resume to consider me for this job. I can withdraw it and delete my data at any time with the private link I receive.', 'gatecraft-careers'), company_name());
}

/** The state of the form after a send that did not go through, for this request only. */
function apply_state(?array $set = null): array
{
    static $state = [];
    if ($set !== null) $state = $set;
    return $state;
}

/* Applying --------------------------------------------------------------------------------------------------------- */

/**
 * A sent application form. Goes through to a thank-you page, or comes back with every answer kept and each problem next
 * to its field. A resume that passed its checks is kept for two hours, so it is chosen again only if it was the problem.
 */
function handle_apply(int $jobId): void
{
    if (!nonce_ok()) {
        apply_state(['errors' => ['form' => __('This form has expired. Please reload the page and send it again.', 'gatecraft-careers')]]);
        status_header(400);
        return;
    }
    if (!origin_ok()) abort(403, __('This request came from another site and was refused.', 'gatecraft-careers'));

    $fail = function (array $errors, array $values = [], string $keep = '', string $keptName = '') {
        apply_state(['errors' => $errors, 'values' => $values, 'keep' => $keep, 'kept_name' => $keptName]);
        status_header(422);
    };
    if (!job_open($jobId)) { $fail(['form' => __('This job no longer takes applications.', 'gatecraft-careers')]); return; }
    $guard = form_guard_error();
    if ($guard !== '') { $fail(['form' => $guard]); return; }
    if (!rate_limit('apply_ip', client_ip(), LIMIT_IP_HOUR, HOUR_IN_SECONDS)) { $fail(['form' => __('Too many tries from your connection. Please wait an hour and try again.', 'gatecraft-careers')]); return; }

    $questions = job_details($jobId)['questions'];
    $v = [
        'name' => (string)post_field('gccareers_name', 'line', 120),
        'email_raw' => (string)post_field('gccareers_email', 'line', 254),
        'email' => (string)post_field('gccareers_email', 'email'),
        'phone' => (string)post_field('gccareers_phone', 'line', 40),
        'answers' => (array)(post_field('gccareers_a', 'list', 5000) ?? []),
        'consent' => (int)post_field('gccareers_consent', 'flag'),
    ];
    $errors = [];
    if ($v['name'] === '') $errors['name'] = __('Please enter your name.', 'gatecraft-careers');
    if ($v['email'] === '') $errors['email'] = $v['email_raw'] === '' ? __('Please enter your email address.', 'gatecraft-careers') : __('This email address does not look right. Please check it.', 'gatecraft-careers');
    if ($v['phone'] !== '' && !preg_match('/^[0-9+()\-\s]{4,40}$/', $v['phone'])) $errors['phone'] = __('Please use only digits, spaces and + ( ) - in the phone number.', 'gatecraft-careers');
    [$answers, $answerErrors, $knockout] = clean_answers($questions, $v['answers']);
    foreach ($answerErrors as $qid => $msg) $errors['q_' . $qid] = $msg;
    if ($v['consent'] !== 1) $errors['consent'] = __('Please tick the box to agree, so we can keep your application.', 'gatecraft-careers');

    // The resume: a new file, or the one kept from the last send.
    $keepToken = (string)post_field('gccareers_keep', 'line', 64);
    $kept = kept_resume($keepToken, $jobId);
    $file = post_file('gccareers_resume');
    $bytes = null;
    $name = '';
    if ($file !== null) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            /* translators: %d: size limit in megabytes */
            $errors['resume'] = sprintf(__('This file is larger than %d MB. Please choose a smaller PDF.', 'gatecraft-careers'), (int)(resume_max_bytes() / 1048576));
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['resume'] = __('The upload did not finish. Please choose your resume again.', 'gatecraft-careers');
        } else {
            $bytes = (string)fs()->get_contents($file['tmp']);
            $name = $file['name'];
            $problem = resume_problem($bytes, $name, $file['tmp']);
            if ($problem !== '') { $errors['resume'] = $problem; $bytes = null; }
        }
        if ($kept) { delete_file_rows([$kept]); $kept = null; } // a new choice replaces the kept one
    } elseif (!$kept) {
        $errors['resume'] = __('Please choose your resume (PDF).', 'gatecraft-careers');
    }

    $values = ['name' => $v['name'], 'email' => $v['email_raw'], 'phone' => $v['phone'], 'answers' => array_map(fn($a) => $a['value'], $answers), 'consent' => $v['consent']];
    if ($errors) {
        if ($bytes !== null) {
            $keepToken = new_token();
            if (!store_resume($bytes, $name, $jobId, 0, $keepToken)) $keepToken = '';
            $fail($errors, $values, $keepToken, $keepToken !== '' ? $name : '');
        } else {
            $fail($errors, $values, $kept ? $keepToken : '', $kept ? (string)$kept['original'] : '');
        }
        return;
    }

    // Limits on real applications: per email, per job and for the whole site.
    $busy = __('We are receiving a lot of applications right now. Please try again in an hour.', 'gatecraft-careers');
    if (!rate_limit('apply_email', strtolower($v['email']), LIMIT_EMAIL_DAY, DAY_IN_SECONDS)) { $fail(['form' => __('This email address has sent several applications today. Please try again tomorrow.', 'gatecraft-careers')], $values, $kept ? $keepToken : ''); return; }
    if (!rate_limit('apply_job', (string)$jobId, LIMIT_JOB_HOUR, HOUR_IN_SECONDS)) { $fail(['form' => $busy], $values); return; }
    if (!rate_limit('apply_site', 'site', LIMIT_SITE_HOUR, HOUR_IN_SECONDS)) {
        if (!get_transient('gccareers_cap_mail')) {
            set_transient('gccareers_cap_mail', 1, HOUR_IN_SECONDS);
            send_mail(manager_recipients(), __('Applications paused for an hour', 'gatecraft-careers'),
                /* translators: %d: number of applications */
                sprintf(__("Your careers page received more than %d applications in the last hour, so new ones are refused until the hour is over. This protects the site from automated sending.", 'gatecraft-careers'), LIMIT_SITE_HOUR) . "\n\n" . admin_url('admin.php?page=gccareers') . "\n");
            audit('apply.site_limit', 'site', 0);
        }
        $fail(['form' => $busy], $values);
        return;
    }

    $consent = consent_text();
    [$appId, $ref, $token] = create_application($jobId, ['name' => $v['name'], 'email' => $v['email'], 'phone' => $v['phone']], $answers, $knockout, $consent);
    $notSaved = __('Your application could not be saved. Please try again in a few minutes.', 'gatecraft-careers');
    if (!$appId) { $fail(['form' => $notSaved], $values, $kept ? $keepToken : '', $kept ? (string)$kept['original'] : ''); return; }
    if ($kept) {
        attach_resume((int)$kept['id'], $appId);
    } elseif (!store_resume((string)$bytes, $name, $jobId, $appId)) {
        erase_application(['id' => $appId, 'job_id' => $jobId], 'system');
        $fail(['form' => __('Your resume could not be saved. Please try again in a few minutes.', 'gatecraft-careers')], $values);
        return;
    }
    $app = get_application($appId) ?? [];
    mail_applicant_confirmation($app, $token);
    mail_team_new_application($app);
    wp_safe_redirect(add_query_arg('applied', $ref, (string)get_permalink($jobId)) . '#gccareers-apply');
    exit;
}

/** The applicant's confirmation, from its template. The private link is always in it, even if the template lost it. */
function mail_applicant_confirmation(array $app, string $token): void
{
    $link = add_query_arg('t', $token, status_url());
    [$subject, $body] = template('confirmation');
    $body = fill_template($body, $app, $link);
    if (!str_contains($body, $link)) $body .= "\n\n" . $link;
    $ok = send_mail([(string)$app['email']], fill_template($subject, $app), $body . "\n");
    record_message((int)$app['id'], 'confirmation', (string)$app['email'], fill_template($subject, $app), '', $ok ? 'sent' : 'failed'); // body holds the link: not stored
}

/** The team hears that an application arrived: the job title, the reference and a link, nothing more. */
function mail_team_new_application(array $app): void
{
    $jobId = (int)$app['job_id'];
    $title = plain_title($jobId);
    /* translators: %s: the job title */
    send_mail(team_for(job_details($jobId)['team'], 'new'), sprintf(__('New application: %s', 'gatecraft-careers'), $title),
        /* translators: 1: the job title, 2: reference code */
        sprintf(__("A new application arrived for \"%1\$s\" (reference %2\$s). Sign in to review it.", 'gatecraft-careers'), $title, $app['ref']) . "\n\n" . application_link((int)$app['id']) . "\n");
}

/* The careers list -------------------------------------------------------------------------------------------------- */

const LIST_PER_PAGE = 20;

/** Filters from the address: only known terms and keys get through. */
function list_filters(): array
{
    $f = ['dept' => '', 'loc' => '', 'type' => '', 'work' => '', 'q' => mb_substr(get_str('gccareers_q', 100), 0, 100), 'page' => max(1, get_int('gccareers_p', 1))];
    foreach (['dept' => TAX_DEPARTMENT, 'loc' => TAX_LOCATION] as $k => $tax) {
        $slug = sanitize_title(get_str('gccareers_' . $k, 200));
        if ($slug !== '' && get_term_by('slug', $slug, $tax)) $f[$k] = $slug;
    }
    $type = get_str('gccareers_type', 20);
    if (isset(job_types()[$type])) $f['type'] = $type;
    $work = get_str('gccareers_work', 20);
    if (isset(job_workplaces()[$work])) $f['work'] = $work;
    return $f;
}

/**
 * Options for a careers list from a shortcode, block or widget, checked: filters (shown unless "no"), and a department,
 * location or employment type the list is limited to. Unknown values are dropped.
 */
function list_options(array $raw): array
{
    $o = ['filters' => !in_array(strtolower((string)($raw['filters'] ?? '')), ['no', '0', 'false', 'off'], true), 'fixed' => []];
    foreach (['dept' => TAX_DEPARTMENT, 'loc' => TAX_LOCATION] as $k => $tax) {
        $slug = sanitize_title((string)($raw[$k] ?? ''));
        if ($slug !== '' && get_term_by('slug', $slug, $tax)) $o['fixed'][$k] = $slug;
    }
    $type = (string)($raw['type'] ?? '');
    if (isset(job_types()[$type])) $o['fixed']['type'] = $type;
    return $o;
}

/** The careers list as a string, for the shortcode and the block. */
function render_job_list(array $raw = []): string
{
    ob_start();
    print_job_list($raw);
    return (string)ob_get_clean();
}

/** The careers list. Open and Paused jobs only, newest first. */
function print_job_list(array $raw = []): void
{
    public_assets();
    $o = list_options($raw);
    $f = array_merge(list_filters(), $o['fixed']);
    $meta = [['relation' => 'OR', ['key' => '_gccareers_state', 'value' => ['open', 'paused'], 'compare' => 'IN'], ['key' => '_gccareers_state', 'compare' => 'NOT EXISTS']]];
    if ($f['type'] !== '') $meta[] = ['key' => '_gccareers_type', 'value' => $f['type']];
    if ($f['work'] !== '') $meta[] = ['key' => '_gccareers_workplace', 'value' => $f['work']];
    $tax = [];
    if ($f['dept'] !== '') $tax[] = ['taxonomy' => TAX_DEPARTMENT, 'field' => 'slug', 'terms' => $f['dept']];
    if ($f['loc'] !== '') $tax[] = ['taxonomy' => TAX_LOCATION, 'field' => 'slug', 'terms' => $f['loc']];
    $q = new \WP_Query([
        'post_type' => JOB_TYPE, 'post_status' => 'publish', 'posts_per_page' => LIST_PER_PAGE, 'paged' => $f['page'],
        's' => $f['q'], 'meta_query' => $meta, 'tax_query' => $tax, 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true,
    ]);
    $jobs = [];
    foreach ($q->posts as $p) $jobs[] = ['id' => $p->ID, 'facts' => job_facts($p->ID), 'paused' => job_details($p->ID)['state'] === 'paused'];
    $base = remove_query_arg(['gccareers_dept', 'gccareers_loc', 'gccareers_type', 'gccareers_work', 'gccareers_q', 'gccareers_p']);
    render('public/job-list', [
        'jobs' => $jobs, 'f' => $f, 'pages' => (int)$q->max_num_pages, 'base' => $base, 'filters' => $o['filters'], 'fixed' => $o['fixed'],
        'depts' => get_terms(['taxonomy' => TAX_DEPARTMENT, 'hide_empty' => true]),
        'locs' => get_terms(['taxonomy' => TAX_LOCATION, 'hide_empty' => true]),
    ]);
}

// [gccareers_jobs], optionally with filters="no", department="slug", location="slug" or type="full_time".
add_shortcode('gccareers_jobs', function ($atts): string {
    $a = (array)$atts;
    return render_job_list(['filters' => $a['filters'] ?? '', 'dept' => $a['department'] ?? '', 'loc' => $a['location'] ?? '', 'type' => $a['type'] ?? '']);
});

add_action('init', function (): void {
    register_block_type(GCCAREERS_DIR . 'blocks/job-list', ['render_callback' => fn(): string => render_job_list()]);
});

/* Search engines: JobPosting ------------------------------------------------------------------------------------- */

const SCHEMA_TYPES = ['full_time' => 'FULL_TIME', 'part_time' => 'PART_TIME', 'contract' => 'CONTRACTOR', 'temporary' => 'TEMPORARY', 'intern' => 'INTERN', 'volunteer' => 'VOLUNTEER', 'other' => 'OTHER'];
const SCHEMA_UNITS = ['hour' => 'HOUR', 'day' => 'DAY', 'month' => 'MONTH', 'year' => 'YEAR'];

/** JobPosting data for an Open job, or [] for any other. */
function job_schema(int $jobId): array
{
    if (!job_open($jobId)) return [];
    $post = get_post($jobId);
    $d = job_details($jobId);
    $s = settings();
    $org = ['@type' => 'Organization', 'name' => company_name(), 'sameAs' => home_url('/')];
    $logo = (int)$s['logo_id'] > 0 ? wp_get_attachment_image_url((int)$s['logo_id'], 'full') : '';
    if ($logo) $org['logo'] = $logo;
    $data = [
        '@context' => 'https://schema.org/', '@type' => 'JobPosting',
        'title' => plain_title($jobId),
        'description' => wp_kses_post(do_blocks((string)$post->post_content)),
        'datePosted' => get_post_time('c', true, $jobId),
        'employmentType' => SCHEMA_TYPES[$d['type']],
        'hiringOrganization' => $org,
        'directApply' => true,
    ];
    if ($d['close'] !== '') $data['validThrough'] = wp_date('c', (int)strtotime($d['close'] . ' 23:59:59 ' . wp_timezone_string()));
    $places = [];
    $countries = [];
    foreach ((array)wp_get_post_terms($jobId, TAX_LOCATION) as $t) {
        if (!$t instanceof \WP_Term) continue;
        $addr = ['@type' => 'PostalAddress'];
        foreach (['locality' => 'addressLocality', 'region' => 'addressRegion', 'country' => 'addressCountry'] as $k => $prop) {
            $val = (string)get_term_meta($t->term_id, '_gccareers_' . $k, true);
            if ($val !== '') $addr[$prop] = $val;
        }
        if (!isset($addr['addressLocality'])) $addr['addressLocality'] = $t->name;
        if (isset($addr['addressCountry'])) $countries[] = $addr['addressCountry'];
        $places[] = ['@type' => 'Place', 'address' => $addr];
    }
    if ($d['workplace'] === 'remote') {
        $data['jobLocationType'] = 'TELECOMMUTE';
        if ($countries) $data['applicantLocationRequirements'] = array_map(fn($c) => ['@type' => 'Country', 'name' => $c], array_values(array_unique($countries)));
    }
    if ($places && $d['workplace'] !== 'remote') $data['jobLocation'] = count($places) === 1 ? $places[0] : $places;
    if ($d['currency'] !== '' && ($d['salary_min'] !== '' || $d['salary_max'] !== '')) {
        $value = ['@type' => 'QuantitativeValue', 'unitText' => SCHEMA_UNITS[$d['period']]];
        if ($d['salary_min'] !== '') $value['minValue'] = (int)$d['salary_min'];
        if ($d['salary_max'] !== '') $value['maxValue'] = (int)$d['salary_max'];
        $data['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => $d['currency'], 'value' => $value];
    }
    return $data;
}

add_action('wp_head', function (): void {
    $jobId = current_job_id();
    $data = $jobId ? job_schema($jobId) : [];
    // JSON_HEX_TAG turns < and > into < and >, so nothing in a job can close the script element.
    if ($data) wp_print_inline_script_tag((string)wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP), ['type' => 'application/ld+json']);
});

/* The applicant's private status page ------------------------------------------------------------------------- */

/**
 * /careers-status/. The emailed link (?t=) only sets a short, path-scoped cookie and redirects to the clean address, so
 * the token does not stay in history or leak in a referrer. Withdraw and delete are POSTs with a confirm step; the
 * delete link (?d=) from the second email works the same way as the status link.
 */
function status_page(): void
{
    private_headers();
    if (method() === 'POST') {
        if (!nonce_ok()) abort_expired();
        if (!origin_ok()) abort(403, __('This request came from another site and was refused.', 'gatecraft-careers'));
        status_action((string)post_field('gccareers_action', 'line', 20));
        return;
    }
    $t = get_token('t');
    if ($t !== '') {
        set_private_cookie(STATUS_COOKIE, $t, COOKIE_SECONDS);
        wp_safe_redirect(status_url());
        exit;
    }
    $d = get_token('d');
    if ($d !== '') {
        set_private_cookie(ERASE_COOKIE, $d, COOKIE_SECONDS);
        wp_safe_redirect(add_query_arg('step', 'erase', status_url()));
        exit;
    }
    $app = application_by_token(cookie_token(STATUS_COOKIE));
    $step = get_str('step', 20);
    $done = get_str('done', 20);
    $view = ['app' => $app, 'mode' => 'status', 'done' => in_array($done, ['withdrawn', 'sent', 'erased', 'kept'], true) ? $done : ''];
    if ($step === 'erase') {
        $erase = application_by_erase_token(cookie_token(ERASE_COOKIE));
        $view = ['app' => $erase, 'mode' => $erase ? 'erase_confirm' : 'expired', 'done' => ''];
    } elseif ($view['done'] === 'erased') {
        $view['mode'] = 'erased';
    } elseif (!$app) {
        $view['mode'] = 'missing';
    } elseif ($step === 'withdraw') {
        $view['mode'] = 'withdraw_confirm';
    }
    if (in_array($view['mode'], ['missing', 'expired'], true)) status_header(404);
    render('public/status', $view + ['can_withdraw' => $app && can_withdraw($app)]);
}

function can_withdraw(array $app): bool
{
    return !in_array($app['stage'], FINAL_STAGES, true) || ((int)$app['review'] === 1 && $app['stage'] === 'not_suitable');
}

/** Withdraw, ask for the delete email, or delete. Always ends in a redirect. */
function status_action(string $action): void
{
    if (!nonce_ok()) abort_expired();
    $back = status_url();
    if ($action === 'erase_confirm') {
        $app = application_by_erase_token(cookie_token(ERASE_COOKIE));
        if ($app) {
            erase_application($app, 'applicant');
            set_private_cookie(STATUS_COOKIE, '', 0);
        }
        set_private_cookie(ERASE_COOKIE, '', 0);
        wp_safe_redirect(add_query_arg('done', $app ? 'erased' : 'kept', $back));
        exit;
    }
    $app = application_by_token(cookie_token(STATUS_COOKIE));
    if (!$app) {
        wp_safe_redirect($back);
        exit;
    }
    if ($action === 'withdraw' && can_withdraw($app)) {
        withdraw_application($app);
        wp_safe_redirect(add_query_arg('done', 'withdrawn', $back));
        exit;
    }
    if ($action === 'erase_request') {
        if (rate_limit('erase_request', (string)$app['id'], 3, DAY_IN_SECONDS)) request_erase($app);
        wp_safe_redirect(add_query_arg('done', 'sent', $back));
        exit;
    }
    wp_safe_redirect($back);
    exit;
}
