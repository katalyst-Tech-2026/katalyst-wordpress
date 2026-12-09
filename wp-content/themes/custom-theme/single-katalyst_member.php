<?php
/**
 * Single team member detail template.
 *
 * @package CustomTheme
 */

use Katalyst\Team\Team_Member_Post_Type;

get_header();

while ( have_posts() ) :
	the_post();

	$post_id = get_the_ID();
	$data    = Team_Member_Post_Type::get_member_data( (int) $post_id );

	$has_photo      = has_post_thumbnail();
	$has_skills     = ! empty( $data['skills'] );
	$has_experience = ! empty( $data['experience'] );

	/**
	 * Utility: pick readable text colour (black or white) for a given hex background.
	 *
	 * @param string $hex Background colour, e.g. '#3b82f6'.
	 * @return string '#121212' or '#ffffff'
	 */
	$contrast_color = static function ( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '#121212';
		}
		$r       = hexdec( substr( $hex, 0, 2 ) );
		$g       = hexdec( substr( $hex, 2, 2 ) );
		$b       = hexdec( substr( $hex, 4, 2 ) );
		// Relative luminance per WCAG 2.
		$to_lin  = static function ( int $c ): float {
			$c /= 255;
			return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		};
		$lum = 0.2126 * $to_lin( $r ) + 0.7152 * $to_lin( $g ) + 0.0722 * $to_lin( $b );
		return $lum > 0.179 ? '#121212' : '#ffffff';
	};

	/**
	 * Format a YYYY-MM date string to "Mon YYYY" (e.g. "Jan 2020").
	 *
	 * @param string $date YYYY-MM.
	 * @return string
	 */
	$format_date = static function ( string $date ): string {
		if ( '' === $date ) {
			return '';
		}
		$parts = explode( '-', $date );
		if ( count( $parts ) < 2 ) {
			return $date;
		}
		$timestamp = mktime( 0, 0, 0, (int) $parts[1], 1, (int) $parts[0] );
		return $timestamp ? date_i18n( 'M Y', $timestamp ) : $date;
	};
	?>

	<!-- ── Hero section ──────────────────────────────────────────────────── -->
	<header class="katalyst-member-hero">
		<div class="katalyst-shell katalyst-member-hero__inner">
			<div class="katalyst-member-hero__copy" data-reveal>
				<p class="katalyst-member-hero__eyebrow">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-theme' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( home_url( '/team/' ) ); ?>"><?php esc_html_e( 'Team', 'custom-theme' ); ?></a>
				</p>

				<h1 class="katalyst-member-hero__name"><?php the_title(); ?></h1>

				<?php if ( '' !== $data['role'] ) : ?>
					<p class="katalyst-member-hero__role"><?php echo esc_html( $data['role'] ); ?></p>
				<?php endif; ?>

				<?php
				$links = array(
					'github'   => array(
						'url'   => $data['github'],
						'label' => __( 'GitHub', 'custom-theme' ),
					),
					'linkedin' => array(
						'url'   => $data['linkedin'],
						'label' => __( 'LinkedIn', 'custom-theme' ),
					),
					'twitter'  => array(
						'url'   => $data['twitter'],
						'label' => __( 'Twitter / X', 'custom-theme' ),
					),
				);

				$active_links = array_filter( $links, static fn( $l ) => '' !== $l['url'] );
				$has_email    = '' !== $data['email'];
				if ( $active_links || '' !== $data['resume_url'] || $has_email ) :
					?>
					<nav class="katalyst-member-hero__links" aria-label="<?php esc_attr_e( 'Profile links', 'custom-theme' ); ?>">
						<?php if ( $has_email ) : ?>
							<a class="katalyst-member-hero__link" href="mailto:<?php echo esc_attr( antispambot( $data['email'] ) ); ?>">
								<?php echo esc_html( antispambot( $data['email'] ) ); ?>
							</a>
						<?php endif; ?>
						<?php foreach ( $active_links as $link ) : ?>
							<a class="katalyst-member-hero__link" href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo esc_html( $link['label'] ); ?>
							</a>
						<?php endforeach; ?>
						<?php if ( '' !== $data['resume_url'] ) : ?>
							<a class="katalyst-member-hero__link katalyst-member-hero__link--resume" href="<?php echo esc_url( $data['resume_url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Download Résumé', 'custom-theme' ); ?>
							</a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			</div>

			<?php if ( $has_photo ) : ?>
				<div class="katalyst-member-hero__photo-wrap" data-reveal>
					<?php
					the_post_thumbnail(
						'large',
						array(
							'class'   => 'katalyst-member-hero__photo',
							'loading' => 'eager',
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<!-- ── Bio + career summary section ─────────────────────────────────── -->
	<?php
	// Build career summary — use manual override if set, otherwise auto-generate.
	$career_summary = '';
	if ( '' !== $data['career_summary'] ) {
		$career_summary = $data['career_summary'];
	} elseif ( $has_experience ) {
		$current_role = null;
		$past_roles   = array();

		foreach ( $data['experience'] as $entry ) {
			$is_current = ! empty( $entry['isCurrent'] );
			$job_title  = (string) ( $entry['jobTitle'] ?? '' );
			$company    = (string) ( $entry['company'] ?? '' );
			$location   = (string) ( $entry['location'] ?? '' );

			if ( $is_current && ! $current_role ) {
				$current_role = array( 'title' => $job_title, 'company' => $company, 'location' => $location );
			} elseif ( ! $is_current && count( $past_roles ) < 2 && $company && 'Remote' !== $company ) {
				$past_roles[] = array( 'title' => $job_title, 'company' => $company, 'location' => $location );
			}
		}

		$parts = array();
		if ( $current_role ) {
			$loc_suffix  = $current_role['location'] ? ' (' . $current_role['location'] . ')' : '';
			$parts[]     = sprintf(
				__( 'Currently working as %1$s at %2$s%3$s', 'custom-theme' ),
				$current_role['title'],
				$current_role['company'],
				$loc_suffix
			);
		}
		if ( $past_roles ) {
			$past_strings = array_map(
				static fn( $r ) => sprintf(
					'%1$s at %2$s%3$s',
					$r['title'],
					$r['company'],
					$r['location'] ? ' (' . $r['location'] . ')' : ''
				),
				$past_roles
			);
			$parts[] = sprintf(
				__( 'previously %s', 'custom-theme' ),
				implode( ' and ', $past_strings )
			);
		}

		if ( $parts ) {
			$career_summary = implode( ', ', $parts ) . '.';
		}
	}
	?>
	<?php if ( '' !== get_the_content() || $career_summary ) : ?>
		<section class="katalyst-reference-section katalyst-member-bio">
			<div class="katalyst-shell">
				<div class="katalyst-prose">
					<?php the_content(); ?>
					<?php if ( $career_summary ) : ?>
						<p class="katalyst-member-career__summary"><?php echo esc_html( $career_summary ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- ── Skills section ────────────────────────────────────────────────── -->
	<?php if ( $has_skills ) : ?>
		<section class="katalyst-reference-section katalyst-member-skills">
			<div class="katalyst-shell">
				<h2 class="katalyst-section-heading"><?php esc_html_e( 'Skills', 'custom-theme' ); ?></h2>
				<ul class="katalyst-tag-list katalyst-member-skills__list" role="list">
					<?php foreach ( $data['skills'] as $skill ) :
						$name  = (string) ( $skill['name'] ?? '' );
						$color = (string) ( $skill['color'] ?? '#3b82f6' );
						if ( '' === $name ) {
							continue;
						}
						$text_color = $contrast_color( $color );
					?>
						<li>
							<span
								class="katalyst-skill-tag"
								style="--tag-bg:<?php echo esc_attr( $color ); ?>;--tag-text:<?php echo esc_attr( $text_color ); ?>;"
							><?php echo esc_html( $name ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<!-- ── Education section ─────────────────────────────────────────────── -->
	<?php if ( ! empty( $data['education'] ) ) : ?>
		<section class="katalyst-reference-section katalyst-member-education">
			<div class="katalyst-shell">
				<h2 class="katalyst-section-heading"><?php esc_html_e( 'Education', 'custom-theme' ); ?></h2>
				<ol class="katalyst-experience-list" role="list">
					<?php foreach ( $data['education'] as $entry ) :
						$degree      = (string) ( $entry['degree'] ?? '' );
						$institution = (string) ( $entry['institution'] ?? '' );
						$location    = (string) ( $entry['location'] ?? '' );
						$start_year  = (string) ( $entry['startYear'] ?? '' );
						$end_year    = (string) ( $entry['endYear'] ?? '' );
						$date_range  = $start_year;
						if ( $start_year && $end_year ) {
							$date_range = $start_year . ' – ' . $end_year;
						}
					?>
					<li class="katalyst-experience-entry">
						<div class="katalyst-experience-entry__dates">
							<?php if ( $date_range ) : ?>
								<time><?php echo esc_html( $date_range ); ?></time>
							<?php endif; ?>
						</div>
						<div class="katalyst-experience-entry__body">
							<?php if ( $degree ) : ?>
								<h3 class="katalyst-experience-entry__title"><?php echo esc_html( $degree ); ?></h3>
							<?php endif; ?>
							<p class="katalyst-experience-entry__meta">
								<?php if ( $institution ) : ?>
									<span><?php echo esc_html( $institution ); ?></span>
								<?php endif; ?>
								<?php if ( $location ) : ?>
									<span class="katalyst-experience-entry__sep" aria-hidden="true">&middot;</span>
									<span><?php echo esc_html( $location ); ?></span>
								<?php endif; ?>
							</p>
						</div>
					</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
	<?php endif; ?>

	<!-- ── Projects section ──────────────────────────────────────────────── -->
	<?php
	$member_projects = array();
	foreach ( $data['projects'] as $entry ) {
		$pid  = (int) ( $entry['projectId'] ?? 0 );
		$role = (string) ( $entry['role'] ?? '' );
		if ( $pid <= 0 ) {
			continue;
		}
		$project = get_post( $pid );
		if ( ! $project instanceof \WP_Post || 'publish' !== $project->post_status ) {
			continue;
		}
		$member_projects[] = array(
			'post'  => $project,
			'role'  => $role,
		);
	}
	?>
	<?php if ( $member_projects ) : ?>
		<section class="katalyst-reference-section katalyst-member-projects">
			<div class="katalyst-shell">
				<div class="katalyst-section-heading katalyst-block-reveal">
					<p class="katalyst-section-marker">P/04</p>
					<div>
						<h2><?php esc_html_e( 'Projects', 'custom-theme' ); ?></h2>
						<p><?php esc_html_e( 'Work from the Katalyst portfolio this member contributed to.', 'custom-theme' ); ?></p>
					</div>
				</div>
				<div class="katalyst-member-project-grid">
					<?php foreach ( $member_projects as $item ) :
						$project      = $item['post'];
						$member_role  = $item['role'];
						$has_thumb    = has_post_thumbnail( $project->ID );
						$thumb_url    = $has_thumb ? get_the_post_thumbnail_url( $project->ID, 'large' ) : '';
						$excerpt      = $project->post_excerpt ?: wp_trim_words( $project->post_content, 20 );
						$tags         = wp_get_post_terms( $project->ID, 'project_tag', array( 'fields' => 'names' ) );
						$tags         = is_array( $tags ) ? $tags : array();
					?>
					<article class="katalyst-member-project-card katalyst-block-reveal">
						<?php if ( $thumb_url ) : ?>
						<div class="katalyst-member-project-card__media">
							<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $project->post_title ); ?>" loading="lazy" width="800" height="600">
						</div>
						<?php endif; ?>
						<div class="katalyst-member-project-card__body">
							<div class="katalyst-member-project-card__header">
								<h3><?php echo esc_html( $project->post_title ); ?></h3>
								<?php if ( $member_role ) : ?>
								<span class="katalyst-member-project-card__role"><?php echo esc_html( $member_role ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $excerpt ) : ?>
							<p><?php echo esc_html( $excerpt ); ?></p>
							<?php endif; ?>
							<?php if ( $tags ) : ?>
							<ul class="katalyst-tag-list">
								<?php foreach ( $tags as $tag ) : ?>
								<li><?php echo esc_html( $tag ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php endif; ?>
						</div>
					</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- ── Back link ─────────────────────────────────────────────────────── -->
	<div class="katalyst-reference-section katalyst-member-back">
		<div class="katalyst-shell">
			<a class="katalyst-member-back__link" href="<?php echo esc_url( home_url( '/team/' ) ); ?>">
				<span aria-hidden="true">&larr;</span>
				<?php esc_html_e( 'Back to Team', 'custom-theme' ); ?>
			</a>
		</div>
	</div>

<?php endwhile; ?>

<?php get_footer(); ?>
