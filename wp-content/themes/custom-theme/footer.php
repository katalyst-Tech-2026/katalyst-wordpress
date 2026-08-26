</main>
<footer class="border-t border-neutral-200 bg-white">
	<div class="mx-auto grid w-full max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1fr_auto] lg:px-8">
		<div class="max-w-xl">
			<a class="text-xl font-bold tracking-tight text-neutral-950 no-underline" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php bloginfo( 'name' ); ?>
			</a>
			<p class="mt-4 text-neutral-600">
				<?php esc_html_e( 'Strategy, design and technology for ambitious businesses.', 'custom-theme' ); ?>
			</p>
		</div>
		<a class="font-bold text-brand-600 no-underline" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
			<?php esc_html_e( 'Start a project', 'custom-theme' ); ?> &rarr;
		</a>
	</div>
	<div class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-3 border-t border-neutral-100 px-4 py-6 text-sm text-neutral-500 sm:px-6 lg:px-8">
		<p class="m-0">
			&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?>
			<?php bloginfo( 'name' ); ?>
		</p>
		<p class="m-0"><?php esc_html_e( 'Built with purpose.', 'custom-theme' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
