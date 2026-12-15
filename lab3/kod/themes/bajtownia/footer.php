<?php
/**
 * Stopka strony i koniec dokumentu.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<footer class="site-footer">
	<?php get_template_part( 'template-parts/footer', 'contact' ); ?>

	<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
		<div class="container site-footer__widgets">
			<?php dynamic_sidebar( 'footer-1' ); ?>
		</div>
	<?php endif; ?>

	<div class="container site-footer__inner">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
		<?php
		if ( has_nav_menu( 'footer' ) ) {
			wp_nav_menu(
				array(
					'theme_location'       => 'footer',
					'container'            => 'nav',
					'container_aria_label' => __( 'Menu w stopce', 'bajtownia' ),
					'menu_class'           => 'site-footer__list',
					'depth'                => 1,
				)
			);
		}
		?>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
