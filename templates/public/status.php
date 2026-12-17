<?php
/*
 * The applicant's private status page: a page of its own, not part of the theme, so it is the same on every site and
 * never cached or indexed. $v['mode']: status, withdraw_confirm, erase_confirm, erased, missing, expired.
 * $v['app']: the application (status modes), $v['done']: withdrawn, sent, kept or ''; $v['can_withdraw'].
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_app = $v['app'];
$gccareers_s = settings();
$gccareers_logo = (int)$gccareers_s['logo_id'] > 0 ? (string)wp_get_attachment_image_url((int)$gccareers_s['logo_id'], 'medium') : '';
wp_enqueue_style('gccareers-public', GCCAREERS_URL . 'assets/css/public.css', [], GCCAREERS_VERSION);
wp_add_inline_style('gccareers-public', '.gccareers-public{--gccareers-accent:' . sanitize_hex_color(accent_color()) . '}');
$gccareers_post = static function (string $action, string $label, string $class = '') : void {
	?>
	<form method="post" action="<?php echo esc_url(status_url()); ?>" class="gccareers-inline-form">
		<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
		<input type="hidden" name="gccareers_action" value="<?php echo esc_attr($action); ?>">
		<button type="submit" class="<?php echo esc_attr('gccareers-button ' . $class); ?>"><?php echo esc_html($label); ?></button>
	</form>
	<?php
};
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="referrer" content="no-referrer">
	<title><?php echo esc_html(sprintf(/* translators: %s: the company name */ __('Your application at %s', 'gatecraft-careers'), company_name())); ?></title>
	<?php wp_print_styles('gccareers-public'); ?>
</head>
<body class="gccareers-status-body">
<main class="gccareers-public gccareers-status">
	<header class="gccareers-status-head">
		<?php if ($gccareers_logo !== '') : ?><img src="<?php echo esc_url($gccareers_logo); ?>" alt="<?php echo esc_attr(company_name()); ?>"><?php else : ?><p class="gccareers-company"><?php echo esc_html(company_name()); ?></p><?php endif; ?>
	</header>
	<?php if ($v['mode'] === 'missing' || $v['mode'] === 'expired') : ?>
		<h1><?php echo esc_html($v['mode'] === 'expired' ? __('This delete link has expired', 'gatecraft-careers') : __('This link no longer works', 'gatecraft-careers')); ?></h1>
		<p><?php echo esc_html($v['mode'] === 'expired' ? __('Delete links work for 24 hours. Open your status link again to ask for a new one.', 'gatecraft-careers') : __('Open the private link from your confirmation email again. If the application was deleted, the link stops working.', 'gatecraft-careers')); ?></p>
	<?php elseif ($v['mode'] === 'erased') : ?>
		<h1><?php echo esc_html__('Your data is deleted', 'gatecraft-careers'); ?></h1>
		<p><?php echo esc_html__('Your application, answers and resume are gone for good. We kept only a note that a deletion happened.', 'gatecraft-careers'); ?></p>
	<?php elseif ($v['mode'] === 'erase_confirm') : ?>
		<h1><?php echo esc_html__('Delete your application?', 'gatecraft-careers'); ?></h1>
		<p><?php /* translators: %s: the job title */ echo esc_html(sprintf(__('This deletes your application for "%s", with your answers and resume, for good. It cannot be undone.', 'gatecraft-careers'), plain_title((int)$gccareers_app['job_id']))); ?></p>
		<?php $gccareers_post('erase_confirm', __('Delete everything', 'gatecraft-careers'), 'gccareers-button-danger'); ?>
	<?php else : [$gccareers_stage_key, $gccareers_stage] = public_stage($gccareers_app); ?>
		<?php if ($v['done'] !== '') : ?>
			<div class="gccareers-notice gccareers-notice-ok" role="status"><p><?php echo esc_html(['withdrawn' => __('Your application is withdrawn. The hiring team has been told.', 'gatecraft-careers'), 'sent' => __('We sent you an email. Open the link in it within 24 hours to confirm deleting your data.', 'gatecraft-careers'), 'kept' => __('The delete link had expired, so nothing was deleted.', 'gatecraft-careers')][$v['done']] ?? ''); ?></p></div>
		<?php endif; ?>
		<h1><?php echo esc_html(plain_title((int)$gccareers_app['job_id'])); ?></h1>
		<dl class="gccareers-facts">
			<div><dt><?php echo esc_html__('Status', 'gatecraft-careers'); ?></dt><dd class="<?php echo esc_attr('gccareers-stage gccareers-stage-' . $gccareers_stage_key); ?>"><?php echo esc_html($gccareers_stage); ?></dd></div>
			<div><dt><?php echo esc_html__('Applied', 'gatecraft-careers'); ?></dt><dd><?php echo esc_html(get_date_from_gmt((string)$gccareers_app['created_at'], (string)get_option('date_format'))); ?></dd></div>
			<div><dt><?php echo esc_html__('Reference', 'gatecraft-careers'); ?></dt><dd><?php echo esc_html((string)$gccareers_app['ref']); ?></dd></div>
		</dl>
		<?php if ($v['mode'] === 'withdraw_confirm') : ?>
			<h2><?php echo esc_html__('Withdraw your application?', 'gatecraft-careers'); ?></h2>
			<p><?php echo esc_html__('The hiring team will stop considering it. Your data stays until it is deleted on schedule, or until you delete it below.', 'gatecraft-careers'); ?></p>
			<div class="gccareers-actions">
				<?php $gccareers_post('withdraw', __('Withdraw application', 'gatecraft-careers'), 'gccareers-button-danger'); ?>
				<a href="<?php echo esc_url(status_url()); ?>"><?php echo esc_html__('Keep my application', 'gatecraft-careers'); ?></a>
			</div>
		<?php else : ?>
			<p class="gccareers-help"><?php echo esc_html__('We will email you when something changes. This page shows the latest state at any time.', 'gatecraft-careers'); ?></p>
			<div class="gccareers-actions">
				<?php if ($v['can_withdraw']) : ?><a class="gccareers-button gccareers-button-quiet" href="<?php echo esc_url(add_query_arg('step', 'withdraw', status_url())); ?>"><?php echo esc_html__('Withdraw application', 'gatecraft-careers'); ?></a><?php endif; ?>
				<?php $gccareers_post('erase_request', __('Delete my data', 'gatecraft-careers'), 'gccareers-button-quiet'); ?>
			</div>
			<p class="gccareers-help"><?php echo esc_html__('Delete my data sends a confirmation link to the email address you applied with.', 'gatecraft-careers'); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</main>
</body>
</html>
