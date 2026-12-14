<?php
/**
 * Pojedynczy wpis: data, autor, kategorie i pełna treść.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'container' ); ?>>
		<header>
			<h1 class="page-title"><?php echo esc_html( get_the_title() ); ?></h1>
			<?php bajtownia_entry_meta(); ?>
		</header>
		<?php the_post_thumbnail( 'large' ); ?>
		<div class="entry-content">
			<?php
			the_content();
			wp_link_pages();
			?>
		</div>
		<?php
		the_post_navigation(
			array(
				'prev_text' => esc_html__( 'Poprzedni:', 'bajtownia' ) . ' %title',
				'next_text' => esc_html__( 'Następny:', 'bajtownia' ) . ' %title',
			)
		);
		?>
	</article>
	<?php
endwhile;

get_footer();
