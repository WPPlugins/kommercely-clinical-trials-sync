<?php
/**
 * Trial facts, used in the list and on single trial pages.
 *
 * Override by copying to yourtheme/kommercely-clinical-trials-sync/trial-facts.php.
 *
 * @package KCTS
 *
 * @var array $args {
 *     Template variables.
 *
 *     @type int    $post_id Trial post ID.
 *     @type array  $items   Fact key => array with `label` and `value`.
 *     @type string $context Either "list" or "single".
 * }
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['items'] ) ) {
	return;
}

$kcts_tag = 'single' === $args['context'] ? 'dl' : 'ul';
?>
<?php if ( 'dl' === $kcts_tag ) : ?>
	<dl class="kcts-facts kcts-facts--single">
		<?php foreach ( $args['items'] as $kcts_key => $kcts_item ) : ?>
			<div class="kcts-facts__item kcts-facts__item--<?php echo esc_attr( $kcts_key ); ?>">
				<dt><?php echo esc_html( $kcts_item['label'] ); ?></dt>
				<dd><?php echo esc_html( $kcts_item['value'] ); ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
<?php else : ?>
	<ul class="kcts-facts kcts-facts--list">
		<?php foreach ( $args['items'] as $kcts_key => $kcts_item ) : ?>
			<li class="kcts-facts__item kcts-facts__item--<?php echo esc_attr( $kcts_key ); ?>">
				<span class="screen-reader-text"><?php echo esc_html( $kcts_item['label'] ); ?>:</span>
				<?php echo esc_html( $kcts_item['value'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
