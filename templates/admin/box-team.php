<?php
/* Hiring team box. $v['team']: chosen user ids; $v['users']: everyone who can be on a team. */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
?>
<div class="gccareers gccareers-box">
	<input type="hidden" name="gccareers_team_sent" value="1">
	<?php if (!$v['users']) : ?>
		<p class="help"><?php echo esc_html__('Nobody can be added yet. Give a user the Recruiter or Hiring manager role first.', 'gatecraft-careers'); ?></p>
	<?php else : ?>
		<p class="help"><?php echo esc_html__('Who reviews applications for this job and gets its emails.', 'gatecraft-careers'); ?></p>
		<ul class="check-list">
			<?php foreach ($v['users'] as $gccareers_user) : ?>
				<li><label><input type="checkbox" name="gccareers_team[]" value="<?php echo esc_attr((string)$gccareers_user->ID); ?>" <?php checked(in_array((int)$gccareers_user->ID, $v['team'], true)); ?>> <?php echo esc_html($gccareers_user->display_name); ?></label></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
