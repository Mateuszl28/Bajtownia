<?php
/**
 * Pojedyncza opinia.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<div class="container narrow">
		<h1 class="page-title"><?php esc_html_e( 'Opinia klienta', 'bajtownia' ); ?></h1>
		<?php get_template_part( 'template-parts/content', 'opinia' ); ?>
		<p><a href="<?php echo esc_url( get_post_type_archive_link( 'opinia' ) ); ?>">&larr; <?php esc_html_e( 'Wszystkie opinie', 'bajtownia' ); ?></a></p>
	</div>
	<?php
endwhile;

get_footer();
