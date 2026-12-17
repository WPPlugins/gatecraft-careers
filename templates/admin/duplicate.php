<?php
/* Confirm a copy. $v['post']: the job to copy. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Copy this job', 'gatecraft-careers'), 'lede' => __('The copy is a draft with the same text, details, hiring team and questions. The close date is left empty.', 'gatecraft-careers')]); ?>
	<form class="card" method="post" action="<?php echo esc_url(admin_link('gccareers', ['r' => '/jobs/' . (int)$v['post']->ID . '/duplicate'])); ?>">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<p class="empty-title"><?php echo esc_html(get_the_title($v['post'])); ?></p>
		<div class="form-actions">
			<a class="btn btn-cancel" href="<?php echo esc_url(admin_url('edit.php?post_type=' . JOB_TYPE)); ?>"><?php echo esc_html__('Cancel', 'gatecraft-careers'); ?></a>
			<button class="btn btn-save" type="submit"><?php echo esc_html__('Make a copy', 'gatecraft-careers'); ?></button>
		</div>
	</form>
</div>
