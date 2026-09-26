<?php
/**
 * Template Name: Services
 *
 * Editable service overview with a live service directory.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	the_content();
endwhile;

get_footer();
