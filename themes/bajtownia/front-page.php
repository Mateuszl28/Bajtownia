<?php
/**
 * Strona główna: nagłówek sklepu i treść strony ustawionej jako główna.
 *
 * Od zajęć 2 sekcje powstają z bloków ACF dodawanych w edytorze.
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

get_footer();
