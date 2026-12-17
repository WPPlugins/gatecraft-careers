<?php
/* Activity log. $v['rows']: audit rows, newest first; $v['page'], $v['pages']. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Activity', 'gatecraft-careers'), 'lede' => __('Every change, download, export and deletion, with who did it and when.', 'gatecraft-careers')]); ?>
	<?php if (!$v['rows']) : ?>
		<div class="empty">
			<p class="empty-title"><?php echo esc_html__('Nothing recorded yet', 'gatecraft-careers'); ?></p>
			<p><a href="<?php echo esc_url(admin_link('gccareers-settings')); ?>"><?php echo esc_html__('Changes to settings appear here first.', 'gatecraft-careers'); ?></a></p>
		</div>
	<?php else : ?>
		<div class="card card-flush"><div class="table-wrap">
			<table class="table">
				<thead><tr>
					<th scope="col"><?php echo esc_html__('When', 'gatecraft-careers'); ?></th>
					<th scope="col"><?php echo esc_html__('Who', 'gatecraft-careers'); ?></th>
					<th scope="col"><?php echo esc_html__('What', 'gatecraft-careers'); ?></th>
					<th scope="col"><?php echo esc_html__('Address', 'gatecraft-careers'); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ($v['rows'] as $gccareers_row) : $gccareers_user = $gccareers_row['user_id'] ? get_userdata((int)$gccareers_row['user_id']) : false; ?>
					<tr>
						<td class="nowrap"><?php echo esc_html(get_date_from_gmt((string)$gccareers_row['created_at'], get_option('date_format') . ' ' . get_option('time_format'))); ?></td>
						<td><?php echo esc_html($gccareers_user ? $gccareers_user->display_name : __('System', 'gatecraft-careers')); ?></td>
						<td><?php echo esc_html(action_label((string)$gccareers_row['action'])); ?></td>
						<td class="nowrap"><?php echo esc_html((string)$gccareers_row['ip']); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div></div>
		<?php if ($v['pages'] > 1) : ?>
			<p class="pager">
				<?php if ($v['page'] > 1) : ?><a class="btn btn-sm" href="<?php echo esc_url(admin_link('gccareers-activity', ['paged' => (string)($v['page'] - 1)])); ?>"><?php echo esc_html__('Newer', 'gatecraft-careers'); ?></a><?php endif; ?>
				<?php if ($v['page'] < $v['pages']) : ?><a class="btn btn-sm" href="<?php echo esc_url(admin_link('gccareers-activity', ['paged' => (string)($v['page'] + 1)])); ?>"><?php echo esc_html__('Older', 'gatecraft-careers'); ?></a><?php endif; ?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
</div>
