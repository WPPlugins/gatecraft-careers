<?php
/* Company name, logo and notification email. Shared by Setup and Settings. $v['s']: settings(). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_logo = (int)$v['s']['logo_id'] > 0 ? (string)wp_get_attachment_image_url((int)$v['s']['logo_id'], 'medium') : '';
?>
<div class="field">
	<label for="gccareers-company"><?php echo esc_html__('Company name', 'gatecraft-careers'); ?></label>
	<input id="gccareers-company" type="text" name="company_name" maxlength="120" value="<?php echo esc_attr($v['s']['company_name']); ?>" placeholder="<?php echo esc_attr(get_bloginfo('name')); ?>">
	<p class="help"><?php echo esc_html__('Shown on your job pages and in search results. Leave empty to use the site name.', 'gatecraft-careers'); ?></p>
</div>
<?php if (current_user_can('upload_files')) : ?>
	<div class="field">
		<span class="field-label"><strong><?php echo esc_html__('Logo', 'gatecraft-careers'); ?></strong></span>
		<div class="logo-pick">
			<input type="hidden" name="logo_id" value="<?php echo esc_attr((string)(int)$v['s']['logo_id']); ?>">
			<img src="<?php echo esc_url($gccareers_logo); ?>" alt="" <?php echo $gccareers_logo === '' ? 'hidden' : ''; ?>>
			<button type="button" class="btn logo-choose"><?php echo esc_html__('Choose logo', 'gatecraft-careers'); ?></button>
			<button type="button" class="btn btn-cancel logo-clear" <?php echo $gccareers_logo === '' ? 'hidden' : ''; ?>><?php echo esc_html__('Remove', 'gatecraft-careers'); ?></button>
		</div>
	</div>
<?php else : ?>
	<input type="hidden" name="logo_id" value="<?php echo esc_attr((string)(int)$v['s']['logo_id']); ?>">
<?php endif; ?>
<div class="field">
	<label for="gccareers-notify"><?php echo esc_html__('Email for new applications', 'gatecraft-careers'); ?></label>
	<input id="gccareers-notify" type="email" name="notify_email" maxlength="254" value="<?php echo esc_attr($v['s']['notify_email']); ?>" placeholder="<?php echo esc_attr(get_option('admin_email')); ?>">
	<p class="help"><?php echo esc_html__('Used when a job has no hiring team. Leave empty to use the site admin email. Emails carry only a link, never answers or resumes.', 'gatecraft-careers'); ?></p>
</div>
