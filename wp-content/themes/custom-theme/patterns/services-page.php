<?php
/**
 * Title: Katalyst services page
 * Slug: custom-theme/services-page
 * Categories: custom-theme-pages
 * Description: Editable services introduction and offers with a live service directory.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

get_template_part( 'template-parts/blocks/page-hero', null, array(
	'name'        => __( 'Services introduction', 'custom-theme' ),
	'eyebrow'     => __( 'Services', 'custom-theme' ),
	'title'       => __( 'Choose the outcome. We assemble the capability.', 'custom-theme' ),
	'description' => __( 'Launch something new, modernise what is slowing the business down, or create an ongoing improvement rhythm.', 'custom-theme' ),
	'image'       => custom_theme_reference_asset_uri( 'services-hero.webp' ),
	'anchor'      => 'services',
) );

require __DIR__ . '/outcome-offers.php';

get_template_part( 'template-parts/blocks/services', null, array(
	'marker'      => 'S/01',
	'title'       => __( 'Services', 'custom-theme' ),
	'description' => __( 'Choose a focused capability or bring Katalyst in as one partner across the whole product journey.', 'custom-theme' ),
) );

require __DIR__ . '/support-plans.php';

get_template_part( 'template-parts/blocks/insights', null, array(
	'marker'    => 'I/02',
	'title'     => __( 'Our featured insights', 'custom-theme' ),
	'title_url' => '',
) );

get_template_part( 'template-parts/blocks/cta' );
