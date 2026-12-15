<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'katalyst-reference-site' ); ?>>
<?php wp_body_open(); ?>
<?php
$header_has_media = is_page( array( 'services', 'contact' ) );
$header_is_inverse = is_front_page() || $header_has_media;
?>
<a class="katalyst-skip-link" href="#primary">
	<?php esc_html_e( 'Skip to content', 'custom-theme' ); ?>
</a>

<header class="site-header<?php echo $header_is_inverse ? ' site-header--inverse' : ''; ?><?php echo $header_has_media ? ' site-header--media' : ''; ?>" data-site-header>
	<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<img src="<?php echo esc_url( custom_theme_reference_asset_uri( 'logo.png' ) ); ?>" alt="" width="48" height="48">
		<span><?php bloginfo( 'name' ); ?></span>
	</a>

	<div class="site-header__controls">
		<a class="site-header__contact" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
			<?php esc_html_e( 'Say hello', 'custom-theme' ); ?>
			<span aria-hidden="true">&nearr;</span>
		</a>
		<button class="theme-toggle" type="button" data-theme-toggle aria-label="<?php esc_attr_e( 'Switch color theme', 'custom-theme' ); ?>">
			<span class="theme-toggle__label" data-theme-label><?php esc_html_e( 'Night', 'custom-theme' ); ?></span>
			<span class="theme-toggle__icon" aria-hidden="true"></span>
		</button>
		<button
			class="menu-toggle"
			type="button"
			aria-expanded="false"
			aria-controls="site-menu"
			data-menu-toggle
		>
			<span class="menu-toggle__label"><?php esc_html_e( 'Menu', 'custom-theme' ); ?></span>
			<span class="menu-toggle__lines" aria-hidden="true"><i></i><i></i></span>
		</button>
	</div>
</header>

<div id="site-menu" class="site-menu" data-site-menu aria-hidden="true">
	<div class="site-menu__backdrop"></div>
	<div class="site-menu__panel">
		<div class="site-menu__brand" aria-hidden="true">
			<img src="<?php echo esc_url( custom_theme_reference_asset_uri( 'logo.png' ) ); ?>" alt="" width="64" height="64">
		</div>
		<button class="site-menu__close" type="button" data-menu-close>
			<span><?php esc_html_e( 'Close menu', 'custom-theme' ); ?></span>
			<i aria-hidden="true"></i>
		</button>
		<nav class="site-menu__navigation" aria-label="<?php esc_attr_e( 'Primary menu', 'custom-theme' ); ?>">
			<ol>
				<?php foreach ( custom_theme_grouped_navigation_items() as $index => $item ) : ?>
					<li<?php echo $item['children'] ? ' class="has-submenu"' : ''; ?>>
						<span>/ <?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<?php if ( $item['children'] ) : ?>
							<button class="site-menu__submenu-toggle" aria-expanded="false" data-submenu-toggle>
								<?php echo esc_html( $item['title'] ); ?>
								<span class="site-menu__submenu-arrow" aria-hidden="true">&nearr;</span>
							</button>
							<ol class="site-menu__submenu" aria-hidden="true">
							<div class="site-menu__submenu__inner">
								<li class="site-menu__submenu-parent">
									<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
								</li>
								<?php foreach ( $item['children'] as $child ) : ?>
									<li>
										<a href="<?php echo esc_url( $child['url'] ); ?>"><?php echo esc_html( $child['title'] ); ?></a>
									</li>
								<?php endforeach; ?>
							</div>
						</ol>
						<?php else : ?>
							<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php $contact = custom_theme_public_contact_details(); ?>
		<div class="site-menu__contact">
			<a href="mailto:<?php echo esc_attr( antispambot( $contact['email'] ) ); ?>">
				<?php echo esc_html( antispambot( $contact['email'] ) ); ?>
			</a>
			<p><?php echo esc_html( $contact['availability'] ); ?></p>
		</div>
	</div>
</div>

<main id="primary">
