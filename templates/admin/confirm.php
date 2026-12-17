<?php
/* Sign in again before export or delete. $v['back'] (where to go next). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Sign in again to continue', 'gatecraft-careers'), 'lede' => __('Exporting and deleting applications touch personal data, so WordPress asks for your password once more. After that you can export and delete for 15 minutes.', 'gatecraft-careers')]); ?>
	<div class="card">
		<p><?php echo esc_html__('You will come back to this list after signing in.', 'gatecraft-careers'); ?></p>
		<div class="form-actions">
			<a class="btn btn-cancel" href="<?php echo esc_url($v['back']); ?>"><?php echo esc_html__('Cancel', 'gatecraft-careers'); ?></a>
			<a class="btn btn-save" href="<?php echo esc_url(confirm_link($v['back'])); ?>"><?php echo esc_html__('Sign in again', 'gatecraft-careers'); ?></a>
		</div>
	</div>
</div>
