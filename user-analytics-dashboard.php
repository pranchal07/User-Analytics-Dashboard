<?php
/**
 * Plugin Name: User Analytics Dashboard
 * Plugin URI: https://github.com/yourusername/user-analytics-dashboard
 * Description: Track and display user login/logout analytics with IP addresses and timestamps
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: user-analytics-dashboard
 * Domain Path: /languages
 * Requires at least: 5.9
 * Requires PHP: 8.0
 *
 * @package UserAnalyticsDashboard
 */

defined( 'ABSPATH' ) || exit;

// Define plugin constants
define( 'UAD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UAD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'UAD_PLUGIN_FILE', __FILE__ );
define( 'UAD_VERSION', '1.0.0' );

/**
 * Load plugin classes
 */
require_once UAD_PLUGIN_DIR . 'includes/class-db.php';
require_once UAD_PLUGIN_DIR . 'includes/class-tracker.php';
require_once UAD_PLUGIN_DIR . 'includes/class-admin-page.php';

/**
 * Initialize plugin
 */
function uad_init() {
	// Initialize tracker
	new \UserAnalyticsDashboard\Tracker();
	
	// Initialize admin page (only in admin context)
	if ( is_admin() ) {
		new \UserAnalyticsDashboard\AdminPage();
	}
}
add_action( 'plugins_loaded', 'uad_init' );

/**
 * Plugin activation hook
 */
register_activation_hook( UAD_PLUGIN_FILE, function() {
	\UserAnalyticsDashboard\DB::create_table();
} );

/**
 * Plugin deactivation hook
 */
register_deactivation_hook( UAD_PLUGIN_FILE, function() {
	// Cleanup if needed (optional)
	// You can choose to keep the data or delete it
} );
