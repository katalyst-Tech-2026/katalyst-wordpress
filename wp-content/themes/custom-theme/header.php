<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="fixed left-4 top-4 z-50 -translate-y-32 bg-neutral-900 px-4 py-3 text-white transition-transform focus:translate-y-0" href="#primary">
	<?php esc_html_e( 'Skip to content', 'custom-theme' ); ?>
</a>
<header class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-6 px-4 py-6 sm:px-6 lg:px-8">
	<a class="text-lg font-bold no-underline" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<?php bloginfo( 'name' ); ?>
	</a>
	<?php if ( has_nav_menu( 'primary' ) ) : ?>
		<button
			class="menu-toggle"
			type="button"
			aria-expanded="false"
			aria-controls="primary-navigation"
			data-menu-toggle
		>
			<?php esc_html_e( 'Menu', 'custom-theme' ); ?>
		</button>
		<nav
			id="primary-navigation"
			class="primary-navigation"
			aria-label="<?php esc_attr_e( 'Primary menu', 'custom-theme' ); ?>"
			data-primary-navigation
		>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'm-0 flex list-none flex-col gap-4 p-0 md:flex-row md:items-center md:gap-5',
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>
	<?php endif; ?>
</header>
<main id="primary" class="mx-auto min-h-[70vh] w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
