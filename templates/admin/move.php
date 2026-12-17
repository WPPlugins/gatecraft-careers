<?php
/*
 * Confirm a move. For a stage that emails the applicant, the draft is shown to check, change or skip.
 * $v: app, to, draft ([subject, body] or null), delay (the Not suitable email waits 24 hours).
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_labels = stage_labels();
$gccareers_back = application_link((int)$v['app']['id']);
?>
<div class="wrap gccareers">
	<?php render('admin/head', [
		/* translators: 1: applicant name, 2: stage name */
		'title' => sprintf(__('Move %1$s to %2$s', 'gatecraft-careers'), $v['app']['name'], $gccareers_labels[$v['to']]),
		'lede' => $v['draft'] ? __('Check the email to the applicant. Change it if you like, or move without sending it.', 'gatecraft-careers') : __('Confirm the move. No email goes to the applicant for this stage.', 'gatecraft-careers'),
	]); ?>
	<form class="card" method="post" action="<?php echo esc_url(admin_link('gccareers-applications', ['r' => '/applications/' . $v['app']['id'] . '/move'])); ?>">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<input type="hidden" name="to" value="<?php echo esc_attr($v['to']); ?>">
		<?php if ($v['draft']) : ?>
			<div class="field"><label for="gccareers-to"><?php echo esc_html__('To', 'gatecraft-careers'); ?></label><input id="gccareers-to" type="text" value="<?php echo esc_attr((string)$v['app']['email']); ?>" readonly></div>
			<div class="field"><label for="gccareers-subject"><?php echo esc_html__('Subject', 'gatecraft-careers'); ?></label><input id="gccareers-subject" type="text" name="subject" maxlength="200" value="<?php echo esc_attr($v['draft'][0]); ?>"></div>
			<div class="field"><label for="gccareers-body"><?php echo esc_html__('Message', 'gatecraft-careers'); ?></label><textarea id="gccareers-body" name="body" rows="12" maxlength="5000"><?php echo esc_textarea($v['draft'][1]); ?></textarea></div>
			<?php if ($v['delay']) : ?><p class="help"><?php echo esc_html__('This email waits 24 hours before it goes out, so a mistaken move can be undone. Change this in Settings.', 'gatecraft-careers'); ?></p><?php endif; ?>
			<div class="form-actions">
				<a class="btn btn-cancel" href="<?php echo esc_url($gccareers_back); ?>"><?php echo esc_html__('Cancel', 'gatecraft-careers'); ?></a>
				<button type="submit" name="email" value="skip" class="btn"><?php echo esc_html__('Move without email', 'gatecraft-careers'); ?></button>
				<button type="submit" name="email" value="send" class="btn btn-save"><?php echo esc_html($v['delay'] ? __('Move and send in 24 hours', 'gatecraft-careers') : __('Move and send', 'gatecraft-careers')); ?></button>
			</div>
		<?php else : ?>
			<div class="form-actions">
				<a class="btn btn-cancel" href="<?php echo esc_url($gccareers_back); ?>"><?php echo esc_html__('Cancel', 'gatecraft-careers'); ?></a>
				<button type="submit" class="btn btn-save"><?php echo esc_html__('Move', 'gatecraft-careers'); ?></button>
			</div>
		<?php endif; ?>
	</form>
</div>
