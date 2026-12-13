<?php
/**
 * Scheduled sync.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs the sync on a WP-Cron schedule.
 *
 * @since 1.0.0
 */
class KCTS_Scheduler {

	/**
	 * Recurring cron hook.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const HOOK = 'kcts_run';

	/**
	 * One-off cron hook used to continue or start a sync soon.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const SINGLE_HOOK = 'kcts_run_once';

	/**
	 * Settings handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Settings
	 */
	private $settings;

	/**
	 * Sync engine.
	 *
	 * @since 1.0.0
	 * @var KCTS_Syncer
	 */
	private $syncer;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param KCTS_Settings $settings Settings handler.
	 * @param KCTS_Syncer   $syncer   Sync engine.
	 */
	public function __construct( KCTS_Settings $settings, KCTS_Syncer $syncer ) {
		$this->settings = $settings;
		$this->syncer   = $syncer;
	}

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( self::HOOK, array( $this, 'run' ) );
		add_action( self::SINGLE_HOOK, array( $this, 'run' ) );
		add_action( 'admin_init', array( $this, 'ensure_scheduled' ) );
		add_action( 'update_option_' . KCTS_Settings::OPTION, array( $this, 'on_settings_updated' ), 10, 2 );
		add_action( 'add_option_' . KCTS_Settings::OPTION, array( $this, 'on_settings_added' ), 10, 2 );
	}

	/**
	 * Runs the sync and queues another pass when trials remain.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function run() {
		foreach ( $this->syncer->run_all() as $result ) {
			if ( is_array( $result ) && empty( $result['complete'] ) ) {
				$this->schedule_single( MINUTE_IN_SECONDS );
				break;
			}
		}
	}

	/**
	 * Schedules the recurring sync with the configured frequency.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function schedule() {
		$this->settings->flush();

		$frequency = (string) $this->settings->get( 'frequency', 'twicedaily' );
		$schedules = wp_get_schedules();

		if ( ! isset( $schedules[ $frequency ] ) ) {
			$frequency = 'twicedaily';
		}

		$this->unschedule();

		wp_schedule_event( time() + MINUTE_IN_SECONDS, $frequency, self::HOOK );
	}

	/**
	 * Removes all scheduled sync events.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
		wp_clear_scheduled_hook( self::SINGLE_HOOK );
	}

	/**
	 * Schedules a one-off sync unless one is already waiting.
	 *
	 * @since 1.0.0
	 *
	 * @param int $delay Seconds from now.
	 * @return void
	 */
	public function schedule_single( $delay = 0 ) {
		if ( ! wp_next_scheduled( self::SINGLE_HOOK ) ) {
			wp_schedule_single_event( time() + (int) $delay, self::SINGLE_HOOK );
		}
	}

	/**
	 * Restores the recurring event if it went missing.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function ensure_scheduled() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			$this->schedule();
		}
	}

	/**
	 * Returns the time of the next scheduled sync.
	 *
	 * @since 1.0.0
	 *
	 * @return int|false Unix timestamp, or false when nothing is scheduled.
	 */
	public function get_next_run() {
		$single    = wp_next_scheduled( self::SINGLE_HOOK );
		$recurring = wp_next_scheduled( self::HOOK );

		if ( $single && $recurring ) {
			return min( $single, $recurring );
		}

		return $single ? $single : $recurring;
	}

	/**
	 * Reacts to changed settings.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $old_value Previous settings.
	 * @param mixed $value     New settings.
	 * @return void
	 */
	public function on_settings_updated( $old_value, $value ) {
		$old_value = is_array( $old_value ) ? $old_value : array();
		$value     = is_array( $value ) ? $value : array();

		$this->settings->flush();

		if ( $this->differs( $old_value, $value, array( 'frequency' ) ) ) {
			$this->schedule();
		}

		// A new or changed source is synced right away.
		$changed = $this->differs( $old_value, $value, array( 'registry', 'source_type', 'source_value', 'source_location', 'max_trials' ) )
			|| $this->differs_list( $old_value, $value, 'statuses' );

		if ( $changed && ! empty( $value['source_value'] ) ) {
			$this->schedule_single();
		}
	}

	/**
	 * Reacts to settings saved for the first time.
	 *
	 * @since 1.0.0
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New settings.
	 * @return void
	 */
	public function on_settings_added( $option, $value ) {
		$this->on_settings_updated( array(), $value );
	}

	/**
	 * Checks whether any of the given keys differ between two arrays.
	 *
	 * @since 1.0.0
	 *
	 * @param array    $before First array.
	 * @param array    $after  Second array.
	 * @param string[] $keys   Keys to compare.
	 * @return bool
	 */
	private function differs( array $before, array $after, array $keys ) {
		foreach ( $keys as $key ) {
			$old = isset( $before[ $key ] ) ? (string) $before[ $key ] : '';
			$new = isset( $after[ $key ] ) ? (string) $after[ $key ] : '';

			if ( $old !== $new ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Checks whether a list setting differs between two arrays.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $before First array.
	 * @param array  $after  Second array.
	 * @param string $key    Key of the list to compare.
	 * @return bool
	 */
	private function differs_list( array $before, array $after, $key ) {
		$old = isset( $before[ $key ] ) ? (array) $before[ $key ] : array();
		$new = isset( $after[ $key ] ) ? (array) $after[ $key ] : array();

		sort( $old );
		sort( $new );

		return $old !== $new;
	}
}
