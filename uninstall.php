<?php
/*
 * Runs when the plugin is deleted from the Plugins screen. Data is removed only when the owner turned on
 * "Delete all data when the plugin is deleted" in Settings. Otherwise everything stays.
 */
declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

$gccareers_settings = get_option('gccareers_settings', []);
if (!is_array($gccareers_settings) || empty($gccareers_settings['delete_data'])) return;

global $wpdb;

// Jobs, with their meta, terms links and revisions.
$gccareers_jobs = get_posts(['post_type' => 'gccareers_job', 'post_status' => ['publish', 'future', 'draft', 'pending', 'private', 'trash', 'auto-draft'], 'numberposts' => -1, 'fields' => 'ids']);
foreach ($gccareers_jobs as $gccareers_id) wp_delete_post((int)$gccareers_id, true);

// Departments and Locations: the taxonomies are not registered during uninstall, so register them just long enough.
foreach (['gccareers_department', 'gccareers_location'] as $gccareers_tax) {
    register_taxonomy($gccareers_tax, 'gccareers_job', ['public' => false]);
    $gccareers_terms = get_terms(['taxonomy' => $gccareers_tax, 'hide_empty' => false, 'fields' => 'ids']);
    if (is_array($gccareers_terms)) foreach ($gccareers_terms as $gccareers_term) wp_delete_term((int)$gccareers_term, $gccareers_tax);
    delete_option($gccareers_tax . '_children'); // WordPress's own cache for term trees
}
wp_clear_scheduled_hook('gccareers_daily');
wp_clear_scheduled_hook('gccareers_hourly');

// Resumes: the whole private folder, then the tables.
$gccareers_private = trailingslashit((string)wp_upload_dir(null, false)['basedir']) . 'gccareers-private';
if (is_dir($gccareers_private)) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
    (new WP_Filesystem_Direct(null))->rmdir($gccareers_private, true);
}
foreach (['audit', 'rate_limits', 'applications', 'files', 'notes', 'messages'] as $gccareers_table) {
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'gccareers_' . $gccareers_table));
}
delete_option('gccareers_settings');
delete_option('gccareers_db_version');
delete_option('gccareers_private_dir');
delete_option('gccareers_flush_rewrite');
delete_transient('gccareers_cap_mail');
foreach (get_users(['fields' => 'ID']) as $gccareers_user_id) delete_transient('gccareers_error_' . (int)$gccareers_user_id);
delete_metadata('user', 0, 'gccareers_notify', '', true);
delete_metadata('post', 0, '_gccareers_closing_sent', '', true);

foreach (['gccareers_hiring_manager', 'gccareers_recruiter'] as $gccareers_role) remove_role($gccareers_role);
foreach (wp_roles()->role_objects as $gccareers_role_object) {
    $gccareers_role_object->remove_cap('gccareers_manage');
    $gccareers_role_object->remove_cap('gccareers_recruit');
    foreach (['edit', 'edit_others', 'edit_published', 'edit_private', 'publish', 'read_private', 'delete', 'delete_others', 'delete_published', 'delete_private'] as $gccareers_cap) {
        $gccareers_role_object->remove_cap($gccareers_cap . '_gccareers_jobs');
    }
}
