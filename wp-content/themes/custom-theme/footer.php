<?php
/**
 * Public site footer.
 *
 * @package CustomTheme
 */

$contact  = custom_theme_public_contact_details();
$services = array_slice( custom_theme_service_items(), 0, 5 );
?>
</main>
<footer class="site-footer">
	<div class="katalyst-shell site-footer__grid">
		<div class="site-footer__column">
			<p class="site-footer__label">/ <?php esc_html_e( 'Discover', 'custom-theme' ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'Footer navigation', 'custom-theme' ); ?>">
				<?php foreach ( custom_theme_primary_navigation_items() as $item ) : ?>
					<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>

		<div class="site-footer__column">
			<p class="site-footer__label">/ <?php esc_html_e( 'Contact', 'custom-theme' ); ?></p>
			<a class="site-footer__email" href="mailto:<?php echo esc_attr( antispambot( $contact['email'] ) ); ?>">
				<?php echo esc_html( antispambot( $contact['email'] ) ); ?>
			</a>
			<p><?php echo esc_html( $contact['availability'] ); ?></p>
		</div>

		<div class="site-footer__column">
			<p class="site-footer__label">/ <?php esc_html_e( 'Services', 'custom-theme' ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'Services', 'custom-theme' ); ?>">
				<?php foreach ( $services as $index => $service ) : ?>
					<a href="<?php echo esc_url( $service['url'] ); ?>">
						<span>[<?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?>]</span>
						<?php echo esc_html( $service['title'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		</div>
	</div>

	<div class="katalyst-shell site-footer__bottom">
		<a href="#top"><?php esc_html_e( 'Back to top', 'custom-theme' ); ?> <span aria-hidden="true">&uarr;</span></a>
		<p>
			&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?>
			<?php bloginfo( 'name' ); ?>.
			<?php esc_html_e( 'All rights reserved.', 'custom-theme' ); ?>
		</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
