<?php
/*
 * One application. $v: app, answers, file (or null), notes, messages, history, moves (allowed stages), final, pending
 * (a Not suitable email still waiting), prev, next, can_manage, error, done.
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_a = $v['app'];
$gccareers_id = (int)$gccareers_a['id'];
$gccareers_labels = stage_labels();
$gccareers_url = fn(string $r) => admin_link('gccareers-applications', ['r' => '/applications/' . $gccareers_id . $r]);
$gccareers_when = fn(string $gmt) => get_date_from_gmt($gmt, get_option('date_format') . ' ' . get_option('time_format'));
$gccareers_who = function (int $uid): string { $u = $uid ? get_userdata($uid) : false; return $u ? (string)$u->display_name : __('System', 'gatecraft-careers'); };
$gccareers_done = [
    'moved' => __('Stage changed.', 'gatecraft-careers'), 'reopened' => __('Application reopened.', 'gatecraft-careers'), 'rated' => __('Rating saved.', 'gatecraft-careers'),
    'noted' => __('Note added.', 'gatecraft-careers'), 'note_deleted' => __('Note deleted.', 'gatecraft-careers'),
];
$gccareers_status = [
    'sent' => __('Sent', 'gatecraft-careers'), 'queued' => __('Waiting to send', 'gatecraft-careers'), 'skipped' => __('Not sent (skipped)', 'gatecraft-careers'),
    'cancelled' => __('Cancelled', 'gatecraft-careers'), 'failed' => __('Could not be sent', 'gatecraft-careers'),
];
$gccareers_kinds = template_kinds();
?>
<div class="wrap gccareers">
	<?php render('admin/head', [
		'title' => (string)$gccareers_a['name'],
		/* translators: 1: the job title, 2: reference code */
		'lede' => sprintf(__('%1$s, reference %2$s', 'gatecraft-careers'), job_name((int)$gccareers_a['job_id']), $gccareers_a['ref']),
		'actions' => array_values(array_filter([
			$v['prev'] ? [__('Previous', 'gatecraft-careers'), application_link($v['prev']), ''] : null,
			$v['next'] ? [__('Next', 'gatecraft-careers'), application_link($v['next']), ''] : null,
			[__('All applications', 'gatecraft-careers'), admin_link('gccareers-applications', ['job' => (string)$gccareers_a['job_id']]), ''],
		])),
	]); ?>
	<?php if ($v['error'] !== '') : ?>
		<div class="notice notice-error"><p><?php echo esc_html($v['error']); ?></p></div>
	<?php elseif (isset($gccareers_done[$v['done']])) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html($gccareers_done[$v['done']]); ?></p></div>
	<?php endif; ?>
	<div class="app-grid">
		<div class="app-main">
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Contact', 'gatecraft-careers'); ?></h2>
				<dl class="facts">
					<dt><?php echo esc_html__('Email', 'gatecraft-careers'); ?></dt><dd><a href="<?php echo esc_url('mailto:' . $gccareers_a['email']); ?>"><?php echo esc_html((string)$gccareers_a['email']); ?></a></dd>
					<?php if ((string)$gccareers_a['phone'] !== '') : ?><dt><?php echo esc_html__('Phone', 'gatecraft-careers'); ?></dt><dd><?php echo esc_html((string)$gccareers_a['phone']); ?></dd><?php endif; ?>
					<dt><?php echo esc_html__('Applied', 'gatecraft-careers'); ?></dt><dd><?php echo esc_html($gccareers_when((string)$gccareers_a['created_at'])); ?></dd>
				</dl>
				<?php if ((int)$gccareers_a['duplicate_of'] > 0 && can_see_job((int)(get_application((int)$gccareers_a['duplicate_of'])['job_id'] ?? 0))) : ?>
					<p class="help"><?php echo esc_html__('This email address applied to this job before.', 'gatecraft-careers'); ?> <a href="<?php echo esc_url(application_link((int)$gccareers_a['duplicate_of'])); ?>"><?php echo esc_html__('See the first application', 'gatecraft-careers'); ?></a></p>
				<?php endif; ?>
			</section>
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Resume', 'gatecraft-careers'); ?></h2>
				<?php if ($v['file']) : ?>
					<form method="post" action="<?php echo esc_url($gccareers_url('/resume')); ?>" class="inline-form">
						<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
						<button type="submit" class="btn"><?php echo esc_html__('Download resume', 'gatecraft-careers'); ?></button>
						<span class="help"><?php echo esc_html((string)$v['file']['original'] . ', ' . size_format((int)$v['file']['size'])); ?></span>
					</form>
					<p class="help"><?php echo esc_html__('The file downloads to your computer and is never shown on this site. Every download is logged.', 'gatecraft-careers'); ?></p>
				<?php else : ?>
					<p class="help"><?php echo esc_html__('No resume on file.', 'gatecraft-careers'); ?></p>
				<?php endif; ?>
			</section>
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Answers', 'gatecraft-careers'); ?></h2>
				<?php if (!$v['answers']) : ?>
					<p class="help"><?php echo esc_html__('This job asked no questions.', 'gatecraft-careers'); ?></p>
				<?php else : ?>
					<dl class="answers">
					<?php foreach ($v['answers'] as $gccareers_ans) : $gccareers_val = (string)($gccareers_ans['value'] ?? ''); ?>
						<dt><?php echo esc_html((string)($gccareers_ans['label'] ?? '')); ?></dt>
						<dd><?php
						if ($gccareers_val === '') echo '<span class="help">' . esc_html__('No answer', 'gatecraft-careers') . '</span>';
						elseif (($gccareers_ans['type'] ?? '') === 'yesno') echo esc_html($gccareers_val === 'yes' ? __('Yes', 'gatecraft-careers') : __('No', 'gatecraft-careers'));
						elseif (($gccareers_ans['type'] ?? '') === 'url' && preg_match('#^https?://#i', $gccareers_val)) echo '<a href="' . esc_url($gccareers_val) . '" rel="noopener noreferrer nofollow" target="_blank">' . esc_html($gccareers_val) . '</a>';
						else echo nl2br(esc_html($gccareers_val));
						?></dd>
					<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</section>
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Notes for the team', 'gatecraft-careers'); ?></h2>
				<p class="help"><?php echo esc_html__('Only people who can see this application read these. The applicant never does.', 'gatecraft-careers'); ?></p>
				<?php foreach ($v['notes'] as $gccareers_note) : ?>
					<div class="note">
						<p class="note-meta"><?php echo esc_html($gccareers_who((int)$gccareers_note['user_id']) . ', ' . $gccareers_when((string)$gccareers_note['created_at'])); ?></p>
						<p><?php echo nl2br(esc_html((string)$gccareers_note['body'])); ?></p>
						<?php if (can_delete_note($gccareers_note)) : ?>
							<form method="post" action="<?php echo esc_url($gccareers_url('/notes/delete')); ?>" class="inline-form">
								<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
								<input type="hidden" name="note_id" value="<?php echo esc_attr((string)$gccareers_note['id']); ?>">
								<button type="submit" class="btn btn-sm btn-link-danger"><?php echo esc_html__('Delete note', 'gatecraft-careers'); ?></button>
							</form>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
				<form method="post" action="<?php echo esc_url($gccareers_url('/notes')); ?>">
					<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
					<div class="field"><label for="gccareers-note"><?php echo esc_html__('Add a note', 'gatecraft-careers'); ?></label><textarea id="gccareers-note" name="note" rows="3" maxlength="5000"></textarea></div>
					<button type="submit" class="btn btn-save"><?php echo esc_html__('Save note', 'gatecraft-careers'); ?></button>
				</form>
			</section>
		</div>
		<aside class="app-side">
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Stage', 'gatecraft-careers'); ?></h2>
				<p><span class="<?php echo esc_attr('stage stage-' . $gccareers_a['stage']); ?>"><?php echo esc_html($gccareers_labels[$gccareers_a['stage']] ?? ''); ?></span>
					<?php if ((int)$gccareers_a['review'] === 1) : ?><span class="chip chip-warn"><?php echo esc_html__('Screen-out answer: review', 'gatecraft-careers'); ?></span><?php endif; ?></p>
				<?php if ((int)$gccareers_a['review'] === 1) : ?><p class="help"><?php echo esc_html__('A screen-out answer filed this as Not suitable. Nobody is rejected unseen: confirm Not suitable, or move it to an open stage.', 'gatecraft-careers'); ?></p><?php endif; ?>
				<?php if ($v['pending'] && (int)$gccareers_a['review'] === 0) : ?><p class="help"><?php echo esc_html__('The Not suitable email has not gone out yet. Moving it back to an open stage cancels the email.', 'gatecraft-careers'); ?></p><?php endif; ?>
				<?php if ($v['moves']) : ?>
					<form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="inline-form">
						<input type="hidden" name="page" value="gccareers-applications"><input type="hidden" name="r" value="<?php echo esc_attr('/applications/' . $gccareers_id . '/move'); ?>">
						<label for="gccareers-move" class="screen-reader-text"><?php echo esc_html__('Move to', 'gatecraft-careers'); ?></label>
						<select id="gccareers-move" name="to"><?php foreach ($v['moves'] as $gccareers_to) : ?><option value="<?php echo esc_attr($gccareers_to); ?>"><?php echo esc_html($gccareers_labels[$gccareers_to]); ?></option><?php endforeach; ?></select>
						<button type="submit" class="btn btn-primary"><?php echo esc_html__('Move to', 'gatecraft-careers'); ?></button>
					</form>
				<?php elseif ($v['final']) : ?>
					<p class="help"><?php echo esc_html__('This application is finished.', 'gatecraft-careers'); ?></p>
					<?php if ($v['can_manage']) : ?><a class="btn" href="<?php echo esc_url($gccareers_url('/reopen')); ?>"><?php echo esc_html__('Reopen', 'gatecraft-careers'); ?></a><?php endif; ?>
				<?php endif; ?>
			</section>
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Rating', 'gatecraft-careers'); ?></h2>
				<p><?php render('admin/stars', ['n' => (int)$gccareers_a['rating']]); ?></p>
				<form method="post" action="<?php echo esc_url($gccareers_url('/rate')); ?>" class="rate-form">
					<?php wp_nonce_field(NONCE_ACTION, NONCE_FIELD, false); ?>
					<?php for ($gccareers_i = 1; $gccareers_i <= 5; $gccareers_i++) : ?>
						<button type="submit" name="stars" value="<?php echo esc_attr((string)$gccareers_i); ?>" class="btn btn-sm" aria-pressed="<?php echo (int)$gccareers_a['rating'] === $gccareers_i ? 'true' : 'false'; ?>"><?php /* translators: %d: number of stars */ echo esc_html(sprintf(_n('%d star', '%d stars', $gccareers_i, 'gatecraft-careers'), $gccareers_i)); ?></button>
					<?php endfor; ?>
					<?php if ((int)$gccareers_a['rating'] > 0) : ?><button type="submit" name="stars" value="0" class="btn btn-sm btn-cancel"><?php echo esc_html__('Clear', 'gatecraft-careers'); ?></button><?php endif; ?>
				</form>
			</section>
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('Emails to the applicant', 'gatecraft-careers'); ?></h2>
				<?php if (!$v['messages']) : ?><p class="help"><?php echo esc_html__('None yet.', 'gatecraft-careers'); ?></p><?php endif; ?>
				<ul class="timeline">
				<?php foreach ($v['messages'] as $gccareers_m) : ?>
					<li><span class="strong"><?php echo esc_html($gccareers_kinds[$gccareers_m['kind']] ?? (string)$gccareers_m['kind']); ?></span>: <?php echo esc_html($gccareers_status[$gccareers_m['status']] ?? (string)$gccareers_m['status']); ?>
						<span class="help"><?php
						if ($gccareers_m['status'] === 'queued') echo esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int)$gccareers_m['send_after']));
						else echo esc_html($gccareers_when((string)($gccareers_m['sent_at'] ?: $gccareers_m['created_at'])));
						?></span></li>
				<?php endforeach; ?>
				</ul>
			</section>
			<section class="card">
				<h2 class="section-title"><?php echo esc_html__('History', 'gatecraft-careers'); ?></h2>
				<ul class="timeline">
				<?php foreach ($v['history'] as $gccareers_h) : $gccareers_d = json_decode((string)$gccareers_h['details'], true); $gccareers_d = is_array($gccareers_d) ? $gccareers_d : []; ?>
					<li><span class="strong"><?php echo esc_html(action_label((string)$gccareers_h['action'])); ?></span>
						<?php if (isset($gccareers_d['from'], $gccareers_d['to'], $gccareers_labels[$gccareers_d['from']], $gccareers_labels[$gccareers_d['to']])) : ?>: <?php echo esc_html($gccareers_labels[$gccareers_d['from']] . ' → ' . $gccareers_labels[$gccareers_d['to']]); ?><?php endif; ?>
						<?php if (isset($gccareers_d['reason'])) : ?><span class="help"><?php echo esc_html((string)$gccareers_d['reason']); ?></span><?php endif; ?>
						<span class="help"><?php echo esc_html($gccareers_who((int)$gccareers_h['user_id']) . ', ' . $gccareers_when((string)$gccareers_h['created_at'])); ?></span></li>
				<?php endforeach; ?>
				</ul>
			</section>
		</aside>
	</div>
</div>
