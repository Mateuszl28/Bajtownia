<?php
/**
 * Początek dokumentu i nagłówek strony.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Przejdź do treści', 'bajtownia' ); ?></a>

<?php $bajtownia_promo = bajtownia_option( 'promo' ); ?>
<?php if ( $bajtownia_promo ) : ?>
	<p class="promo-bar"><?php echo esc_html( $bajtownia_promo ); ?></p>
<?php endif; ?>

<header class="site-header">
	<div class="container site-header__inner">
		<?php bajtownia_branding(); ?>

		<?php if ( has_nav_menu( 'primary' ) ) : ?>
			<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
				<?php esc_html_e( 'Menu', 'bajtownia' ); ?>
			</button>
			<nav id="site-nav" class="site-nav" aria-label="<?php esc_attr_e( 'Menu główne', 'bajtownia' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'site-nav__list',
						'depth'          => 1,
					)
				);
				?>
			</nav>
		<?php endif; ?>

		<?php if ( function_exists( 'bajtownia_cart_link' ) ) : ?>
			<?php bajtownia_cart_link(); ?>
		<?php endif; ?>
	</div>
</header>

<main id="main" class="site-main">
