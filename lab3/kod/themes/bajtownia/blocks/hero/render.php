<?php
/**
 * Blok Hero.
 *
 * @package Bajtownia
 *
 * @var array $block      Ustawienia bloku.
 * @var bool  $is_preview Czy to podgląd w edytorze.
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_title  = get_field( 'title' );
$bajtownia_text   = get_field( 'text' );
$bajtownia_image  = get_field( 'image' );  // ID załącznika.
$bajtownia_button = get_field( 'button' ); // Tablica: url, title, target.
?>
<section <?php echo bajtownia_block_attrs( $block, 'hero' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane w funkcji. ?>>
	<div class="container hero__inner">
		<div class="hero__content">
			<?php if ( $bajtownia_title ) : ?>
				<h1 class="hero__title"><?php echo esc_html( $bajtownia_title ); ?></h1>
			<?php else : ?>
				<?php bajtownia_block_placeholder( $is_preview, __( 'Uzupełnij tytuł w panelu bloku.', 'bajtownia' ) ); ?>
			<?php endif; ?>

			<?php if ( $bajtownia_text ) : ?>
				<p class="hero__lead"><?php echo esc_html( $bajtownia_text ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $bajtownia_button['url'] ) ) : ?>
				<a class="btn btn--light" href="<?php echo esc_url( $bajtownia_button['url'] ); ?>" target="<?php echo esc_attr( $bajtownia_button['target'] ? $bajtownia_button['target'] : '_self' ); ?>">
					<?php echo esc_html( $bajtownia_button['title'] ); ?>
				</a>
			<?php endif; ?>
		</div>

		<?php if ( $bajtownia_image ) : ?>
			<?php echo wp_get_attachment_image( $bajtownia_image, 'large', false, array( 'class' => 'hero__image', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
		<?php endif; ?>
	</div>
</section>
