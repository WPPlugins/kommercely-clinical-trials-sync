<?php
/**
 * Data source credit, freshness and medical disclaimer.
 *
 * The registry credit and dates are required by the registry's terms of
 * use. Keep them when overriding this template.
 *
 * Override by copying to yourtheme/kommercely-clinical-trials-sync/trial-source.php.
 *
 * @package KCTS
 *
 * @var array $args {
 *     Template variables.
 *
 *     @type int   $post_id  Trial post ID.
 *     @type array $data     Trial details.
 *     @type array $registry Registry `label` and `url`.
 *     @type int   $synced   Time of the last sync, as a Unix timestamp.
 * }
 */

defined( 'ABSPATH' ) || exit;

$kcts_data = $args['data'];
?>
<footer class="kcts-source">
	<p class="kcts-source__credit">
		<?php
		if ( '' !== $kcts_data['record_url'] && '' !== $kcts_data['trial_id'] ) {
			echo wp_kses(
				sprintf(
					/* translators: 1: registry name with link, 2: trial ID with link to the record. */
					__( 'Source: %1$s, record %2$s.', 'kommercely-clinical-trials-sync' ),
					'<a href="' . esc_url( $args['registry']['url'] ) . '">' . esc_html( $args['registry']['label'] ) . '</a>',
					'<a href="' . esc_url( $kcts_data['record_url'] ) . '">' . esc_html( $kcts_data['trial_id'] ) . '</a>'
				),
				array( 'a' => array( 'href' => array() ) )
			);
		} else {
			/* translators: %s: registry name. */
			echo esc_html( sprintf( __( 'Source: %s.', 'kommercely-clinical-trials-sync' ), $args['registry']['label'] ) );
		}

		if ( '' !== $kcts_data['last_updated'] ) {
			echo ' ' . esc_html(
				sprintf(
					/* translators: %s: date. */
					__( 'Last updated in the registry on %s.', 'kommercely-clinical-trials-sync' ),
					kcts_format_date( $kcts_data['last_updated'] )
				)
			);
		}

		if ( $args['synced'] ) {
			echo ' ' . esc_html(
				sprintf(
					/* translators: %s: date. */
					__( 'Checked on %s.', 'kommercely-clinical-trials-sync' ),
					wp_date( get_option( 'date_format' ), $args['synced'] )
				)
			);
		}
		?>
	</p>
	<p class="kcts-source__disclaimer">
		<?php esc_html_e( 'This information is not medical advice. Check eligibility and the latest details with the study team before making any decision.', 'kommercely-clinical-trials-sync' ); ?>
	</p>
</footer>
