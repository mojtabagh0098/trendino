<?php
/**
 * Template Name: تمام عرض (بدون عنوان)
 *
 * Header and footer of the shop with the bare content between them, for landing pages.
 */
declare(strict_types=1);

get_header();
?>
<main class="tno-page-full">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
