<?php
/**
 * Szablon zapasowy: blog, archiwa i wyniki wyszukiwania.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<h1 class="page-title">
		<?php
		if ( is_search() ) {
			/* translators: %s: wyszukiwana fraza. */
			echo esc_html( sprintf( __( 'Wyniki wyszukiwania: %s', 'bajtownia' ), get_search_query( false ) ) );
		} elseif ( is_archive() ) {
			echo wp_kses_post( get_the_archive_title() );
		} elseif ( is_home() && ! is_front_page() ) {
			single_post_title();
		} else {
			esc_html_e( 'Aktualności', 'bajtownia' );
		}
		?>
	</h1>

	<?php if ( have_posts() ) : ?>
		<div class="card-grid">
			<?php
			while ( have_posts() ) {
				the_post();
				get_template_part( 'template-parts/content', get_post_type() );
			}
			?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nic tu jeszcze nie ma.', 'bajtownia' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
