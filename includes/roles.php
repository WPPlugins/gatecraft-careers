<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Two capabilities and two roles.
 *   gccareers_manage   all jobs, settings and the activity log
 *   gccareers_recruit  applications (from phase 5: only for jobs where the user is on the hiring team)
 * Hiring manager has both, Recruiter has recruit only. Administrators get both. Neither role grants other site access.
 * Hiring managers and administrators also get the job post type's own capabilities (JOB_CAPS); Recruiters do not.
 */
const CAP_MANAGE = 'gccareers_manage';
const CAP_RECRUIT = 'gccareers_recruit';
const JOB_CAPS = [
    'edit_gccareers_jobs', 'edit_others_gccareers_jobs', 'edit_published_gccareers_jobs', 'edit_private_gccareers_jobs',
    'publish_gccareers_jobs', 'read_private_gccareers_jobs',
    'delete_gccareers_jobs', 'delete_others_gccareers_jobs', 'delete_published_gccareers_jobs', 'delete_private_gccareers_jobs',
];
const ROLES = [
    'gccareers_hiring_manager' => ['Hiring manager', [CAP_MANAGE, CAP_RECRUIT, ...JOB_CAPS]],
    'gccareers_recruiter' => ['Recruiter', [CAP_RECRUIT]],
];

/** Create the roles and give administrators both capabilities. Safe to run again: it only adds what is missing. */
function ensure_roles(): void
{
    foreach (ROLES as $slug => [$name, $caps]) {
        $role = get_role($slug) ?? add_role($slug, $name, ['read' => true]);
        if (!$role) continue;
        foreach ($caps as $cap) {
            if (!$role->has_cap($cap)) $role->add_cap($cap);
        }
    }
    $admin = get_role('administrator');
    if ($admin) {
        foreach ([CAP_MANAGE, CAP_RECRUIT, ...JOB_CAPS] as $cap) {
            if (!$admin->has_cap($cap)) $admin->add_cap($cap);
        }
    }
}

/** Remove the roles and capabilities (uninstall with "Delete all data" only). */
function remove_roles(): void
{
    foreach (array_keys(ROLES) as $slug) remove_role($slug);
    foreach (wp_roles()->role_objects as $role) {
        foreach ([CAP_MANAGE, CAP_RECRUIT, ...JOB_CAPS] as $cap) $role->remove_cap($cap);
    }
}

// Role names in the site language: WordPress translates role names in its own text domain, so hand it ours.
add_filter('gettext_with_context_default', function (string $translation, string $text, string $context): string {
    if ($context !== 'User role') return $translation;
    if ($text === 'Hiring manager') return __('Hiring manager', 'gatecraft-careers');
    if ($text === 'Recruiter') return __('Recruiter', 'gatecraft-careers');
    return $translation;
}, 10, 3);
