<?php
/* Questions box. $v['questions']: clean_questions() rows. The <template> row is copied by assets/js/admin.js. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_row = static function (string $i, array $q): void {
	$gccareers_name = static fn(string $k): string => 'gccareers_q[' . $i . '][' . $k . ']';
	?>
	<div class="q-row" data-type="<?php echo esc_attr($q['type']); ?>">
		<input type="hidden" name="<?php echo esc_attr($gccareers_name('id')); ?>" value="<?php echo esc_attr($q['id']); ?>">
		<div class="field-row">
			<div class="field q-label">
				<label><?php echo esc_html__('Question', 'gatecraft-careers'); ?>
					<input type="text" name="<?php echo esc_attr($gccareers_name('label')); ?>" maxlength="200" value="<?php echo esc_attr($q['label']); ?>"></label>
			</div>
			<div class="field">
				<label><?php echo esc_html__('Answer type', 'gatecraft-careers'); ?>
					<select class="q-type" name="<?php echo esc_attr($gccareers_name('type')); ?>">
						<?php foreach (question_types() as $gccareers_val => $gccareers_text) : ?>
							<option value="<?php echo esc_attr($gccareers_val); ?>" <?php selected($q['type'], $gccareers_val); ?>><?php echo esc_html($gccareers_text); ?></option>
						<?php endforeach; ?>
					</select></label>
			</div>
		</div>
		<div class="field q-choices">
			<label><?php echo esc_html__('Choices, one per line (at least two)', 'gatecraft-careers'); ?>
				<textarea rows="3" name="<?php echo esc_attr($gccareers_name('choices')); ?>"><?php echo esc_textarea(implode("\n", $q['choices'])); ?></textarea></label>
		</div>
		<div class="field q-knockout">
			<label><?php echo esc_html__('Screen out applicants who answer', 'gatecraft-careers'); ?>
				<select name="<?php echo esc_attr($gccareers_name('knockout')); ?>">
					<option value="" <?php selected($q['knockout'], ''); ?>><?php echo esc_html__('Nobody', 'gatecraft-careers'); ?></option>
					<option value="yes" <?php selected($q['knockout'], 'yes'); ?>><?php echo esc_html__('Yes', 'gatecraft-careers'); ?></option>
					<option value="no" <?php selected($q['knockout'], 'no'); ?>><?php echo esc_html__('No', 'gatecraft-careers'); ?></option>
				</select></label>
		</div>
		<div class="q-actions">
			<label><input type="checkbox" name="<?php echo esc_attr($gccareers_name('required')); ?>" value="1" <?php checked($q['required'], 1); ?>> <?php echo esc_html__('Required', 'gatecraft-careers'); ?></label>
			<button type="button" class="btn btn-cancel q-up"><?php echo esc_html__('Move up', 'gatecraft-careers'); ?></button>
			<button type="button" class="btn btn-cancel q-remove"><?php echo esc_html__('Remove', 'gatecraft-careers'); ?></button>
		</div>
	</div>
	<?php
};
$gccareers_blank = ['id' => '', 'type' => 'short', 'label' => '', 'required' => 0, 'choices' => [], 'knockout' => ''];
?>
<div class="gccareers gccareers-box gccareers-questions" data-max="<?php echo esc_attr((string)MAX_QUESTIONS); ?>">
	<input type="hidden" name="gccareers_questions_sent" value="1">
	<p class="help"><?php echo esc_html__('Name, email and resume are always asked. Add up to 20 more questions here.', 'gatecraft-careers'); ?></p>
	<div class="q-list">
		<?php foreach ($v['questions'] as $gccareers_i => $gccareers_q) $gccareers_row((string)$gccareers_i, $gccareers_q + $gccareers_blank); ?>
	</div>
	<template class="q-template"><?php $gccareers_row('__i__', $gccareers_blank); ?></template>
	<p><button type="button" class="btn btn-primary q-add"><?php echo esc_html__('Add question', 'gatecraft-careers'); ?></button></p>
</div>
