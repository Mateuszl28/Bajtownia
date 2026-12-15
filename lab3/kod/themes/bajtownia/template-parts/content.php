<?php
/**
 * Karta wpisu na liście. Używana też dla typów treści bez własnego pliku content-{typ}.php.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'medium_large', array( 'class' => 'card__image' ) ); ?>
		</a>
	<?php endif; ?>
	<h2 class="card__title">
		<a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a>
	</h2>
	<?php bajtownia_posted_on(); ?>
	<div class="card__excerpt"><?php the_excerpt(); ?></div>
</article>
