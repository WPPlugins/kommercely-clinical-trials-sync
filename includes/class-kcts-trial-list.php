<?php
/**
 * Trial list block and shortcode.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the searchable, filterable list of open trials.
 *
 * @since 1.0.0
 */
class KCTS_Trial_List {

	/**
	 * Query variable holding the current list page.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const PAGE_VAR = 'kcts_page';

	/**
	 * Query variable holding the keyword search.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const SEARCH_VAR = 'kcts_search';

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
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_shortcode( 'kcts_trials', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Registers the block type from its metadata file.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_block() {
		wp_register_script(
			'kcts-trial-list-editor',
			KCTS_URL . 'blocks/trial-list/index.js',
			array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-server-side-render' ),
			KCTS_VERSION,
			true
		);

		wp_set_script_translations( 'kcts-trial-list-editor', 'kommercely-clinical-trials-sync' );

		register_block_type(
			KCTS_DIR . 'blocks/trial-list',
			array( 'render_callback' => array( $this, 'render_block' ) )
		);
	}

	/**
	 * Returns the filters offered above the list.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Query variable => filter definition.
	 */
	public function get_filters() {
		$filters = array(
			self::SEARCH_VAR    => array(
				'type'  => 'search',
				'label' => __( 'Search', 'kommercely-clinical-trials-sync' ),
			),
			'kcts_by_condition' => array(
				'type'     => 'taxonomy',
				'label'    => __( 'Condition', 'kommercely-clinical-trials-sync' ),
				'all'      => __( 'All conditions', 'kommercely-clinical-trials-sync' ),
				'taxonomy' => KCTS_Post_Types::TAX_CONDITION,
			),
			'kcts_by_location'  => array(
				'type'     => 'taxonomy',
				'label'    => __( 'Location', 'kommercely-clinical-trials-sync' ),
				'all'      => __( 'All locations', 'kommercely-clinical-trials-sync' ),
				'taxonomy' => KCTS_Post_Types::TAX_LOCATION,
			),
			'kcts_by_phase'     => array(
				'type'     => 'taxonomy',
				'label'    => __( 'Phase', 'kommercely-clinical-trials-sync' ),
				'all'      => __( 'All phases', 'kommercely-clinical-trials-sync' ),
				'taxonomy' => KCTS_Post_Types::TAX_PHASE,
			),
			'kcts_by_status'    => array(
				'type'     => 'taxonomy',
				'label'    => __( 'Status', 'kommercely-clinical-trials-sync' ),
				'all'      => __( 'All statuses', 'kommercely-clinical-trials-sync' ),
				'taxonomy' => KCTS_Post_Types::TAX_STATUS,
			),
		);

		/**
		 * Filters the filter controls offered above the trial list.
		 *
		 * Each filter has a `type` of "taxonomy" (with `taxonomy`, `label`
		 * and `all`), "search" (with `label`) or "choice" (with `label`,
		 * `all` and `options`). Choice filters must be applied to the
		 * query with the `kcts_list_query_args` filter.
		 *
		 * @since 1.0.0
		 *
		 * @param array[] $filters Query variable => filter definition.
		 */
		return (array) apply_filters( 'kcts_list_filters', $filters );
	}

	/**
	 * Makes the filter and paging variables public query variables.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public function add_query_vars( $vars ) {
		$vars[] = self::PAGE_VAR;

		return array_merge( $vars, array_keys( $this->get_filters() ) );
	}

	/**
	 * Renders the block.
	 *
	 * @since 1.0.0
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		// Attributes added by add-ons are passed on unchanged for the kcts_list_query_args filter.
		$extra = array_diff_key( $attributes, array_flip( array( 'perPage', 'orderBy', 'showFilters', 'showFacts', 'source' ) ) );

		$html = $this->render(
			array_merge(
				$extra,
				array(
					'per_page'     => isset( $attributes['perPage'] ) ? $attributes['perPage'] : 20,
					'orderby'      => isset( $attributes['orderBy'] ) ? $attributes['orderBy'] : 'date',
					'show_filters' => ! isset( $attributes['showFilters'] ) || $attributes['showFilters'],
					'show_facts'   => ! isset( $attributes['showFacts'] ) || $attributes['showFacts'],
					'source'       => isset( $attributes['source'] ) ? $attributes['source'] : '',
				)
			)
		);

		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
	}

	/**
	 * Renders the [kcts_trials] shortcode.
	 *
	 * @since 1.0.0
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'per_page'     => 20,
				'orderby'      => 'date',
				'show_filters' => 'yes',
				'show_facts'   => 'yes',
				'source'       => '',
			),
			$atts,
			'kcts_trials'
		);

		$atts['show_filters'] = ! in_array( strtolower( (string) $atts['show_filters'] ), array( 'no', 'false', '0' ), true );
		$atts['show_facts']   = ! in_array( strtolower( (string) $atts['show_facts'] ), array( 'no', 'false', '0' ), true );

		wp_enqueue_style( KCTS_Frontend::STYLE_HANDLE );

		return $this->render( $atts );
	}

	/**
	 * Builds the trial list markup.
	 *
	 * @since 1.0.0
	 *
	 * @param array $atts List options: per_page, orderby, show_filters, show_facts, source,
	 *                    plus any options added by add-ons, which are passed on unchanged.
	 * @return string
	 */
	public function render( array $atts ) {
		$extra = $atts;
		$atts  = array(
			'per_page'     => min( 100, max( 1, (int) $atts['per_page'] ) ),
			'orderby'      => in_array( $atts['orderby'], array( 'title', 'updated' ), true ) ? $atts['orderby'] : 'date',
			'show_filters' => (bool) $atts['show_filters'],
			'show_facts'   => (bool) $atts['show_facts'],
			'source'       => sanitize_key( (string) $atts['source'] ),
		);
		$atts  = array_merge( $extra, $atts );

		$filters = $atts['show_filters'] ? $this->get_filters() : array();
		$active  = array();

		foreach ( $filters as $var => $filter ) {
			$value = get_query_var( $var, '' );
			$value = is_scalar( $value ) ? substr( sanitize_text_field( (string) $value ), 0, 100 ) : '';

			if ( '' !== $value ) {
				$active[ $var ] = $value;
			}
		}

		$paged = max( 1, absint( get_query_var( self::PAGE_VAR, 1 ) ) );
		$query = new WP_Query( $this->get_query_args( $atts, $filters, $active, $paged ) );

		$html = kcts_get_template_html(
			'trial-list',
			array(
				'query'      => $query,
				'atts'       => $atts,
				'filters'    => $this->prepare_filters( $filters, $active ),
				'action'     => $this->get_form_action(),
				'has_active' => (bool) $active,
				'pagination' => $this->get_pagination( $query, $paged, $active ),
				'paged'      => $paged,
			)
		);

		wp_reset_postdata();

		return $html;
	}

	/**
	 * Builds the query arguments of the list.
	 *
	 * @since 1.0.0
	 *
	 * @param array   $atts    List options.
	 * @param array[] $filters Filter definitions.
	 * @param array   $active  Active filter values keyed by query variable.
	 * @param int     $paged   Current list page.
	 * @return array
	 */
	private function get_query_args( array $atts, array $filters, array $active, $paged ) {
		$args = array(
			'post_type'           => KCTS_Post_Types::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => $atts['per_page'],
			'paged'               => $paged,
			'orderby'             => 'title' === $atts['orderby'] ? 'title' : 'date',
			'order'               => 'title' === $atts['orderby'] ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
		);

		if ( 'updated' === $atts['orderby'] ) {
			$args['orderby'] = 'modified';
		}

		$tax_query = array();

		foreach ( $active as $var => $value ) {
			if ( 'taxonomy' === $filters[ $var ]['type'] ) {
				$tax_query[] = array(
					'taxonomy' => $filters[ $var ]['taxonomy'],
					'field'    => 'slug',
					'terms'    => sanitize_title( $value ),
				);
			} elseif ( 'search' === $filters[ $var ]['type'] && self::SEARCH_VAR === $var ) {
				if ( preg_match( '/^\s*(' . KCTS_Settings::get_trial_id_pattern() . ')\s*$/i', $value, $match ) ) {
					// A trial ID is matched exactly rather than as words.
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Exact lookup of one trial ID typed by a visitor.
					$args['meta_query'] = array(
						array(
							'key'   => KCTS_Post_Types::META_TRIAL_ID,
							'value' => strtoupper( $match[1] ),
						),
					);
				} else {
					$args['s'] = $value;
				}
			}
		}

		if ( $tax_query ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Visitors filter the list by condition, location, phase and status.
			$args['tax_query'] = $tax_query;
		}

		if ( '' !== $atts['source'] ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Limits the list to one source when requested.
			$args['meta_key'] = KCTS_Post_Types::META_SOURCE;
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- See above.
			$args['meta_value'] = $atts['source'];
		}

		/**
		 * Filters the query arguments of the trial list.
		 *
		 * @since 1.0.0
		 *
		 * @param array $args   Arguments passed to WP_Query.
		 * @param array $atts   List options.
		 * @param array $active Active filter values keyed by query variable.
		 */
		return (array) apply_filters( 'kcts_list_query_args', $args, $atts, $active );
	}

	/**
	 * Adds the options and current value to each filter definition.
	 *
	 * @since 1.0.0
	 *
	 * @param array[] $filters Filter definitions.
	 * @param array   $active  Active filter values keyed by query variable.
	 * @return array[]
	 */
	private function prepare_filters( array $filters, array $active ) {
		$prepared = array();

		foreach ( $filters as $var => $filter ) {
			$filter['value'] = isset( $active[ $var ] ) ? $active[ $var ] : '';

			if ( 'taxonomy' === $filter['type'] ) {
				$filter['options'] = $this->get_term_options( $filter['taxonomy'] );

				// A filter with a single choice does not help visitors.
				if ( count( $filter['options'] ) < 2 && '' === $filter['value'] ) {
					continue;
				}
			}

			$prepared[ $var ] = $filter;
		}

		return $prepared;
	}

	/**
	 * Returns the terms of a taxonomy as slug => label.
	 *
	 * Child terms, such as states, are listed under their parent and
	 * indented with a dash.
	 *
	 * @since 1.0.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return array
	 */
	private function get_term_options( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'orderby'    => 'name',
			)
		);

		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}

		$children = array();

		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = $term;
		}

		$options = array();
		$add     = static function ( $parent_id, $depth ) use ( &$add, &$options, $children ) {
			if ( empty( $children[ $parent_id ] ) ) {
				return;
			}

			foreach ( $children[ $parent_id ] as $term ) {
				$options[ $term->slug ] = str_repeat( '— ', $depth ) . $term->name;
				$add( (int) $term->term_id, $depth + 1 );
			}
		};

		$add( 0, 0 );

		// Terms whose parent is empty or missing still get listed.
		foreach ( $terms as $term ) {
			if ( ! isset( $options[ $term->slug ] ) ) {
				$options[ $term->slug ] = $term->name;
			}
		}

		return $options;
	}

	/**
	 * Returns the URL and hidden fields the filter form submits to.
	 *
	 * With plain permalinks the page is addressed by a query argument, which
	 * a GET form would drop, so it is carried as a hidden field.
	 *
	 * @since 1.0.0
	 *
	 * @return array Array with `url` and `hidden` (name => value).
	 */
	private function get_form_action() {
		$queried = get_queried_object();
		$url     = $queried instanceof WP_Post ? get_permalink( $queried ) : home_url( '/' );
		$hidden  = array();
		$query   = wp_parse_url( (string) $url, PHP_URL_QUERY );

		if ( $queried instanceof WP_Post_Type ) {
			$url = get_post_type_archive_link( $queried->name );
		}

		if ( $query ) {
			wp_parse_str( $query, $hidden );
			$url = strtok( (string) $url, '?' );
		}

		return array(
			'url'    => (string) $url,
			'hidden' => array_filter( $hidden, 'is_scalar' ),
		);
	}

	/**
	 * Builds the pagination links of the list.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Query $query  List query.
	 * @param int      $paged  Current list page.
	 * @param array    $active Active filter values keyed by query variable.
	 * @return string
	 */
	private function get_pagination( WP_Query $query, $paged, array $active ) {
		if ( $query->max_num_pages < 2 ) {
			return '';
		}

		$action = $this->get_form_action();
		$base   = add_query_arg( array_map( 'rawurlencode', array_merge( $action['hidden'], $active ) ), $action['url'] );

		$links = paginate_links(
			array(
				'base'      => add_query_arg( self::PAGE_VAR, '%#%', $base ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $query->max_num_pages,
				'prev_text' => __( 'Previous', 'kommercely-clinical-trials-sync' ),
				'next_text' => __( 'Next', 'kommercely-clinical-trials-sync' ),
			)
		);

		return $links ? (string) $links : '';
	}
}
