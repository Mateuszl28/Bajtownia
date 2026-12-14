<?php
/**
 * Kafelek wpisu na liście.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card' ); ?>>
	<?php the_post_thumbnail( 'medium_large', array( 'class' => 'card__image' ) ); ?>
	<h2 class="card__title">
		<a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a>
	</h2>
	<?php bajtownia_posted_on(); ?>
	<div class="card__excerpt"><?php the_excerpt(); ?></div>
</article>
