<?php
/**
 * User event tracker
 *
 * @package UserAnalyticsDashboard
 */

namespace UserAnalyticsDashboard;

defined( 'ABSPATH' ) || exit;

/**
 * Tracker class
 *
 * Hooks into WordPress user events and records them
 */
class Tracker {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_login', [ $this, 'track_login' ], 10, 2 );
		add_action( 'wp_logout', [ $this, 'track_logout' ] );
	}

	/**
	 * Track user login event
	 *
	 * @param string   $user_login Username.
	 * @param \WP_User $user User object.
	 * @return void
	 */
	public function track_login( string $user_login, \WP_User $user ): void {
		$this->record_event( $user->ID, $user_login, 'login' );
	}

	/**
	 * Track user logout event
	 *
	 * @return void
	 */
	public function track_logout(): void {
		$user = wp_get_current_user();

		if ( $user instanceof \WP_User && $user->ID > 0 ) {
			$this->record_event( $user->ID, $user->user_login, 'logout' );
		}
	}

	/**
	 * Record analytics event
	 *
	 * @param int    $user_id User ID.
	 * @param string $username Username.
	 * @param string $action_type Event type (login/logout).
	 * @return void
	 */
	private function record_event( int $user_id, string $username, string $action_type ): void {
		$ip_address = $this->get_client_ip();
		$user_agent = sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' );
		$login_time = current_time( 'mysql' );

		$data = [
			'user_id'     => $user_id,
			'username'    => $username,
			'action_type' => $action_type,
			'login_time'  => $login_time,
			'ip_address'  => $ip_address,
			'user_agent'  => $user_agent,
		];

		DB::insert_record( $data );
	}

	/**
	 * Get client IP address
	 *
	 * Handles various server configurations and proxy scenarios
	 *
	 * @return string
	 */
	private function get_client_ip(): string {
		// Check for IP from shared internet
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( $_SERVER['HTTP_CLIENT_IP'] );
		}
		// Check for IP passed from proxy
		elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			// Handle multiple IPs (take the first one)
			$ips = array_map( 'trim', explode( ',', sanitize_text_field( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$ip  = reset( $ips );
		}
		// Regular IP
		else {
			$ip = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' );
		}

		// Validate IP format
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = 'unknown';
		}

		return $ip;
	}
}
