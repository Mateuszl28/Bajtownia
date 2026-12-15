<?php
/**
 * Blok Przewagi: zalety sklepu z ikonami (pole Repeater).
 *
 * @package Bajtownia
 *
 * @var array $block      Ustawienia bloku.
 * @var bool  $is_preview Czy to podgląd w edytorze.
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_heading = get_field( 'heading' );
$bajtownia_items   = get_field( 'items' );
?>
<section <?php echo bajtownia_block_attrs( $block, 'usp' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane w funkcji. ?>>
	<div class="container">
		<?php if ( $bajtownia_heading ) : ?>
			<h2 class="section-title"><?php echo esc_html( $bajtownia_heading ); ?></h2>
		<?php endif; ?>

		<?php if ( $bajtownia_items ) : ?>
			<ul class="usp__list">
				<?php foreach ( $bajtownia_items as $bajtownia_item ) : ?>
					<li class="usp__item">
						<?php bajtownia_icon( (string) $bajtownia_item['icon'] ); ?>
						<h3 class="usp__title"><?php echo esc_html( $bajtownia_item['title'] ); ?></h3>
						<p class="usp__text"><?php echo esc_html( $bajtownia_item['text'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<?php bajtownia_block_placeholder( $is_preview, __( 'Dodaj zalety w panelu bloku.', 'bajtownia' ) ); ?>
		<?php endif; ?>
	</div>
</section>
