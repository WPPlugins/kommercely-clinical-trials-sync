<?php
/**
 * Main plugin class.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads dependencies and wires the plugin components together.
 *
 * @since 1.0.0
 */
final class KCTS_Plugin {

	/**
	 * Single instance.
	 *
	 * @since 1.0.0
	 * @var KCTS_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Settings
	 */
	public $settings;

	/**
	 * Registry list.
	 *
	 * @since 1.0.0
	 * @var KCTS_Registries
	 */
	public $registries;

	/**
	 * Log handler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Logger
	 */
	public $logger;

	/**
	 * Sync engine.
	 *
	 * @since 1.0.0
	 * @var KCTS_Syncer
	 */
	public $syncer;

	/**
	 * Cron scheduler.
	 *
	 * @since 1.0.0
	 * @var KCTS_Scheduler
	 */
	public $scheduler;

	/**
	 * Returns the single instance.
	 *
	 * @since 1.0.0
	 *
	 * @return KCTS_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}

		return self::$instance;
	}

	/**
	 * Constructor is private; use instance().
	 *
	 * @since 1.0.0
	 */
	private function __construct() {}

	/**
	 * Loads the class files.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function load_files() {
		$files = array(
			'includes/class-kcts-settings.php',
			'includes/class-kcts-logger.php',
			'includes/class-kcts-markdown.php',
			'includes/class-kcts-trial.php',
			'includes/registries/interface-kcts-registry.php',
			'includes/registries/class-kcts-registry-ctgov.php',
			'includes/class-kcts-registries.php',
			'includes/class-kcts-post-types.php',
			'includes/class-kcts-syncer.php',
			'includes/class-kcts-scheduler.php',
			'includes/class-kcts-schema.php',
			'includes/class-kcts-frontend.php',
			'includes/class-kcts-trial-list.php',
			'includes/template-functions.php',
		);

		foreach ( $files as $file ) {
			require_once KCTS_DIR . $file;
		}

		if ( is_admin() ) {
			require_once KCTS_DIR . 'includes/admin/class-kcts-admin.php';
		}
	}

	/**
	 * Creates the components and registers their hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function boot() {
		self::load_files();

		$this->settings   = new KCTS_Settings();
		$this->logger     = new KCTS_Logger();
		$this->registries = new KCTS_Registries();
		$this->syncer     = new KCTS_Syncer( $this->settings, $this->registries, $this->logger );
		$this->scheduler  = new KCTS_Scheduler( $this->settings, $this->syncer );

		$this->settings->register_hooks();
		( new KCTS_Post_Types( $this->settings ) )->register_hooks();
		$this->scheduler->register_hooks();
		( new KCTS_Schema( $this->settings ) )->register_hooks();
		( new KCTS_Frontend( $this->settings ) )->register_hooks();
		( new KCTS_Trial_List( $this->settings ) )->register_hooks();

		if ( is_admin() ) {
			( new KCTS_Admin( $this->settings, $this->registries, $this->syncer, $this->logger, $this->scheduler ) )->register_hooks();
		}

		/**
		 * Fires once Kommercely Clinical Trials Sync has loaded. Add-ons should hook in here.
		 *
		 * @since 1.0.0
		 *
		 * @param KCTS_Plugin $plugin The plugin instance.
		 */
		do_action( 'kcts_loaded', $this );
	}

	/**
	 * Runs on plugin activation.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function activate() {
		$plugin = self::instance();

		( new KCTS_Post_Types( $plugin->settings ) )->register();
		flush_rewrite_rules();

		$plugin->scheduler->schedule();
	}

	/**
	 * Runs on plugin deactivation.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function deactivate() {
		self::instance()->scheduler->unschedule();
		flush_rewrite_rules();
	}
}
