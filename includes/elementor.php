<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Elementor widgets: "Job list", "Job" and "Apply button", in a Gatecraft Careers group in Elementor's panel. They print
 * what the shortcode and the job page print, through the same functions. Nothing here runs unless Elementor is active:
 * the widget classes are loaded only from Elementor's own registration hook (includes/elementor-widgets.php).
 */

add_action('elementor/elements/categories_registered', function ($manager): void {
    $manager->add_category('gccareers', ['title' => __('Gatecraft Careers', 'gatecraft-careers'), 'icon' => 'eicon-person']);
});

add_action('elementor/widgets/register', function ($widgets): void {
    require_once GCCAREERS_DIR . 'includes/elementor-widgets.php';
    $widgets->register(new Elementor_Job_List());
    $widgets->register(new Elementor_Job());
    $widgets->register(new Elementor_Apply_Button());
});

/** Jobs a widget can show: published and Open or Paused, by title. Post id => title. */
function elementor_job_options(): array
{
    $out = [];
    $ids = get_posts([
        'post_type' => JOB_TYPE, 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids',
        'meta_query' => [['relation' => 'OR', ['key' => '_gccareers_state', 'value' => ['open', 'paused'], 'compare' => 'IN'], ['key' => '_gccareers_state', 'compare' => 'NOT EXISTS']]],
    ]);
    foreach ($ids as $id) $out[(string)$id] = plain_title((int)$id);
    return $out;
}

/** Terms of a job taxonomy, for a list widget limited to one. Slug => name, with "All" first. */
function elementor_term_options(string $tax): array
{
    $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false]);
    return ['' => __('All', 'gatecraft-careers')] + (is_array($terms) ? wp_list_pluck($terms, 'name', 'slug') : []);
}

/** True in Elementor's editor or its preview, where a widget with nothing to show explains itself. */
function elementor_editing(): bool
{
    if (!class_exists('\Elementor\Plugin')) return false;
    $el = \Elementor\Plugin::$instance;
    return ($el->editor && $el->editor->is_edit_mode()) || ($el->preview && $el->preview->is_preview_mode());
}

/**
 * The job a widget is about: the chosen one, or with "current" the job of the page it is on (a job page template).
 * 0 when there is none or it is not published.
 */
function elementor_job_id(string $choice): int
{
    $id = $choice === 'current' || $choice === '' ? current_job_id() : absint($choice);
    return $id && get_post_type($id) === JOB_TYPE && get_post_status($id) === 'publish' ? $id : 0;
}
