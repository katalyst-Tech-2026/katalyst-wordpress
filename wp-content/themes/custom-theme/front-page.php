<?php
/**
 * Template Name: Home
 *
 * Homepage sections are edited in Gutenberg.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	the_content();
endwhile;

get_footer();
