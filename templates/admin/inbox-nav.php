<?php
/* List and Board switch, and the link to My notifications. $v['view'] (list or board), $v['query'] (filters to keep). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<nav class="view-tabs" aria-label="<?php echo esc_attr__('Views', 'gatecraft-careers'); ?>">
	<a class="<?php echo esc_attr('btn btn-sm' . ($v['view'] === 'list' ? ' btn-primary' : '')); ?>" href="<?php echo esc_url(admin_link('gccareers-applications', array_diff_key($v['query'], ['sort' => 1, 'dir' => 1]))); ?>" <?php echo $v['view'] === 'list' ? 'aria-current="page"' : ''; ?>><?php echo esc_html__('List', 'gatecraft-careers'); ?></a>
	<a class="<?php echo esc_attr('btn btn-sm' . ($v['view'] === 'board' ? ' btn-primary' : '')); ?>" href="<?php echo esc_url(admin_link('gccareers-applications', ['r' => '/board'] + array_diff_key($v['query'], ['stage' => 1, 'sort' => 1, 'dir' => 1]))); ?>" <?php echo $v['view'] === 'board' ? 'aria-current="page"' : ''; ?>><?php echo esc_html__('Board', 'gatecraft-careers'); ?></a>
	<a class="btn btn-sm" href="<?php echo esc_url(admin_link('gccareers', ['r' => '/notifications'])); ?>"><?php echo esc_html__('My notifications', 'gatecraft-careers'); ?></a>
</nav>
