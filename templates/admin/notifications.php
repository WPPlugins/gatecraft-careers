<?php
/* My notifications: which emails this user gets about the jobs they work on. $v['prefs'], $v['saved']. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('My notifications', 'gatecraft-careers'), 'lede' => __('Emails you get about the jobs where you are on the hiring team. They carry a link, never answers or resumes.', 'gatecraft-careers')]); ?>
	<?php if ($v['saved']) : ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html__('Your choices are saved.', 'gatecraft-careers'); ?></p></div><?php endif; ?>
	<form class="card" method="post" action="<?php echo esc_url(admin_link('gccareers', ['r' => '/notifications'])); ?>">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<fieldset class="field"><legend><?php echo esc_html__('Email me when', 'gatecraft-careers'); ?></legend>
			<?php foreach (notify_kinds() as $gccareers_k => $gccareers_label) : ?>
				<div class="field-check"><label><input type="checkbox" name="<?php echo esc_attr('notify[' . $gccareers_k . ']'); ?>" value="1" <?php checked($v['prefs'][$gccareers_k], 1); ?>> <?php echo esc_html($gccareers_label); ?></label></div>
			<?php endforeach; ?>
		</fieldset>
		<div class="form-actions"><button type="submit" class="btn btn-save"><?php echo esc_html__('Save', 'gatecraft-careers'); ?></button></div>
	</form>
</div>
