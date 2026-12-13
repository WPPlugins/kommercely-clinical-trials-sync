<?php
/**
 * Admin screens.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings screen, sync tools and trial list tweaks in the admin.
 *
 * @since 1.0.0
 */
class KCTS_Admin {

	/**
	 * Slug of the settings page.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const PAGE = 'kcts-settings';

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
	 * Sync engine.
	 *
	 * @since 1.0.0
	 * @var KCTS_Syncer
	 */
	private $syncer;

	/**
	 * Log handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Logger
	 */
	private $logger;

	/**
	 * Cron scheduler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Scheduler
	 */
	private $scheduler;

	/**
	 * Hook suffix of the settings page.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param KCTS_Settings   $settings   Settings handler.
	 * @param KCTS_Registries $registries Registry list.
	 * @param KCTS_Syncer     $syncer     Sync engine.
	 * @param KCTS_Logger     $logger     Log handler.
	 * @param KCTS_Scheduler  $scheduler  Cron scheduler.
	 */
	public function __construct( KCTS_Settings $settings, KCTS_Registries $registries, KCTS_Syncer $syncer, KCTS_Logger $logger, KCTS_Scheduler $scheduler ) {
		$this->settings   = $settings;
		$this->registries = $registries;
		$this->syncer     = $syncer;
		$this->logger     = $logger;
		$this->scheduler  = $scheduler;
	}

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_kcts_test', array( $this, 'ajax_test_source' ) );
		add_action( 'wp_ajax_kcts_run', array( $this, 'ajax_run_sync' ) );
		add_action( 'admin_post_kcts_clear_log', array( $this, 'handle_clear_log' ) );
		add_action( 'edit_form_top', array( $this, 'render_edit_notice' ) );
		add_action( 'admin_notices', array( $this, 'render_setup_notice' ) );
		add_filter( 'manage_' . KCTS_Post_Types::POST_TYPE . '_posts_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_' . KCTS_Post_Types::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( KCTS_FILE ), array( $this, 'add_action_links' ) );
	}

	/**
	 * Returns the URL of the settings page.
	 *
	 * @since 1.0.0
	 *
	 * @param string $tab Optional tab to open.
	 * @return string
	 */
	public static function get_url( $tab = '' ) {
		$args = array(
			'post_type' => KCTS_Post_Types::POST_TYPE,
			'page'      => self::PAGE,
		);

		if ( '' !== $tab ) {
			$args['tab'] = $tab;
		}

		return add_query_arg( $args, admin_url( 'edit.php' ) );
	}

	/**
	 * Adds the settings page below the Clinical Trials menu.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook_suffix = (string) add_submenu_page(
			'edit.php?post_type=' . KCTS_Post_Types::POST_TYPE,
			__( 'Kommercely Clinical Trials Sync Settings', 'kommercely-clinical-trials-sync' ),
			__( 'Settings', 'kommercely-clinical-trials-sync' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Returns the tabs of the settings page.
	 *
	 * @since 1.0.0
	 *
	 * @return array Tab id => label.
	 */
	private function get_tabs() {
		$tabs = array(
			'source'  => __( 'Trial source', 'kommercely-clinical-trials-sync' ),
			'display' => __( 'Display', 'kommercely-clinical-trials-sync' ),
			'log'     => __( 'Sync log', 'kommercely-clinical-trials-sync' ),
		);

		/**
		 * Filters the tabs of the settings page.
		 *
		 * Content for added tabs is rendered on the `kcts_settings_tab_{$tab}` action.
		 *
		 * @since 1.0.0
		 *
		 * @param array $tabs Tab id => label.
		 */
		return (array) apply_filters( 'kcts_settings_tabs', $tabs );
	}

	/**
	 * Returns the tab currently shown.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private function get_current_tab() {
		$tabs = $this->get_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameter, checked against a fixed list.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'source';

		return isset( $tabs[ $tab ] ) ? $tab : 'source';
	}

	/**
	 * Loads the admin script and styles on the settings page only.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'kcts-admin', KCTS_URL . 'assets/css/admin.css', array(), KCTS_VERSION );
		wp_enqueue_script( 'kcts-admin', KCTS_URL . 'assets/js/admin.js', array(), KCTS_VERSION, true );

		$help = array();

		foreach ( $this->registries->all() as $id => $registry ) {
			foreach ( array_keys( KCTS_Settings::get_source_types() ) as $type ) {
				$help[ $id ][ $type ] = $registry->get_source_help( $type );
			}
		}

		wp_localize_script(
			'kcts-admin',
			'kctsAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'kcts_admin' ),
				'help'    => $help,
				'i18n'    => array(
					'testing' => __( 'Searching the registry…', 'kommercely-clinical-trials-sync' ),
					'syncing' => __( 'Syncing…', 'kommercely-clinical-trials-sync' ),
					'error'   => __( 'The request failed. Please try again.', 'kommercely-clinical-trials-sync' ),
				),
			)
		);
	}

	/**
	 * Renders the settings page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current = $this->get_current_tab();
		?>
		<div class="wrap kcts-settings">
			<h1><?php esc_html_e( 'Kommercely Clinical Trials Sync', 'kommercely-clinical-trials-sync' ); ?></h1>

			<?php settings_errors(); ?>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings sections', 'kommercely-clinical-trials-sync' ); ?>">
				<?php foreach ( $this->get_tabs() as $tab => $label ) : ?>
					<a class="nav-tab<?php echo $tab === $current ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::get_url( $tab ) ); ?>"<?php echo $tab === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php
			switch ( $current ) {
				case 'source':
					$this->render_source_tab();
					break;
				case 'display':
					$this->render_display_tab();
					break;
				case 'log':
					$this->render_log_tab();
					break;
				default:
					/**
					 * Fires to render the content of a settings tab added by an add-on.
					 *
					 * @since 1.0.0
					 */
					do_action( 'kcts_settings_tab_' . $current );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Opens a settings form for one tab.
	 *
	 * @since 1.0.0
	 *
	 * @param string $tab Tab id.
	 * @return void
	 */
	private function open_form( $tab ) {
		echo '<form method="post" action="options.php" id="kcts-form-' . esc_attr( $tab ) . '">';
		settings_fields( KCTS_Settings::GROUP );
		printf( '<input type="hidden" name="%s[_tab]" value="%s" />', esc_attr( KCTS_Settings::OPTION ), esc_attr( $tab ) );
	}

	/**
	 * Returns the name attribute of a settings field.
	 *
	 * @since 1.0.0
	 *
	 * @param string $field Setting key.
	 * @return string
	 */
	private function name( $field ) {
		return KCTS_Settings::OPTION . '[' . $field . ']';
	}

	/**
	 * Renders the Trial source tab.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function render_source_tab() {
		$registries  = $this->registries->all();
		$registry_id = (string) $this->settings->get( 'registry' );
		$registry    = $this->registries->get( $registry_id );
		$type        = (string) $this->settings->get( 'source_type' );
		$statuses    = (array) $this->settings->get( 'statuses' );

		$this->open_form( 'source' );
		?>
		<p class="kcts-intro"><?php esc_html_e( 'Choose which trials to show on your site. The plugin copies them from the registry and keeps them up to date.', 'kommercely-clinical-trials-sync' ); ?></p>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="kcts-registry"><?php esc_html_e( 'Registry', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<?php if ( count( $registries ) > 1 ) : ?>
						<select id="kcts-registry" name="<?php echo esc_attr( $this->name( 'registry' ) ); ?>">
							<?php foreach ( $registries as $id => $item ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $registry_id, $id ); ?>><?php echo esc_html( $item->get_label() ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="hidden" id="kcts-registry" name="<?php echo esc_attr( $this->name( 'registry' ) ); ?>" value="<?php echo esc_attr( $registry_id ); ?>" />
						<strong><?php echo esc_html( $registry ? $registry->get_label() : 'ClinicalTrials.gov' ); ?></strong>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kcts-source-type"><?php esc_html_e( 'Select trials by', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<select id="kcts-source-type" name="<?php echo esc_attr( $this->name( 'source_type' ) ); ?>">
						<?php foreach ( KCTS_Settings::get_source_types() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kcts-source-value"><?php esc_html_e( 'Search for', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="kcts-source-value" name="<?php echo esc_attr( $this->name( 'source_value' ) ); ?>" value="<?php echo esc_attr( 'ids' === $type ? '' : $this->settings->get( 'source_value' ) ); ?>" aria-describedby="kcts-source-help" autocomplete="off"<?php echo 'ids' === $type ? ' hidden disabled' : ''; ?> />
					<textarea class="large-text code" rows="4" id="kcts-source-ids" name="<?php echo esc_attr( $this->name( 'source_value' ) ); ?>" aria-describedby="kcts-source-help" aria-label="<?php esc_attr_e( 'Trial IDs', 'kommercely-clinical-trials-sync' ); ?>"<?php echo 'ids' === $type ? '' : ' hidden disabled'; ?>><?php echo esc_textarea( 'ids' === $type ? $this->settings->get( 'source_value' ) : '' ); ?></textarea>
					<p class="description" id="kcts-source-help"><?php echo esc_html( $registry ? $registry->get_source_help( $type ) : '' ); ?></p>
				</td>
			</tr>
			<tr id="kcts-location-row"<?php echo 'ids' === $type ? ' hidden' : ''; ?>>
				<th scope="row"><label for="kcts-source-location"><?php esc_html_e( 'Location (optional)', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="kcts-source-location" name="<?php echo esc_attr( $this->name( 'source_location' ) ); ?>" value="<?php echo esc_attr( $this->settings->get( 'source_location' ) ); ?>" aria-describedby="kcts-source-location-help" autocomplete="off" />
					<p class="description" id="kcts-source-location-help"><?php esc_html_e( 'A city, state or country, for example "Houston" or "Germany". Only trials with a site there are synced.', 'kommercely-clinical-trials-sync' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Recruitment status', 'kommercely-clinical-trials-sync' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Recruitment status', 'kommercely-clinical-trials-sync' ); ?></legend>
						<?php foreach ( KCTS_Settings::get_syncable_statuses() as $value => $label ) : ?>
							<label class="kcts-check">
								<input type="checkbox" name="<?php echo esc_attr( $this->name( 'statuses' ) ); ?>[]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $statuses, true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Trials that move to another status, such as Completed, are closed on your site at the next sync.', 'kommercely-clinical-trials-sync' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kcts-max-trials"><?php esc_html_e( 'Maximum trials', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="kcts-max-trials" name="<?php echo esc_attr( $this->name( 'max_trials' ) ); ?>" value="<?php echo esc_attr( $this->settings->get( 'max_trials' ) ); ?>" min="1" max="<?php echo esc_attr( KCTS_Settings::MAX_TRIALS_LIMIT ); ?>" step="1" aria-describedby="kcts-max-trials-help" />
					<p class="description" id="kcts-max-trials-help"><?php esc_html_e( 'The most recently updated trials are synced up to this number.', 'kommercely-clinical-trials-sync' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kcts-frequency"><?php esc_html_e( 'Sync frequency', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<select id="kcts-frequency" name="<?php echo esc_attr( $this->name( 'frequency' ) ); ?>">
						<?php foreach ( $this->settings->get_frequencies() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $this->settings->get( 'frequency' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
		</table>

		<p class="submit kcts-actions">
			<?php submit_button( __( 'Save Changes', 'kommercely-clinical-trials-sync' ), 'primary', 'submit', false ); ?>
			<button type="button" class="button" id="kcts-test"><?php esc_html_e( 'Preview matching trials', 'kommercely-clinical-trials-sync' ); ?></button>
		</p>
		<div id="kcts-test-result" class="kcts-result" role="status" aria-live="polite"></div>
		</form>

		<?php
		$this->render_status();
	}

	/**
	 * Renders the last sync result and the manual sync button.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function render_status() {
		$sources  = $this->settings->get_sources();
		$next_run = $this->scheduler->get_next_run();
		$types    = KCTS_Settings::get_source_types();
		?>
		<h2><?php esc_html_e( 'Sync status', 'kommercely-clinical-trials-sync' ); ?></h2>

		<?php if ( ! $sources ) : ?>
			<p><?php esc_html_e( 'Save a trial source above to start syncing.', 'kommercely-clinical-trials-sync' ); ?></p>
			<?php
			return;
		endif;
		?>

		<table class="widefat striped kcts-status">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Source', 'kommercely-clinical-trials-sync' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Last sync', 'kommercely-clinical-trials-sync' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Result', 'kommercely-clinical-trials-sync' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sources as $id => $source ) : ?>
					<?php $status = $this->syncer->get_status( $id ); ?>
					<tr>
						<td>
							<?php
							$label = isset( $types[ $source['type'] ] ) ? $types[ $source['type'] ] : $source['type'];
							$value = 'ids' === $source['type'] ? wp_trim_words( $source['value'], 6 ) : $source['value'];

							echo esc_html( $label . ': ' . $value );

							if ( ! empty( $source['location'] ) ) {
								echo ' (' . esc_html( $source['location'] ) . ')';
							}
							?>
						</td>
						<td><?php echo esc_html( empty( $status['time'] ) ? __( 'Never', 'kommercely-clinical-trials-sync' ) : $this->format_time( $status['time'] ) ); ?></td>
						<td>
							<?php
							if ( ! $status ) {
								echo '&mdash;';
							} elseif ( isset( $status['error'] ) ) {
								echo esc_html( $status['error'] );
							} else {
								echo esc_html( KCTS_Syncer::describe_result( $status ) );
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<p>
			<?php
			if ( $next_run ) {
				echo esc_html(
					sprintf(
						/* translators: %s: date and time of the next sync. */
						__( 'Next scheduled sync: %s.', 'kommercely-clinical-trials-sync' ),
						$this->format_time( $next_run )
					)
				);
			}
			?>
		</p>

		<p class="kcts-actions">
			<button type="button" class="button button-secondary" id="kcts-run"><?php esc_html_e( 'Sync now', 'kommercely-clinical-trials-sync' ); ?></button>
			<a class="button button-link" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . KCTS_Post_Types::POST_TYPE ) ); ?>"><?php esc_html_e( 'View synced trials', 'kommercely-clinical-trials-sync' ); ?></a>
		</p>
		<div id="kcts-run-result" class="kcts-result" role="status" aria-live="polite"></div>
		<?php
	}

	/**
	 * Renders the Display tab.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function render_display_tab() {
		$archive = get_post_type_archive_link( KCTS_Post_Types::POST_TYPE );

		$this->open_form( 'display' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Trials page', 'kommercely-clinical-trials-sync' ); ?></th>
				<td>
					<p>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: 1: block name, 2: shortcode. */
								__( 'Add the %1$s block to any page, or use the %2$s shortcode.', 'kommercely-clinical-trials-sync' ),
								'<strong>' . esc_html__( 'Clinical Trials: Trial List', 'kommercely-clinical-trials-sync' ) . '</strong>',
								'<code>[kcts_trials]</code>'
							),
							array(
								'strong' => array(),
								'code'   => array(),
							)
						);
						?>
					</p>
					<?php if ( $archive ) : ?>
						<p>
							<?php esc_html_e( 'All open trials are also listed at:', 'kommercely-clinical-trials-sync' ); ?>
							<a href="<?php echo esc_url( $archive ); ?>"><?php echo esc_html( $archive ); ?></a>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kcts-archive-slug"><?php esc_html_e( 'Trial URL base', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="kcts-archive-slug" name="<?php echo esc_attr( $this->name( 'archive_slug' ) ); ?>" value="<?php echo esc_attr( $this->settings->get( 'archive_slug' ) ); ?>" aria-describedby="kcts-archive-slug-help" />
					<p class="description" id="kcts-archive-slug-help">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: example trial URL. */
								__( 'Trial pages live under this path, for example %s.', 'kommercely-clinical-trials-sync' ),
								home_url( '/' . $this->settings->get( 'archive_slug' ) . '/study-of-a-new-asthma-inhaler/' )
							)
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Closed trials', 'kommercely-clinical-trials-sync' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Closed trials', 'kommercely-clinical-trials-sync' ); ?></legend>
						<label class="kcts-check">
							<input type="radio" name="<?php echo esc_attr( $this->name( 'closed_behavior' ) ); ?>" value="notice" <?php checked( $this->settings->get( 'closed_behavior' ), 'notice' ); ?> />
							<?php esc_html_e( 'Keep the page with a "no longer recruiting" notice, hidden from lists and search engines', 'kommercely-clinical-trials-sync' ); ?>
						</label>
						<label class="kcts-check">
							<input type="radio" name="<?php echo esc_attr( $this->name( 'closed_behavior' ) ); ?>" value="redirect" <?php checked( $this->settings->get( 'closed_behavior' ), 'redirect' ); ?> />
							<?php esc_html_e( 'Send visitors to another page (permanent redirect)', 'kommercely-clinical-trials-sync' ); ?>
						</label>
						<p>
							<label for="kcts-closed-redirect-page"><?php esc_html_e( 'Redirect to:', 'kommercely-clinical-trials-sync' ); ?></label>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( $this->name( 'closed_redirect_page' ) ),
									'id'                => 'kcts-closed-redirect-page',
									'selected'          => (int) $this->settings->get( 'closed_redirect_page' ),
									'show_option_none'  => esc_html__( 'The list of all open trials', 'kommercely-clinical-trials-sync' ),
									'option_none_value' => '0',
								)
							);
							?>
						</p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kcts-locations-shown"><?php esc_html_e( 'Sites shown', 'kommercely-clinical-trials-sync' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="kcts-locations-shown" name="<?php echo esc_attr( $this->name( 'locations_shown' ) ); ?>" value="<?php echo esc_attr( $this->settings->get( 'locations_shown' ) ); ?>" min="1" max="50" step="1" aria-describedby="kcts-locations-shown-help" />
					<p class="description" id="kcts-locations-shown-help"><?php esc_html_e( 'Sites listed on a trial page before the rest are folded under "Show more". Recruiting sites come first.', 'kommercely-clinical-trials-sync' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Trial pages', 'kommercely-clinical-trials-sync' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Trial pages', 'kommercely-clinical-trials-sync' ); ?></legend>
						<label class="kcts-check" for="kcts-show-contacts">
							<input type="checkbox" id="kcts-show-contacts" name="<?php echo esc_attr( $this->name( 'show_contacts' ) ); ?>" value="1" <?php checked( $this->settings->get( 'show_contacts' ) ); ?> />
							<?php esc_html_e( 'Show the study contacts published in the registry (phone and email)', 'kommercely-clinical-trials-sync' ); ?>
						</label>
						<label class="kcts-check" for="kcts-schema">
							<input type="checkbox" id="kcts-schema" name="<?php echo esc_attr( $this->name( 'schema' ) ); ?>" value="1" <?php checked( $this->settings->get( 'schema' ) ); ?> />
							<?php esc_html_e( 'Add MedicalTrial structured data for search engines', 'kommercely-clinical-trials-sync' ); ?>
						</label>
						<label class="kcts-check" for="kcts-load-styles">
							<input type="checkbox" id="kcts-load-styles" name="<?php echo esc_attr( $this->name( 'load_styles' ) ); ?>" value="1" <?php checked( $this->settings->get( 'load_styles' ) ); ?> />
							<?php esc_html_e( 'Load the plugin stylesheet (turn off to style everything in your theme)', 'kommercely-clinical-trials-sync' ); ?>
						</label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Uninstall', 'kommercely-clinical-trials-sync' ); ?></th>
				<td>
					<label class="kcts-check" for="kcts-remove-data">
						<input type="checkbox" id="kcts-remove-data" name="<?php echo esc_attr( $this->name( 'remove_data' ) ); ?>" value="1" <?php checked( $this->settings->get( 'remove_data' ) ); ?> />
						<?php esc_html_e( 'Delete all synced trials and settings when the plugin is deleted', 'kommercely-clinical-trials-sync' ); ?>
					</label>
				</td>
			</tr>
		</table>
		<?php
		submit_button();
		echo '</form>';
	}

	/**
	 * Renders the Sync log tab.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function render_log_tab() {
		$entries = $this->logger->all();
		$sources = $this->settings->get_sources();
		$levels  = array(
			'success' => __( 'Success', 'kommercely-clinical-trials-sync' ),
			'info'    => __( 'Info', 'kommercely-clinical-trials-sync' ),
			'warning' => __( 'Warning', 'kommercely-clinical-trials-sync' ),
			'error'   => __( 'Error', 'kommercely-clinical-trials-sync' ),
		);

		if ( ! $entries ) {
			echo '<p>' . esc_html__( 'Nothing has been logged yet.', 'kommercely-clinical-trials-sync' ) . '</p>';

			return;
		}
		?>
		<table class="widefat striped kcts-log">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Time', 'kommercely-clinical-trials-sync' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Level', 'kommercely-clinical-trials-sync' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Source', 'kommercely-clinical-trials-sync' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Message', 'kommercely-clinical-trials-sync' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $entries as $entry ) : ?>
					<tr>
						<td><?php echo esc_html( $this->format_time( isset( $entry['time'] ) ? (int) $entry['time'] : 0 ) ); ?></td>
						<td>
							<span class="kcts-level kcts-level--<?php echo esc_attr( isset( $entry['level'] ) ? $entry['level'] : 'info' ); ?>">
								<?php echo esc_html( isset( $entry['level'], $levels[ $entry['level'] ] ) ? $levels[ $entry['level'] ] : $levels['info'] ); ?>
							</span>
						</td>
						<td>
							<?php
							$source = isset( $entry['source'] ) ? (string) $entry['source'] : '';
							$label  = isset( $sources[ $source ]['label'] ) ? $sources[ $source ]['label'] : $source;

							/**
							 * Filters the name shown for the source of a log entry.
							 *
							 * @since 1.0.0
							 *
							 * @param string $label  Name shown in the log.
							 * @param string $source Source id or component that wrote the entry.
							 */
							echo esc_html( (string) apply_filters( 'kcts_log_source_label', $label, $source ) );
							?>
						</td>
						<td><?php echo esc_html( isset( $entry['message'] ) ? $entry['message'] : '' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kcts_clear_log" />
			<?php
			wp_nonce_field( 'kcts_clear_log' );
			submit_button( __( 'Clear log', 'kommercely-clinical-trials-sync' ), 'secondary' );
			?>
		</form>
		<?php
	}

	/**
	 * Formats a timestamp in the site's date and time format.
	 *
	 * @since 1.0.0
	 *
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	private function format_time( $timestamp ) {
		if ( ! $timestamp ) {
			return '';
		}

		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $timestamp );
	}

	/**
	 * Stops an AJAX request from a user who may not manage the plugin.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function require_capability() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'kommercely-clinical-trials-sync' ) ), 403 );
		}
	}

	/**
	 * Searches the registry with the source typed into the form, without saving it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function ajax_test_source() {
		check_ajax_referer( 'kcts_admin', 'nonce' );
		$this->require_capability();

		$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$types = KCTS_Settings::get_source_types();
		$type  = isset( $types[ $type ] ) ? $type : 'sponsor';

		$source = array(
			'id'       => 'test',
			'registry' => isset( $_POST['registry'] ) ? sanitize_key( wp_unslash( $_POST['registry'] ) ) : 'ctgov',
			'type'     => $type,
			'value'    => isset( $_POST['value'] ) ? KCTS_Settings::sanitize_source_value( $type, sanitize_textarea_field( wp_unslash( $_POST['value'] ) ) ) : '',
			'location' => isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '',
			'statuses' => isset( $_POST['statuses'] ) ? KCTS_Settings::sanitize_statuses( array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['statuses'] ) ) ) ) ) : array(),
			'max'      => 5,
		);

		$result = $this->syncer->fetch( $source );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$titles = array();

		foreach ( $result['trials'] as $trial ) {
			$titles[] = $trial->trial_id . ': ' . $trial->title;
		}

		$max     = isset( $_POST['max'] ) ? min( KCTS_Settings::MAX_TRIALS_LIMIT, max( 1, absint( wp_unslash( $_POST['max'] ) ) ) ) : 200;
		$message = sprintf(
			/* translators: %s: number of trials. */
			_n( '%s trial matches.', '%s trials match.', $result['total'], 'kommercely-clinical-trials-sync' ),
			number_format_i18n( $result['total'] )
		);

		if ( $result['total'] > $max ) {
			$message .= ' ' . sprintf(
				/* translators: %s: maximum number of trials. */
				__( 'Only the %s most recently updated will be synced. Raise the maximum or narrow the search to include more.', 'kommercely-clinical-trials-sync' ),
				number_format_i18n( $max )
			);
		}

		if ( $titles ) {
			$message .= ' ' . __( 'Most recently updated:', 'kommercely-clinical-trials-sync' );
		} else {
			$message .= ' ' . __( 'Check the spelling, try a shorter name, or include more recruitment statuses.', 'kommercely-clinical-trials-sync' );
		}

		wp_send_json_success(
			array(
				'message' => $message,
				'titles'  => $titles,
				'type'    => $result['total'] > 0 ? 'success' : 'warning',
			)
		);
	}

	/**
	 * Runs one sync pass for every source.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function ajax_run_sync() {
		check_ajax_referer( 'kcts_admin', 'nonce' );
		$this->require_capability();

		$results = $this->syncer->run_all();

		if ( ! $results ) {
			wp_send_json_error( array( 'message' => __( 'Save a trial source first.', 'kommercely-clinical-trials-sync' ) ) );
		}

		$sources  = $this->settings->get_sources();
		$messages = array();
		$complete = true;
		$failed   = false;

		foreach ( $results as $id => $result ) {
			// With several sources, say which one each result belongs to.
			$prefix = count( $results ) > 1 && isset( $sources[ $id ]['label'] ) ? $sources[ $id ]['label'] . ': ' : '';

			if ( is_wp_error( $result ) ) {
				$messages[] = $prefix . $result->get_error_message();
				$failed     = true;
				continue;
			}

			$messages[] = $prefix . KCTS_Syncer::describe_result( $result );

			if ( empty( $result['complete'] ) ) {
				$complete = false;
			}
		}

		$data = array(
			'message'  => implode( ' ', $messages ),
			'complete' => $complete,
		);

		if ( $failed ) {
			wp_send_json_error( $data );
		}

		wp_send_json_success( $data );
	}

	/**
	 * Empties the sync log.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle_clear_log() {
		check_admin_referer( 'kcts_clear_log' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'kommercely-clinical-trials-sync' ), '', array( 'response' => 403 ) );
		}

		$this->logger->clear();

		wp_safe_redirect( self::get_url( 'log' ) );
		exit;
	}

	/**
	 * Tells editors that synced trials are replaced by registry changes.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Post $post Post being edited.
	 * @return void
	 */
	public function render_edit_notice( $post ) {
		if ( ! $post instanceof WP_Post || KCTS_Post_Types::POST_TYPE !== $post->post_type ) {
			return;
		}

		wp_admin_notice(
			__( 'This trial is managed by Kommercely Clinical Trials Sync. Edits made here are replaced the next time the trial changes in the registry.', 'kommercely-clinical-trials-sync' ),
			array( 'type' => 'info' )
		);
	}

	/**
	 * Prompts for setup on the Trials screen until a source is saved.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_setup_notice() {
		$screen = get_current_screen();

		if ( ! $screen || 'edit-' . KCTS_Post_Types::POST_TYPE !== $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( $this->settings->get_sources() ) {
			return;
		}

		wp_admin_notice(
			sprintf(
				/* translators: %s: link to the settings page. */
				__( 'No trial source is set yet. %s to start syncing trials.', 'kommercely-clinical-trials-sync' ),
				'<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'Open the settings', 'kommercely-clinical-trials-sync' ) . '</a>'
			),
			array( 'type' => 'info' )
		);
	}

	/**
	 * Adds the trial ID and registry update columns to the Trials screen.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $columns Column id => label.
	 * @return string[]
	 */
	public function add_columns( $columns ) {
		$added = array();

		foreach ( $columns as $key => $label ) {
			$added[ $key ] = $label;

			if ( 'title' === $key ) {
				$added['kcts_trial_id'] = __( 'Trial ID', 'kommercely-clinical-trials-sync' );
			}
		}

		$added['kcts_updated'] = __( 'Updated in registry', 'kommercely-clinical-trials-sync' );

		return $added;
	}

	/**
	 * Prints the content of the added columns.
	 *
	 * @since 1.0.0
	 *
	 * @param string $column  Column id.
	 * @param int    $post_id Trial post ID.
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( 'kcts_trial_id' === $column ) {
			$data = kcts_get_trial_data( $post_id );

			if ( '' !== $data['record_url'] ) {
				echo '<a href="' . esc_url( $data['record_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $data['trial_id'] ) . '</a>';
			} else {
				echo esc_html( $data['trial_id'] );
			}
		} elseif ( 'kcts_updated' === $column ) {
			echo esc_html( kcts_format_date( (string) get_post_meta( $post_id, KCTS_Post_Types::META_LAST_UPDATE, true ) ) );
		}
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $links Plugin action links.
	 * @return string[]
	 */
	public function add_action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'Settings', 'kommercely-clinical-trials-sync' ) . '</a>'
		);

		return $links;
	}
}
