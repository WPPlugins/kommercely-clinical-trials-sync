<?php
/**
 * MedicalTrial structured data.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints schema.org MedicalTrial data on trial pages.
 *
 * @since 1.0.0
 */
class KCTS_Schema {

	/**
	 * Settings handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param KCTS_Settings $settings Settings handler.
	 */
	public function __construct( KCTS_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_head', array( $this, 'print_schema' ) );
	}

	/**
	 * Prints the JSON-LD script on single trial pages.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function print_schema() {
		if ( ! $this->settings->get( 'schema' ) || ! is_singular( KCTS_Post_Types::POST_TYPE ) ) {
			return;
		}

		$schema = $this->build( get_queried_object_id() );

		if ( ! $schema ) {
			return;
		}

		// JSON_HEX_TAG keeps a "</script>" inside a summary from closing the element.
		$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );

		if ( ! $json ) {
			return;
		}

		wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
	}

	/**
	 * Builds the MedicalTrial data for a trial.
	 *
	 * @since 1.0.0
	 *
	 * @param int $post_id Trial post ID.
	 * @return array Empty when the post is not an open trial.
	 */
	public function build( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post || KCTS_Post_Types::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return array();
		}

		$data   = kcts_get_trial_data( $post_id );
		$schema = array(
			'@context'    => 'https://schema.org/',
			'@type'       => 'MedicalTrial',
			'name'        => get_the_title( $post ),
			'url'         => get_permalink( $post ),
			'description' => wp_strip_all_tags( $post->post_content ),
		);

		if ( '' !== $data['official_title'] ) {
			$schema['alternateName'] = $data['official_title'];
		}

		if ( '' !== $data['trial_id'] ) {
			$schema['identifier'] = array(
				'@type'      => 'PropertyValue',
				'propertyID' => 'ctgov' === $data['registry'] ? 'NCT' : strtoupper( (string) $data['registry'] ),
				'value'      => $data['trial_id'],
			);
		}

		if ( '' !== $data['record_url'] ) {
			$schema['sameAs'] = $data['record_url'];
		}

		$statuses = array(
			'RECRUITING'              => 'https://schema.org/Recruiting',
			'NOT_YET_RECRUITING'      => 'https://schema.org/NotYetRecruiting',
			'ENROLLING_BY_INVITATION' => 'https://schema.org/EnrollingByInvitation',
			'ACTIVE_NOT_RECRUITING'   => 'https://schema.org/ActiveNotRecruiting',
			'SUSPENDED'               => 'https://schema.org/Suspended',
			'TERMINATED'              => 'https://schema.org/Terminated',
			'COMPLETED'               => 'https://schema.org/Completed',
			'WITHDRAWN'               => 'https://schema.org/Withdrawn',
		);

		if ( isset( $statuses[ $data['status'] ] ) ) {
			$schema['status'] = $statuses[ $data['status'] ];
		}

		$phases = kcts_format_phases( $data );

		if ( '' !== $phases ) {
			$schema['phase'] = $phases;
		}

		if ( $data['conditions'] ) {
			$schema['healthCondition'] = array();

			foreach ( $data['conditions'] as $condition ) {
				$schema['healthCondition'][] = array(
					'@type' => 'MedicalCondition',
					'name'  => $condition,
				);
			}
		}

		if ( '' !== $data['sponsor'] ) {
			$schema['sponsor'] = array(
				'@type' => 'Organization',
				'name'  => $data['sponsor'],
			);
		}

		$places = array();

		foreach ( array_slice( kcts_get_sorted_locations( $data ), 0, 20 ) as $location ) {
			$place = $this->build_place( $location );

			if ( $place ) {
				$places[] = $place;
			}
		}

		if ( $places ) {
			$schema['studyLocation'] = $places;
		}

		/**
		 * Filters the MedicalTrial structured data of a trial.
		 *
		 * @since 1.0.0
		 *
		 * @param array   $schema Structured data.
		 * @param WP_Post $post   Trial post.
		 * @param array   $data   Trial details.
		 */
		return (array) apply_filters( 'kcts_schema', $schema, $post, $data );
	}

	/**
	 * Builds the Place value of one trial site.
	 *
	 * @since 1.0.0
	 *
	 * @param array $location Site details.
	 * @return array
	 */
	private function build_place( array $location ) {
		$address = array( '@type' => 'PostalAddress' );
		$map     = array(
			'city'    => 'addressLocality',
			'state'   => 'addressRegion',
			'zip'     => 'postalCode',
			'country' => 'addressCountry',
		);

		foreach ( $map as $key => $property ) {
			if ( ! empty( $location[ $key ] ) ) {
				$address[ $property ] = $location[ $key ];
			}
		}

		if ( 1 === count( $address ) ) {
			return array();
		}

		$place = array(
			'@type'   => 'Place',
			'address' => $address,
		);

		if ( ! empty( $location['facility'] ) ) {
			$place['name'] = $location['facility'];
		}

		return $place;
	}
}
