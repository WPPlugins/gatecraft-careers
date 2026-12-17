<?php
/*
 * Applications, as a list. $v: f (filters), rows, total, pages, jobs (id => title), can_manage, confirmed (password
 * confirmed in the last 15 minutes), done and n (result of a bulk action).
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_f = $v['f'];
$gccareers_labels = stage_labels();
$gccareers_query = array_filter(['job' => $gccareers_f['job'] ? (string)$gccareers_f['job'] : '', 'stage' => $gccareers_f['stage'], 'rating' => $gccareers_f['rating'] ? (string)$gccareers_f['rating'] : '', 'from' => $gccareers_f['from'], 'to' => $gccareers_f['to'], 'sort' => $gccareers_f['sort'] !== 'date' ? $gccareers_f['sort'] : '', 'dir' => $gccareers_f['dir'] !== 'desc' ? $gccareers_f['dir'] : '']);
$gccareers_here = admin_link('gccareers-applications', $gccareers_query + ($gccareers_f['paged'] > 1 ? ['paged' => (string)$gccareers_f['paged']] : []));
$gccareers_sort = function (string $key, string $label) use ($gccareers_f, $gccareers_query): void {
    $dir = $gccareers_f['sort'] === $key && $gccareers_f['dir'] === 'desc' ? 'asc' : 'desc';
    $aria = $gccareers_f['sort'] === $key ? ($gccareers_f['dir'] === 'asc' ? 'ascending' : 'descending') : 'none';
    echo '<th scope="col" aria-sort="' . esc_attr($aria) . '"><a href="' . esc_url(admin_link('gccareers-applications', ['sort' => $key, 'dir' => $dir] + $gccareers_query)) . '">' . esc_html($label) . '</a></th>';
};
$gccareers_done = [
    /* translators: %d: number of applications */
    'moved' => __('Applications moved: %d.', 'gatecraft-careers'),
    /* translators: %d: number of applications */
    'rejected' => __('Applications moved to Not suitable: %d. Their emails go out as set in Settings.', 'gatecraft-careers'),
    /* translators: %d: number of applications */
    'deleted' => __('Applications deleted, with their resumes: %d.', 'gatecraft-careers'),
];
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Applications', 'gatecraft-careers'), 'lede' => __('Everyone who applied to the jobs you work on. Open one to read it and move it on.', 'gatecraft-careers')]); ?>
	<?php render('admin/inbox-nav', ['view' => 'list', 'query' => $gccareers_query]); ?>
	<?php if (isset($gccareers_done[$v['done']])) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf($gccareers_done[$v['done']], $v['n'])); ?></p></div>
	<?php elseif ($v['done'] === 'confirm') : ?>
		<div class="notice notice-warning"><p><?php echo esc_html__('Please sign in again first, then choose the action again.', 'gatecraft-careers'); ?> <a href="<?php echo esc_url(admin_link('gccareers', ['r' => '/confirm', 'back' => $gccareers_here])); ?>"><?php echo esc_html__('Sign in again', 'gatecraft-careers'); ?></a></p></div>
	<?php elseif ($v['done'] === 'none') : ?>
		<div class="notice notice-info is-dismissible"><p><?php echo esc_html__('Nothing changed. Choose some applications and an action.', 'gatecraft-careers'); ?></p></div>
	<?php endif; ?>

	<form class="card filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
		<input type="hidden" name="page" value="gccareers-applications">
		<div class="field-row">
			<div class="field"><label for="gccareers-f-job"><?php echo esc_html__('Job', 'gatecraft-careers'); ?></label>
				<select id="gccareers-f-job" name="job"><option value=""><?php echo esc_html__('All jobs', 'gatecraft-careers'); ?></option>
					<?php foreach ($v['jobs'] as $gccareers_id => $gccareers_title) : ?><option value="<?php echo esc_attr((string)$gccareers_id); ?>" <?php selected($gccareers_f['job'], $gccareers_id); ?>><?php echo esc_html($gccareers_title); ?></option><?php endforeach; ?>
				</select></div>
			<div class="field"><label for="gccareers-f-stage"><?php echo esc_html__('Stage', 'gatecraft-careers'); ?></label>
				<select id="gccareers-f-stage" name="stage"><option value=""><?php echo esc_html__('All stages', 'gatecraft-careers'); ?></option>
					<option value="stale" <?php selected($gccareers_f['stage'], 'stale'); ?>><?php /* translators: %d: number of days */ echo esc_html(sprintf(__('Waiting in New over %d days', 'gatecraft-careers'), STALE_DAYS)); ?></option>
					<?php foreach ($gccareers_labels as $gccareers_key => $gccareers_label) : ?><option value="<?php echo esc_attr($gccareers_key); ?>" <?php selected($gccareers_f['stage'], $gccareers_key); ?>><?php echo esc_html($gccareers_label); ?></option><?php endforeach; ?>
				</select></div>
			<div class="field"><label for="gccareers-f-rating"><?php echo esc_html__('Rating', 'gatecraft-careers'); ?></label>
				<select id="gccareers-f-rating" name="rating"><option value=""><?php echo esc_html__('Any', 'gatecraft-careers'); ?></option>
					<?php for ($gccareers_i = 1; $gccareers_i <= 5; $gccareers_i++) : ?><option value="<?php echo esc_attr((string)$gccareers_i); ?>" <?php selected($gccareers_f['rating'], $gccareers_i); ?>><?php /* translators: %d: number of stars */ echo esc_html(sprintf(_n('%d star or more', '%d stars or more', $gccareers_i, 'gatecraft-careers'), $gccareers_i)); ?></option><?php endfor; ?>
				</select></div>
			<div class="field"><label for="gccareers-f-from"><?php echo esc_html__('Applied from', 'gatecraft-careers'); ?></label><input id="gccareers-f-from" type="date" name="from" value="<?php echo esc_attr($gccareers_f['from']); ?>"></div>
			<div class="field"><label for="gccareers-f-to"><?php echo esc_html__('Applied until', 'gatecraft-careers'); ?></label><input id="gccareers-f-to" type="date" name="to" value="<?php echo esc_attr($gccareers_f['to']); ?>"></div>
		</div>
		<div class="filter-actions"><button type="submit" class="btn btn-primary"><?php echo esc_html__('Show', 'gatecraft-careers'); ?></button> <a class="btn btn-cancel" href="<?php echo esc_url(admin_link('gccareers-applications')); ?>"><?php echo esc_html__('Clear', 'gatecraft-careers'); ?></a></div>
	</form>

	<?php if (!$v['rows']) : ?>
		<div class="empty">
			<p class="empty-title"><?php echo esc_html($gccareers_query ? __('No applications match', 'gatecraft-careers') : __('No applications yet', 'gatecraft-careers')); ?></p>
			<p><?php echo esc_html($gccareers_query ? __('Try fewer filters.', 'gatecraft-careers') : __('Applications to the jobs you work on appear here as they arrive.', 'gatecraft-careers')); ?></p>
		</div>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url(admin_link('gccareers-applications', ['r' => '/bulk'])); ?>">
			<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
			<input type="hidden" name="back" value="<?php echo esc_attr($gccareers_here); ?>">
			<div class="bulk-bar">
				<label for="gccareers-bulk" class="screen-reader-text"><?php echo esc_html__('Action for the chosen applications', 'gatecraft-careers'); ?></label>
				<select id="gccareers-bulk" name="bulk">
					<option value=""><?php echo esc_html__('With the chosen applications...', 'gatecraft-careers'); ?></option>
					<?php foreach (OPEN_STAGES as $gccareers_stage) : ?><option value="<?php echo esc_attr('move:' . $gccareers_stage); ?>"><?php /* translators: %s: stage name */ echo esc_html(sprintf(__('Move to %s, without emails', 'gatecraft-careers'), $gccareers_labels[$gccareers_stage])); ?></option><?php endforeach; ?>
					<option value="reject"><?php echo esc_html__('Not suitable, with the Not suitable email', 'gatecraft-careers'); ?></option>
					<?php if ($v['can_manage']) : ?><option value="delete"><?php echo esc_html__('Delete, with resumes (asks you to sign in again)', 'gatecraft-careers'); ?></option><?php endif; ?>
				</select>
				<button type="submit" class="btn btn-sm"><?php echo esc_html__('Apply', 'gatecraft-careers'); ?></button>
				<span class="help"><?php /* translators: %d: number of applications */ echo esc_html(sprintf(_n('%d application', '%d applications', $v['total'], 'gatecraft-careers'), $v['total'])); ?></span>
			</div>
			<div class="card card-flush"><div class="table-wrap">
				<table class="table">
					<thead><tr>
						<td class="check"><input type="checkbox" class="gccareers-check-all" aria-label="<?php echo esc_attr__('Choose all on this page', 'gatecraft-careers'); ?>"></td>
						<?php $gccareers_sort('name', __('Applicant', 'gatecraft-careers')); ?>
						<th scope="col"><?php echo esc_html__('Job', 'gatecraft-careers'); ?></th>
						<?php $gccareers_sort('stage', __('Stage', 'gatecraft-careers')); ?>
						<?php $gccareers_sort('rating', __('Rating', 'gatecraft-careers')); ?>
						<?php $gccareers_sort('date', __('Applied', 'gatecraft-careers')); ?>
					</tr></thead>
					<tbody>
					<?php foreach ($v['rows'] as $gccareers_row) : $gccareers_stale = is_stale($gccareers_row); ?>
						<tr class="<?php echo esc_attr($gccareers_stale ? 'is-stale' : ''); ?>">
							<td class="check"><input type="checkbox" name="ids[]" value="<?php echo esc_attr((string)$gccareers_row['id']); ?>" aria-label="<?php /* translators: %s: applicant name */ echo esc_attr(sprintf(__('Choose %s', 'gatecraft-careers'), $gccareers_row['name'])); ?>"></td>
							<td><a class="strong" href="<?php echo esc_url(application_link((int)$gccareers_row['id'])); ?>"><?php echo esc_html((string)$gccareers_row['name']); ?></a>
								<span class="help nowrap"><?php echo esc_html((string)$gccareers_row['ref']); ?></span>
								<?php if ((int)$gccareers_row['review'] === 1) : ?><span class="chip chip-warn"><?php echo esc_html__('Screen-out answer: review', 'gatecraft-careers'); ?></span><?php endif; ?>
								<?php if ((int)$gccareers_row['duplicate_of'] > 0) : ?><span class="chip"><?php echo esc_html__('Applied before', 'gatecraft-careers'); ?></span><?php endif; ?>
								<?php if ($gccareers_stale) : ?><span class="chip chip-warn"><?php /* translators: %d: number of days */ echo esc_html(sprintf(__('Waiting over %d days', 'gatecraft-careers'), STALE_DAYS)); ?></span><?php endif; ?></td>
							<td><?php echo esc_html(job_name((int)$gccareers_row['job_id'])); ?></td>
							<td><span class="<?php echo esc_attr('stage stage-' . $gccareers_row['stage']); ?>"><?php echo esc_html($gccareers_labels[$gccareers_row['stage']] ?? ''); ?></span></td>
							<td class="nowrap"><?php render('admin/stars', ['n' => (int)$gccareers_row['rating']]); ?></td>
							<td class="nowrap"><?php echo esc_html(get_date_from_gmt((string)$gccareers_row['created_at'], (string)get_option('date_format'))); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div></div>
		</form>
		<?php if ($v['pages'] > 1) : ?>
			<p class="pager">
				<?php if ($gccareers_f['paged'] > 1) : ?><a class="btn btn-sm" href="<?php echo esc_url(admin_link('gccareers-applications', $gccareers_query + ['paged' => (string)($gccareers_f['paged'] - 1)])); ?>"><?php echo esc_html__('Previous page', 'gatecraft-careers'); ?></a><?php endif; ?>
				<?php if ($gccareers_f['paged'] < $v['pages']) : ?><a class="btn btn-sm" href="<?php echo esc_url(admin_link('gccareers-applications', $gccareers_query + ['paged' => (string)($gccareers_f['paged'] + 1)])); ?>"><?php echo esc_html__('Next page', 'gatecraft-careers'); ?></a><?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ($v['can_manage']) : ?>
			<div class="card export">
				<h2 class="section-title"><?php echo esc_html__('Export', 'gatecraft-careers'); ?></h2>
				<p class="help"><?php echo esc_html__('A CSV file of the applications shown by the filters above, with their answers. Resumes are never included. Every export is logged.', 'gatecraft-careers'); ?></p>
				<?php if ($v['confirmed']) : ?>
					<form method="post" action="<?php echo esc_url(admin_link('gccareers-applications', ['r' => '/export'])); ?>">
						<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
						<input type="hidden" name="back" value="<?php echo esc_attr($gccareers_here); ?>">
						<?php foreach (['job', 'stage', 'rating', 'from', 'to'] as $gccareers_key) : ?><input type="hidden" name="<?php echo esc_attr($gccareers_key); ?>" value="<?php echo esc_attr((string)$gccareers_f[$gccareers_key]); ?>"><?php endforeach; ?>
						<button type="submit" class="btn"><?php echo esc_html__('Download CSV', 'gatecraft-careers'); ?></button>
					</form>
				<?php else : ?>
					<a class="btn" href="<?php echo esc_url(admin_link('gccareers', ['r' => '/confirm', 'back' => $gccareers_here])); ?>"><?php echo esc_html__('Sign in again to export', 'gatecraft-careers'); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
