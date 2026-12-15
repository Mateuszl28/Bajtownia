<?php
/**
 * Blok Opinie klientów: najnowsze wpisy typu „opinia”.
 *
 * @package Bajtownia
 *
 * @var array $block      Ustawienia bloku.
 * @var bool  $is_preview Czy to podgląd w edytorze.
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_heading = get_field( 'heading' );
$bajtownia_reviews = new WP_Query(
	array(
		'post_type'      => 'opinia',
		'posts_per_page' => max( 1, (int) get_field( 'count' ) ),
		'no_found_rows'  => true,
	)
);
?>
<section <?php echo bajtownia_block_attrs( $block, 'reviews' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane w funkcji. ?>>
	<div class="container">
		<?php if ( $bajtownia_heading ) : ?>
			<h2 class="section-title"><?php echo esc_html( $bajtownia_heading ); ?></h2>
		<?php endif; ?>

		<?php if ( $bajtownia_reviews->have_posts() ) : ?>
			<div class="reviews__track" tabindex="0" aria-label="<?php esc_attr_e( 'Opinie klientów, przewijane w poziomie', 'bajtownia' ); ?>">
				<?php
				while ( $bajtownia_reviews->have_posts() ) {
					$bajtownia_reviews->the_post();
					get_template_part( 'template-parts/content', 'opinia' );
				}
				wp_reset_postdata();
				?>
			</div>
			<p><a href="<?php echo esc_url( get_post_type_archive_link( 'opinia' ) ); ?>"><?php esc_html_e( 'Zobacz wszystkie opinie', 'bajtownia' ); ?></a></p>
		<?php else : ?>
			<?php bajtownia_block_placeholder( $is_preview, __( 'Dodaj opinie w menu Opinie.', 'bajtownia' ) ); ?>
		<?php endif; ?>
	</div>
</section>
