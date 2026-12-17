<?php
/*
 * A job page on a classic theme: the theme's header and footer around the title, the facts, the description and the
 * apply form (the last three come from the the_content filter). No author, date, comments or blog sidebar.
 * A theme's own single-gccareers_job.php is used instead when it has one (see the template_include filter).
 */
namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;
get_header();
?>
<main id="gccareers-job" class="gccareers-job-page">
	<?php while (have_posts()) : the_post(); ?>
		<article id="<?php echo esc_attr('post-' . get_the_ID()); ?>" <?php post_class('gccareers-job-article'); ?>>
			<h1 class="gccareers-job-title"><?php echo esc_html(plain_title(get_the_ID())); ?></h1>
			<div class="gccareers-job-content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
