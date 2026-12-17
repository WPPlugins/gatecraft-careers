<?php
/* First setup, shown to hiring managers until it is saved or skipped. $v['s']: settings(). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Set up your careers page', 'gatecraft-careers'), 'lede' => __('Three details and you are ready to post your first job. You can change all of them later in Settings.', 'gatecraft-careers')]); ?>
	<form class="card" method="post" action="<?php echo esc_url(admin_link('gccareers', ['r' => '/setup'])); ?>">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<?php render('admin/company-fields', ['s' => $v['s']]); ?>
		<?php if (current_user_can('publish_pages') && !(int)$v['s']['careers_page']) : ?>
			<div class="field field-check">
				<label><input type="checkbox" name="create_page" value="1" checked> <?php echo esc_html__('Create a Careers page that lists your open jobs', 'gatecraft-careers'); ?></label>
				<p class="help"><?php echo esc_html__('You can also add the Job list block, or the [gccareers_jobs] shortcode, to any page yourself.', 'gatecraft-careers'); ?></p>
			</div>
		<?php endif; ?>
		<div class="form-actions">
			<button class="btn btn-cancel" type="submit" name="skip" value="1" formnovalidate><?php echo esc_html__('Skip for now', 'gatecraft-careers'); ?></button>
			<button class="btn btn-save" type="submit"><?php echo esc_html__('Save and continue', 'gatecraft-careers'); ?></button>
		</div>
	</form>
</div>
