<?php
/**
 * Template Name: About
 *
 * About page template. The page's content and layout live in Gutenberg.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	the_content();
endwhile;

get_footer();
