<?php
/**
 * Registry list.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the registries trials can be synced from.
 *
 * @since 1.0.0
 */
class KCTS_Registries {

	/**
	 * Registered registries keyed by id.
	 *
	 * @since 1.0.0
	 * @var KCTS_Registry[]|null
	 */
	private $registries = null;

	/**
	 * Returns all registries keyed by id.
	 *
	 * @since 1.0.0
	 *
	 * @return KCTS_Registry[]
	 */
	public function all() {
		if ( null === $this->registries ) {
			$registries = array(
				'ctgov' => new KCTS_Registry_CTGov(),
			);

			/**
			 * Filters the registries trials can be synced from.
			 *
			 * Each value must implement KCTS_Registry.
			 *
			 * @since 1.0.0
			 *
			 * @param KCTS_Registry[] $registries Registries keyed by id.
			 */
			$registries = (array) apply_filters( 'kcts_registries', $registries );

			$this->registries = array_filter(
				$registries,
				static function ( $registry ) {
					return $registry instanceof KCTS_Registry;
				}
			);
		}

		return $this->registries;
	}

	/**
	 * Returns one registry.
	 *
	 * @since 1.0.0
	 *
	 * @param string $id Registry id.
	 * @return KCTS_Registry|null
	 */
	public function get( $id ) {
		$all = $this->all();

		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}
}
