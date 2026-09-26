<?php
/**
 * Template Name: Contact
 *
 * Editable contact page with the secure enquiry form.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	the_content();
endwhile;

get_footer();
