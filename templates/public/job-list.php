<?php
/*
 * The careers list. $v['jobs']: [id, facts, paused]; $v['f']: list_filters(); $v['pages']; $v['base']: this page's
 * address without filters; $v['depts'], $v['locs']: terms in use; $v['filters']: show the filter form; $v['fixed']: key =>
 * value the list is limited to (its filter is not offered). The filter form uses GET, so results can be shared.
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_f = $v['f'];
$gccareers_any = implode('', array_diff_key(array_intersect_key($gccareers_f, array_flip(['dept', 'loc', 'type', 'work', 'q'])), $v['fixed'])) !== '';
$gccareers_selects = [
	'dept' => [__('Department', 'gatecraft-careers'), is_array($v['depts']) ? wp_list_pluck($v['depts'], 'name', 'slug') : []],
	'loc' => [__('Location', 'gatecraft-careers'), is_array($v['locs']) ? wp_list_pluck($v['locs'], 'name', 'slug') : []],
	'type' => [__('Employment type', 'gatecraft-careers'), job_types()],
	'work' => [__('Workplace', 'gatecraft-careers'), job_workplaces()],
];
?>
<div class="gccareers-public gccareers-list">
	<?php if ($v['filters']) : ?>
	<form class="gccareers-filters" method="get" action="<?php echo esc_url($v['base']); ?>" role="search">
		<div class="gccareers-field">
			<label for="gccareers-q"><?php echo esc_html__('Search jobs', 'gatecraft-careers'); ?></label>
			<input id="gccareers-q" type="search" name="gccareers_q" maxlength="100" value="<?php echo esc_attr($gccareers_f['q']); ?>">
		</div>
		<?php foreach ($gccareers_selects as $gccareers_key => [$gccareers_label, $gccareers_opts]) : if (!$gccareers_opts || isset($v['fixed'][$gccareers_key])) continue; ?>
			<div class="gccareers-field">
				<label for="<?php echo esc_attr('gccareers-f-' . $gccareers_key); ?>"><?php echo esc_html($gccareers_label); ?></label>
				<select id="<?php echo esc_attr('gccareers-f-' . $gccareers_key); ?>" name="<?php echo esc_attr('gccareers_' . $gccareers_key); ?>">
					<option value=""><?php echo esc_html__('All', 'gatecraft-careers'); ?></option>
					<?php foreach ($gccareers_opts as $gccareers_ov => $gccareers_ol) : ?>
						<option value="<?php echo esc_attr((string)$gccareers_ov); ?>" <?php selected($gccareers_f[$gccareers_key], (string)$gccareers_ov); ?>><?php echo esc_html((string)$gccareers_ol); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endforeach; ?>
		<div class="gccareers-filter-actions">
			<button type="submit" class="gccareers-button"><?php echo esc_html__('Show jobs', 'gatecraft-careers'); ?></button>
			<?php if ($gccareers_any) : ?><a href="<?php echo esc_url($v['base']); ?>"><?php echo esc_html__('Clear filters', 'gatecraft-careers'); ?></a><?php endif; ?>
		</div>
	</form>
	<?php endif; ?>
	<?php if (!$v['jobs']) : ?>
		<p class="gccareers-empty"><?php echo esc_html($gccareers_any ? __('No jobs match these filters.', 'gatecraft-careers') : __('There are no open jobs right now. Please check back soon.', 'gatecraft-careers')); ?></p>
	<?php else : ?>
		<ul class="gccareers-jobs">
			<?php foreach ($v['jobs'] as $gccareers_job) : $gccareers_fx = $gccareers_job['facts']; ?>
				<li class="gccareers-job">
					<?php if (isset($gccareers_fx['department'])) : ?><p class="gccareers-job-dept"><?php echo esc_html($gccareers_fx['department']); ?></p><?php endif; ?>
					<h3 class="gccareers-job-name"><a href="<?php echo esc_url((string)get_permalink($gccareers_job['id'])); ?>"><?php echo esc_html(get_the_title($gccareers_job['id'])); ?></a></h3>
					<ul class="gccareers-chips">
						<?php if (isset($gccareers_fx['location'])) : ?><li><svg class="gccareers-pin" aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z"/></svg><?php echo esc_html($gccareers_fx['location']); ?></li><?php endif; ?>
						<li><?php echo esc_html($gccareers_fx['type']); ?></li>
						<li><?php echo esc_html($gccareers_fx['workplace']); ?></li>
						<?php if ($gccareers_job['paused']) : ?><li class="gccareers-chip-paused"><?php echo esc_html__('Applications paused', 'gatecraft-careers'); ?></li><?php endif; ?>
					</ul>
					<?php if (isset($gccareers_fx['salary'])) : ?><p class="gccareers-job-pay"><?php echo esc_html($gccareers_fx['salary']); ?></p><?php endif; ?>
					<p class="gccareers-job-foot">
						<span><?php echo esc_html($gccareers_fx['close'] ?? __('Open until filled', 'gatecraft-careers')); ?></span>
						<span class="gccareers-job-more" aria-hidden="true"><?php echo esc_html__('View job', 'gatecraft-careers'); ?> &rarr;</span>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ($v['pages'] > 1) : ?>
			<nav class="gccareers-pager" aria-label="<?php echo esc_attr__('More jobs', 'gatecraft-careers'); ?>">
				<?php for ($gccareers_i = 1; $gccareers_i <= $v['pages']; $gccareers_i++) : ?>
					<?php if ($gccareers_i === $gccareers_f['page']) : ?>
						<span aria-current="page"><?php echo esc_html(number_format_i18n($gccareers_i)); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url(add_query_arg(array_filter(['gccareers_dept' => $gccareers_f['dept'], 'gccareers_loc' => $gccareers_f['loc'], 'gccareers_type' => $gccareers_f['type'], 'gccareers_work' => $gccareers_f['work'], 'gccareers_q' => $gccareers_f['q'], 'gccareers_p' => $gccareers_i > 1 ? $gccareers_i : '']), $v['base'])); ?>"><?php echo esc_html(number_format_i18n($gccareers_i)); ?></a>
					<?php endif; ?>
				<?php endfor; ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
