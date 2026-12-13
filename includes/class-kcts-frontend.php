<?php
/**
 * Trial page output.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds trial facts, details, attribution and the closed notice to trial pages.
 *
 * @since 1.0.0
 */
class KCTS_Frontend {

	/**
	 * Handle of the front-end stylesheet.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const STYLE_HANDLE = 'kcts';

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
		add_action( 'init', array( $this, 'register_assets' ), 9 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'template_redirect', array( $this, 'maybe_redirect_closed' ) );
		add_filter( 'wp_robots', array( $this, 'noindex_closed' ) );
		add_filter( 'the_content', array( $this, 'filter_trial_content' ) );
	}

	/**
	 * Registers the stylesheet so blocks and templates can request it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_assets() {
		$src = $this->settings->get( 'load_styles' ) ? KCTS_URL . 'assets/css/frontend.css' : false;

		wp_register_style( self::STYLE_HANDLE, $src, array(), KCTS_VERSION );
	}

	/**
	 * Loads the stylesheet on trial pages.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( is_singular( KCTS_Post_Types::POST_TYPE ) ) {
			wp_enqueue_style( self::STYLE_HANDLE );
		}
	}

	/**
	 * Sends visitors of a closed trial to the chosen page, when set to.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_redirect_closed() {
		if ( ! is_singular( KCTS_Post_Types::POST_TYPE ) || 'redirect' !== $this->settings->get( 'closed_behavior' ) ) {
			return;
		}

		$post_id = get_queried_object_id();

		if ( ! $post_id || ! kcts_is_trial_closed( $post_id ) ) {
			return;
		}

		$page_id = (int) $this->settings->get( 'closed_redirect_page' );
		$target  = $page_id && 'publish' === get_post_status( $page_id ) ? get_permalink( $page_id ) : get_post_type_archive_link( KCTS_Post_Types::POST_TYPE );

		/**
		 * Filters where visitors of a closed trial are sent.
		 *
		 * @since 1.0.0
		 *
		 * @param string $target  Redirect URL.
		 * @param int    $post_id Trial post ID.
		 */
		$target = (string) apply_filters( 'kcts_closed_redirect_url', (string) $target, $post_id );

		if ( '' !== $target && wp_safe_redirect( $target, 301, 'Kommercely Clinical Trials Sync' ) ) {
			exit;
		}
	}

	/**
	 * Asks search engines not to index closed trial pages.
	 *
	 * @since 1.0.0
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function noindex_closed( $robots ) {
		if ( is_singular( KCTS_Post_Types::POST_TYPE ) && kcts_is_trial_closed( get_queried_object_id() ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}

	/**
	 * Wraps the summary of a single trial with its facts, details and source.
	 *
	 * @since 1.0.0
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function filter_trial_content( $content ) {
		if ( ! is_singular( KCTS_Post_Types::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = get_the_ID();

		if ( ! $post_id || get_queried_object_id() !== $post_id ) {
			return $content;
		}

		$data = kcts_get_trial_data( $post_id );
		$html = '';

		if ( kcts_is_trial_closed( $post_id ) ) {
			$html .= kcts_get_template_html( 'closed-notice', array( 'post_id' => $post_id ) );
		}

		$html .= kcts_get_template_html(
			'trial-facts',
			array(
				'post_id' => $post_id,
				'items'   => kcts_get_trial_facts( $post_id, 'single' ),
				'context' => 'single',
			)
		);

		$summary = '' !== trim( (string) $content ) ? '<section class="kcts-section kcts-section--summary"><h2>' . esc_html__( 'Summary', 'kommercely-clinical-trials-sync' ) . '</h2>' . $content . '</section>' : '';

		/**
		 * Filters the summary section of a single trial page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $summary Summary section markup; empty when the trial has no summary.
		 * @param int    $post_id Trial post ID.
		 * @param string $content Registry summary as HTML.
		 */
		$html .= (string) apply_filters( 'kcts_trial_summary', $summary, $post_id, $content );

		$html .= kcts_get_template_html(
			'trial-details',
			array(
				'post_id'         => $post_id,
				'data'            => $data,
				'locations'       => kcts_get_sorted_locations( $data ),
				'locations_shown' => (int) $this->settings->get( 'locations_shown', 10 ),
				'show_contacts'   => (bool) $this->settings->get( 'show_contacts' ),
			)
		);

		$html .= kcts_get_template_html(
			'trial-source',
			array(
				'post_id'  => $post_id,
				'data'     => $data,
				'registry' => kcts_get_registry_info( $data ),
				'synced'   => (int) get_post_meta( $post_id, KCTS_Post_Types::META_SYNCED, true ),
			)
		);

		/**
		 * Filters the full content of a single trial page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $html    Trial page content.
		 * @param int    $post_id Trial post ID.
		 * @param string $content Trial summary.
		 */
		return (string) apply_filters( 'kcts_trial_content', '<div class="kcts-trial">' . $html . '</div>', $post_id, $content );
	}

	/**
	 * Returns a phone number usable in a tel: link.
	 *
	 * @since 1.0.0
	 *
	 * @param string $phone Phone number as written.
	 * @return string
	 */
	public static function phone_href( $phone ) {
		$phone  = (string) preg_replace( '/\s*ext\..*$/i', '', (string) $phone );
		$digits = (string) preg_replace( '/[^\d+]/', '', $phone );

		return '' !== $digits ? 'tel:' . $digits : '';
	}
}
