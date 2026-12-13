<?php
/**
 * Post type, taxonomies and post status.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the trial post type and everything attached to it.
 *
 * @since 1.0.0
 */
class KCTS_Post_Types {

	const POST_TYPE     = 'kcts_trial';
	const TAX_CONDITION = 'kcts_condition';
	const TAX_PHASE     = 'kcts_phase';
	const TAX_STATUS    = 'kcts_status';
	const TAX_LOCATION  = 'kcts_location';
	const STATUS_CLOSED = 'kcts_closed';

	const META_TRIAL_ID    = '_kcts_trial_id';
	const META_SOURCE      = '_kcts_source';
	const META_REGISTRY    = '_kcts_registry';
	const META_HASH        = '_kcts_hash';
	const META_DATA        = '_kcts_data';
	const META_SYNCED      = '_kcts_synced';
	const META_LAST_UPDATE = '_kcts_last_updated';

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
		add_action( 'init', array( $this, 'register' ), 5 );
		add_action( 'init', array( $this, 'register_block_template' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 99 );
		add_action( 'pre_get_posts', array( $this, 'hide_closed_from_lists' ) );
		add_filter( 'display_post_states', array( $this, 'add_closed_state' ), 10, 2 );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'disable_block_editor' ), 10, 2 );
	}

	/**
	 * Registers the post type, taxonomies and the closed status.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		$slug = (string) $this->settings->get( 'archive_slug', 'trials' );

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Trials', 'kommercely-clinical-trials-sync' ),
					'singular_name'      => __( 'Trial', 'kommercely-clinical-trials-sync' ),
					'menu_name'          => __( 'Clinical Trials', 'kommercely-clinical-trials-sync' ),
					'all_items'          => __( 'Trials', 'kommercely-clinical-trials-sync' ),
					'edit_item'          => __( 'Edit Trial', 'kommercely-clinical-trials-sync' ),
					'view_item'          => __( 'View Trial', 'kommercely-clinical-trials-sync' ),
					'view_items'         => __( 'View Trials', 'kommercely-clinical-trials-sync' ),
					'search_items'       => __( 'Search Trials', 'kommercely-clinical-trials-sync' ),
					'not_found'          => __( 'No trials found. Choose a trial source and run a sync.', 'kommercely-clinical-trials-sync' ),
					'not_found_in_trash' => __( 'No trials found in Trash.', 'kommercely-clinical-trials-sync' ),
					'archives'           => __( 'Clinical Trials', 'kommercely-clinical-trials-sync' ),
				),
				'public'       => true,
				'has_archive'  => $slug,
				'rewrite'      => array(
					'slug'       => $slug,
					'with_front' => false,
				),
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-clipboard',
				'supports'     => array( 'title', 'editor' ),
				'map_meta_cap' => true,
				// Trials are created by the sync only.
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
			)
		);

		$taxonomies = array(
			self::TAX_CONDITION => array(
				'plural'       => __( 'Conditions', 'kommercely-clinical-trials-sync' ),
				'singular'     => __( 'Condition', 'kommercely-clinical-trials-sync' ),
				'slug'         => 'trial-condition',
				'column'       => true,
				'hierarchical' => false,
			),
			self::TAX_PHASE     => array(
				'plural'       => __( 'Phases', 'kommercely-clinical-trials-sync' ),
				'singular'     => __( 'Phase', 'kommercely-clinical-trials-sync' ),
				'slug'         => 'trial-phase',
				'column'       => true,
				'hierarchical' => false,
			),
			self::TAX_STATUS    => array(
				'plural'       => __( 'Recruitment Statuses', 'kommercely-clinical-trials-sync' ),
				'singular'     => __( 'Recruitment Status', 'kommercely-clinical-trials-sync' ),
				'slug'         => 'trial-status',
				'column'       => true,
				'hierarchical' => false,
			),
			self::TAX_LOCATION  => array(
				'plural'       => __( 'Trial Locations', 'kommercely-clinical-trials-sync' ),
				'singular'     => __( 'Trial Location', 'kommercely-clinical-trials-sync' ),
				'slug'         => 'trial-location',
				'column'       => false,
				'hierarchical' => true,
			),
		);

		foreach ( $taxonomies as $taxonomy => $config ) {
			register_taxonomy(
				$taxonomy,
				self::POST_TYPE,
				array(
					'labels'            => array(
						'name'          => $config['plural'],
						'singular_name' => $config['singular'],
					),
					'public'            => true,
					'hierarchical'      => $config['hierarchical'],
					'show_in_rest'      => true,
					'show_admin_column' => $config['column'],
					'show_tagcloud'     => false,
					'rewrite'           => array(
						'slug'         => $config['slug'],
						'with_front'   => false,
						'hierarchical' => $config['hierarchical'],
					),
				)
			);
		}

		// Closed trials keep their page, with a notice, so links never break.
		register_post_status(
			self::STATUS_CLOSED,
			array(
				'label'                     => _x( 'Closed', 'trial status', 'kommercely-clinical-trials-sync' ),
				'public'                    => true,
				'internal'                  => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of closed trials. */
				'label_count'               => _n_noop( 'Closed <span class="count">(%s)</span>', 'Closed <span class="count">(%s)</span>', 'kommercely-clinical-trials-sync' ),
			)
		);
	}

	/**
	 * Gives block themes a clean single trial template.
	 *
	 * Without it, block themes fall back to their blog post template, which
	 * shows an empty author and category line on trials. Site owners can
	 * edit the template in the Site Editor, and themes can ship their own.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_block_template() {
		if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme() ) {
			return;
		}

		$content = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->

<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<main class="wp-block-group" style="margin-top:var(--wp--preset--spacing--60);margin-bottom:var(--wp--preset--spacing--60)"><!-- wp:post-title {"level":1} /-->

<!-- wp:post-content {"layout":{"type":"constrained"}} /--></main>
<!-- /wp:group -->

<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';

		register_block_template(
			'kommercely-clinical-trials-sync//single-' . self::POST_TYPE,
			array(
				'title'       => __( 'Single Trial', 'kommercely-clinical-trials-sync' ),
				'description' => __( 'Displays a single trial synced by Kommercely Clinical Trials Sync.', 'kommercely-clinical-trials-sync' ),
				'content'     => $content,
				'post_types'  => array( self::POST_TYPE ),
			)
		);
	}

	/**
	 * Flushes rewrite rules once after the archive slug changed.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules() {
		if ( get_option( 'kcts_flush_rewrite' ) ) {
			delete_option( 'kcts_flush_rewrite' );
			flush_rewrite_rules();
		}
	}

	/**
	 * Keeps closed trials out of the trial archive and taxonomy pages.
	 *
	 * The closed status is public so its pages stay reachable, which would
	 * otherwise also list it next to open trials.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Query $query Query being prepared.
	 * @return void
	 */
	public function hide_closed_from_lists( $query ) {
		if ( is_admin() || ! $query->is_main_query() || $query->is_singular() ) {
			return;
		}

		$taxonomies = array( self::TAX_CONDITION, self::TAX_PHASE, self::TAX_STATUS, self::TAX_LOCATION );

		if ( $query->is_post_type_archive( self::POST_TYPE ) || $query->is_tax( $taxonomies ) ) {
			$query->set( 'post_status', 'publish' );
		}
	}

	/**
	 * Opens trials in the classic editor.
	 *
	 * Synced summaries are plain HTML, which the block editor would wrap in
	 * a single Classic block.
	 *
	 * @since 1.0.0
	 *
	 * @param bool   $use_block_editor Whether the post type uses the block editor.
	 * @param string $post_type        Post type.
	 * @return bool
	 */
	public function disable_block_editor( $use_block_editor, $post_type ) {
		return self::POST_TYPE === $post_type ? false : $use_block_editor;
	}

	/**
	 * Marks closed trials in the admin list table.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $states Post states.
	 * @param WP_Post  $post   Current post.
	 * @return string[]
	 */
	public function add_closed_state( $states, $post ) {
		if ( $post instanceof WP_Post && self::STATUS_CLOSED === $post->post_status ) {
			$states[ self::STATUS_CLOSED ] = _x( 'Closed', 'trial status', 'kommercely-clinical-trials-sync' );
		}

		return $states;
	}
}
