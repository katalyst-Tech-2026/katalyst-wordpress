<?php
/**
 * Reference-style insight cards.
 *
 * @package CustomTheme
 */

$insights_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) ( $args['limit'] ?? 3 ),
		'ignore_sticky_posts' => true,
	)
);
?>
<div class="katalyst-insight-grid">
	<?php if ( $insights_query->have_posts() ) : ?>
		<?php
		while ( $insights_query->have_posts() ) :
			$insights_query->the_post();
			$categories = get_the_category();
			?>
			<article <?php post_class( 'katalyst-insight-card' ); ?> data-reveal>
				<a class="katalyst-insight-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
					<?php else : ?>
						<span class="katalyst-insight-card__placeholder" aria-hidden="true">
							<?php echo esc_html( str_pad( (string) get_the_ID(), 2, '0', STR_PAD_LEFT ) ); ?>
						</span>
					<?php endif; ?>
				</a>
				<div class="katalyst-insight-card__body">
					<p class="katalyst-insight-card__date"><?php echo esc_html( get_the_date( 'd F, Y' ) ); ?></p>
					<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<?php if ( $categories ) : ?>
						<ul class="katalyst-tag-list">
							<?php foreach ( array_slice( $categories, 0, 3 ) as $category ) : ?>
								<li><?php echo esc_html( $category->name ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</article>
			<?php
		endwhile;
		wp_reset_postdata();
		?>
	<?php else : ?>
		<div class="katalyst-empty-state" data-reveal>
			<p class="katalyst-section-marker">I/05</p>
			<h3><?php esc_html_e( 'Fresh thinking is being prepared.', 'custom-theme' ); ?></h3>
			<p><?php esc_html_e( 'New writing about strategy, design, and technology will appear here.', 'custom-theme' ); ?></p>
		</div>
	<?php endif; ?>
</div>
