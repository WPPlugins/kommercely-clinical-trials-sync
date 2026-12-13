<?php
/**
 * Trial details: eligibility, interventions, contacts and sites.
 *
 * Override by copying to yourtheme/kommercely-clinical-trials-sync/trial-details.php.
 *
 * @package KCTS
 *
 * @var array $args {
 *     Template variables.
 *
 *     @type int     $post_id         Trial post ID.
 *     @type array   $data            Trial details.
 *     @type array[] $locations       Sites, recruiting sites first.
 *     @type int     $locations_shown Sites shown before the rest are folded away.
 *     @type bool    $show_contacts   Whether to show contact details.
 * }
 */

defined( 'ABSPATH' ) || exit;

$kcts_data      = $args['data'];
$kcts_statuses  = KCTS_Trial::get_status_labels();
$kcts_shown     = array_slice( $args['locations'], 0, $args['locations_shown'] );
$kcts_more      = array_slice( $args['locations'], $args['locations_shown'] );
$kcts_type_list = array(
	'DRUG'                => __( 'Drug', 'kommercely-clinical-trials-sync' ),
	'DEVICE'              => __( 'Device', 'kommercely-clinical-trials-sync' ),
	'BIOLOGICAL'          => __( 'Biological', 'kommercely-clinical-trials-sync' ),
	'PROCEDURE'           => __( 'Procedure', 'kommercely-clinical-trials-sync' ),
	'RADIATION'           => __( 'Radiation', 'kommercely-clinical-trials-sync' ),
	'BEHAVIORAL'          => __( 'Behavioral', 'kommercely-clinical-trials-sync' ),
	'GENETIC'             => __( 'Genetic', 'kommercely-clinical-trials-sync' ),
	'DIETARY_SUPPLEMENT'  => __( 'Dietary supplement', 'kommercely-clinical-trials-sync' ),
	'COMBINATION_PRODUCT' => __( 'Combination product', 'kommercely-clinical-trials-sync' ),
	'DIAGNOSTIC_TEST'     => __( 'Diagnostic test', 'kommercely-clinical-trials-sync' ),
	'OTHER'               => __( 'Other', 'kommercely-clinical-trials-sync' ),
);

?>
<?php if ( '' !== trim( (string) $kcts_data['eligibility_html'] ) ) : ?>
	<section class="kcts-section kcts-section--eligibility">
		<h2><?php esc_html_e( 'Who can take part', 'kommercely-clinical-trials-sync' ); ?></h2>
		<div class="kcts-eligibility"><?php echo wp_kses_post( $kcts_data['eligibility_html'] ); ?></div>
	</section>
<?php endif; ?>

<?php if ( $kcts_data['interventions'] ) : ?>
	<section class="kcts-section kcts-section--interventions">
		<h2><?php esc_html_e( 'What is being studied', 'kommercely-clinical-trials-sync' ); ?></h2>
		<ul class="kcts-interventions">
			<?php foreach ( $kcts_data['interventions'] as $kcts_intervention ) : ?>
				<?php
				if ( ! is_array( $kcts_intervention ) || empty( $kcts_intervention['name'] ) ) {
					continue;
				}
				?>
				<li>
					<?php if ( ! empty( $kcts_intervention['type'] ) ) : ?>
						<span class="kcts-interventions__type"><?php echo esc_html( KCTS_Trial::label( $kcts_type_list, $kcts_intervention['type'] ) ); ?>:</span>
					<?php endif; ?>
					<?php echo esc_html( $kcts_intervention['name'] ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<?php if ( $args['show_contacts'] && $kcts_data['contacts'] && ! kcts_is_trial_closed( $args['post_id'] ) ) : ?>
	<section class="kcts-section kcts-section--contacts">
		<h2><?php esc_html_e( 'Contact the study team', 'kommercely-clinical-trials-sync' ); ?></h2>
		<ul class="kcts-contacts">
			<?php foreach ( $kcts_data['contacts'] as $kcts_contact ) : ?>
				<?php if ( is_array( $kcts_contact ) ) : ?>
					<li><?php kcts_render_contact( $kcts_contact ); ?></li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<?php if ( $args['locations'] ) : ?>
	<section class="kcts-section kcts-section--locations">
		<h2>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of sites. */
					_n( 'Location (%s site)', 'Locations (%s sites)', count( $args['locations'] ), 'kommercely-clinical-trials-sync' ),
					number_format_i18n( count( $args['locations'] ) )
				)
			);
			?>
		</h2>
		<ul class="kcts-locations">
			<?php
			foreach ( $kcts_shown as $kcts_location ) {
				kcts_render_location( $kcts_location, $kcts_statuses, $args['show_contacts'] && ! kcts_is_trial_closed( $args['post_id'] ) );
			}
			?>
		</ul>
		<?php if ( $kcts_more ) : ?>
			<details class="kcts-locations-more">
				<summary>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: number of further sites. */
							_n( 'Show %s more site', 'Show %s more sites', count( $kcts_more ), 'kommercely-clinical-trials-sync' ),
							number_format_i18n( count( $kcts_more ) )
						)
					);
					?>
				</summary>
				<ul class="kcts-locations">
					<?php
					foreach ( $kcts_more as $kcts_location ) {
						kcts_render_location( $kcts_location, $kcts_statuses, $args['show_contacts'] && ! kcts_is_trial_closed( $args['post_id'] ) );
					}
					?>
				</ul>
			</details>
		<?php endif; ?>
	</section>
<?php endif; ?>
