<?php
/* Page head: $v['title'], $v['lede'], optional $v['actions'] as [[label, url, class]]. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="page-head">
	<div>
		<p class="gc-product"><?php echo esc_html__('Gatecraft Careers', 'gatecraft-careers'); ?> <span class="ver-pill"><span class="ver-k"><?php echo esc_html__('Version', 'gatecraft-careers'); ?></span> <strong class="ver-v" translate="no"><?php echo esc_html(version_label()); ?></strong></span></p>
		<h1><?php echo esc_html($v['title']); ?></h1>
		<p><?php echo esc_html($v['lede']); ?></p>
	</div>
	<?php if (!empty($v['actions'])) : ?>
		<div class="page-actions">
			<?php foreach ($v['actions'] as [$gccareers_label, $gccareers_url, $gccareers_class]) : ?>
				<a class="<?php echo esc_attr('btn ' . $gccareers_class); ?>" href="<?php echo esc_url($gccareers_url); ?>"><?php echo esc_html($gccareers_label); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
