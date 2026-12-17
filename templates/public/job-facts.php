<?php
/* Key facts at the top of a job page. $v['facts']: label key => text. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
if (!$v['facts']) return;
$gccareers_names = ['location' => __('Location', 'gatecraft-careers'), 'department' => __('Department', 'gatecraft-careers'), 'type' => __('Employment type', 'gatecraft-careers'), 'workplace' => __('Workplace', 'gatecraft-careers'), 'salary' => __('Pay', 'gatecraft-careers'), 'close' => __('Closing date', 'gatecraft-careers')];
?>
<dl class="gccareers-public gccareers-facts">
	<?php foreach ($v['facts'] as $gccareers_key => $gccareers_text) : ?>
		<div><dt><?php echo esc_html($gccareers_names[$gccareers_key] ?? ''); ?></dt><dd><?php echo esc_html($gccareers_text); ?></dd></div>
	<?php endforeach; ?>
</dl>
