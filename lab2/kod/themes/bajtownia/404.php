<?php
/**
 * Nie znaleziono strony.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<h1 class="page-title"><?php esc_html_e( '404: nie ma takiej strony', 'bajtownia' ); ?></h1>
	<p><?php esc_html_e( 'Sprawdź adres albo wyszukaj to, czego potrzebujesz.', 'bajtownia' ); ?></p>
	<?php get_search_form(); ?>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Wróć na stronę główną', 'bajtownia' ); ?></a></p>
</div>
<?php
get_footer();
