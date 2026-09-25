<?php
/**
 * Reference-style project collection.
 *
 * @package CustomTheme
 */

$projects     = is_array( $args['projects'] ?? null ) ? $args['projects'] : custom_theme_project_items();
$show_filters = (bool) ( $args['show_filters'] ?? false );
$filters      = custom_theme_project_filters( $projects );
?>
<?php if ( ! $projects ) : ?>
	<div class="katalyst-empty-state" data-reveal>
		<h3><?php esc_html_e( 'Published work is being prepared', 'custom-theme' ); ?></h3>
		<p><?php esc_html_e( 'Projects will appear here when there is enough context and permission to present them honestly.', 'custom-theme' ); ?></p>
	</div>
	<?php return; ?>
<?php endif; ?>

<?php if ( $show_filters && $filters ) : ?>
	<div class="katalyst-project-filters" data-project-filters aria-label="<?php esc_attr_e( 'Filter projects', 'custom-theme' ); ?>">
		<button type="button" class="is-active" data-project-filter="all" aria-pressed="true">
			<?php esc_html_e( 'All', 'custom-theme' ); ?>
		</button>
		<?php foreach ( $filters as $slug => $name ) : ?>
			<button type="button" data-project-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="false">
				<?php echo esc_html( $name ); ?>
			</button>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<div class="katalyst-project-grid" data-project-grid>
	<?php foreach ( $projects as $project ) : ?>
		<?php
		$category_slugs = array_map(
			static fn ( array $category ): string => (string) $category['slug'],
			$project['categories']
		);
		?>
		<article
			id="project-<?php echo esc_attr( $project['slug'] ); ?>"
			class="katalyst-project-card"
			data-project-item
			data-project-categories="<?php echo esc_attr( implode( ' ', $category_slugs ) ); ?>"
			data-reveal
		>
			<a class="katalyst-project-card__media" href="<?php echo esc_url( $project['url'] ); ?>">
				<img
					src="<?php echo esc_url( $project['image'] ); ?>"
					alt="<?php echo esc_attr( $project['title'] ); ?>"
					width="960"
					height="720"
					loading="lazy"
				>
				<span><?php esc_html_e( 'Project', 'custom-theme' ); ?></span>
			</a>
			<div class="katalyst-project-card__body">
				<div>
					<h3><a href="<?php echo esc_url( $project['url'] ); ?>"><?php echo esc_html( $project['title'] ); ?></a></h3>
					<p><?php echo esc_html( $project['description'] ); ?></p>
				</div>
				<?php if ( $project['tags'] ) : ?>
					<ul class="katalyst-tag-list">
						<?php foreach ( $project['tags'] as $tag ) : ?>
							<li><?php echo esc_html( $tag ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</article>
	<?php endforeach; ?>
</div>
