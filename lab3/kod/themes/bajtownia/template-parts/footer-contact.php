<?php
/**
 * Dane kontaktowe i media społecznościowe ze strony „Ustawienia sklepu”.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_phone   = bajtownia_option( 'phone' );
$bajtownia_email   = bajtownia_option( 'email' );
$bajtownia_address = bajtownia_option( 'address' );
$bajtownia_social  = array_filter(
	array(
		'Facebook'  => bajtownia_option( 'facebook' ),
		'Instagram' => bajtownia_option( 'instagram' ),
		'YouTube'   => bajtownia_option( 'youtube' ),
	)
);

if ( ! $bajtownia_phone && ! $bajtownia_email && ! $bajtownia_address && ! $bajtownia_social ) {
	return;
}
?>
<div class="container site-footer__contact">
	<div>
		<h2 class="widget__title"><?php esc_html_e( 'Kontakt', 'bajtownia' ); ?></h2>
		<?php if ( $bajtownia_phone ) : ?>
			<p><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $bajtownia_phone ) ); ?>"><?php echo esc_html( $bajtownia_phone ); ?></a></p>
		<?php endif; ?>
		<?php if ( $bajtownia_email && is_email( $bajtownia_email ) ) : ?>
			<p><a href="<?php echo esc_url( 'mailto:' . antispambot( $bajtownia_email ) ); ?>"><?php echo esc_html( antispambot( $bajtownia_email ) ); ?></a></p>
		<?php endif; ?>
		<?php if ( $bajtownia_address ) : ?>
			<address><?php echo nl2br( esc_html( $bajtownia_address ) ); ?></address>
		<?php endif; ?>
	</div>

	<?php if ( $bajtownia_social ) : ?>
		<div>
			<h2 class="widget__title"><?php esc_html_e( 'Znajdziesz nas', 'bajtownia' ); ?></h2>
			<ul class="site-footer__list site-footer__social">
				<?php foreach ( $bajtownia_social as $bajtownia_name => $bajtownia_url ) : ?>
					<li><a href="<?php echo esc_url( $bajtownia_url ); ?>" rel="noopener"><?php echo esc_html( $bajtownia_name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</div>
