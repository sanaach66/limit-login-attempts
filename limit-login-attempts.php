<?php
/**
 * Plugin Name: Limit Login Attempts
 * Plugin URI: https://devsanaa.com/
 * Description: Enhance WordPress login security by limiting the number of failed login attempts. Blocks users temporarily after exceeding a configurable number of failed login attempts.
 * Version: 1.0.0
 * Author: Sana Ullah
 * Author URI: https://devsanaa.com/
 * Text Domain: limit-login-attempts
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'LLA_VERSION', '1.0.0' );
define( 'LLA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LLA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LLA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 */
class Limit_Login_Attempts {

	/**
	 * Single instance of the class
	 *
	 * @var Limit_Login_Attempts
	 */
	private static $instance = null;

	/**
	 * Lockout handler instance
	 *
	 * @var LLA_Lockout_Handler
	 */
	public $lockout_handler;

	/**
	 * Settings instance
	 *
	 * @var LLA_Settings
	 */
	public $settings;

	/**
	 * Admin instance
	 *
	 * @var LLA_Admin
	 */
	public $admin;

	/**
	 * Get single instance of the class
	 *
	 * @return Limit_Login_Attempts
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->includes();
		$this->init();
		$this->hooks();
	}

	/**
	 * Include required files
	 */
	private function includes() {
		require_once LLA_PLUGIN_DIR . 'includes/class-lla-lockout-handler.php';
		require_once LLA_PLUGIN_DIR . 'includes/class-lla-settings.php';
		
		if ( is_admin() ) {
			require_once LLA_PLUGIN_DIR . 'includes/class-lla-admin.php';
		}
	}

	/**
	 * Initialize plugin components
	 */
	private function init() {
		$this->lockout_handler = new LLA_Lockout_Handler();
		$this->settings        = new LLA_Settings();
		
		if ( is_admin() ) {
			$this->admin = new LLA_Admin();
		}
	}

	/**
	 * Setup hooks
	 */
	private function hooks() {
		// Activation and deactivation hooks
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
		
		// Load text domain
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Plugin activation
	 */
	public function activate() {
		// Set default options
		$defaults = array(
			'max_attempts'      => 3,
			'lockout_duration'  => 15,
			'notify_admin'      => false,
			'admin_email'       => get_option( 'admin_email' ),
		);
		
		if ( ! get_option( 'lla_settings' ) ) {
			add_option( 'lla_settings', $defaults );
		}
		
		// Clear any existing lockouts on activation
		delete_option( 'lla_lockouts' );
	}

	/**
	 * Plugin deactivation
	 */
	public function deactivate() {
		// Clear all lockouts on deactivation
		delete_option( 'lla_lockouts' );
		
		// Clear all transients
		global $wpdb;
		$wpdb->query(
			"DELETE FROM {$wpdb->options} 
			WHERE option_name LIKE '_transient_lla_%' 
			OR option_name LIKE '_transient_timeout_lla_%'"
		);
	}

	/**
	 * Load plugin text domain
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'limit-login-attempts',
			false,
			dirname( LLA_PLUGIN_BASENAME ) . '/languages'
		);
	}
}

/**
 * Initialize the plugin
 *
 * @return Limit_Login_Attempts
 */
function lla_init() {
	return Limit_Login_Attempts::get_instance();
}

// Start the plugin
lla_init();
