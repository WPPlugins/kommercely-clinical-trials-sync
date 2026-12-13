<?php
/**
 * Plugin Name:       Kommercely Clinical Trials Sync
 * Description:       Sync your clinical trials from ClinicalTrials.gov into searchable trial pages that update and close themselves.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Awais Altaf
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kommercely-clinical-trials-sync
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

define( 'KCTS_VERSION', '1.0.0' );
define( 'KCTS_FILE', __FILE__ );
define( 'KCTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KCTS_URL', plugin_dir_url( __FILE__ ) );

require_once KCTS_DIR . 'includes/class-kcts-plugin.php';

/**
 * Returns the main plugin instance.
 *
 * @since 1.0.0
 *
 * @return KCTS_Plugin
 */
function kcts() {
	return KCTS_Plugin::instance();
}

register_activation_hook( __FILE__, array( 'KCTS_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'KCTS_Plugin', 'deactivate' ) );

kcts();
