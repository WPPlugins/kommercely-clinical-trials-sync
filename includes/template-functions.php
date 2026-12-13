<?php
/**
 * Template helper functions.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the stored details of a trial.
 *
 * @since 1.0.0
 *
 * @param int $post_id Trial post ID.
 * @return array
 */
function kcts_get_trial_data( $post_id ) {
	$data = get_post_meta( $post_id, KCTS_Post_Types::META_DATA, true );

	$defaults = array(
		'trial_id'           => '',
		'registry'           => '',
		'official_title'     => '',
		'eligibility_html'   => '',
		'conditions'         => array(),
		'interventions'      => array(),
		'phases'             => array(),
		'study_type'         => '',
		'status'             => '',
		'sex'                => '',
		'min_age'            => '',
		'max_age'            => '',
		'healthy_volunteers' => null,
		'sponsor'            => '',
		'collaborators'      => array(),
		'enrollment'         => 0,
		'start_date'         => '',
		'completion_date'    => '',
		'first_posted'       => '',
		'last_updated'       => '',
		'contacts'           => array(),
		'locations'          => array(),
		'record_url'         => '',
	);

	$data = wp_parse_args( is_array( $data ) ? $data : array(), $defaults );

	foreach ( array( 'conditions', 'interventions', 'phases', 'collaborators', 'contacts', 'locations' ) as $key ) {
		$data[ $key ] = is_array( $data[ $key ] ) ? $data[ $key ] : array();
	}

	/**
	 * Filters the details of a trial before they are displayed.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data    Trial details.
	 * @param int   $post_id Trial post ID.
	 */
	return (array) apply_filters( 'kcts_trial_data', $data, $post_id );
}

/**
 * Checks whether a trial no longer recruits through this site.
 *
 * @since 1.0.0
 *
 * @param int $post_id Trial post ID.
 * @return bool
 */
function kcts_is_trial_closed( $post_id ) {
	return KCTS_Post_Types::STATUS_CLOSED === get_post_status( $post_id );
}

/**
 * Formats the eligible age range of a trial.
 *
 * @since 1.0.0
 *
 * @param array $data Trial details.
 * @return string
 */
function kcts_format_ages( array $data ) {
	$min = trim( (string) $data['min_age'] );
	$max = trim( (string) $data['max_age'] );

	if ( '' !== $min && '' !== $max ) {
		/* translators: 1: minimum age, 2: maximum age, both with units, e.g. "18 Years". */
		return sprintf( __( '%1$s to %2$s', 'kommercely-clinical-trials-sync' ), $min, $max );
	}

	if ( '' !== $min ) {
		/* translators: %s: minimum age with unit, e.g. "18 Years". */
		return sprintf( __( '%s and older', 'kommercely-clinical-trials-sync' ), $min );
	}

	if ( '' !== $max ) {
		/* translators: %s: maximum age with unit, e.g. "17 Years". */
		return sprintf( __( 'Up to %s', 'kommercely-clinical-trials-sync' ), $max );
	}

	return __( 'All ages', 'kommercely-clinical-trials-sync' );
}

/**
 * Returns the phase labels of a trial as one string.
 *
 * @since 1.0.0
 *
 * @param array $data Trial details.
 * @return string
 */
function kcts_format_phases( array $data ) {
	$labels = array();

	foreach ( $data['phases'] as $phase ) {
		$labels[] = KCTS_Trial::label( KCTS_Trial::get_phase_labels(), $phase );
	}

	return implode( ', ', $labels );
}

/**
 * Returns the recruitment status shown for a trial.
 *
 * A closed trial shows as closed, whatever its last synced status was.
 *
 * @since 1.0.0
 *
 * @param int   $post_id Trial post ID.
 * @param array $data    Trial details.
 * @return string
 */
function kcts_format_status( $post_id, array $data ) {
	if ( kcts_is_trial_closed( $post_id ) ) {
		return __( 'No longer recruiting here', 'kommercely-clinical-trials-sync' );
	}

	return '' !== $data['status'] ? KCTS_Trial::label( KCTS_Trial::get_status_labels(), $data['status'] ) : '';
}

/**
 * Returns a short summary of where a trial runs.
 *
 * @since 1.0.0
 *
 * @param array $data Trial details.
 * @return string
 */
function kcts_format_location_summary( array $data ) {
	$locations = $data['locations'];

	if ( ! $locations ) {
		return '';
	}

	if ( 1 === count( $locations ) ) {
		return kcts_format_place( $locations[0] );
	}

	$countries = array_unique( array_filter( wp_list_pluck( $locations, 'country' ) ) );

	return sprintf(
		/* translators: 1: number of sites, 2: number of countries. */
		_n( '%1$s sites in %2$s country', '%1$s sites in %2$s countries', max( 1, count( $countries ) ), 'kommercely-clinical-trials-sync' ),
		number_format_i18n( count( $locations ) ),
		number_format_i18n( max( 1, count( $countries ) ) )
	);
}

/**
 * Formats the city, state and country of a site.
 *
 * @since 1.0.0
 *
 * @param array $location Site details.
 * @return string
 */
function kcts_format_place( array $location ) {
	$parts = array();

	foreach ( array( 'city', 'state', 'country' ) as $key ) {
		if ( ! empty( $location[ $key ] ) ) {
			$parts[] = $location[ $key ];
		}
	}

	return implode( ', ', $parts );
}

/**
 * Returns the short facts shown with a trial.
 *
 * @since 1.0.0
 *
 * @param int    $post_id Trial post ID.
 * @param string $context Either "list" or "single".
 * @return array Fact key => array with `label` and `value`.
 */
function kcts_get_trial_facts( $post_id, $context = 'single' ) {
	$data  = kcts_get_trial_data( $post_id );
	$items = array();

	$status = kcts_format_status( $post_id, $data );

	if ( '' !== $status ) {
		$items['status'] = array(
			'label' => __( 'Status', 'kommercely-clinical-trials-sync' ),
			'value' => $status,
		);
	}

	$phases = kcts_format_phases( $data );

	if ( '' !== $phases ) {
		$items['phase'] = array(
			'label' => __( 'Phase', 'kommercely-clinical-trials-sync' ),
			'value' => $phases,
		);
	}

	if ( 'list' === $context ) {
		if ( $data['conditions'] ) {
			$items['conditions'] = array(
				'label' => __( 'Conditions', 'kommercely-clinical-trials-sync' ),
				'value' => implode( ', ', array_slice( $data['conditions'], 0, 3 ) ),
			);
		}

		$where = kcts_format_location_summary( $data );

		if ( '' !== $where ) {
			$items['locations'] = array(
				'label' => __( 'Locations', 'kommercely-clinical-trials-sync' ),
				'value' => $where,
			);
		}
	} else {
		if ( '' !== $data['study_type'] ) {
			$items['study_type'] = array(
				'label' => __( 'Study type', 'kommercely-clinical-trials-sync' ),
				'value' => KCTS_Trial::label( KCTS_Trial::get_study_type_labels(), $data['study_type'] ),
			);
		}

		if ( $data['conditions'] ) {
			$items['conditions'] = array(
				'label' => __( 'Conditions', 'kommercely-clinical-trials-sync' ),
				'value' => implode( ', ', $data['conditions'] ),
			);
		}

		$items['ages'] = array(
			'label' => __( 'Ages', 'kommercely-clinical-trials-sync' ),
			'value' => kcts_format_ages( $data ),
		);

		if ( '' !== $data['sex'] ) {
			$items['sex'] = array(
				'label' => __( 'Sex', 'kommercely-clinical-trials-sync' ),
				'value' => KCTS_Trial::label( KCTS_Trial::get_sex_labels(), $data['sex'] ),
			);
		}

		if ( is_bool( $data['healthy_volunteers'] ) ) {
			$items['healthy_volunteers'] = array(
				'label' => __( 'Healthy volunteers', 'kommercely-clinical-trials-sync' ),
				'value' => $data['healthy_volunteers'] ? __( 'Accepted', 'kommercely-clinical-trials-sync' ) : __( 'Not accepted', 'kommercely-clinical-trials-sync' ),
			);
		}

		if ( '' !== $data['sponsor'] ) {
			$items['sponsor'] = array(
				'label' => __( 'Sponsor', 'kommercely-clinical-trials-sync' ),
				'value' => $data['sponsor'],
			);
		}

		if ( '' !== $data['trial_id'] ) {
			$items['trial_id'] = array(
				'label' => __( 'Trial ID', 'kommercely-clinical-trials-sync' ),
				'value' => $data['trial_id'],
			);
		}
	}

	/**
	 * Filters the short facts shown with a trial.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $items   Fact key => array with `label` and `value`.
	 * @param int    $post_id Trial post ID.
	 * @param array  $data    Trial details.
	 * @param string $context Either "list" or "single".
	 */
	return (array) apply_filters( 'kcts_trial_facts', $items, $post_id, $data, $context );
}

/**
 * Returns the sites of a trial, recruiting sites first.
 *
 * @since 1.0.0
 *
 * @param array $data Trial details.
 * @return array[]
 */
function kcts_get_sorted_locations( array $data ) {
	$locations = $data['locations'];
	$order     = array(
		'RECRUITING'              => 0,
		'NOT_YET_RECRUITING'      => 1,
		'ENROLLING_BY_INVITATION' => 2,
	);

	$keys = array_keys( $locations );

	usort(
		$keys,
		static function ( $a, $b ) use ( $locations, $order ) {
			$rank_a = isset( $locations[ $a ]['status'], $order[ $locations[ $a ]['status'] ] ) ? $order[ $locations[ $a ]['status'] ] : 3;
			$rank_b = isset( $locations[ $b ]['status'], $order[ $locations[ $b ]['status'] ] ) ? $order[ $locations[ $b ]['status'] ] : 3;

			return $rank_a === $rank_b ? $a - $b : $rank_a - $rank_b;
		}
	);

	$sorted = array();

	foreach ( $keys as $key ) {
		$sorted[] = $locations[ $key ];
	}

	/**
	 * Filters the order of the sites shown on a trial page.
	 *
	 * @since 1.0.0
	 *
	 * @param array[] $sorted Sites, recruiting sites first.
	 * @param array   $data   Trial details.
	 */
	return (array) apply_filters( 'kcts_trial_locations', $sorted, $data );
}

/**
 * Formats a registry date (Y-m-d or Y-m) in the site's date format.
 *
 * @since 1.0.0
 *
 * @param string $date Registry date.
 * @return string
 */
function kcts_format_date( $date ) {
	$date = (string) $date;

	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return (string) wp_date( get_option( 'date_format' ), strtotime( $date . ' 12:00:00 UTC' ) );
	}

	if ( preg_match( '/^\d{4}-\d{2}$/', $date ) ) {
		return (string) wp_date( 'F Y', strtotime( $date . '-15 12:00:00 UTC' ) );
	}

	return $date;
}

/**
 * Returns the name of the registry a trial came from.
 *
 * @since 1.0.0
 *
 * @param array $data Trial details.
 * @return array Array with `label` and `url`.
 */
function kcts_get_registry_info( array $data ) {
	$registry = kcts()->registries->get( (string) $data['registry'] );

	return array(
		'label' => $registry ? $registry->get_label() : 'ClinicalTrials.gov',
		'url'   => $registry ? $registry->get_home_url() : 'https://clinicaltrials.gov/',
	);
}

/**
 * Prints one contact with a phone link and a protected email link.
 *
 * @since 1.0.0
 *
 * @param array $contact Contact with name, phone and email.
 * @return void
 */
function kcts_render_contact( array $contact ) {
	$phone_href = KCTS_Frontend::phone_href( isset( $contact['phone'] ) ? $contact['phone'] : '' );
	$email      = isset( $contact['email'] ) ? sanitize_email( $contact['email'] ) : '';

	echo '<span class="kcts-contact">';

	if ( ! empty( $contact['name'] ) ) {
		echo '<span class="kcts-contact__name">' . esc_html( $contact['name'] ) . '</span> ';
	}

	if ( '' !== $phone_href ) {
		echo '<a class="kcts-contact__phone" href="' . esc_url( $phone_href, array( 'tel' ) ) . '">' . esc_html( $contact['phone'] ) . '</a> ';
	}

	if ( '' !== $email ) {
		$email_shown = antispambot( $email );

		echo '<a class="kcts-contact__email" href="' . esc_url( 'mailto:' . $email_shown, array( 'mailto' ) ) . '">' . esc_html( $email_shown ) . '</a>';
	}

	echo '</span>';
}

/**
 * Prints one trial site.
 *
 * @since 1.0.0
 *
 * @param array $location      Site details.
 * @param array $statuses      Status labels.
 * @param bool  $show_contacts Whether to show contact details.
 * @return void
 */
function kcts_render_location( array $location, array $statuses, $show_contacts ) {
	echo '<li class="kcts-location">';

	if ( ! empty( $location['facility'] ) ) {
		echo '<span class="kcts-location__facility">' . esc_html( $location['facility'] ) . '</span>';
	}

	$place = kcts_format_place( $location );

	if ( '' !== $place ) {
		echo '<span class="kcts-location__place">' . esc_html( $place ) . '</span>';
	}

	if ( ! empty( $location['status'] ) ) {
		echo '<span class="kcts-location__status kcts-location__status--' . esc_attr( strtolower( $location['status'] ) ) . '">' . esc_html( KCTS_Trial::label( $statuses, $location['status'] ) ) . '</span>';
	}

	if ( $show_contacts && ! empty( $location['contacts'] ) && is_array( $location['contacts'] ) ) {
		echo '<span class="kcts-location__contacts">';

		foreach ( $location['contacts'] as $contact ) {
			if ( is_array( $contact ) ) {
				kcts_render_contact( $contact );
			}
		}

		echo '</span>';
	}

	echo '</li>';
}

/**
 * Loads a template, preferring a copy in the active theme.
 *
 * Themes can override templates by copying them to a
 * "kommercely-clinical-trials-sync" folder.
 *
 * @since 1.0.0
 *
 * @param string $name Template file name without extension.
 * @param array  $args Variables made available to the template as $args.
 * @return void
 */
function kcts_get_template( $name, array $args = array() ) {
	$name     = sanitize_file_name( $name );
	$template = locate_template( 'kommercely-clinical-trials-sync/' . $name . '.php' );

	if ( ! $template ) {
		$template = KCTS_DIR . 'templates/' . $name . '.php';
	}

	/**
	 * Filters the path of a template file.
	 *
	 * @since 1.0.0
	 *
	 * @param string $template Absolute path of the template.
	 * @param string $name     Template name.
	 * @param array  $args     Template variables.
	 */
	$template = (string) apply_filters( 'kcts_template', $template, $name, $args );

	if ( is_readable( $template ) ) {
		include $template;
	}
}

/**
 * Returns the markup of a template as a string.
 *
 * @since 1.0.0
 *
 * @param string $name Template file name without extension.
 * @param array  $args Variables made available to the template as $args.
 * @return string
 */
function kcts_get_template_html( $name, array $args = array() ) {
	ob_start();
	kcts_get_template( $name, $args );

	return (string) ob_get_clean();
}
