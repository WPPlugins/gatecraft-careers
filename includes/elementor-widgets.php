<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * The Elementor widget classes. Loaded only from Elementor's "elementor/widgets/register" hook (includes/elementor.php),
 * so \Elementor\Widget_Base always exists here. Every widget prints through print_job_list() or print_job_parts(), whose
 * templates escape everything they print.
 */

abstract class Elementor_Widget extends \Elementor\Widget_Base
{
    public function get_categories(): array
    {
        return ['gccareers'];
    }

    public function get_keywords(): array
    {
        return ['jobs', 'careers', 'hiring', 'apply', 'gatecraft'];
    }

    public function get_style_depends(): array
    {
        return ['gccareers-public'];
    }

    /** Jobs open and close, and the form carries a nonce: Elementor must never cache the output. */
    protected function is_dynamic_content(): bool
    {
        return true;
    }

    /** A short note shown only to editors, for a widget that has nothing to show. */
    protected function editor_note(string $msg): void
    {
        if (elementor_editing()) echo '<p class="gccareers-public gccareers-elementor-note">' . esc_html($msg) . '</p>';
    }

    /** The job picker: the job of the page the widget is on (for a job page template), or a chosen job. */
    protected function job_control(): void
    {
        $this->add_control('job', [
            'label' => __('Job', 'gatecraft-careers'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['current' => __('The job of this page (for a job page template)', 'gatecraft-careers')] + elementor_job_options(),
            'default' => 'current',
        ]);
    }
}

class Elementor_Job_List extends Elementor_Widget
{
    public function get_name(): string { return 'gccareers_job_list'; }
    public function get_title(): string { return __('Job list', 'gatecraft-careers'); }
    public function get_icon(): string { return 'eicon-post-list'; }
    public function get_script_depends(): array { return []; }

    protected function register_controls(): void
    {
        $this->start_controls_section('content', ['label' => __('Job list', 'gatecraft-careers')]);
        $this->add_control('filters', ['label' => __('Show search and filters', 'gatecraft-careers'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes']);
        $this->add_control('dept', ['label' => __('Only this department', 'gatecraft-careers'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => elementor_term_options(TAX_DEPARTMENT), 'default' => '']);
        $this->add_control('loc', ['label' => __('Only this location', 'gatecraft-careers'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => elementor_term_options(TAX_LOCATION), 'default' => '']);
        $this->add_control('type', ['label' => __('Only this employment type', 'gatecraft-careers'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => ['' => __('All', 'gatecraft-careers')] + job_types(), 'default' => '']);
        $this->end_controls_section();
    }

    protected function render(): void
    {
        $s = $this->get_settings_for_display();
        print_job_list(['filters' => ($s['filters'] ?? '') === 'yes' ? 'yes' : 'no', 'dept' => (string)($s['dept'] ?? ''), 'loc' => (string)($s['loc'] ?? ''), 'type' => (string)($s['type'] ?? '')]);
    }
}

class Elementor_Job extends Elementor_Widget
{
    public function get_name(): string { return 'gccareers_job'; }
    public function get_title(): string { return __('Job and apply form', 'gatecraft-careers'); }
    public function get_icon(): string { return 'eicon-form-horizontal'; }
    public function get_script_depends(): array { return ['gccareers-public']; }

    protected function register_controls(): void
    {
        $this->start_controls_section('content', ['label' => __('Job', 'gatecraft-careers')]);
        $this->job_control();
        foreach (['title' => __('Show the job title', 'gatecraft-careers'), 'facts' => __('Show the key facts', 'gatecraft-careers'), 'description' => __('Show the description', 'gatecraft-careers'), 'form' => __('Show the apply form', 'gatecraft-careers')] as $key => $label) {
            // On a job page template the theme builder shows the title and description itself, so those start off.
            $this->add_control($key, ['label' => $label, 'type' => \Elementor\Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => in_array($key, ['facts', 'form'], true) ? 'yes' : '']);
        }
        $this->add_control('help', ['type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => esc_html__('Applications are sent to the job\'s own page, which shows the thank-you or any mistakes to fix. One apply form per page.', 'gatecraft-careers'), 'content_classes' => 'elementor-descriptor']);
        $this->end_controls_section();
    }

    protected function render(): void
    {
        $s = $this->get_settings_for_display();
        $jobId = elementor_job_id((string)($s['job'] ?? 'current'));
        if (!$jobId) {
            $this->editor_note(($s['job'] ?? 'current') === 'current' ? __('This widget shows the job of the page it is on. Choose a job to see it here.', 'gatecraft-careers') : __('This job is no longer published.', 'gatecraft-careers'));
            return;
        }
        print_job_parts($jobId, ['title' => ($s['title'] ?? '') === 'yes', 'facts' => ($s['facts'] ?? '') === 'yes', 'description' => ($s['description'] ?? '') === 'yes', 'form' => ($s['form'] ?? '') === 'yes']);
    }
}

class Elementor_Apply_Button extends Elementor_Widget
{
    public function get_name(): string { return 'gccareers_apply_button'; }
    public function get_title(): string { return __('Apply button', 'gatecraft-careers'); }
    public function get_icon(): string { return 'eicon-button'; }
    public function get_script_depends(): array { return []; }

    protected function register_controls(): void
    {
        $this->start_controls_section('content', ['label' => __('Apply button', 'gatecraft-careers')]);
        $this->job_control();
        $this->add_control('label', ['label' => __('Button text', 'gatecraft-careers'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __('Apply now', 'gatecraft-careers')]);
        $this->add_responsive_control('align', [
            'label' => __('Alignment', 'gatecraft-careers'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => ['left' => ['title' => __('Left', 'gatecraft-careers'), 'icon' => 'eicon-text-align-left'], 'center' => ['title' => __('Center', 'gatecraft-careers'), 'icon' => 'eicon-text-align-center'], 'right' => ['title' => __('Right', 'gatecraft-careers'), 'icon' => 'eicon-text-align-right']],
            'selectors' => ['{{WRAPPER}} .gccareers-apply-link' => 'text-align: {{VALUE}};'],
        ]);
        $this->end_controls_section();
    }

    protected function render(): void
    {
        $s = $this->get_settings_for_display();
        $jobId = elementor_job_id((string)($s['job'] ?? 'current'));
        if (!$jobId || !job_open($jobId)) {
            $this->editor_note($jobId ? __('This job is not taking applications, so the button is hidden.', 'gatecraft-careers') : __('This widget shows the job of the page it is on. Choose a job to see it here.', 'gatecraft-careers'));
            return;
        }
        public_assets();
        $label = trim((string)($s['label'] ?? '')) ?: __('Apply now', 'gatecraft-careers');
        echo '<p class="gccareers-public gccareers-apply-link"><a class="gccareers-button" href="' . esc_url((string)get_permalink($jobId) . '#gccareers-apply') . '">' . esc_html($label) . '</a></p>';
    }
}
