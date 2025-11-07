<?php
/**
 * Admin Class
 *
 * Handles admin interface and dashboard functionality
 *
 * @package Limit_Login_Attempts
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class LLA_Admin
 */
class LLA_Admin {

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->hooks();
	}

	/**
	 * Setup hooks
	 */
	private function hooks() {
		// Add admin menu
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		
		// Enqueue admin assets
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		
		// Handle AJAX requests
		add_action( 'wp_ajax_lla_reset_lockout', array( $this, 'ajax_reset_lockout' ) );
		add_action( 'wp_ajax_lla_reset_all_lockouts', array( $this, 'ajax_reset_all_lockouts' ) );
		
		// Add settings link on plugins page
		add_filter( 'plugin_action_links_' . LLA_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_options_page(
			__( 'Limit Login Attempts', 'limit-login-attempts' ),
			__( 'Limit Login Attempts', 'limit-login-attempts' ),
			'manage_options',
			'limit-login-attempts',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load on our settings page
		if ( 'settings_page_limit-login-attempts' !== $hook ) {
			return;
		}

		// Enqueue CSS
		wp_enqueue_style(
			'lla-admin-css',
			LLA_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			LLA_VERSION
		);

		// Enqueue JS
		wp_enqueue_script(
			'lla-admin-js',
			LLA_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			LLA_VERSION,
			true
		);

		// Localize script
		wp_localize_script(
			'lla-admin-js',
			'llaAdmin',
			array(
				'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
				'nonce'                => wp_create_nonce( 'lla_admin_nonce' ),
				'confirmResetAll'      => __( 'Are you sure you want to reset all lockouts?', 'limit-login-attempts' ),
				'confirmResetSingle'   => __( 'Are you sure you want to reset this lockout?', 'limit-login-attempts' ),
				'resetSuccess'         => __( 'Lockout reset successfully.', 'limit-login-attempts' ),
				'resetAllSuccess'      => __( 'All lockouts reset successfully.', 'limit-login-attempts' ),
				'resetError'           => __( 'Error resetting lockout. Please try again.', 'limit-login-attempts' ),
			)
		);
	}

	/**
	 * Render admin page
	 */
	public function render_admin_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'limit-login-attempts' ) );
		}

		// Get lockout handler
		$lockout_handler = Limit_Login_Attempts::get_instance()->lockout_handler;
		$active_lockouts = $lockout_handler->lla_get_all_lockouts();
		?>
		<div class="wrap lla-admin-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<div class="lla-admin-content">
				<!-- Settings Section -->
				<div class="lla-settings-section">
					<h2><?php esc_html_e( 'Settings', 'limit-login-attempts' ); ?></h2>
					<form method="post" action="options.php">
						<?php
						settings_fields( 'lla_settings_group' );
						do_settings_sections( 'lla-settings' );
						submit_button();
						?>
					</form>
				</div>

				<!-- Active Lockouts Section -->
				<div class="lla-lockouts-section">
					<div class="lla-section-header">
						<h2><?php esc_html_e( 'Active Lockouts', 'limit-login-attempts' ); ?></h2>
						<?php if ( ! empty( $active_lockouts ) ) : ?>
							<button type="button" class="button button-secondary lla-reset-all-btn">
								<?php esc_html_e( 'Reset All Lockouts', 'limit-login-attempts' ); ?>
							</button>
						<?php endif; ?>
					</div>

					<div id="lla-lockouts-container">
						<?php $this->render_lockouts_table( $active_lockouts ); ?>
					</div>
				</div>

				<!-- Statistics Section -->
				<div class="lla-stats-section">
					<h2><?php esc_html_e( 'Statistics', 'limit-login-attempts' ); ?></h2>
					<div class="lla-stats-grid">
						<div class="lla-stat-box">
							<div class="lla-stat-value"><?php echo esc_html( count( $active_lockouts ) ); ?></div>
							<div class="lla-stat-label"><?php esc_html_e( 'Active Lockouts', 'limit-login-attempts' ); ?></div>
						</div>
						<div class="lla-stat-box">
							<div class="lla-stat-value"><?php echo esc_html( $this->lla_get_total_lockouts() ); ?></div>
							<div class="lla-stat-label"><?php esc_html_e( 'Total Lockouts (All Time)', 'limit-login-attempts' ); ?></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render lockouts table
	 *
	 * @param array $lockouts Active lockouts
	 */
	private function render_lockouts_table( $lockouts ) {
		if ( empty( $lockouts ) ) {
			?>
			<div class="lla-no-lockouts">
				<p><?php esc_html_e( 'No active lockouts at this time.', 'limit-login-attempts' ); ?></p>
			</div>
			<?php
			return;
		}

		$current_time = current_time( 'timestamp' );
		?>
		<table class="wp-list-table widefat fixed striped lla-lockouts-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'IP Address', 'limit-login-attempts' ); ?></th>
					<th><?php esc_html_e( 'Username', 'limit-login-attempts' ); ?></th>
					<th><?php esc_html_e( 'Failed Attempts', 'limit-login-attempts' ); ?></th>
					<th><?php esc_html_e( 'Locked At', 'limit-login-attempts' ); ?></th>
					<th><?php esc_html_e( 'Expires In', 'limit-login-attempts' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'limit-login-attempts' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $lockouts as $ip => $data ) : ?>
					<tr data-ip="<?php echo esc_attr( $ip ); ?>">
						<td><strong><?php echo esc_html( $data['ip'] ); ?></strong></td>
						<td><?php echo esc_html( $data['username'] ); ?></td>
						<td><?php echo esc_html( $data['attempts'] ); ?></td>
						<td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $data['time'] ) ); ?></td>
						<td>
							<?php
							$remaining = $data['expires'] - $current_time;
							if ( $remaining > 0 ) {
								$minutes = ceil( $remaining / MINUTE_IN_SECONDS );
								/* translators: %d: minutes */
								echo esc_html( sprintf( _n( '%d minute', '%d minutes', $minutes, 'limit-login-attempts' ), $minutes ) );
							} else {
								esc_html_e( 'Expired', 'limit-login-attempts' );
							}
							?>
						</td>
						<td>
							<button 
								type="button" 
								class="button button-small lla-reset-lockout-btn" 
								data-ip="<?php echo esc_attr( $ip ); ?>"
							>
								<?php esc_html_e( 'Reset', 'limit-login-attempts' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Get total lockouts count
	 *
	 * @return int
	 */
	private function lla_get_total_lockouts() {
		$total = get_option( 'lla_total_lockouts', 0 );
		
		// Update total if we have lockouts
		$lockouts = get_option( 'lla_lockouts', array() );
		if ( ! empty( $lockouts ) ) {
			$total = max( $total, count( $lockouts ) );
			update_option( 'lla_total_lockouts', $total );
		}
		
		return $total;
	}

	/**
	 * Handle AJAX reset lockout request
	 */
	public function ajax_reset_lockout() {
		// Verify nonce
		check_ajax_referer( 'lla_admin_nonce', 'nonce' );

		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'limit-login-attempts' ) ) );
		}

		// Get IP address
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';

		if ( empty( $ip ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid IP address.', 'limit-login-attempts' ) ) );
		}

		// Reset lockout
		$lockout_handler = Limit_Login_Attempts::get_instance()->lockout_handler;
		$lockout_handler->lla_reset_lockout( $ip );

		wp_send_json_success( array( 'message' => __( 'Lockout reset successfully.', 'limit-login-attempts' ) ) );
	}

	/**
	 * Handle AJAX reset all lockouts request
	 */
	public function ajax_reset_all_lockouts() {
		// Verify nonce
		check_ajax_referer( 'lla_admin_nonce', 'nonce' );

		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'limit-login-attempts' ) ) );
		}

		// Reset all lockouts
		$lockout_handler = Limit_Login_Attempts::get_instance()->lockout_handler;
		$lockout_handler->lla_reset_all_lockouts();

		wp_send_json_success( array( 'message' => __( 'All lockouts reset successfully.', 'limit-login-attempts' ) ) );
	}

	/**
	 * Add settings link on plugins page
	 *
	 * @param array $links Plugin action links
	 * @return array
	 */
	public function add_settings_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'options-general.php?page=limit-login-attempts' ),
			__( 'Settings', 'limit-login-attempts' )
		);

		array_unshift( $links, $settings_link );
		return $links;
	}
}
