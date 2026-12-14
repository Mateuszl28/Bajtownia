<?php
/**
 * Pojedynczy wpis.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'container' ); ?>>
		<h1 class="page-title"><?php echo esc_html( get_the_title() ); ?></h1>
		<?php bajtownia_posted_on(); ?>
		<?php the_post_thumbnail( 'large' ); ?>
		<div class="entry-content">
			<?php
			the_content();
			wp_link_pages();
			?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
