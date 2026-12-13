<?php
/**
 * Settings storage.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads, sanitizes and exposes the plugin settings.
 *
 * @since 1.0.0
 */
class KCTS_Settings {

	/**
	 * Option name holding all settings.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const OPTION = 'kcts_settings';

	/**
	 * Settings API option group.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const GROUP = 'kcts';

	/**
	 * Identifier of the source configured in the free plugin.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DEFAULT_SOURCE = 'default';

	/**
	 * Highest number of trials one source may sync.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const MAX_TRIALS_LIMIT = 1000;

	/**
	 * Cached settings for the current request.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $cache = null;

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register_setting' ) );
	}

	/**
	 * Registers the option so it is sanitized however it is saved.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Returns the default settings.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_defaults() {
		return array(
			'registry'             => 'ctgov',
			'source_type'          => 'sponsor',
			'source_value'         => '',
			'source_location'      => '',
			'statuses'             => array( 'RECRUITING', 'NOT_YET_RECRUITING' ),
			'max_trials'           => 200,
			'frequency'            => 'twicedaily',
			'archive_slug'         => 'trials',
			'closed_behavior'      => 'notice',
			'closed_redirect_page' => 0,
			'locations_shown'      => 10,
			'show_contacts'        => 1,
			'load_styles'          => 1,
			'schema'               => 1,
			'remove_data'          => 0,
		);
	}

	/**
	 * Returns all settings merged with defaults.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function all() {
		if ( null === $this->cache ) {
			$stored      = get_option( self::OPTION, array() );
			$this->cache = wp_parse_args( is_array( $stored ) ? $stored : array(), $this->get_defaults() );
		}

		return $this->cache;
	}

	/**
	 * Returns one setting.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Value returned when the key does not exist.
	 * @return mixed
	 */
	public function get( $key, $fallback = null ) {
		$all = $this->all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Clears the per-request cache after the option changes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function flush() {
		$this->cache = null;
	}

	/**
	 * Returns the ways a source can select trials, as type => label.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_source_types() {
		return array(
			'sponsor'   => __( 'Sponsor or organization', 'kommercely-clinical-trials-sync' ),
			'facility'  => __( 'Research site or facility', 'kommercely-clinical-trials-sync' ),
			'condition' => __( 'Condition or disease', 'kommercely-clinical-trials-sync' ),
			'ids'       => __( 'List of trial IDs', 'kommercely-clinical-trials-sync' ),
		);
	}

	/**
	 * Returns the recruitment statuses a source can include, as status => label.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_syncable_statuses() {
		$labels = KCTS_Trial::get_status_labels();

		return array(
			'RECRUITING'              => $labels['RECRUITING'],
			'NOT_YET_RECRUITING'      => $labels['NOT_YET_RECRUITING'],
			'ENROLLING_BY_INVITATION' => $labels['ENROLLING_BY_INVITATION'],
			'ACTIVE_NOT_RECRUITING'   => $labels['ACTIVE_NOT_RECRUITING'],
		);
	}

	/**
	 * Returns the allowed sync frequencies as recurrence => label.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_frequencies() {
		$frequencies = array(
			'twicedaily' => __( 'Twice daily', 'kommercely-clinical-trials-sync' ),
			'daily'      => __( 'Daily', 'kommercely-clinical-trials-sync' ),
		);

		/**
		 * Filters the available sync frequencies.
		 *
		 * Keys must be valid WP-Cron recurrence names.
		 *
		 * @since 1.0.0
		 *
		 * @param array $frequencies Recurrence name => label.
		 */
		return (array) apply_filters( 'kcts_frequencies', $frequencies );
	}

	/**
	 * Returns the configured sources.
	 *
	 * Each source is an array with id, label, registry, type, value,
	 * location, statuses and max.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Sources keyed by id.
	 */
	public function get_sources() {
		$sources = array();

		if ( '' !== $this->get( 'source_value' ) ) {
			$sources[ self::DEFAULT_SOURCE ] = array(
				'id'       => self::DEFAULT_SOURCE,
				'label'    => __( 'Main source', 'kommercely-clinical-trials-sync' ),
				'registry' => $this->get( 'registry' ),
				'type'     => $this->get( 'source_type' ),
				'value'    => $this->get( 'source_value' ),
				'location' => $this->get( 'source_location' ),
				'statuses' => (array) $this->get( 'statuses' ),
				'max'      => (int) $this->get( 'max_trials' ),
			);
		}

		/**
		 * Filters the sources that are synced.
		 *
		 * @since 1.0.0
		 *
		 * @param array[] $sources Sources keyed by id.
		 */
		$sources = (array) apply_filters( 'kcts_sources', $sources );

		return array_filter( $sources, array( $this, 'is_valid_source' ) );
	}

	/**
	 * Checks that a source has the fields the syncer needs.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $source Source to check.
	 * @return bool
	 */
	public function is_valid_source( $source ) {
		return is_array( $source )
			&& ! empty( $source['id'] )
			&& ! empty( $source['registry'] )
			&& ! empty( $source['type'] )
			&& isset( $source['value'] )
			&& '' !== trim( (string) $source['value'] );
	}

	/**
	 * Returns the regular expression that matches a trial ID in any supported registry.
	 *
	 * @since 1.0.0
	 *
	 * @return string Pattern without delimiters or anchors.
	 */
	public static function get_trial_id_pattern() {
		/**
		 * Filters the pattern of trial IDs accepted in a list of trial IDs.
		 *
		 * Registries added by add-ons can extend it, for example with ISRCTN numbers.
		 *
		 * @since 1.0.0
		 *
		 * @param string $pattern Pattern without delimiters or anchors.
		 */
		return (string) apply_filters( 'kcts_trial_id_pattern', 'NCT\d{8}' );
	}

	/**
	 * Cleans a list of trial IDs typed or pasted by the site owner.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value Raw value.
	 * @return string Comma-separated trial IDs in upper case.
	 */
	public static function sanitize_trial_ids( $value ) {
		preg_match_all( '/(?:' . self::get_trial_id_pattern() . ')/i', (string) $value, $matches );

		$ids = array_unique( array_map( 'strtoupper', $matches[0] ) );

		return implode( ', ', array_slice( $ids, 0, self::MAX_TRIALS_LIMIT ) );
	}

	/**
	 * Cleans a source value for its source type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $type  Source type.
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize_source_value( $type, $value ) {
		if ( 'ids' === $type ) {
			return self::sanitize_trial_ids( $value );
		}

		return substr( sanitize_text_field( (string) $value ), 0, 200 );
	}

	/**
	 * Cleans a list of recruitment statuses.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $statuses Raw value.
	 * @return string[]
	 */
	public static function sanitize_statuses( $statuses ) {
		$allowed  = array_keys( self::get_syncable_statuses() );
		$statuses = is_array( $statuses ) ? array_map( 'strtoupper', array_map( 'sanitize_key', $statuses ) ) : array();
		$statuses = array_values( array_intersect( $allowed, $statuses ) );

		return $statuses ? $statuses : array( 'RECRUITING', 'NOT_YET_RECRUITING' );
	}

	/**
	 * Returns the setting keys that belong to each settings tab.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_tab_fields() {
		return array(
			'source'  => array( 'registry', 'source_type', 'source_value', 'source_location', 'statuses', 'max_trials', 'frequency' ),
			'display' => array( 'archive_slug', 'closed_behavior', 'closed_redirect_page', 'locations_shown', 'show_contacts', 'load_styles', 'schema', 'remove_data' ),
		);
	}

	/**
	 * Sanitizes settings before they are saved.
	 *
	 * A submission from the settings screen carries a `_tab` key and only
	 * updates the fields of that tab. Any other value is treated as a full
	 * or partial settings array and merged over the stored settings.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public function sanitize( $input ) {
		$this->flush();

		$current    = $this->all();
		$input      = is_array( $input ) ? $input : array();
		$tab        = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$tab_fields = $this->get_tab_fields();
		$merged     = $current;

		if ( isset( $tab_fields[ $tab ] ) ) {
			foreach ( $tab_fields[ $tab ] as $field ) {
				// Unchecked checkboxes are absent from the submission.
				$merged[ $field ] = isset( $input[ $field ] ) ? $input[ $field ] : '';
			}

			if ( ! isset( $input['registry'] ) ) {
				$merged['registry'] = $current['registry'];
			}
		} elseif ( '' === $tab ) {
			$merged = array_merge( $current, array_intersect_key( $input, $this->get_defaults() ) );
		}

		$output = $this->sanitize_fields( $merged );

		if ( $output['archive_slug'] !== $current['archive_slug'] ) {
			update_option( 'kcts_flush_rewrite', 1, false );
		}

		/**
		 * Filters the sanitized settings before they are saved.
		 *
		 * @since 1.0.0
		 *
		 * @param array  $output  Sanitized settings.
		 * @param array  $input   Raw submitted values.
		 * @param array  $current Settings stored before this save.
		 * @param string $tab     Settings tab that was submitted, if any.
		 */
		$output = (array) apply_filters( 'kcts_sanitize_settings', $output, $input, $current, $tab );

		$this->flush();

		return $output;
	}

	/**
	 * Sanitizes a complete settings array field by field.
	 *
	 * @since 1.0.0
	 *
	 * @param array $values Unsanitized settings.
	 * @return array
	 */
	private function sanitize_fields( array $values ) {
		$values      = wp_parse_args( $values, $this->get_defaults() );
		$registries  = kcts()->registries->all();
		$types       = self::get_source_types();
		$frequencies = $this->get_frequencies();
		$registry    = sanitize_key( (string) $values['registry'] );
		$type        = sanitize_key( (string) $values['source_type'] );
		$frequency   = sanitize_key( (string) $values['frequency'] );
		$slug        = sanitize_title( (string) $values['archive_slug'] );
		$type        = isset( $types[ $type ] ) ? $type : 'sponsor';

		return array(
			'registry'             => isset( $registries[ $registry ] ) ? $registry : 'ctgov',
			'source_type'          => $type,
			'source_value'         => self::sanitize_source_value( $type, $values['source_value'] ),
			'source_location'      => 'ids' === $type ? '' : substr( sanitize_text_field( (string) $values['source_location'] ), 0, 100 ),
			'statuses'             => self::sanitize_statuses( $values['statuses'] ),
			'max_trials'           => min( self::MAX_TRIALS_LIMIT, max( 1, absint( $values['max_trials'] ) ) ),
			'frequency'            => isset( $frequencies[ $frequency ] ) ? $frequency : 'twicedaily',
			'archive_slug'         => '' !== $slug ? $slug : 'trials',
			'closed_behavior'      => 'redirect' === $values['closed_behavior'] ? 'redirect' : 'notice',
			'closed_redirect_page' => max( 0, (int) $values['closed_redirect_page'] ),
			'locations_shown'      => min( 50, max( 1, absint( $values['locations_shown'] ) ) ),
			'show_contacts'        => empty( $values['show_contacts'] ) ? 0 : 1,
			'load_styles'          => empty( $values['load_styles'] ) ? 0 : 1,
			'schema'               => empty( $values['schema'] ) ? 0 : 1,
			'remove_data'          => empty( $values['remove_data'] ) ? 0 : 1,
		);
	}
}
