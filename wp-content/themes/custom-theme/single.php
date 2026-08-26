<?php
/**
 * Single post template.
 *
 * @package CustomTheme
 */

get_header();

?>
<div class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
	<?php
	while ( have_posts() ) :
		the_post();
		get_template_part( 'template-parts/content', get_post_type() );
		the_post_navigation();
	endwhile;
	?>
</div>
<?php

get_footer();
