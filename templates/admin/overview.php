<?php
/* Overview. $v['can_manage'], $v['can_add'], $v['c']: job_counts(), $v['a']: application_counts(), $v['saved']: setup just finished. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_c = $v['c'];
$gccareers_any = $gccareers_c['open'] + $gccareers_c['paused'] + $gccareers_c['closed'] + $gccareers_c['draft'] > 0;
$gccareers_actions = $v['can_add'] ? [[__('Add job', 'gatecraft-careers'), admin_url('post-new.php?post_type=' . JOB_TYPE), 'btn-primary']] : [];
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Overview', 'gatecraft-careers'), 'lede' => __('Your open jobs and the applications waiting for your team.', 'gatecraft-careers'), 'actions' => $gccareers_actions]); ?>
	<?php if ($v['saved']) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__('Setup saved. You can change it any time in Settings.', 'gatecraft-careers'); ?></p></div>
	<?php endif; ?>
	<?php if (!$gccareers_any) : ?>
		<div class="empty">
			<p class="empty-title"><?php echo esc_html__('No jobs yet', 'gatecraft-careers'); ?></p>
			<?php if ($v['can_add']) : ?>
				<p><?php echo esc_html__('Write your first job. It stays a draft until you publish it.', 'gatecraft-careers'); ?></p>
				<p><a class="btn btn-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . JOB_TYPE)); ?>"><?php echo esc_html__('Add job', 'gatecraft-careers'); ?></a></p>
			<?php else : ?>
				<p><?php echo esc_html__('A hiring manager will add jobs here. You will see their applications once you are on a hiring team.', 'gatecraft-careers'); ?></p>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="stats">
			<?php foreach (['open' => __('Open', 'gatecraft-careers'), 'paused' => __('Paused', 'gatecraft-careers'), 'closed' => __('Closed', 'gatecraft-careers'), 'draft' => __('Drafts', 'gatecraft-careers')] as $gccareers_key => $gccareers_label) : ?>
				<div class="stat"><span class="stat-num"><?php echo esc_html(number_format_i18n($gccareers_c[$gccareers_key])); ?></span><span class="stat-label"><?php echo esc_html($gccareers_label); ?></span></div>
			<?php endforeach; ?>
		</div>
		<div class="stats">
			<a class="stat" href="<?php echo esc_url(admin_link('gccareers-applications', ['stage' => 'new'])); ?>"><span class="stat-num"><?php echo esc_html(number_format_i18n($v['a']['new'])); ?></span><span class="stat-label"><?php echo esc_html__('Applications in New', 'gatecraft-careers'); ?></span></a>
			<a class="stat" href="<?php echo esc_url(admin_link('gccareers-applications', ['from' => wp_date('Y-m-d', time() - 6 * DAY_IN_SECONDS)])); ?>"><span class="stat-num"><?php echo esc_html(number_format_i18n($v['a']['week'])); ?></span><span class="stat-label"><?php echo esc_html__('Arrived this week', 'gatecraft-careers'); ?></span></a>
			<a class="<?php echo esc_attr('stat' . ($v['a']['stale'] ? ' stat-warn' : '')); ?>" href="<?php echo esc_url(admin_link('gccareers-applications', ['stage' => 'stale'])); ?>"><span class="stat-num"><?php echo esc_html(number_format_i18n($v['a']['stale'])); ?></span><span class="stat-label"><?php /* translators: %d: number of days */ echo esc_html(sprintf(__('Waiting in New over %d days', 'gatecraft-careers'), STALE_DAYS)); ?></span></a>
		</div>
		<div class="card">
			<h2 class="section-title"><?php echo esc_html__('Closing in the next 7 days', 'gatecraft-careers'); ?></h2>
			<?php if (!$gccareers_c['closing']) : ?>
				<p class="help"><?php echo esc_html__('No open job closes this week.', 'gatecraft-careers'); ?></p>
			<?php else : ?>
				<ul class="check-list">
					<?php foreach ($gccareers_c['closing'] as $gccareers_job) : ?>
						<li><?php if (current_user_can('edit_post', $gccareers_job['id'])) : ?><a href="<?php echo esc_url((string)get_edit_post_link($gccareers_job['id'], 'raw')); ?>"><?php echo esc_html(get_the_title($gccareers_job['id'])); ?></a><?php else : echo esc_html(get_the_title($gccareers_job['id'])); endif; ?>
							<span class="help"><?php echo esc_html(wp_date((string)get_option('date_format'), (int)strtotime($gccareers_job['close'] . ' 12:00:00'))); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
