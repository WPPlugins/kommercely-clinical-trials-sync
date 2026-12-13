<?php
/**
 * Trial value object.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * A clinical trial in a registry-neutral shape.
 *
 * Registries convert their records into this object, and the syncer stores
 * it, so the rest of the plugin never depends on one registry's format.
 *
 * @since 1.0.0
 */
class KCTS_Trial {

	/**
	 * Trial ID in its registry, such as NCT01234567.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $trial_id = '';

	/**
	 * Registry identifier, such as "ctgov".
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $registry = '';

	/**
	 * Public title.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $title = '';

	/**
	 * Official scientific title.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $official_title = '';

	/**
	 * Brief summary in Markdown.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $summary = '';

	/**
	 * Eligibility criteria in Markdown.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $eligibility = '';

	/**
	 * Conditions studied.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	public $conditions = array();

	/**
	 * Interventions as arrays with type and name.
	 *
	 * @since 1.0.0
	 * @var array[]
	 */
	public $interventions = array();

	/**
	 * Phase codes, such as PHASE2.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	public $phases = array();

	/**
	 * Study type code, such as INTERVENTIONAL.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $study_type = '';

	/**
	 * Overall recruitment status code, such as RECRUITING.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $status = '';

	/**
	 * Sex eligible: ALL, FEMALE or MALE.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $sex = '';

	/**
	 * Minimum age as written in the registry, such as "18 Years".
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $min_age = '';

	/**
	 * Maximum age as written in the registry.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $max_age = '';

	/**
	 * Whether healthy volunteers are accepted, or null when not stated.
	 *
	 * @since 1.0.0
	 * @var bool|null
	 */
	public $healthy_volunteers = null;

	/**
	 * Lead sponsor name.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $sponsor = '';

	/**
	 * Collaborator names.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	public $collaborators = array();

	/**
	 * Planned or actual enrollment.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	public $enrollment = 0;

	/**
	 * Start date, Y-m-d or Y-m.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $start_date = '';

	/**
	 * Completion date, Y-m-d or Y-m.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $completion_date = '';

	/**
	 * Date the record was first posted, Y-m-d.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $first_posted = '';

	/**
	 * Date the record was last updated in the registry, Y-m-d.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $last_updated = '';

	/**
	 * Central contacts as arrays with name, phone and email.
	 *
	 * @since 1.0.0
	 * @var array[]
	 */
	public $contacts = array();

	/**
	 * Study sites as arrays with facility, city, state, zip, country,
	 * status, lat, lon and contacts.
	 *
	 * @since 1.0.0
	 * @var array[]
	 */
	public $locations = array();

	/**
	 * Public URL of the record in the registry.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $record_url = '';

	/**
	 * The raw registry record, kept only when the `kcts_keep_raw_record`
	 * filter allows it. Never stored.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	public $raw = array();

	/**
	 * Returns the stored fields of the trial.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function to_array() {
		$data = get_object_vars( $this );

		unset( $data['raw'] );

		return $data;
	}

	/**
	 * Returns a hash used to detect changes between syncs.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_hash() {
		return md5( (string) wp_json_encode( $this->to_array() ) . '|' . KCTS_VERSION );
	}

	/**
	 * Returns the labels of recruitment status codes.
	 *
	 * @since 1.0.0
	 *
	 * @return array Code => label.
	 */
	public static function get_status_labels() {
		return array(
			'RECRUITING'                => __( 'Recruiting', 'kommercely-clinical-trials-sync' ),
			'NOT_YET_RECRUITING'        => __( 'Not yet recruiting', 'kommercely-clinical-trials-sync' ),
			'ENROLLING_BY_INVITATION'   => __( 'Enrolling by invitation', 'kommercely-clinical-trials-sync' ),
			'ACTIVE_NOT_RECRUITING'     => __( 'Active, not recruiting', 'kommercely-clinical-trials-sync' ),
			'SUSPENDED'                 => __( 'Suspended', 'kommercely-clinical-trials-sync' ),
			'TERMINATED'                => __( 'Terminated', 'kommercely-clinical-trials-sync' ),
			'COMPLETED'                 => __( 'Completed', 'kommercely-clinical-trials-sync' ),
			'WITHDRAWN'                 => __( 'Withdrawn', 'kommercely-clinical-trials-sync' ),
			'UNKNOWN'                   => __( 'Unknown status', 'kommercely-clinical-trials-sync' ),
			'AVAILABLE'                 => __( 'Available', 'kommercely-clinical-trials-sync' ),
			'NO_LONGER_AVAILABLE'       => __( 'No longer available', 'kommercely-clinical-trials-sync' ),
			'TEMPORARILY_NOT_AVAILABLE' => __( 'Temporarily not available', 'kommercely-clinical-trials-sync' ),
			'APPROVED_FOR_MARKETING'    => __( 'Approved for marketing', 'kommercely-clinical-trials-sync' ),
			'WITHHELD'                  => __( 'Withheld', 'kommercely-clinical-trials-sync' ),
		);
	}

	/**
	 * Returns the labels of phase codes.
	 *
	 * @since 1.0.0
	 *
	 * @return array Code => label.
	 */
	public static function get_phase_labels() {
		return array(
			'EARLY_PHASE1' => __( 'Early Phase 1', 'kommercely-clinical-trials-sync' ),
			'PHASE1'       => __( 'Phase 1', 'kommercely-clinical-trials-sync' ),
			'PHASE2'       => __( 'Phase 2', 'kommercely-clinical-trials-sync' ),
			'PHASE3'       => __( 'Phase 3', 'kommercely-clinical-trials-sync' ),
			'PHASE4'       => __( 'Phase 4', 'kommercely-clinical-trials-sync' ),
			'NA'           => __( 'Not applicable', 'kommercely-clinical-trials-sync' ),
		);
	}

	/**
	 * Returns the labels of study type codes.
	 *
	 * @since 1.0.0
	 *
	 * @return array Code => label.
	 */
	public static function get_study_type_labels() {
		return array(
			'INTERVENTIONAL'  => __( 'Interventional', 'kommercely-clinical-trials-sync' ),
			'OBSERVATIONAL'   => __( 'Observational', 'kommercely-clinical-trials-sync' ),
			'EXPANDED_ACCESS' => __( 'Expanded access', 'kommercely-clinical-trials-sync' ),
		);
	}

	/**
	 * Returns the labels of the sex eligibility codes.
	 *
	 * @since 1.0.0
	 *
	 * @return array Code => label.
	 */
	public static function get_sex_labels() {
		return array(
			'ALL'    => __( 'All', 'kommercely-clinical-trials-sync' ),
			'FEMALE' => __( 'Female', 'kommercely-clinical-trials-sync' ),
			'MALE'   => __( 'Male', 'kommercely-clinical-trials-sync' ),
		);
	}

	/**
	 * Returns a readable label for a code, or the code in title case.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $labels Code => label.
	 * @param string $code   Code to look up.
	 * @return string
	 */
	public static function label( array $labels, $code ) {
		$code = (string) $code;

		if ( isset( $labels[ $code ] ) ) {
			return $labels[ $code ];
		}

		return ucfirst( strtolower( str_replace( '_', ' ', $code ) ) );
	}
}
