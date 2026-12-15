<?php
/**
 * Karta opinii klienta.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

// ID wpisu jest konieczne: w bloku get_field() bez ID czyta pola bloku, a nie opinii.
$bajtownia_rating  = min( 5, max( 1, (int) get_field( 'rating', get_the_ID() ) ) );
$bajtownia_city    = get_field( 'city', get_the_ID() );
$bajtownia_product = get_field( 'product', get_the_ID() );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card review' ); ?>>
	<p class="review__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: ocena. */ __( 'Ocena %d z 5', 'bajtownia' ), $bajtownia_rating ) ); ?>">
		<?php echo esc_html( str_repeat( '★', $bajtownia_rating ) . str_repeat( '☆', 5 - $bajtownia_rating ) ); ?>
	</p>
	<blockquote class="review__text"><?php echo wp_kses_post( wpautop( get_the_content() ) ); ?></blockquote>
	<p class="review__author">
		<a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a><?php echo $bajtownia_city ? esc_html( ', ' . $bajtownia_city ) : ''; ?>
	</p>
	<?php if ( $bajtownia_product ) : ?>
		<p class="review__product"><?php echo esc_html( $bajtownia_product ); ?></p>
	<?php endif; ?>
</article>
