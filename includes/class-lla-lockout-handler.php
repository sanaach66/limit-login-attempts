<?php
/**
 * Lockout Handler Class
 *
 * Handles tracking failed login attempts and managing lockouts
 *
 * @package Limit_Login_Attempts
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class LLA_Lockout_Handler
 */
class LLA_Lockout_Handler {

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
		// Track failed login attempts
		add_action( 'wp_login_failed', array( $this, 'handle_failed_login' ) );
		
		// Check if user is locked out before authentication
		add_filter( 'authenticate', array( $this, 'check_lockout' ), 30, 3 );
		
		// Reset attempts on successful login
		add_action( 'wp_login', array( $this, 'handle_successful_login' ), 10, 2 );
		
		// Add remaining attempts message to login errors
		add_filter( 'login_errors', array( $this, 'add_remaining_attempts_message' ) );
	}

	/**
	 * Get user IP address
	 *
	 * @return string
	 */
	private function lla_get_ip_address() {
		$ip = '';
		
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		
		// Validate IP address
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return $ip;
		}
		
		return '0.0.0.0';
	}

	/**
	 * Get settings
	 *
	 * @return array
	 */
	private function lla_get_settings() {
		$defaults = array(
			'max_attempts'      => 3,
			'lockout_duration'  => 15,
			'notify_admin'      => false,
			'admin_email'       => get_option( 'admin_email' ),
		);
		
		$settings = get_option( 'lla_settings', $defaults );
		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Handle failed login attempt
	 *
	 * @param string $username Username or email used in login attempt
	 */
	public function handle_failed_login( $username ) {
		$ip       = $this->lla_get_ip_address();
		$settings = $this->lla_get_settings();
		
		// Get current attempts
		$attempts = $this->lla_get_attempts( $ip );
		$attempts++;
		
		// Store attempt count
		$this->lla_set_attempts( $ip, $attempts );
		
		// Store remaining attempts in transient for display
		$remaining = $settings['max_attempts'] - $attempts;
		if ( $remaining > 0 ) {
			set_transient( 'lla_remaining_' . md5( $ip ), $remaining, 60 );
		}
		
		// Check if lockout threshold reached
		if ( $attempts >= $settings['max_attempts'] ) {
			$this->lla_create_lockout( $ip, $username );
		}
	}

	/**
	 * Check if user is locked out
	 *
	 * @param WP_User|WP_Error|null $user     User object or error
	 * @param string                $username Username
	 * @param string                $password Password
	 * @return WP_User|WP_Error
	 */
	public function check_lockout( $user, $username, $password ) {
		// Skip if no username or password provided
		if ( empty( $username ) || empty( $password ) ) {
			return $user;
		}
		
		$ip = $this->lla_get_ip_address();
		
		// Check if IP is locked out
		if ( $this->lla_is_locked_out( $ip ) ) {
			$remaining = $this->lla_get_lockout_remaining_time( $ip );
			
			$error_message = sprintf(
				/* translators: %d: minutes remaining */
				__( 'Too many failed login attempts. Please try again in %d minutes.', 'limit-login-attempts' ),
				$remaining
			);
			
			return new WP_Error( 'lla_locked_out', $error_message );
		}
		
		return $user;
	}

	/**
	 * Handle successful login
	 *
	 * @param string  $username Username
	 * @param WP_User $user     User object
	 */
	public function handle_successful_login( $username, $user ) {
		$ip = $this->lla_get_ip_address();
		
		// Reset attempts on successful login
		$this->lla_reset_attempts( $ip );
	}

	/**
	 * Get attempt count for IP
	 *
	 * @param string $ip IP address
	 * @return int
	 */
	private function lla_get_attempts( $ip ) {
		$transient_key = 'lla_attempts_' . md5( $ip );
		$attempts      = get_transient( $transient_key );
		
		return $attempts ? (int) $attempts : 0;
	}

	/**
	 * Set attempt count for IP
	 *
	 * @param string $ip       IP address
	 * @param int    $attempts Attempt count
	 */
	private function lla_set_attempts( $ip, $attempts ) {
		$settings      = $this->lla_get_settings();
		$transient_key = 'lla_attempts_' . md5( $ip );
		
		// Store attempts for lockout duration
		set_transient( $transient_key, $attempts, $settings['lockout_duration'] * MINUTE_IN_SECONDS );
	}

	/**
	 * Reset attempts for IP
	 *
	 * @param string $ip IP address
	 */
	private function lla_reset_attempts( $ip ) {
		$transient_key = 'lla_attempts_' . md5( $ip );
		delete_transient( $transient_key );
	}

	/**
	 * Create lockout for IP
	 *
	 * @param string $ip       IP address
	 * @param string $username Username
	 */
	private function lla_create_lockout( $ip, $username ) {
		$settings = $this->lla_get_settings();
		
		// Get existing lockouts
		$lockouts = get_option( 'lla_lockouts', array() );
		
		// Add new lockout
		$lockout_data = array(
			'ip'         => $ip,
			'username'   => sanitize_text_field( $username ),
			'time'       => current_time( 'timestamp' ),
			'expires'    => current_time( 'timestamp' ) + ( $settings['lockout_duration'] * MINUTE_IN_SECONDS ),
			'attempts'   => $this->lla_get_attempts( $ip ),
		);
		
		$lockouts[ $ip ] = $lockout_data;
		update_option( 'lla_lockouts', $lockouts );
		
		// Set lockout transient
		$transient_key = 'lla_lockout_' . md5( $ip );
		set_transient( $transient_key, true, $settings['lockout_duration'] * MINUTE_IN_SECONDS );
		
		// Track lockout count for email notification
		$this->lla_track_lockout_count( $ip );
		
		// Send admin notification if enabled
		if ( $settings['notify_admin'] ) {
			$this->lla_maybe_send_admin_notification( $ip, $username );
		}
	}

	/**
	 * Check if IP is locked out
	 *
	 * @param string $ip IP address
	 * @return bool
	 */
	public function lla_is_locked_out( $ip ) {
		$transient_key = 'lla_lockout_' . md5( $ip );
		return (bool) get_transient( $transient_key );
	}

	/**
	 * Get remaining lockout time in minutes
	 *
	 * @param string $ip IP address
	 * @return int
	 */
	private function lla_get_lockout_remaining_time( $ip ) {
		$lockouts = get_option( 'lla_lockouts', array() );
		
		if ( isset( $lockouts[ $ip ] ) ) {
			$expires   = $lockouts[ $ip ]['expires'];
			$remaining = $expires - current_time( 'timestamp' );
			
			if ( $remaining > 0 ) {
				return ceil( $remaining / MINUTE_IN_SECONDS );
			}
		}
		
		return 0;
	}

	/**
	 * Track lockout count for IP in 24 hours
	 *
	 * @param string $ip IP address
	 */
	private function lla_track_lockout_count( $ip ) {
		$transient_key = 'lla_lockout_count_' . md5( $ip );
		$count         = get_transient( $transient_key );
		$count         = $count ? (int) $count + 1 : 1;
		
		// Store count for 24 hours
		set_transient( $transient_key, $count, DAY_IN_SECONDS );
	}

	/**
	 * Get lockout count for IP in 24 hours
	 *
	 * @param string $ip IP address
	 * @return int
	 */
	private function lla_get_lockout_count( $ip ) {
		$transient_key = 'lla_lockout_count_' . md5( $ip );
		$count         = get_transient( $transient_key );
		
		return $count ? (int) $count : 0;
	}

	/**
	 * Maybe send admin notification
	 *
	 * @param string $ip       IP address
	 * @param string $username Username
	 */
	private function lla_maybe_send_admin_notification( $ip, $username ) {
		$lockout_count = $this->lla_get_lockout_count( $ip );
		
		// Send email if IP has been locked out more than 3 times in 24 hours
		if ( $lockout_count > 3 ) {
			$settings = $this->lla_get_settings();
			$to       = $settings['admin_email'];
			$subject  = sprintf(
				/* translators: %s: site name */
				__( '[%s] Multiple Failed Login Attempts Detected', 'limit-login-attempts' ),
				get_bloginfo( 'name' )
			);
			
			$message = sprintf(
				/* translators: 1: IP address, 2: lockout count, 3: username */
				__( "Security Alert:\n\nIP Address: %1\$s\nLockout Count (24h): %2\$d\nLast Username Attempted: %3\$s\n\nThis IP has been locked out multiple times. Please review your site's security.", 'limit-login-attempts' ),
				$ip,
				$lockout_count,
				$username
			);
			
			wp_mail( $to, $subject, $message );
		}
	}

	/**
	 * Get all active lockouts
	 *
	 * @return array
	 */
	public function lla_get_all_lockouts() {
		$lockouts        = get_option( 'lla_lockouts', array() );
		$active_lockouts = array();
		$current_time    = current_time( 'timestamp' );
		
		foreach ( $lockouts as $ip => $data ) {
			if ( $data['expires'] > $current_time ) {
				$active_lockouts[ $ip ] = $data;
			}
		}
		
		return $active_lockouts;
	}

	/**
	 * Reset lockout for specific IP
	 *
	 * @param string $ip IP address
	 */
	public function lla_reset_lockout( $ip ) {
		// Remove from lockouts array
		$lockouts = get_option( 'lla_lockouts', array() );
		if ( isset( $lockouts[ $ip ] ) ) {
			unset( $lockouts[ $ip ] );
			update_option( 'lla_lockouts', $lockouts );
		}
		
		// Delete transients
		$transient_key = 'lla_lockout_' . md5( $ip );
		delete_transient( $transient_key );
		
		$this->lla_reset_attempts( $ip );
	}

	/**
	 * Reset all lockouts
	 */
	public function lla_reset_all_lockouts() {
		// Clear lockouts option
		delete_option( 'lla_lockouts' );
		
		// Clear all related transients
		global $wpdb;
		$wpdb->query(
			"DELETE FROM {$wpdb->options} 
			WHERE option_name LIKE '_transient_lla_%' 
			OR option_name LIKE '_transient_timeout_lla_%'"
		);
	}

	/**
	 * Add remaining attempts message to login errors
	 *
	 * @param string $error Login error message
	 * @return string
	 */
	public function add_remaining_attempts_message( $error ) {
		$ip = $this->lla_get_ip_address();
		
		// Check if user is locked out
		if ( $this->lla_is_locked_out( $ip ) ) {
			// Don't add remaining attempts message if already locked out
			return $error;
		}
		
		// Get remaining attempts from transient
		$remaining = get_transient( 'lla_remaining_' . md5( $ip ) );
		
		if ( $remaining !== false && $remaining > 0 ) {
			// Delete the transient after reading
			delete_transient( 'lla_remaining_' . md5( $ip ) );
			
			// Add remaining attempts message
			$attempts_message = sprintf(
				/* translators: %d: remaining attempts */
				_n(
					'<strong>Warning:</strong> You have %d attempt remaining.',
					'<strong>Warning:</strong> You have %d attempts remaining.',
					$remaining,
					'limit-login-attempts'
				),
				$remaining
			);
			
			// Append to existing error or create new one
			if ( ! empty( $error ) ) {
				$error .= '<br><br>' . $attempts_message;
			} else {
				$error = $attempts_message;
			}
		}
		
		return $error;
	}
}
