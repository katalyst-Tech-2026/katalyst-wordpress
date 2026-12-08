<?php
/**
 * Title: Katalyst team page
 * Slug: custom-theme/team-page
 * Categories: custom-theme-pages
 * Description: The complete Team page with arch-card member grid and values section.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

$members = \Katalyst\Team\Team_Member_Post_Type::get_members();

// Dummy portrait URLs (picsum — stable per seed, greyscale applied via CSS)
$dummy_photos = array(
	'https://picsum.photos/seed/member1/400/600',
	'https://picsum.photos/seed/member2/400/600',
	'https://picsum.photos/seed/member3/400/600',
	'https://picsum.photos/seed/member4/400/600',
	'https://picsum.photos/seed/member5/400/600',
	'https://picsum.photos/seed/member6/400/600',
);

$values = array(
	array(
		'title' => __( 'Senior by default', 'custom-theme' ),
		'copy'  => __( 'Everyone on the team carries full ownership of their work. We do not assign junior resources to senior problems.', 'custom-theme' ),
	),
	array(
		'title' => __( 'Remote and focused', 'custom-theme' ),
		'copy'  => __( 'We work remotely across time zones, which means we have learned to communicate clearly, document decisions, and ship without hand-holding.', 'custom-theme' ),
	),
	array(
		'title' => __( 'Transparent delivery', 'custom-theme' ),
		'copy'  => __( 'Clients see real progress, not polished status updates. We share what is working, what has changed, and what comes next.', 'custom-theme' ),
	),
);
?>

<!-- Hero section -->
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-team-section katalyst-team-hero","metadata":{"name":"Team hero"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-team-section katalyst-team-hero">
	<div class="katalyst-shell katalyst-team-hero__inner">
		<!-- wp:heading {"level":1,"metadata":{"name":"Team headline"}} -->
		<h1 class="wp-block-heading"><?php esc_html_e( 'The people who do the', 'custom-theme' ); ?> <em><?php esc_html_e( 'work', 'custom-theme' ); ?></em></h1>
		<!-- /wp:heading -->
		<div class="katalyst-team-hero__copy katalyst-block-reveal">
			<!-- wp:paragraph {"metadata":{"name":"Team description"}} -->
			<p><?php esc_html_e( 'A small, senior team of designers, engineers, and strategists. We stay close to every project so quality is never delegated away.', 'custom-theme' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"metadata":{"name":"Team CTA"}} -->
			<a class="katalyst-team-hero__cta" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Work with us', 'custom-theme' ); ?> &nearr;</a>
			<!-- /wp:paragraph -->
		</div>
	</div>
</section>
<!-- /wp:group -->

<!-- Arch cards -->
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-team-section katalyst-team-arch-section","anchor":"members","metadata":{"name":"Team members"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-team-section katalyst-team-arch-section" id="members">
	<?php if ( $members ) : ?>
	<div class="katalyst-team-arch-row">
		<?php foreach ( $members as $index => $member ) :
			$role   = (string) get_post_meta( $member->ID, '_katalyst_member_role', true );
			$has_photo = has_post_thumbnail( $member->ID );
			$photo_url = $has_photo
				? get_the_post_thumbnail_url( $member->ID, 'large' )
				: ( $dummy_photos[ $index % count( $dummy_photos ) ] ?? '' );
			$initial = mb_strtoupper( mb_substr( $member->post_title, 0, 1 ) );
		?>
		<article class="katalyst-team-arch-card katalyst-block-reveal">
			<div class="katalyst-team-arch-card__info">
				<h3><?php echo esc_html( $member->post_title ); ?></h3>
				<?php if ( $role ) : ?>
				<p><?php echo esc_html( $role ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $photo_url ) : ?>
			<div class="katalyst-team-arch-card__photo">
				<img
					src="<?php echo esc_url( $photo_url ); ?>"
					alt="<?php echo esc_attr( $member->post_title ); ?>"
					loading="lazy"
					width="400"
					height="600"
				>
			</div>
			<?php else : ?>
			<div class="katalyst-team-arch-card__initial" aria-hidden="true"><?php echo esc_html( $initial ); ?></div>
			<?php endif; ?>
		</article>
		<?php endforeach; ?>
	</div>
	<?php else : ?>
	<div class="katalyst-shell">
		<p class="katalyst-team-empty"><?php esc_html_e( 'Team members will appear here once published.', 'custom-theme' ); ?></p>
	</div>
	<?php endif; ?>
</section>
<!-- /wp:group -->

<!-- How we work -->
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-team-section katalyst-reference-section katalyst-team-values-section","anchor":"values","metadata":{"name":"How we work"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-team-section katalyst-reference-section katalyst-team-values-section" id="values">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-section-heading katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-section-heading katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">V/02</p><!-- /wp:paragraph -->
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:heading --><h2 class="wp-block-heading"><?php esc_html_e( 'How we work', 'custom-theme' ); ?></h2><!-- /wp:heading -->
				<!-- wp:paragraph --><p><?php esc_html_e( 'The principles that shape how we show up for every client and every project.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
		<!-- wp:group {"className":"katalyst-discipline-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-discipline-grid">
			<?php foreach ( $values as $value ) : ?>
				<!-- wp:group {"tagName":"article","className":"katalyst-block-reveal","layout":{"type":"default"}} -->
				<article class="wp-block-group katalyst-block-reveal">
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $value['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p><?php echo esc_html( $value['copy'] ); ?></p><!-- /wp:paragraph -->
				</article>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- CTA -->
<!-- wp:group {"align":"full","className":"katalyst-team-section katalyst-about-cta katalyst-block-reveal","metadata":{"name":"Project call to action"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull katalyst-team-section katalyst-about-cta katalyst-block-reveal">
	<?php require __DIR__ . '/project-cta.php'; ?>
</div>
<!-- /wp:group -->
