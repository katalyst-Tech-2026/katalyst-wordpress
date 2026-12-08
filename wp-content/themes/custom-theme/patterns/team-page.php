<?php
/**
 * Title: Katalyst team page
 * Slug: custom-theme/team-page
 * Categories: custom-theme-pages
 * Description: The complete Team page with live member profiles and values sections.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

$members = \Katalyst\Team\Team_Member_Post_Type::get_members();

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
<!-- wp:group {"tagName":"header","align":"full","className":"katalyst-team-section katalyst-page-hero","metadata":{"name":"Team introduction"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<header class="wp-block-group alignfull katalyst-team-section katalyst-page-hero">
	<!-- wp:group {"className":"katalyst-shell katalyst-page-hero__inner","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell katalyst-page-hero__inner">
		<!-- wp:group {"className":"katalyst-page-hero__copy katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-page-hero__copy katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-page-hero__eyebrow","metadata":{"name":"Breadcrumb"}} -->
			<p class="katalyst-page-hero__eyebrow"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-theme' ); ?></a> / <?php esc_html_e( 'Team', 'custom-theme' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":1,"metadata":{"name":"Team headline"}} -->
			<h1 class="wp-block-heading"><?php esc_html_e( 'The people who do the work', 'custom-theme' ); ?></h1>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"katalyst-page-hero__description","metadata":{"name":"Team description"}} -->
			<p class="katalyst-page-hero__description"><?php esc_html_e( 'A small, senior team of designers, engineers, and strategists. We stay close to every project so quality is never delegated away.', 'custom-theme' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"katalyst-scroll-link","metadata":{"name":"Explore link"}} -->
			<p class="katalyst-scroll-link"><a href="#members"><?php esc_html_e( 'Scroll to explore', 'custom-theme' ); ?> &darr;</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</header>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-team-section katalyst-reference-section katalyst-team-members-section","anchor":"members","metadata":{"name":"Team members"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-team-section katalyst-reference-section katalyst-team-members-section" id="members">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-section-heading katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-section-heading katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">P/01</p><!-- /wp:paragraph -->
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:heading --><h2 class="wp-block-heading"><?php esc_html_e( 'Meet the team', 'custom-theme' ); ?></h2><!-- /wp:heading -->
				<!-- wp:paragraph --><p><?php esc_html_e( 'Each person owns their discipline end to end. No handoffs, no dilution.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
		<?php if ( $members ) : ?>
		<div class="katalyst-team-grid">
			<?php foreach ( $members as $index => $member ) :
				$role   = (string) get_post_meta( $member->ID, '_katalyst_member_role', true );
				$skills_raw = (string) get_post_meta( $member->ID, '_katalyst_member_skills', true );
				$skills = array_filter( array_map( 'trim', explode( ',', $skills_raw ) ) );
				$bio    = $member->post_excerpt;
				$initial = mb_strtoupper( mb_substr( $member->post_title, 0, 1 ) );
				$has_photo = has_post_thumbnail( $member->ID );
			?>
			<article class="katalyst-team-card katalyst-block-reveal">
				<div class="katalyst-team-card__avatar" aria-hidden="true">
					<?php if ( $has_photo ) : ?>
						<?php echo get_the_post_thumbnail( $member->ID, array( 64, 64 ), array( 'alt' => '' ) ); ?>
					<?php else : ?>
						<span><?php echo esc_html( $initial ); ?></span>
					<?php endif; ?>
				</div>
				<p class="katalyst-section-marker"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></p>
				<h3><?php echo esc_html( $member->post_title ); ?></h3>
				<?php if ( $role ) : ?>
				<p class="katalyst-team-card__role"><?php echo esc_html( $role ); ?></p>
				<?php endif; ?>
				<?php if ( $bio ) : ?>
				<p><?php echo esc_html( $bio ); ?></p>
				<?php endif; ?>
				<?php if ( $skills ) : ?>
				<ul class="katalyst-tag-list">
					<?php foreach ( $skills as $skill ) : ?>
					<li><?php echo esc_html( $skill ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>
			</article>
			<?php endforeach; ?>
		</div>
		<?php else : ?>
		<p class="katalyst-team-empty"><?php esc_html_e( 'Team members will appear here once published.', 'custom-theme' ); ?></p>
		<?php endif; ?>
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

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

<!-- wp:group {"align":"full","className":"katalyst-team-section katalyst-about-cta katalyst-block-reveal","metadata":{"name":"Project call to action"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull katalyst-team-section katalyst-about-cta katalyst-block-reveal">
	<?php require __DIR__ . '/project-cta.php'; ?>
</div>
<!-- /wp:group -->
