<?php
/* Settings. $v['s']: settings(); $v['saved']: show the saved message. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Settings', 'gatecraft-careers'), 'lede' => __('Your company details, who hears about new applications, and what happens to your data.', 'gatecraft-careers')]); ?>
	<?php if ($v['saved']) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__('Settings saved.', 'gatecraft-careers'); ?></p></div>
	<?php endif; ?>
	<form class="card" method="post" action="<?php echo esc_url(admin_link('gccareers-settings')); ?>">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<?php render('admin/company-fields', ['s' => $v['s']]); ?>
		<div class="field">
			<label for="gccareers-page"><?php echo esc_html__('Careers page', 'gatecraft-careers'); ?></label>
			<?php wp_dropdown_pages(['name' => 'careers_page', 'id' => 'gccareers-page', 'selected' => (int)$v['s']['careers_page'], 'show_option_none' => esc_html__('None', 'gatecraft-careers'), 'option_none_value' => '0']); ?>
			<p class="help"><?php echo esc_html__('The page with the Job list block. Job pages link back to it.', 'gatecraft-careers'); ?></p>
		</div>
		<div class="field">
			<label for="gccareers-consent"><?php echo esc_html__('Consent text on the apply form', 'gatecraft-careers'); ?></label>
			<textarea id="gccareers-consent" name="consent_text" rows="3" maxlength="1000" placeholder="<?php echo esc_attr(consent_text_default()); ?>"><?php echo esc_textarea((string)$v['s']['consent_text']); ?></textarea>
			<p class="help"><?php echo esc_html__('Leave empty for the text shown. Applicants must tick it, and the exact wording is kept with each application. Have your legal advisor check it. The link under it goes to the privacy policy page set in Settings, Privacy.', 'gatecraft-careers'); ?></p>
		</div>
		<div class="field">
			<label for="gccareers-maxmb"><?php echo esc_html__('Largest resume', 'gatecraft-careers'); ?></label>
			<select id="gccareers-maxmb" name="resume_max_mb">
				<?php for ($gccareers_mb = 1; $gccareers_mb <= RESUME_MAX_MB; $gccareers_mb++) : ?>
					<option value="<?php echo esc_attr((string)$gccareers_mb); ?>" <?php selected((int)$v['s']['resume_max_mb'], $gccareers_mb); ?>><?php /* translators: %d: megabytes */ echo esc_html(sprintf(__('%d MB', 'gatecraft-careers'), $gccareers_mb)); ?></option>
				<?php endfor; ?>
			</select>
		</div>
		<div class="field">
			<label for="gccareers-accent"><?php echo esc_html__('Accent colour', 'gatecraft-careers'); ?></label>
			<input id="gccareers-accent" type="text" name="accent" maxlength="7" value="<?php echo esc_attr($v['s']['accent']); ?>" placeholder="<?php echo esc_attr(ACCENT_DEFAULT); ?>">
			<p class="help"><?php echo esc_html__('Buttons and links on your job pages. A hex colour such as #1a73e8. Leave empty for black.', 'gatecraft-careers'); ?></p>
		</div>
		<div class="field field-check">
			<label><input type="checkbox" name="delete_data" value="1" <?php checked((int)$v['s']['delete_data'], 1); ?>> <?php echo esc_html__('Delete all data when the plugin is deleted', 'gatecraft-careers'); ?></label>
			<p class="help"><?php echo esc_html__('Off: jobs, applications and resumes stay if you delete the plugin. On: they are removed for good.', 'gatecraft-careers'); ?></p>
		</div>
		<div class="form-section">
			<h2 class="section-title"><?php echo esc_html__('Emails to applicants', 'gatecraft-careers'); ?></h2>
			<p class="help"><?php echo esc_html__('Plain text. Placeholders: {candidate_first_name}, {candidate_name}, {job_title}, {company_name}, {reference}. The Application received email also has {status_link}, the private link; it is added at the end if you leave it out. Interview, Not suitable and Hired emails are shown to your team before they are sent. Leave a field empty for the wording shown.', 'gatecraft-careers'); ?></p>
			<?php foreach (template_kinds() as $gccareers_kind => $gccareers_label) : $gccareers_saved = is_array($v['s']['templates'][$gccareers_kind] ?? null) ? $v['s']['templates'][$gccareers_kind] : ['', '']; $gccareers_def = default_templates()[$gccareers_kind]; ?>
				<fieldset class="field template">
					<legend><?php echo esc_html($gccareers_label); ?></legend>
					<label><?php echo esc_html__('Subject', 'gatecraft-careers'); ?><input type="text" name="<?php echo esc_attr('tpl_subject[' . $gccareers_kind . ']'); ?>" maxlength="200" value="<?php echo esc_attr((string)($gccareers_saved[0] ?? '')); ?>" placeholder="<?php echo esc_attr($gccareers_def[0]); ?>"></label>
					<label><?php echo esc_html__('Message', 'gatecraft-careers'); ?><textarea name="<?php echo esc_attr('tpl_body[' . $gccareers_kind . ']'); ?>" rows="6" maxlength="5000" placeholder="<?php echo esc_attr($gccareers_def[1]); ?>"><?php echo esc_textarea((string)($gccareers_saved[1] ?? '')); ?></textarea></label>
				</fieldset>
			<?php endforeach; ?>
			<div class="field field-check">
				<label><input type="checkbox" name="reject_delay" value="1" <?php checked((int)$v['s']['reject_delay'], 1); ?>> <?php echo esc_html__('Wait 24 hours before sending Not suitable emails', 'gatecraft-careers'); ?></label>
				<p class="help"><?php echo esc_html__('Gives your team a day to undo a mistaken move before the applicant hears anything.', 'gatecraft-careers'); ?></p>
			</div>
		</div>
		<div class="form-section">
			<h2 class="section-title"><?php echo esc_html__('System information', 'gatecraft-careers'); ?></h2>
			<p class="help"><?php echo esc_html__('Include this when you ask for help.', 'gatecraft-careers'); ?></p>
			<dl class="facts sysinfo" translate="no">
				<?php foreach ($v['info'] as $gccareers_k => $gccareers_val) : ?>
					<div><dt><?php echo esc_html($gccareers_k); ?></dt><dd><?php echo esc_html($gccareers_val); ?></dd></div>
				<?php endforeach; ?>
			</dl>
		</div>
		<div class="form-actions">
			<a class="btn btn-cancel" href="<?php echo esc_url(admin_link('gccareers')); ?>"><?php echo esc_html__('Cancel', 'gatecraft-careers'); ?></a>
			<button class="btn btn-save" type="submit"><?php echo esc_html__('Save settings', 'gatecraft-careers'); ?></button>
		</div>
	</form>
</div>
