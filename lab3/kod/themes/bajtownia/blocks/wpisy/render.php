<?php
/**
 * Blok Ostatnie wpisy.
 *
 * @package Bajtownia
 *
 * @var array $block      Ustawienia bloku.
 * @var bool  $is_preview Czy to podgląd w edytorze.
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_heading = get_field( 'heading' );
$bajtownia_latest  = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => max( 1, (int) get_field( 'count' ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true, // Bez stronicowania nie trzeba liczyć wszystkich wpisów.
	)
);
?>
<section <?php echo bajtownia_block_attrs( $block, 'latest' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane w funkcji. ?>>
	<div class="container">
		<?php if ( $bajtownia_heading ) : ?>
			<h2 class="section-title"><?php echo esc_html( $bajtownia_heading ); ?></h2>
		<?php endif; ?>

		<?php if ( $bajtownia_latest->have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( $bajtownia_latest->have_posts() ) {
					$bajtownia_latest->the_post();
					get_template_part( 'template-parts/content', get_post_type() );
				}
				wp_reset_postdata(); // Przywraca globalny $post strony.
				?>
			</div>
		<?php else : ?>
			<?php bajtownia_block_placeholder( $is_preview, __( 'Brak wpisów do wyświetlenia.', 'bajtownia' ) ); ?>
		<?php endif; ?>
	</div>
</section>
