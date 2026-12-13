<?php
/**
 * Registry interface.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * A trial registry the plugin can read trials from.
 *
 * @since 1.0.0
 */
interface KCTS_Registry {

	/**
	 * Returns the registry identifier, such as "ctgov".
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Returns the registry name shown to site owners and visitors.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label();

	/**
	 * Returns the URL of the registry's home page, used in attribution.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_home_url();

	/**
	 * Returns the help text shown under the source field for a source type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $type Source type.
	 * @return string
	 */
	public function get_source_help( $type );

	/**
	 * Fetches the trials selected by a source.
	 *
	 * @since 1.0.0
	 *
	 * @param array $source Source settings: type, value, location, statuses, max.
	 * @return array|WP_Error Array with `trials` (KCTS_Trial[]) and `total`
	 *                        (matching trials in the registry), or an error.
	 */
	public function fetch_trials( array $source );
}
