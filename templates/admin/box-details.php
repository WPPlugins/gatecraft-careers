<?php
/* Job details box (editor side panel). $v['d']: job_details(). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_d = $v['d'];
$gccareers_lists = [
	'state' => [__('Status', 'gatecraft-careers'), job_states(), __('Paused and Closed jobs take no applications.', 'gatecraft-careers')],
	'type' => [__('Employment type', 'gatecraft-careers'), job_types(), ''],
	'workplace' => [__('Workplace', 'gatecraft-careers'), job_workplaces(), ''],
];
?>
<div class="gccareers gccareers-box">
	<?php foreach ($gccareers_lists as $gccareers_key => [$gccareers_label, $gccareers_opts, $gccareers_help]) : ?>
		<div class="field">
			<label for="<?php echo esc_attr('gccareers-' . $gccareers_key); ?>"><?php echo esc_html($gccareers_label); ?></label>
			<select id="<?php echo esc_attr('gccareers-' . $gccareers_key); ?>" name="<?php echo esc_attr('gccareers_' . $gccareers_key); ?>">
				<?php foreach ($gccareers_opts as $gccareers_val => $gccareers_text) : ?>
					<option value="<?php echo esc_attr($gccareers_val); ?>" <?php selected($gccareers_d[$gccareers_key], $gccareers_val); ?>><?php echo esc_html($gccareers_text); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ($gccareers_help !== '') : ?><p class="help"><?php echo esc_html($gccareers_help); ?></p><?php endif; ?>
		</div>
	<?php endforeach; ?>
	<fieldset class="field">
		<legend><?php echo esc_html__('Salary (optional)', 'gatecraft-careers'); ?></legend>
		<div class="field-row">
			<input type="text" inputmode="numeric" name="gccareers_salary_min" maxlength="12" value="<?php echo esc_attr($gccareers_d['salary_min']); ?>" aria-label="<?php echo esc_attr__('From', 'gatecraft-careers'); ?>" placeholder="<?php echo esc_attr__('From', 'gatecraft-careers'); ?>">
			<input type="text" inputmode="numeric" name="gccareers_salary_max" maxlength="12" value="<?php echo esc_attr($gccareers_d['salary_max']); ?>" aria-label="<?php echo esc_attr__('To', 'gatecraft-careers'); ?>" placeholder="<?php echo esc_attr__('To', 'gatecraft-careers'); ?>">
		</div>
		<div class="field-row">
			<input type="text" name="gccareers_currency" maxlength="3" value="<?php echo esc_attr($gccareers_d['currency']); ?>" aria-label="<?php echo esc_attr__('Currency', 'gatecraft-careers'); ?>" placeholder="JPY">
			<select name="gccareers_period" aria-label="<?php echo esc_attr__('Paid', 'gatecraft-careers'); ?>">
				<?php foreach (salary_periods() as $gccareers_val => $gccareers_text) : ?>
					<option value="<?php echo esc_attr($gccareers_val); ?>" <?php selected($gccareers_d['period'], $gccareers_val); ?>><?php echo esc_html($gccareers_text); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<p class="help"><?php echo esc_html__('Whole numbers and a three-letter currency code. Leave empty to hide the salary.', 'gatecraft-careers'); ?></p>
	</fieldset>
	<div class="field">
		<label for="gccareers-close"><?php echo esc_html__('Close date (optional)', 'gatecraft-careers'); ?></label>
		<input id="gccareers-close" type="date" name="gccareers_close" value="<?php echo esc_attr($gccareers_d['close']); ?>">
		<p class="help"><?php echo esc_html__('The job closes by itself after this day, and the hiring team gets an email.', 'gatecraft-careers'); ?></p>
	</div>
</div>
