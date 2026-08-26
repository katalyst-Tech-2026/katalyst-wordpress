<?php
/**
 * Default template.
 *
 * @package CustomTheme
 */

get_header();

?>
<div class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
	<?php
	if ( have_posts() ) :
		while ( have_posts() ) :
			the_post();
			get_template_part( 'template-parts/content', get_post_type() );
		endwhile;

		the_posts_navigation();
	else :
		get_template_part( 'template-parts/content', 'none' );
	endif;
	?>
</div>
<?php

get_footer();
