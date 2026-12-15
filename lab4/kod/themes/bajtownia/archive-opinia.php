<?php
/**
 * Archiwum opinii: /opinie/.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<h1 class="page-title"><?php post_type_archive_title(); ?></h1>

	<?php if ( have_posts() ) : ?>
		<div class="card-grid">
			<?php
			while ( have_posts() ) {
				the_post();
				get_template_part( 'template-parts/content', 'opinia' );
			}
			?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nie ma jeszcze opinii.', 'bajtownia' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
