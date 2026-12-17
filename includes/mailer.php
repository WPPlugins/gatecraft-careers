<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Plain-text emails only. Addresses must pass is_email() and subjects lose every line break, so nothing a visitor types
 * can reach a mail header. Emails to staff carry a link and the job title, never answers or resumes.
 */

function send_mail(array $to, string $subject, string $body): bool
{
    $to = array_values(array_unique(array_filter($to, fn($a) => is_string($a) && is_email($a))));
    if (!$to) return false;
    $subject = trim(preg_replace('/[\r\n\t]+/', ' ', $subject) ?? '');
    return (bool)wp_mail($to, mb_substr($subject, 0, 200), $body);
}

/** Who hears about a job: its hiring team, else the notification address, else the site admin. */
function team_recipients(array $team): array
{
    $to = [];
    foreach ($team as $uid) {
        $u = get_userdata((int)$uid);
        if ($u && is_email($u->user_email)) $to[] = $u->user_email;
    }
    if (!$to) {
        $fallback = settings()['notify_email'] ?: get_option('admin_email');
        if (is_email($fallback)) $to[] = $fallback;
    }
    return $to;
}

/** Every Hiring manager and administrator who can manage the plugin. */
function manager_recipients(): array
{
    $to = [];
    foreach (get_users(['capability' => CAP_MANAGE, 'fields' => ['user_email'], 'number' => 50]) as $u) {
        if (is_email($u->user_email)) $to[] = $u->user_email;
    }
    return $to ?: team_recipients([]);
}

/** A job title as plain text on one line, for emails and JobPosting data: no tags, no HTML entities ("R&D", not "R&#038;D"). */
function plain_title(int $jobId): string
{
    return trim(preg_replace('/\s+/', ' ', html_entity_decode(wp_strip_all_tags(get_the_title($jobId)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
}

function company_name(): string
{
    $n = trim((string)settings()['company_name']);
    return $n !== '' ? $n : wp_strip_all_tags((string)get_bloginfo('name'));
}
