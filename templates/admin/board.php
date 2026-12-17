<?php
/*
 * Applications as a board: one column per stage. Cards move by dragging or with the Move to menu on each card. A move
 * to a stage that emails the applicant opens the email first. $v: f, cols (stage => rows), total, jobs.
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
$gccareers_labels = stage_labels();
$gccareers_query = array_filter(['job' => $v['f']['job'] ? (string)$v['f']['job'] : '', 'rating' => $v['f']['rating'] ? (string)$v['f']['rating'] : '', 'from' => $v['f']['from'], 'to' => $v['f']['to']]);
?>
<div class="wrap gccareers">
	<?php render('admin/head', ['title' => __('Applications', 'gatecraft-careers'), 'lede' => __('Drag a card to its next stage, or use Move to on the card.', 'gatecraft-careers')]); ?>
	<?php render('admin/inbox-nav', ['view' => 'board', 'query' => $gccareers_query]); ?>
	<form class="card filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
		<input type="hidden" name="page" value="gccareers-applications"><input type="hidden" name="r" value="/board">
		<div class="field-row">
			<div class="field"><label for="gccareers-b-job"><?php echo esc_html__('Job', 'gatecraft-careers'); ?></label>
				<select id="gccareers-b-job" name="job"><option value=""><?php echo esc_html__('All jobs', 'gatecraft-careers'); ?></option>
					<?php foreach ($v['jobs'] as $gccareers_id => $gccareers_title) : ?><option value="<?php echo esc_attr((string)$gccareers_id); ?>" <?php selected($v['f']['job'], $gccareers_id); ?>><?php echo esc_html($gccareers_title); ?></option><?php endforeach; ?>
				</select></div>
		</div>
		<div class="filter-actions"><button type="submit" class="btn btn-primary"><?php echo esc_html__('Show', 'gatecraft-careers'); ?></button></div>
	</form>
	<?php if ($v['total'] > BOARD_LIMIT) : ?>
		<div class="notice notice-info"><p><?php /* translators: %d: number of cards */ echo esc_html(sprintf(__('The board shows the oldest %d applications. Choose a job, or use the list, to see the rest.', 'gatecraft-careers'), BOARD_LIMIT)); ?></p></div>
	<?php endif; ?>
	<p class="gccareers-live screen-reader-text" role="status" aria-live="polite"></p>
	<div class="board">
		<?php foreach ($v['cols'] as $gccareers_stage => $gccareers_cards) : ?>
			<section class="board-col" data-stage="<?php echo esc_attr($gccareers_stage); ?>" aria-labelledby="<?php echo esc_attr('gccareers-col-' . $gccareers_stage); ?>">
				<h2 id="<?php echo esc_attr('gccareers-col-' . $gccareers_stage); ?>"><?php echo esc_html($gccareers_labels[$gccareers_stage]); ?> <span class="count"><?php echo esc_html(number_format_i18n(count($gccareers_cards))); ?></span></h2>
				<ul class="board-cards">
				<?php foreach ($gccareers_cards as $gccareers_row) : $gccareers_app = get_application((int)$gccareers_row['id']) ?? $gccareers_row; $gccareers_moves = allowed_moves($gccareers_app); ?>
					<li class="<?php echo esc_attr('board-card' . (is_stale($gccareers_row) ? ' is-stale' : '')); ?>" draggable="<?php echo $gccareers_moves ? 'true' : 'false'; ?>" data-id="<?php echo esc_attr((string)$gccareers_row['id']); ?>" data-moves="<?php echo esc_attr(implode(' ', $gccareers_moves)); ?>">
						<a class="strong" href="<?php echo esc_url(application_link((int)$gccareers_row['id'])); ?>"><?php echo esc_html((string)$gccareers_row['name']); ?></a>
						<span class="help"><?php echo esc_html(job_name((int)$gccareers_row['job_id'])); ?></span>
						<span class="help"><?php render('admin/stars', ['n' => (int)$gccareers_row['rating']]); ?> <?php echo esc_html(get_date_from_gmt((string)$gccareers_row['created_at'], (string)get_option('date_format'))); ?></span>
						<?php if ((int)$gccareers_row['review'] === 1) : ?><span class="chip chip-warn"><?php echo esc_html__('Screen-out answer: review', 'gatecraft-careers'); ?></span><?php endif; ?>
						<?php if ($gccareers_moves) : ?>
							<form class="card-move" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
								<input type="hidden" name="page" value="gccareers-applications"><input type="hidden" name="r" value="<?php echo esc_attr('/applications/' . $gccareers_row['id'] . '/move'); ?>">
								<label class="screen-reader-text" for="<?php echo esc_attr('gccareers-mv-' . $gccareers_row['id']); ?>"><?php /* translators: %s: applicant name */ echo esc_html(sprintf(__('Move %s to', 'gatecraft-careers'), $gccareers_row['name'])); ?></label>
								<select id="<?php echo esc_attr('gccareers-mv-' . $gccareers_row['id']); ?>" name="to">
									<?php foreach ($gccareers_moves as $gccareers_to) : ?><option value="<?php echo esc_attr($gccareers_to); ?>"><?php echo esc_html($gccareers_labels[$gccareers_to]); ?></option><?php endforeach; ?>
								</select>
								<button type="submit" class="btn btn-sm"><?php echo esc_html__('Move to', 'gatecraft-careers'); ?></button>
							</form>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</div>
</div>
