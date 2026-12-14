<?php
/**
 * Strona główna: nagłówek sklepu, treść strony ustawionej jako główna i 3 ostatnie wpisy.
 *
 * Od kolejnych zajęć sekcje powstają z bloków ACF dodawanych w edytorze.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="hero">
	<div class="container">
		<h1 class="hero__title"><?php bloginfo( 'name' ); ?></h1>
		<p class="hero__lead"><?php bloginfo( 'description' ); ?></p>
	</div>
</section>

<?php
while ( have_posts() ) :
	the_post();
	?>
	<div class="container entry-content">
		<?php the_content(); ?>
	</div>
	<?php
endwhile;

// Główne zapytanie dotyczy samej strony głównej, więc wpisy pobieramy osobno.
$bajtownia_latest = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true, // Bez stronicowania nie trzeba liczyć wszystkich wpisów.
	)
);

if ( $bajtownia_latest->have_posts() ) :
	?>
	<section class="container latest" aria-labelledby="latest-title">
		<h2 id="latest-title"><?php esc_html_e( 'Z bloga', 'bajtownia' ); ?></h2>
		<div class="card-grid">
			<?php
			while ( $bajtownia_latest->have_posts() ) {
				$bajtownia_latest->the_post();
				get_template_part( 'template-parts/content', get_post_type() );
			}
			wp_reset_postdata(); // Przywraca globalny $post strony głównej.
			?>
		</div>
	</section>
	<?php
endif;

get_footer();
