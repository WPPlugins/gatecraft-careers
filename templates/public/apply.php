<?php
/*
 * The apply section of a job page. $v: apply_view(). Mode form, thanks, paused or closed.
 * Every field has its label above it; an error sits under its field, is tied to it with aria-describedby, and the first
 * field with an error gets the focus.
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_s = $v['state'];
$gccareers_err = $gccareers_s['errors'];
$gccareers_val = $gccareers_s['values'] + ['name' => '', 'email' => '', 'phone' => '', 'answers' => [], 'consent' => 0];
$gccareers_focus = $gccareers_err ? (string)array_key_first(array_diff_key($gccareers_err, ['form' => 1])) : '';
?>
<section class="gccareers-public gccareers-apply" id="gccareers-apply" aria-labelledby="gccareers-apply-title">
<?php if ($v['mode'] === 'thanks') : ?>
	<div class="gccareers-notice gccareers-notice-ok" role="status">
		<h2 id="gccareers-apply-title"><?php echo esc_html__('Thank you, your application is in', 'gatecraft-careers'); ?></h2>
		<p><?php /* translators: %s: reference code */ echo esc_html(sprintf(__('Your reference is %s.', 'gatecraft-careers'), $v['ref'])); ?></p>
		<p><?php echo esc_html__('We sent you an email with a private link. Use it to see where your application stands, to withdraw it, or to delete your data.', 'gatecraft-careers'); ?></p>
		<?php if ($v['list'] !== '') : ?><p><a href="<?php echo esc_url($v['list']); ?>"><?php echo esc_html__('See all jobs', 'gatecraft-careers'); ?></a></p><?php endif; ?>
	</div>
<?php elseif ($v['mode'] !== 'form') : ?>
	<div class="gccareers-notice" role="status">
		<h2 id="gccareers-apply-title"><?php echo esc_html($v['mode'] === 'paused' ? __('Applications are paused', 'gatecraft-careers') : __('This job is closed', 'gatecraft-careers')); ?></h2>
		<p><?php echo esc_html($v['mode'] === 'paused' ? __('This job is not taking applications right now. Please check back soon.', 'gatecraft-careers') : __('This job no longer takes applications. Thank you for your interest.', 'gatecraft-careers')); ?></p>
		<?php if ($v['list'] !== '') : ?><p><a href="<?php echo esc_url($v['list']); ?>"><?php echo esc_html__('See all jobs', 'gatecraft-careers'); ?></a></p><?php endif; ?>
	</div>
<?php else : ?>
	<h2 id="gccareers-apply-title"><?php echo esc_html__('Apply for this job', 'gatecraft-careers'); ?></h2>
	<p class="gccareers-help"><?php echo esc_html__('Fields marked * are required. No account needed.', 'gatecraft-careers'); ?></p>
	<?php if (isset($gccareers_err['form'])) : ?>
		<div class="gccareers-notice gccareers-notice-bad" role="alert"><p><?php echo esc_html($gccareers_err['form']); ?></p></div>
	<?php elseif ($gccareers_err) : ?>
		<div class="gccareers-notice gccareers-notice-bad" role="alert"><p><?php echo esc_html__('Please check the fields marked below. Everything else you entered is kept.', 'gatecraft-careers'); ?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url(get_permalink($v['job']) . '#gccareers-apply'); ?>" enctype="multipart/form-data" class="gccareers-form" novalidate>
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<input type="hidden" name="gccareers_action" value="apply">
		<?php form_guard_print(); ?>
		<div class="gccareers-field">
			<label for="gccareers-name"><?php echo esc_html__('Full name', 'gatecraft-careers'); ?> <span class="gccareers-req" aria-hidden="true">*</span></label>
			<input id="gccareers-name" type="text" name="gccareers_name" maxlength="120" autocomplete="name" required value="<?php echo esc_attr($gccareers_val['name']); ?>"<?php field_attrs('name', $gccareers_err, $gccareers_focus); ?>>
			<?php field_error('name', $gccareers_err); ?>
		</div>
		<div class="gccareers-field">
			<label for="gccareers-email"><?php echo esc_html__('Email', 'gatecraft-careers'); ?> <span class="gccareers-req" aria-hidden="true">*</span></label>
			<input id="gccareers-email" type="email" name="gccareers_email" maxlength="254" autocomplete="email" required value="<?php echo esc_attr($gccareers_val['email']); ?>"<?php field_attrs('email', $gccareers_err, $gccareers_focus); ?>>
			<?php field_error('email', $gccareers_err); ?>
		</div>
		<div class="gccareers-field">
			<label for="gccareers-phone"><?php echo esc_html__('Phone (optional)', 'gatecraft-careers'); ?></label>
			<input id="gccareers-phone" type="tel" name="gccareers_phone" maxlength="40" autocomplete="tel" value="<?php echo esc_attr($gccareers_val['phone']); ?>"<?php field_attrs('phone', $gccareers_err, $gccareers_focus); ?>>
			<?php field_error('phone', $gccareers_err); ?>
		</div>
		<div class="gccareers-field gccareers-file">
			<label for="gccareers-resume"><?php echo esc_html__('Resume', 'gatecraft-careers'); ?> <span class="gccareers-req" aria-hidden="true">*</span></label>
			<?php if ($gccareers_s['keep'] !== '') : ?>
				<input type="hidden" name="gccareers_keep" value="<?php echo esc_attr($gccareers_s['keep']); ?>">
				<p class="gccareers-kept"><?php /* translators: %s: file name */ echo esc_html(sprintf(__('Your resume %s is kept. Choose another file only to replace it.', 'gatecraft-careers'), $gccareers_s['kept_name'])); ?></p>
			<?php endif; ?>
			<p class="gccareers-help" id="gccareers-resume-help"><?php /* translators: %d: size limit in megabytes */ echo esc_html(sprintf(__('PDF only, up to %d MB.', 'gatecraft-careers'), $v['max_mb'])); ?></p>
			<input id="gccareers-resume" type="file" name="gccareers_resume" accept="application/pdf,.pdf" <?php echo $gccareers_s['keep'] === '' ? 'required' : ''; ?> aria-describedby="gccareers-resume-help"<?php field_attrs('resume', $gccareers_err, $gccareers_focus); ?>>
			<p class="gccareers-file-chosen" hidden><span></span> <button type="button" class="gccareers-file-remove"><?php echo esc_html__('Remove', 'gatecraft-careers'); ?></button></p>
			<?php field_error('resume', $gccareers_err); ?>
		</div>
		<?php foreach ($v['questions'] as $gccareers_q) :
			$gccareers_key = 'q_' . $gccareers_q['id'];
			$gccareers_id = 'gccareers-' . $gccareers_q['id'];
			$gccareers_name = 'gccareers_a[' . $gccareers_q['id'] . ']';
			$gccareers_cur = (string)($gccareers_val['answers'][$gccareers_q['id']] ?? '');
			?>
			<?php if (in_array($gccareers_q['type'], ['yesno', 'choice'], true)) :
				$gccareers_opts = $gccareers_q['type'] === 'yesno' ? ['yes' => __('Yes', 'gatecraft-careers'), 'no' => __('No', 'gatecraft-careers')] : array_combine($gccareers_q['choices'], $gccareers_q['choices']); ?>
				<fieldset class="gccareers-field" <?php echo isset($gccareers_err[$gccareers_key]) ? 'aria-describedby="' . esc_attr('gccareers-err-' . $gccareers_key) . '"' : ''; ?>>
					<legend><?php echo esc_html($gccareers_q['label']); ?><?php if ($gccareers_q['required']) : ?> <span class="gccareers-req" aria-hidden="true">*</span><?php endif; ?></legend>
					<?php $gccareers_first = true; foreach ($gccareers_opts as $gccareers_ov => $gccareers_ol) : ?>
						<label class="gccareers-choice"><input type="radio" name="<?php echo esc_attr($gccareers_name); ?>" value="<?php echo esc_attr((string)$gccareers_ov); ?>" <?php checked($gccareers_cur, (string)$gccareers_ov); ?> <?php echo $gccareers_first && $gccareers_focus === $gccareers_key ? 'autofocus' : ''; ?>> <?php echo esc_html((string)$gccareers_ol); ?></label>
					<?php $gccareers_first = false; endforeach; ?>
					<?php field_error($gccareers_key, $gccareers_err); ?>
				</fieldset>
			<?php else : ?>
				<div class="gccareers-field">
					<label for="<?php echo esc_attr($gccareers_id); ?>"><?php echo esc_html($gccareers_q['label']); ?><?php if ($gccareers_q['required']) : ?> <span class="gccareers-req" aria-hidden="true">*</span><?php endif; ?></label>
					<?php if ($gccareers_q['type'] === 'long') : ?>
						<textarea id="<?php echo esc_attr($gccareers_id); ?>" name="<?php echo esc_attr($gccareers_name); ?>" rows="5" maxlength="5000"<?php field_attrs($gccareers_key, $gccareers_err, $gccareers_focus); ?>><?php echo esc_textarea($gccareers_cur); ?></textarea>
					<?php else : ?>
						<input id="<?php echo esc_attr($gccareers_id); ?>" name="<?php echo esc_attr($gccareers_name); ?>" type="<?php echo esc_attr($gccareers_q['type'] === 'url' ? 'url' : 'text'); ?>" <?php echo $gccareers_q['type'] === 'number' ? 'inputmode="decimal"' : ''; ?> maxlength="<?php echo esc_attr($gccareers_q['type'] === 'url' ? '500' : '200'); ?>" value="<?php echo esc_attr($gccareers_cur); ?>"<?php field_attrs($gccareers_key, $gccareers_err, $gccareers_focus); ?>>
					<?php endif; ?>
					<?php field_error($gccareers_key, $gccareers_err); ?>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>
		<div class="gccareers-field gccareers-consent">
			<label class="gccareers-choice"><input type="checkbox" name="gccareers_consent" value="1" required <?php checked((int)$gccareers_val['consent'], 1); ?><?php field_attrs('consent', $gccareers_err, $gccareers_focus); ?>> <?php echo esc_html($v['consent']); ?></label>
			<?php if ($v['privacy'] !== '') : ?><p class="gccareers-help"><a href="<?php echo esc_url($v['privacy']); ?>"><?php echo esc_html__('How we handle your data', 'gatecraft-careers'); ?></a></p><?php endif; ?>
			<?php field_error('consent', $gccareers_err); ?>
		</div>
		<p><button type="submit" class="gccareers-button"><?php echo esc_html__('Send application', 'gatecraft-careers'); ?></button></p>
	</form>
<?php endif; ?>
</section>
