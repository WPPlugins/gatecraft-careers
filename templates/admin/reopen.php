<?php
/* Reopen a finished application (Hiring managers). $v['app']. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_labels = stage_labels();
?>
<div class="wrap gccareers">
	<?php render('admin/head', [
		/* translators: %s: applicant name */
		'title' => sprintf(__('Reopen the application of %s', 'gatecraft-careers'), $v['app']['name']),
		'lede' => __('A finished application goes back to an open stage. The reason is kept in its history. No email goes to the applicant.', 'gatecraft-careers'),
	]); ?>
	<form class="card" method="post" action="<?php echo esc_url(admin_link('gccareers-applications', ['r' => '/applications/' . $v['app']['id'] . '/reopen'])); ?>">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<div class="field"><label for="gccareers-reopen-to"><?php echo esc_html__('Reopen in', 'gatecraft-careers'); ?></label>
			<select id="gccareers-reopen-to" name="to"><?php foreach (OPEN_STAGES as $gccareers_s) : ?><option value="<?php echo esc_attr($gccareers_s); ?>"><?php echo esc_html($gccareers_labels[$gccareers_s]); ?></option><?php endforeach; ?></select></div>
		<div class="field"><label for="gccareers-reason"><?php echo esc_html__('Reason (required)', 'gatecraft-careers'); ?></label><textarea id="gccareers-reason" name="reason" rows="3" maxlength="500" required></textarea></div>
		<div class="form-actions">
			<a class="btn btn-cancel" href="<?php echo esc_url(application_link((int)$v['app']['id'])); ?>"><?php echo esc_html__('Cancel', 'gatecraft-careers'); ?></a>
			<button type="submit" class="btn btn-save"><?php echo esc_html__('Reopen', 'gatecraft-careers'); ?></button>
		</div>
	</form>
</div>
