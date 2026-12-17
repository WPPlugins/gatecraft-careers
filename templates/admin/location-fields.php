<?php
/* Extra fields on the Locations screen. $v['v']: locality, region, country; $v['table']: edit screen (table rows). */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_fields = [
	'locality' => [__('City', 'gatecraft-careers'), 100, ''],
	'region' => [__('State or prefecture', 'gatecraft-careers'), 100, ''],
	'country' => [__('Country code', 'gatecraft-careers'), 2, __('Two letters, for example JP or US. Search engines use it for job listings.', 'gatecraft-careers')],
];
foreach ($gccareers_fields as $gccareers_key => [$gccareers_label, $gccareers_max, $gccareers_help]) :
	$gccareers_id = 'gccareers-' . $gccareers_key;
	if ($v['table']) : ?>
		<tr class="form-field">
			<th scope="row"><label for="<?php echo esc_attr($gccareers_id); ?>"><?php echo esc_html($gccareers_label); ?></label></th>
			<td><input id="<?php echo esc_attr($gccareers_id); ?>" type="text" name="<?php echo esc_attr('gccareers_' . $gccareers_key); ?>" maxlength="<?php echo esc_attr((string)$gccareers_max); ?>" value="<?php echo esc_attr($v['v'][$gccareers_key]); ?>">
				<?php if ($gccareers_help !== '') : ?><p class="description"><?php echo esc_html($gccareers_help); ?></p><?php endif; ?></td>
		</tr>
	<?php else : ?>
		<div class="form-field">
			<label for="<?php echo esc_attr($gccareers_id); ?>"><?php echo esc_html($gccareers_label); ?></label>
			<input id="<?php echo esc_attr($gccareers_id); ?>" type="text" name="<?php echo esc_attr('gccareers_' . $gccareers_key); ?>" maxlength="<?php echo esc_attr((string)$gccareers_max); ?>" value="">
			<?php if ($gccareers_help !== '') : ?><p><?php echo esc_html($gccareers_help); ?></p><?php endif; ?>
		</div>
	<?php endif;
endforeach;
