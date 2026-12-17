<?php
/* A star rating as text and symbols. $v['n']: 0 to 5. */
if (!defined('ABSPATH')) exit;
$gccareers_n = max(0, min(5, (int)$v['n']));
?>
<span class="stars" aria-hidden="true"><?php echo esc_html(str_repeat('★', $gccareers_n) . str_repeat('☆', 5 - $gccareers_n)); ?></span><span class="screen-reader-text"><?php /* translators: %d: number of stars */ echo esc_html(sprintf(__('%d of 5 stars', 'gatecraft-careers'), $gccareers_n)); ?></span>
