<?php
/**
 * Strona główna: wyłącznie bloki dodane w edytorze (Hero, Przewagi, Opinie, FAQ, Ostatnie wpisy).
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	the_content();
}

get_footer();
