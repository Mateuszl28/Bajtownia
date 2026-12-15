<?php
/**
 * Blok FAQ: pytania z typu treści „faq” i dane strukturalne FAQPage.
 *
 * @package Bajtownia
 *
 * @var array $block      Ustawienia bloku.
 * @var bool  $is_preview Czy to podgląd w edytorze.
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_heading  = get_field( 'heading' );
$bajtownia_selected = get_field( 'questions' ); // Tablica ID albo pusta, gdy pokazujemy wszystkie.

$bajtownia_args = array(
	'post_type'      => 'faq',
	'posts_per_page' => 20,
	'orderby'        => array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	),
	'no_found_rows'  => true,
);
if ( $bajtownia_selected ) {
	$bajtownia_args['post__in'] = array_map( 'intval', $bajtownia_selected );
	$bajtownia_args['orderby']  = 'post__in';
}
$bajtownia_questions = get_posts( $bajtownia_args );
?>
<section <?php echo bajtownia_block_attrs( $block, 'faq' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane w funkcji. ?>>
	<div class="container">
		<?php if ( $bajtownia_heading ) : ?>
			<h2 class="section-title"><?php echo esc_html( $bajtownia_heading ); ?></h2>
		<?php endif; ?>

		<?php if ( $bajtownia_questions ) : ?>
			<div class="faq__list">
				<?php foreach ( $bajtownia_questions as $bajtownia_question ) : ?>
					<details class="faq__item">
						<summary class="faq__question"><?php echo esc_html( get_the_title( $bajtownia_question ) ); ?></summary>
						<div class="faq__answer"><?php echo wp_kses_post( wpautop( $bajtownia_question->post_content ) ); ?></div>
					</details>
				<?php endforeach; ?>
			</div>
			<?php
			if ( ! $is_preview ) {
				$bajtownia_schema = array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'mainEntity' => array_map(
						static fn( WP_Post $q ): array => array(
							'@type'          => 'Question',
							'name'           => wp_strip_all_tags( get_the_title( $q ) ),
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => wp_strip_all_tags( $q->post_content ),
							),
						),
						$bajtownia_questions
					),
				);
				// JSON_HEX_TAG zamienia < i > na kody, więc treść nie zamknie znacznika script.
				printf( '<script type="application/ld+json">%s</script>', wp_json_encode( $bajtownia_schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) );
			}
			?>
		<?php else : ?>
			<?php bajtownia_block_placeholder( $is_preview, __( 'Dodaj pytania w menu FAQ.', 'bajtownia' ) ); ?>
		<?php endif; ?>
	</div>
</section>
