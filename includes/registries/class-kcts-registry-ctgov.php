<?php
/**
 * ClinicalTrials.gov registry.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads trials from the public ClinicalTrials.gov API (version 2).
 *
 * @since 1.0.0
 */
class KCTS_Registry_CTGov implements KCTS_Registry {

	/**
	 * Base URL of the studies endpoint.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const API_URL = 'https://clinicaltrials.gov/api/v2/studies';

	/**
	 * Studies requested per page; the API allows up to 1000.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const PAGE_SIZE = 100;

	/**
	 * Highest number of locations kept per trial.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const MAX_LOCATIONS = 500;

	/**
	 * Returns the registry identifier.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_id() {
		return 'ctgov';
	}

	/**
	 * Returns the registry name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return 'ClinicalTrials.gov';
	}

	/**
	 * Returns the registry home page.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_home_url() {
		return 'https://clinicaltrials.gov/';
	}

	/**
	 * Returns the help text for a source type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $type Source type.
	 * @return string
	 */
	public function get_source_help( $type ) {
		$help = array(
			'sponsor'   => __( 'The lead sponsor or collaborator name as it appears on ClinicalTrials.gov, for example "Mayo Clinic".', 'kommercely-clinical-trials-sync' ),
			'facility'  => __( 'Your site name as listed in trial locations, for example "Velocity Clinical Research". Add a city below to narrow it down.', 'kommercely-clinical-trials-sync' ),
			'condition' => __( 'A condition or disease, for example "type 2 diabetes". Add a location below to show only nearby trials.', 'kommercely-clinical-trials-sync' ),
			'ids'       => __( 'Trial IDs (NCT numbers), separated by commas, spaces or new lines.', 'kommercely-clinical-trials-sync' ),
		);

		return isset( $help[ $type ] ) ? $help[ $type ] : '';
	}

	/**
	 * Returns the public URL of a trial record.
	 *
	 * @since 1.0.0
	 *
	 * @param string $trial_id NCT number.
	 * @return string
	 */
	public static function get_record_url( $trial_id ) {
		return 'https://clinicaltrials.gov/study/' . rawurlencode( (string) $trial_id );
	}

	/**
	 * Builds the query arguments for a source.
	 *
	 * @since 1.0.0
	 *
	 * @param array $source Source settings.
	 * @return array|WP_Error
	 */
	public function get_query_args( array $source ) {
		$type     = isset( $source['type'] ) ? (string) $source['type'] : '';
		$value    = trim( isset( $source['value'] ) ? (string) $source['value'] : '' );
		$location = trim( isset( $source['location'] ) ? (string) $source['location'] : '' );
		$statuses = KCTS_Settings::sanitize_statuses( isset( $source['statuses'] ) ? $source['statuses'] : array() );

		if ( '' === $value && 'ids' === $type ) {
			return new WP_Error( 'kcts_no_ids', __( 'No valid trial IDs were found. Trial IDs look like NCT01234567.', 'kommercely-clinical-trials-sync' ) );
		}

		if ( '' === $value ) {
			return new WP_Error( 'kcts_no_source', __( 'Enter what to search for first.', 'kommercely-clinical-trials-sync' ) );
		}

		$args = array(
			'format'               => 'json',
			'markupFormat'         => 'markdown',
			// Only the parts the plugin shows, which keeps responses about a third smaller.
			'fields'               => 'IdentificationModule,StatusModule,SponsorCollaboratorsModule,BriefSummary,ConditionsModule,DesignModule,protocolSection.armsInterventionsModule.interventions,EligibilityModule,ContactsLocationsModule',
			'sort'                 => 'LastUpdatePostDate:desc',
			'filter.overallStatus' => implode( ',', $statuses ),
		);

		switch ( $type ) {
			case 'sponsor':
				$args['query.spons'] = $value;
				break;
			case 'facility':
				$location = '' !== $location ? $value . ' AND ' . $location : $value;
				break;
			case 'condition':
				$args['query.cond'] = $value;
				break;
			case 'ids':
				preg_match_all( '/NCT\d{8}/i', KCTS_Settings::sanitize_trial_ids( $value ), $found );

				$ids = implode( ',', array_map( 'strtoupper', $found[0] ) );

				if ( '' === $ids ) {
					return new WP_Error( 'kcts_no_ids', __( 'No valid trial IDs were found. Trial IDs look like NCT01234567.', 'kommercely-clinical-trials-sync' ) );
				}

				$args['filter.ids'] = $ids;
				$location           = '';
				break;
			default:
				return new WP_Error( 'kcts_bad_type', __( 'Choose how to select trials first.', 'kommercely-clinical-trials-sync' ) );
		}

		if ( '' !== $location ) {
			$args['query.locn'] = $location;
		}

		/**
		 * Filters the ClinicalTrials.gov query arguments of a source.
		 *
		 * @since 1.0.0
		 *
		 * @param array $args   Query arguments.
		 * @param array $source Source settings.
		 */
		return (array) apply_filters( 'kcts_ctgov_query_args', $args, $source );
	}

	/**
	 * Fetches the trials selected by a source.
	 *
	 * @since 1.0.0
	 *
	 * @param array $source Source settings.
	 * @return array|WP_Error
	 */
	public function fetch_trials( array $source ) {
		$args = $this->get_query_args( $source );

		if ( is_wp_error( $args ) ) {
			return $args;
		}

		$max    = min( KCTS_Settings::MAX_TRIALS_LIMIT, max( 1, isset( $source['max'] ) ? (int) $source['max'] : 200 ) );
		$trials = array();
		$total  = 0;
		$token  = '';
		$page   = 0;
		$found  = 0;

		do {
			$query = $args;

			$query['pageSize'] = min( self::PAGE_SIZE, $max - $found );

			if ( '' === $token ) {
				$query['countTotal'] = 'true';
			} else {
				$query['pageToken'] = $token;

				// Stay well below the registry's request rate.
				usleep( 300000 );
			}

			$data = $this->request( add_query_arg( array_map( 'rawurlencode', $query ), self::API_URL ) );

			if ( is_wp_error( $data ) ) {
				return $data;
			}

			if ( isset( $data['totalCount'] ) ) {
				$total = (int) $data['totalCount'];
			}

			$studies = isset( $data['studies'] ) && is_array( $data['studies'] ) ? $data['studies'] : array();

			foreach ( $studies as $study ) {
				$trial = is_array( $study ) ? $this->parse_study( $study ) : null;

				if ( $trial ) {
					$trials[] = $trial;
				}
			}

			$token = isset( $data['nextPageToken'] ) && is_string( $data['nextPageToken'] ) ? $data['nextPageToken'] : '';
			$found = count( $trials );
			++$page;
		} while ( '' !== $token && $found < $max && $studies && $page < 20 );

		return array(
			'trials' => $trials,
			'total'  => max( $total, count( $trials ) ),
		);
	}

	/**
	 * Requests one page of results, retrying when the registry is busy.
	 *
	 * @since 1.0.0
	 *
	 * @param string $url Request URL.
	 * @return array|WP_Error Decoded JSON, or an error.
	 */
	private function request( $url ) {
		/**
		 * Filters the arguments of registry requests.
		 *
		 * @since 1.0.0
		 *
		 * @param array  $args     Arguments passed to wp_remote_get().
		 * @param string $url      Request URL.
		 * @param string $registry Registry identifier.
		 */
		$args = apply_filters(
			'kcts_registry_request_args',
			array(
				'timeout'    => 15,
				'user-agent' => 'Kommercely Clinical Trials Sync/' . KCTS_VERSION . '; ' . home_url( '/' ),
				'headers'    => array( 'Accept' => 'application/json' ),
			),
			$url,
			$this->get_id()
		);

		$attempt = 0;

		do {
			$response = wp_remote_get( $url, $args );
			$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
			$retry    = in_array( $code, array( 403, 429, 502, 503, 504 ), true ) && $attempt < 2;

			if ( $retry ) {
				$wait = (int) wp_remote_retrieve_header( $response, 'retry-after' );

				// Back off: 2 then 4 seconds, or what the registry asks for, at most 10.
				sleep( min( 10, $wait > 0 ? $wait : 2 << $attempt ) );
			}

			++$attempt;
		} while ( $retry );

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'kcts_http_failed',
				sprintf(
					/* translators: %s: error message. */
					__( 'ClinicalTrials.gov could not be reached: %s', 'kommercely-clinical-trials-sync' ),
					$response->get_error_message()
				)
			);
		}

		if ( 400 === $code ) {
			return new WP_Error( 'kcts_bad_request', __( 'ClinicalTrials.gov did not accept this search. Check the words you entered and try again.', 'kommercely-clinical-trials-sync' ) );
		}

		if ( 200 !== $code ) {
			return new WP_Error(
				'kcts_http_error',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'ClinicalTrials.gov returned HTTP status %d. Try again later.', 'kommercely-clinical-trials-sync' ),
					$code
				)
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'kcts_bad_response', __( 'ClinicalTrials.gov returned a response that could not be read.', 'kommercely-clinical-trials-sync' ) );
		}

		return $data;
	}

	/**
	 * Converts one study record into a trial.
	 *
	 * @since 1.0.0
	 *
	 * @param array $study Study record from the API.
	 * @return KCTS_Trial|null Null when the record has no ID or title.
	 */
	public function parse_study( array $study ) {
		$protocol    = $this->arr( $study, 'protocolSection' );
		$ident       = $this->arr( $protocol, 'identificationModule' );
		$status      = $this->arr( $protocol, 'statusModule' );
		$sponsors    = $this->arr( $protocol, 'sponsorCollaboratorsModule' );
		$description = $this->arr( $protocol, 'descriptionModule' );
		$conditions  = $this->arr( $protocol, 'conditionsModule' );
		$design      = $this->arr( $protocol, 'designModule' );
		$arms        = $this->arr( $protocol, 'armsInterventionsModule' );
		$eligibility = $this->arr( $protocol, 'eligibilityModule' );
		$contacts    = $this->arr( $protocol, 'contactsLocationsModule' );

		$trial = new KCTS_Trial();

		$trial->trial_id = strtoupper( $this->text( $ident, 'nctId' ) );
		$trial->title    = $this->text( $ident, 'briefTitle' );

		if ( ! preg_match( '/^NCT\d{8}$/', $trial->trial_id ) || '' === $trial->title ) {
			return null;
		}

		$trial->registry        = $this->get_id();
		$trial->record_url      = self::get_record_url( $trial->trial_id );
		$trial->official_title  = $this->text( $ident, 'officialTitle' );
		$trial->summary         = $this->text( $description, 'briefSummary' );
		$trial->eligibility     = $this->text( $eligibility, 'eligibilityCriteria' );
		$trial->conditions      = array_slice( $this->strings( $this->arr( $conditions, 'conditions' ) ), 0, 20 );
		$trial->phases          = $this->strings( $this->arr( $design, 'phases' ) );
		$trial->study_type      = $this->text( $design, 'studyType' );
		$trial->status          = $this->text( $status, 'overallStatus' );
		$trial->sex             = $this->text( $eligibility, 'sex' );
		$trial->min_age         = $this->text( $eligibility, 'minimumAge' );
		$trial->max_age         = $this->text( $eligibility, 'maximumAge' );
		$trial->sponsor         = $this->text( $this->arr( $sponsors, 'leadSponsor' ), 'name' );
		$trial->start_date      = $this->text( $this->arr( $status, 'startDateStruct' ), 'date' );
		$trial->completion_date = $this->text( $this->arr( $status, 'completionDateStruct' ), 'date' );
		$trial->first_posted    = $this->text( $this->arr( $status, 'studyFirstPostDateStruct' ), 'date' );
		$trial->last_updated    = $this->text( $this->arr( $status, 'lastUpdatePostDateStruct' ), 'date' );
		$trial->enrollment      = (int) $this->text( $this->arr( $design, 'enrollmentInfo' ), 'count' );

		/**
		 * Filters whether parsed trials keep the full registry record in `$trial->raw`.
		 *
		 * Off by default, because large sources would hold every record in memory.
		 *
		 * @since 1.0.0
		 *
		 * @param bool  $keep  Whether to keep the record.
		 * @param array $study Study record from the API.
		 */
		if ( apply_filters( 'kcts_keep_raw_record', false, $study ) ) {
			$trial->raw = $study;
		}

		if ( isset( $eligibility['healthyVolunteers'] ) && is_bool( $eligibility['healthyVolunteers'] ) ) {
			$trial->healthy_volunteers = $eligibility['healthyVolunteers'];
		}

		foreach ( $this->arr( $sponsors, 'collaborators' ) as $collaborator ) {
			if ( is_array( $collaborator ) && '' !== $this->text( $collaborator, 'name' ) ) {
				$trial->collaborators[] = $this->text( $collaborator, 'name' );
			}
		}

		foreach ( array_slice( $this->arr( $arms, 'interventions' ), 0, 20 ) as $intervention ) {
			if ( is_array( $intervention ) && '' !== $this->text( $intervention, 'name' ) ) {
				$trial->interventions[] = array(
					'type' => $this->text( $intervention, 'type' ),
					'name' => $this->text( $intervention, 'name' ),
				);
			}
		}

		$trial->contacts = $this->parse_contacts( $this->arr( $contacts, 'centralContacts' ) );

		foreach ( array_slice( $this->arr( $contacts, 'locations' ), 0, self::MAX_LOCATIONS ) as $location ) {
			if ( ! is_array( $location ) ) {
				continue;
			}

			$geo = $this->arr( $location, 'geoPoint' );

			$trial->locations[] = array(
				'facility' => $this->text( $location, 'facility' ),
				'city'     => $this->text( $location, 'city' ),
				'state'    => $this->text( $location, 'state' ),
				'zip'      => $this->text( $location, 'zip' ),
				'country'  => $this->text( $location, 'country' ),
				'status'   => $this->text( $location, 'status' ),
				'lat'      => isset( $geo['lat'] ) && is_numeric( $geo['lat'] ) ? (float) $geo['lat'] : null,
				'lon'      => isset( $geo['lon'] ) && is_numeric( $geo['lon'] ) ? (float) $geo['lon'] : null,
				'contacts' => array_slice( $this->parse_contacts( $this->arr( $location, 'contacts' ) ), 0, 3 ),
			);
		}

		/**
		 * Filters a trial parsed from a ClinicalTrials.gov record.
		 *
		 * @since 1.0.0
		 *
		 * @param KCTS_Trial $trial Parsed trial.
		 * @param array      $study Study record from the API.
		 */
		return apply_filters( 'kcts_ctgov_trial', $trial, $study );
	}

	/**
	 * Keeps the contacts that have a name and a phone or email.
	 *
	 * Investigators listed without contact details are left out.
	 *
	 * @since 1.0.0
	 *
	 * @param array $contacts Contact records.
	 * @return array[]
	 */
	private function parse_contacts( array $contacts ) {
		$parsed = array();

		foreach ( $contacts as $contact ) {
			if ( ! is_array( $contact ) ) {
				continue;
			}

			$phone = $this->text( $contact, 'phone' );
			$ext   = $this->text( $contact, 'phoneExt' );
			$email = $this->text( $contact, 'email' );

			if ( '' === $phone && '' === $email ) {
				continue;
			}

			$parsed[] = array(
				'name'  => $this->text( $contact, 'name' ),
				'phone' => '' !== $ext ? $phone . ' ext. ' . $ext : $phone,
				'email' => $email,
			);
		}

		return array_slice( $parsed, 0, 5 );
	}

	/**
	 * Reads an array from an array, returning an empty array when missing.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $source Array to read from.
	 * @param string $key    Key to read.
	 * @return array
	 */
	private function arr( array $source, $key ) {
		return isset( $source[ $key ] ) && is_array( $source[ $key ] ) ? $source[ $key ] : array();
	}

	/**
	 * Reads a string from an array, returning an empty string when missing.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $source Array to read from.
	 * @param string $key    Key to read.
	 * @return string
	 */
	private function text( array $source, $key ) {
		return isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? trim( (string) $source[ $key ] ) : '';
	}

	/**
	 * Returns the unique, non-empty strings of a list.
	 *
	 * @since 1.0.0
	 *
	 * @param array $values Values to clean.
	 * @return string[]
	 */
	private function strings( array $values ) {
		$values = array_map(
			static function ( $value ) {
				return is_scalar( $value ) ? trim( (string) $value ) : '';
			},
			$values
		);

		return array_values( array_unique( array_filter( $values, 'strlen' ) ) );
	}
}
