<?php
/**
 * Template Name: Works
 *
 * Editable portfolio page with live project listings.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	the_content();
endwhile;

get_footer();
