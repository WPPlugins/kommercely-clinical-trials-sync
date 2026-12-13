<?php
/**
 * Sync engine.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Copies trials from a registry into the trial post type.
 *
 * @since 1.0.0
 */
class KCTS_Syncer {

	/**
	 * Option name holding the result of the last run per source.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const STATUS_OPTION = 'kcts_status';

	/**
	 * Settings handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Settings
	 */
	private $settings;

	/**
	 * Registry list.
	 *
	 * @since 1.0.0
	 * @var KCTS_Registries
	 */
	private $registries;

	/**
	 * Log handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Logger
	 */
	private $logger;

	/**
	 * Location term IDs created or found during this request.
	 *
	 * @since 1.0.0
	 * @var int[]
	 */
	private $location_terms = array();

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param KCTS_Settings   $settings   Settings handler.
	 * @param KCTS_Registries $registries Registry list.
	 * @param KCTS_Logger     $logger     Log handler.
	 */
	public function __construct( KCTS_Settings $settings, KCTS_Registries $registries, KCTS_Logger $logger ) {
		$this->settings   = $settings;
		$this->registries = $registries;
		$this->logger     = $logger;
	}

	/**
	 * Fetches the trials of a source without storing them.
	 *
	 * @since 1.0.0
	 *
	 * @param array $source Source settings.
	 * @return array|WP_Error Array with `trials` and `total`, or an error.
	 */
	public function fetch( array $source ) {
		$registry = $this->registries->get( isset( $source['registry'] ) ? $source['registry'] : '' );

		if ( ! $registry ) {
			return new WP_Error( 'kcts_no_registry', __( 'Choose a trial registry first.', 'kommercely-clinical-trials-sync' ) );
		}

		$result = $registry->fetch_trials( $source );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		/**
		 * Filters the trials fetched for a source before they are stored.
		 *
		 * @since 1.0.0
		 *
		 * @param KCTS_Trial[] $trials Fetched trials.
		 * @param array        $source Source settings.
		 */
		$result['trials'] = (array) apply_filters( 'kcts_fetched_trials', $result['trials'], $source );

		return $result;
	}

	/**
	 * Syncs every configured source.
	 *
	 * @since 1.0.0
	 *
	 * @return array Result or WP_Error per source id.
	 */
	public function run_all() {
		$results = array();
		$sources = $this->settings->get_sources();

		foreach ( $sources as $id => $source ) {
			$results[ $id ] = $this->run( $source );
		}

		$this->close_orphans( array_keys( $sources ) );

		return $results;
	}

	/**
	 * Closes open trials whose source no longer exists.
	 *
	 * Nothing keeps those trials up to date any more, so they are closed
	 * rather than left showing a recruitment status that may be wrong.
	 * They reopen if their source comes back.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $source_ids Ids of the configured sources.
	 * @return int Number of trials closed.
	 */
	public function close_orphans( array $source_ids ) {
		$args = array(
			'post_type'              => KCTS_Post_Types::POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => 100,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		);

		if ( $source_ids ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs once after a sync, in cron or on demand.
			$args['meta_query'] = array(
				array(
					'key'     => KCTS_Post_Types::META_SOURCE,
					'value'   => array_map( 'sanitize_key', $source_ids ),
					'compare' => 'NOT IN',
				),
			);
		}

		$closed = 0;

		foreach ( get_posts( $args ) as $post_id ) {
			wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => KCTS_Post_Types::STATUS_CLOSED,
				)
			);

			++$closed;
		}

		if ( $closed ) {
			$this->logger->add(
				'info',
				sprintf(
					/* translators: %d: number of trials. */
					_n( '%d trial was closed because its source was removed.', '%d trials were closed because their source was removed.', $closed, 'kommercely-clinical-trials-sync' ),
					$closed
				),
				'sync'
			);
		}

		return $closed;
	}

	/**
	 * Syncs one source.
	 *
	 * Large sources are processed in passes. When the time budget runs out
	 * the result is marked incomplete and the next pass continues, skipping
	 * the trials that are already up to date.
	 *
	 * @since 1.0.0
	 *
	 * @param array $source Source settings.
	 * @return array|WP_Error Counts with a `complete` flag, or an error.
	 */
	public function run( array $source ) {
		$source_id = sanitize_key( $source['id'] );
		$lock      = 'kcts_lock_' . $source_id;

		if ( get_transient( $lock ) ) {
			return new WP_Error( 'kcts_locked', __( 'A sync is already running. Try again in a moment.', 'kommercely-clinical-trials-sync' ) );
		}

		set_transient( $lock, 1, 5 * MINUTE_IN_SECONDS );

		// Trial records with many sites return several megabytes of JSON.
		wp_raise_memory_limit( 'admin' );

		$started = microtime( true );
		$fetched = $this->fetch( $source );

		if ( is_wp_error( $fetched ) ) {
			delete_transient( $lock );
			$this->save_status( $source_id, array( 'error' => $fetched->get_error_message() ) );
			$this->logger->add( 'error', $fetched->get_error_message(), $source_id );

			return $fetched;
		}

		/**
		 * Filters how many seconds one sync pass may spend writing trials.
		 *
		 * @since 1.0.0
		 *
		 * @param int $seconds Time budget in seconds.
		 */
		$budget = max( 5, (int) apply_filters( 'kcts_time_budget', 20 ) );
		$trials = $fetched['trials'];
		$result = array(
			'total'     => count( $trials ),
			'matching'  => (int) $fetched['total'],
			'created'   => 0,
			'updated'   => 0,
			'unchanged' => 0,
			'closed'    => 0,
			'complete'  => true,
		);

		$stored   = $this->get_existing( $source_id );
		$existing = $stored['own'];
		$seen     = array();

		wp_defer_term_counting( true );

		foreach ( $trials as $trial ) {
			if ( ! $trial instanceof KCTS_Trial || '' === $trial->trial_id || '' === $trial->title || isset( $seen[ $trial->trial_id ] ) ) {
				continue;
			}

			$seen[ $trial->trial_id ] = true;

			$current = isset( $existing[ $trial->trial_id ] ) ? $existing[ $trial->trial_id ] : null;
			$hash    = $trial->get_hash();

			if ( ! $current && isset( $stored['others'][ $trial->trial_id ] ) ) {
				$other = $stored['others'][ $trial->trial_id ];

				if ( KCTS_Post_Types::STATUS_CLOSED !== $other['status'] ) {
					// Another source already shows this trial, or an editor set it aside.
					++$result['unchanged'];
					continue;
				}

				// A trial closed by another source is taken over and reopened here.
				$current = $other;
			}

			if ( $current && ! in_array( $current['status'], array( 'publish', KCTS_Post_Types::STATUS_CLOSED ), true ) ) {
				// A trial an editor moved to draft or trash is left alone.
				++$result['unchanged'];
				continue;
			}

			if ( $current && 'publish' === $current['status'] && $hash === $current['hash'] ) {
				++$result['unchanged'];
				continue;
			}

			if ( ( microtime( true ) - $started ) > $budget ) {
				$result['complete'] = false;
				break;
			}

			$post_id = $this->save_trial( $trial, $source, $hash, $current ? $current['id'] : 0 );

			if ( is_wp_error( $post_id ) ) {
				$this->logger->add( 'warning', $trial->trial_id . ': ' . $post_id->get_error_message(), $source_id );
				continue;
			}

			++$result[ $current ? 'updated' : 'created' ];
		}

		// Close trials that left the source, but only after a full pass.
		if ( $result['complete'] ) {
			foreach ( $existing as $trial_id => $current ) {
				if ( isset( $seen[ $trial_id ] ) || 'publish' !== $current['status'] ) {
					continue;
				}

				wp_update_post(
					array(
						'ID'          => $current['id'],
						'post_status' => KCTS_Post_Types::STATUS_CLOSED,
					)
				);

				update_post_meta( $current['id'], KCTS_Post_Types::META_SYNCED, time() );

				++$result['closed'];
			}
		}

		wp_defer_term_counting( false );
		delete_transient( $lock );

		$this->save_status( $source_id, $result );
		$this->log_result( $source_id, $result );

		/**
		 * Fires after a sync pass for one source.
		 *
		 * @since 1.0.0
		 *
		 * @param array $source Source settings.
		 * @param array $result Counts with a `complete` flag.
		 */
		do_action( 'kcts_after_sync', $source, $result );

		return $result;
	}

	/**
	 * Returns the stored trials keyed by trial ID: those of a source, and those of every other source.
	 *
	 * Trials of other sources are used when sources overlap, so one trial
	 * never gets two pages.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source_id Source id.
	 * @return array Array with `own` and `others`, each trial ID => array with id, status and hash.
	 */
	private function get_existing( $source_id ) {
		$query = new WP_Query(
			array(
				'post_type'              => KCTS_Post_Types::POST_TYPE,
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'trash', KCTS_Post_Types::STATUS_CLOSED ),
				'posts_per_page'         => -1,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'ignore_sticky_posts'    => true,
			)
		);

		$existing = array(
			'own'    => array(),
			'others' => array(),
		);

		foreach ( $query->posts as $post ) {
			$trial_id = (string) get_post_meta( $post->ID, KCTS_Post_Types::META_TRIAL_ID, true );
			$group    = (string) get_post_meta( $post->ID, KCTS_Post_Types::META_SOURCE, true ) === $source_id ? 'own' : 'others';

			// The first post found for a trial wins; an open one wins over a closed one.
			if ( '' === $trial_id || ( isset( $existing[ $group ][ $trial_id ] ) && 'publish' === $existing[ $group ][ $trial_id ]['status'] ) ) {
				continue;
			}

			$existing[ $group ][ $trial_id ] = array(
				'id'     => $post->ID,
				'status' => $post->post_status,
				'hash'   => (string) get_post_meta( $post->ID, KCTS_Post_Types::META_HASH, true ),
			);
		}

		return $existing;
	}

	/**
	 * Creates or updates the post for a trial.
	 *
	 * @since 1.0.0
	 *
	 * @param KCTS_Trial $trial   Trial to store.
	 * @param array      $source  Source settings.
	 * @param string     $hash    Change-detection hash of the trial.
	 * @param int        $post_id Existing post ID, or 0 to create one.
	 * @return int|WP_Error Post ID on success.
	 */
	private function save_trial( KCTS_Trial $trial, array $source, $hash, $post_id ) {
		$data = $trial->to_array();

		$data['eligibility_html'] = self::markdown_to_html( $trial->eligibility );

		unset( $data['title'], $data['summary'], $data['eligibility'] );

		$postarr = array(
			'post_type'      => KCTS_Post_Types::POST_TYPE,
			'post_status'    => 'publish',
			'post_title'     => wp_strip_all_tags( $trial->title ),
			'post_content'   => self::markdown_to_html( $trial->summary ),
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
			'meta_input'     => array(
				KCTS_Post_Types::META_TRIAL_ID    => $trial->trial_id,
				KCTS_Post_Types::META_SOURCE      => sanitize_key( $source['id'] ),
				KCTS_Post_Types::META_REGISTRY    => sanitize_key( $trial->registry ),
				KCTS_Post_Types::META_HASH        => $hash,
				KCTS_Post_Types::META_SYNCED      => time(),
				KCTS_Post_Types::META_LAST_UPDATE => sanitize_text_field( $trial->last_updated ),
				KCTS_Post_Types::META_DATA        => self::clean_data( $data ),
			),
		);

		if ( $post_id ) {
			$postarr['ID'] = $post_id;
		} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $trial->first_posted ) ) {
			$postarr['post_date_gmt'] = $trial->first_posted . ' 12:00:00';
			$postarr['post_date']     = get_date_from_gmt( $postarr['post_date_gmt'] );
		}

		// Trials have no author, whoever triggers the sync.
		add_filter( 'wp_insert_post_data', array( $this, 'clear_author' ) );

		$saved_id = $post_id ? wp_update_post( wp_slash( $postarr ), true ) : wp_insert_post( wp_slash( $postarr ), true );

		remove_filter( 'wp_insert_post_data', array( $this, 'clear_author' ) );

		if ( is_wp_error( $saved_id ) ) {
			return $saved_id;
		}

		$phases = array();

		foreach ( $trial->phases as $phase ) {
			$phases[] = KCTS_Trial::label( KCTS_Trial::get_phase_labels(), $phase );
		}

		$terms = array(
			KCTS_Post_Types::TAX_CONDITION => array_slice( $trial->conditions, 0, 10 ),
			KCTS_Post_Types::TAX_PHASE     => $phases,
			KCTS_Post_Types::TAX_STATUS    => array( '' !== $trial->status ? KCTS_Trial::label( KCTS_Trial::get_status_labels(), $trial->status ) : '' ),
		);

		foreach ( $terms as $taxonomy => $names ) {
			$names = array_values( array_filter( array_map( 'sanitize_text_field', $names ), 'strlen' ) );

			wp_set_object_terms( $saved_id, $names, $taxonomy );
		}

		wp_set_object_terms( $saved_id, $this->get_location_term_ids( $trial->locations ), KCTS_Post_Types::TAX_LOCATION );

		/**
		 * Fires after a trial was created or updated.
		 *
		 * @since 1.0.0
		 *
		 * @param int        $saved_id Post ID of the trial.
		 * @param KCTS_Trial $trial    The trial.
		 * @param array      $source   Source settings.
		 * @param bool       $created  Whether the trial was new on this site.
		 */
		do_action( 'kcts_trial_saved', $saved_id, $trial, $source, ! $post_id );

		return $saved_id;
	}

	/**
	 * Returns the country and state terms of a trial's sites.
	 *
	 * Countries are top-level terms and states sit below them, so visitors
	 * can filter by either. Cities stay in the trial details.
	 *
	 * @since 1.0.0
	 *
	 * @param array[] $locations Trial sites.
	 * @return int[]
	 */
	private function get_location_term_ids( array $locations ) {
		$ids = array();

		foreach ( $locations as $location ) {
			$country = sanitize_text_field( isset( $location['country'] ) ? $location['country'] : '' );
			$state   = sanitize_text_field( isset( $location['state'] ) ? $location['state'] : '' );

			if ( '' === $country ) {
				continue;
			}

			$country_id = $this->get_term_id( $country, 0 );

			if ( $country_id ) {
				$ids[ $country_id ] = $country_id;
			}

			if ( $country_id && '' !== $state ) {
				$state_id = $this->get_term_id( $state, $country_id );

				if ( $state_id ) {
					$ids[ $state_id ] = $state_id;
				}
			}

			if ( count( $ids ) >= 60 ) {
				break;
			}
		}

		return array_values( $ids );
	}

	/**
	 * Finds or creates a location term.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name   Term name.
	 * @param int    $parent_id Parent term ID, or 0.
	 * @return int Term ID, or 0 on failure.
	 */
	private function get_term_id( $name, $parent_id ) {
		$key = $parent_id . '|' . strtolower( $name );

		if ( isset( $this->location_terms[ $key ] ) ) {
			return $this->location_terms[ $key ];
		}

		$found = term_exists( $name, KCTS_Post_Types::TAX_LOCATION, $parent_id );

		if ( ! $found ) {
			$args = array( 'parent' => $parent_id );

			// Child slugs carry the parent, so "Georgia" the state and the country differ.
			if ( $parent_id ) {
				$parent = get_term( $parent_id, KCTS_Post_Types::TAX_LOCATION );

				if ( $parent instanceof WP_Term ) {
					$args['slug'] = sanitize_title( $parent->slug . '-' . $name );
				}
			}

			$found = wp_insert_term( $name, KCTS_Post_Types::TAX_LOCATION, $args );
		}

		$id = is_array( $found ) && isset( $found['term_id'] ) ? (int) $found['term_id'] : 0;

		$this->location_terms[ $key ] = $id;

		return $id;
	}

	/**
	 * Removes the author from a trial while it is saved.
	 *
	 * WordPress assigns the current user when no author is given, which
	 * would make trials synced by hand differ from trials synced on schedule.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data Slashed post data about to be stored.
	 * @return array
	 */
	public function clear_author( $data ) {
		if ( isset( $data['post_type'] ) && KCTS_Post_Types::POST_TYPE === $data['post_type'] ) {
			$data['post_author'] = 0;
		}

		return $data;
	}

	/**
	 * Converts registry Markdown to safe HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param string $markdown Markdown text.
	 * @return string
	 */
	public static function markdown_to_html( $markdown ) {
		return trim( wp_kses_post( KCTS_Markdown::to_html( $markdown ) ) );
	}

	/**
	 * Sanitizes the trial details stored as post meta.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data Trial details.
	 * @return array
	 */
	private static function clean_data( array $data ) {
		$clean = array();

		foreach ( $data as $key => $value ) {
			if ( 'eligibility_html' === $key ) {
				$clean[ $key ] = wp_kses_post( (string) $value );
			} elseif ( 'record_url' === $key ) {
				$clean[ $key ] = esc_url_raw( (string) $value );
			} elseif ( 'enrollment' === $key ) {
				$clean[ $key ] = absint( $value );
			} elseif ( 'healthy_volunteers' === $key ) {
				$clean[ $key ] = is_bool( $value ) ? $value : null;
			} elseif ( is_array( $value ) ) {
				$clean[ $key ] = self::clean_list( $value );
			} else {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		return $clean;
	}

	/**
	 * Sanitizes a nested list such as locations or contacts.
	 *
	 * @since 1.0.0
	 *
	 * @param array $values Values to clean.
	 * @return array
	 */
	private static function clean_list( array $values ) {
		$clean = array();

		foreach ( $values as $key => $value ) {
			$key = is_int( $key ) ? $key : sanitize_key( $key );

			if ( is_array( $value ) ) {
				$clean[ $key ] = self::clean_list( $value );
			} elseif ( 'email' === $key ) {
				$clean[ $key ] = sanitize_email( (string) $value );
			} elseif ( is_float( $value ) || is_int( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( null === $value ) {
				$clean[ $key ] = null;
			} else {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		return $clean;
	}

	/**
	 * Stores the outcome of the last run for a source.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source_id Source id.
	 * @param array  $result    Counts or an `error` message.
	 * @return void
	 */
	private function save_status( $source_id, array $result ) {
		$status = get_option( self::STATUS_OPTION, array() );
		$status = is_array( $status ) ? $status : array();

		$result['time']       = time();
		$status[ $source_id ] = $result;

		update_option( self::STATUS_OPTION, $status, false );
	}

	/**
	 * Returns the outcome of the last run for a source.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source_id Source id.
	 * @return array Empty when the source never ran.
	 */
	public function get_status( $source_id ) {
		$status = get_option( self::STATUS_OPTION, array() );

		return isset( $status[ $source_id ] ) && is_array( $status[ $source_id ] ) ? $status[ $source_id ] : array();
	}

	/**
	 * Writes a one-line summary of a sync pass to the log.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source_id Source id.
	 * @param array  $result    Counts with a `complete` flag.
	 * @return void
	 */
	private function log_result( $source_id, array $result ) {
		$this->logger->add( $result['complete'] ? 'success' : 'info', self::describe_result( $result ), $source_id );
	}

	/**
	 * Returns a readable summary of a sync result.
	 *
	 * @since 1.0.0
	 *
	 * @param array $result Counts with a `complete` flag.
	 * @return string
	 */
	public static function describe_result( array $result ) {
		$message = sprintf(
			/* translators: 1: trials fetched, 2: created, 3: updated, 4: unchanged, 5: closed. */
			__( '%1$d trials fetched: %2$d created, %3$d updated, %4$d unchanged, %5$d closed.', 'kommercely-clinical-trials-sync' ),
			$result['total'],
			$result['created'],
			$result['updated'],
			$result['unchanged'],
			$result['closed']
		);

		if ( isset( $result['matching'] ) && $result['matching'] > $result['total'] ) {
			$message .= ' ' . sprintf(
				/* translators: 1: trials matching in the registry, 2: maximum synced. */
				__( '%1$d trials match in the registry; only the %2$d most recently updated are synced. Raise the maximum or narrow the source.', 'kommercely-clinical-trials-sync' ),
				$result['matching'],
				$result['total']
			);
		}

		if ( empty( $result['complete'] ) ) {
			$message .= ' ' . __( 'More trials remain; the sync continues in the next pass.', 'kommercely-clinical-trials-sync' );
		}

		return $message;
	}
}
