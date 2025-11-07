<?php
/**
 * Settings Class
 *
 * Handles plugin settings using WordPress Settings API
 *
 * @package Limit_Login_Attempts
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class LLA_Settings
 */
class LLA_Settings {

	/**
	 * Settings option name
	 *
	 * @var string
	 */
	private $option_name = 'lla_settings';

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
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		// Register setting
		register_setting(
			'lla_settings_group',
			$this->option_name,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);

		// Add settings section
		add_settings_section(
			'lla_general_section',
			__( 'General Settings', 'limit-login-attempts' ),
			array( $this, 'render_general_section' ),
			'lla-settings'
		);

		// Add settings fields
		add_settings_field(
			'max_attempts',
			__( 'Max Login Attempts', 'limit-login-attempts' ),
			array( $this, 'render_max_attempts_field' ),
			'lla-settings',
			'lla_general_section'
		);

		add_settings_field(
			'lockout_duration',
			__( 'Lockout Duration (minutes)', 'limit-login-attempts' ),
			array( $this, 'render_lockout_duration_field' ),
			'lla-settings',
			'lla_general_section'
		);

		add_settings_field(
			'notify_admin',
			__( 'Email Notifications', 'limit-login-attempts' ),
			array( $this, 'render_notify_admin_field' ),
			'lla-settings',
			'lla_general_section'
		);

		add_settings_field(
			'admin_email',
			__( 'Admin Email', 'limit-login-attempts' ),
			array( $this, 'render_admin_email_field' ),
			'lla-settings',
			'lla_general_section'
		);
	}

	/**
	 * Render general section description
	 */
	public function render_general_section() {
		echo '<p>' . esc_html__( 'Configure the login attempt limits and lockout settings.', 'limit-login-attempts' ) . '</p>';
	}

	/**
	 * Render max attempts field
	 */
	public function render_max_attempts_field() {
		$settings = $this->lla_get_settings();
		?>
		<input 
			type="number" 
			name="<?php echo esc_attr( $this->option_name ); ?>[max_attempts]" 
			value="<?php echo esc_attr( $settings['max_attempts'] ); ?>" 
			min="1" 
			max="10" 
			class="small-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Number of failed login attempts before lockout (1-10).', 'limit-login-attempts' ); ?>
		</p>
		<?php
	}

	/**
	 * Render lockout duration field
	 */
	public function render_lockout_duration_field() {
		$settings = $this->lla_get_settings();
		?>
		<input 
			type="number" 
			name="<?php echo esc_attr( $this->option_name ); ?>[lockout_duration]" 
			value="<?php echo esc_attr( $settings['lockout_duration'] ); ?>" 
			min="1" 
			max="1440" 
			class="small-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Duration of lockout in minutes (1-1440).', 'limit-login-attempts' ); ?>
		</p>
		<?php
	}

	/**
	 * Render notify admin field
	 */
	public function render_notify_admin_field() {
		$settings = $this->lla_get_settings();
		?>
		<label>
			<input 
				type="checkbox" 
				name="<?php echo esc_attr( $this->option_name ); ?>[notify_admin]" 
				value="1" 
				<?php checked( $settings['notify_admin'], true ); ?>
			/>
			<?php esc_html_e( 'Send email notification when an IP is locked out more than 3 times in 24 hours', 'limit-login-attempts' ); ?>
		</label>
		<?php
	}

	/**
	 * Render admin email field
	 */
	public function render_admin_email_field() {
		$settings = $this->lla_get_settings();
		?>
		<input 
			type="email" 
			name="<?php echo esc_attr( $this->option_name ); ?>[admin_email]" 
			value="<?php echo esc_attr( $settings['admin_email'] ); ?>" 
			class="regular-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Email address to receive security notifications.', 'limit-login-attempts' ); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize settings
	 *
	 * @param array $input Input settings
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Sanitize max attempts
		if ( isset( $input['max_attempts'] ) ) {
			$sanitized['max_attempts'] = absint( $input['max_attempts'] );
			$sanitized['max_attempts'] = max( 1, min( 10, $sanitized['max_attempts'] ) );
		}

		// Sanitize lockout duration
		if ( isset( $input['lockout_duration'] ) ) {
			$sanitized['lockout_duration'] = absint( $input['lockout_duration'] );
			$sanitized['lockout_duration'] = max( 1, min( 1440, $sanitized['lockout_duration'] ) );
		}

		// Sanitize notify admin
		$sanitized['notify_admin'] = isset( $input['notify_admin'] ) ? true : false;

		// Sanitize admin email
		if ( isset( $input['admin_email'] ) ) {
			$sanitized['admin_email'] = sanitize_email( $input['admin_email'] );
		}

		return $sanitized;
	}

	/**
	 * Get settings with defaults
	 *
	 * @return array
	 */
	public function lla_get_settings() {
		$defaults = array(
			'max_attempts'      => 3,
			'lockout_duration'  => 15,
			'notify_admin'      => false,
			'admin_email'       => get_option( 'admin_email' ),
		);

		$settings = get_option( $this->option_name, $defaults );
		return wp_parse_args( $settings, $defaults );
	}
}
