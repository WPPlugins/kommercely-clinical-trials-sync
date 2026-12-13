<?php
/**
 * Trial list item template.
 *
 * Override by copying to yourtheme/kommercely-clinical-trials-sync/trial-card.php.
 *
 * @package KCTS
 *
 * @var array $args {
 *     Template variables.
 *
 *     @type int  $post_id    Trial post ID.
 *     @type bool $show_facts Whether to show the trial facts.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<li class="kcts-card">
	<a class="kcts-card__title" href="<?php echo esc_url( get_permalink( $args['post_id'] ) ); ?>"><?php echo esc_html( get_the_title( $args['post_id'] ) ); ?></a>
	<?php
	if ( $args['show_facts'] ) {
		kcts_get_template(
			'trial-facts',
			array(
				'post_id' => $args['post_id'],
				'items'   => kcts_get_trial_facts( $args['post_id'], 'list' ),
				'context' => 'list',
			)
		);
	}
	?>
</li>
