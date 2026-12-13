<?php
/**
 * Sync log.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps a short rolling log of sync activity in a non-autoloaded option.
 *
 * @since 1.0.0
 */
class KCTS_Logger {

	/**
	 * Option name holding the log entries.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const OPTION = 'kcts_log';

	/**
	 * Maximum number of entries kept.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const MAX_ENTRIES = 50;

	/**
	 * Adds an entry to the log.
	 *
	 * @since 1.0.0
	 *
	 * @param string $level   One of info, success, warning or error.
	 * @param string $message Human readable message.
	 * @param string $source  Source id or component the entry relates to.
	 * @return void
	 */
	public function add( $level, $message, $source = '' ) {
		$entries = $this->all();

		array_unshift(
			$entries,
			array(
				'time'    => time(),
				'level'   => sanitize_key( $level ),
				'message' => sanitize_text_field( $message ),
				'source'  => sanitize_text_field( $source ),
			)
		);

		update_option( self::OPTION, array_slice( $entries, 0, self::MAX_ENTRIES ), false );
	}

	/**
	 * Returns all log entries, newest first.
	 *
	 * @since 1.0.0
	 *
	 * @return array[]
	 */
	public function all() {
		$entries = get_option( self::OPTION, array() );

		return is_array( $entries ) ? $entries : array();
	}

	/**
	 * Empties the log.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function clear() {
		update_option( self::OPTION, array(), false );
	}
}
