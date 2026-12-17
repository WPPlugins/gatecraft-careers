<?php
/* Dashboard widget. $v['jobs']: open jobs, $v['c']: application_counts(). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="gccareers-widget">
	<ul>
		<?php /* translators: %s: number of jobs */ $gccareers_jobs = sprintf(_n('%s open job', '%s open jobs', $v['jobs'], 'gatecraft-careers'), number_format_i18n($v['jobs'])); ?>
		<li><?php if (current_user_can(CAP_MANAGE)) : ?><a href="<?php echo esc_url(admin_url('edit.php?post_type=' . JOB_TYPE)); ?>"><?php echo esc_html($gccareers_jobs); ?></a><?php else : echo esc_html($gccareers_jobs); endif; ?></li>
		<li><a href="<?php echo esc_url(admin_link('gccareers-applications', ['from' => wp_date('Y-m-d', time() - 6 * DAY_IN_SECONDS)])); ?>"><?php /* translators: %s: number of applications */ echo esc_html(sprintf(_n('%s new application this week', '%s new applications this week', $v['c']['week'], 'gatecraft-careers'), number_format_i18n($v['c']['week']))); ?></a></li>
		<li><a href="<?php echo esc_url(admin_link('gccareers-applications', ['stage' => 'stale'])); ?>"><?php /* translators: 1: number of applications, 2: number of days */ echo esc_html(sprintf(_n('%1$s waiting in New over %2$d days', '%1$s waiting in New over %2$d days', $v['c']['stale'], 'gatecraft-careers'), number_format_i18n($v['c']['stale']), STALE_DAYS)); ?></a></li>
	</ul>
</div>
