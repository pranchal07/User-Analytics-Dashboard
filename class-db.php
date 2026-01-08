<?php
/**
 * Database handler for User Analytics
 *
 * @package UserAnalyticsDashboard
 */

namespace UserAnalyticsDashboard;

defined( 'ABSPATH' ) || exit;

/**
 * Database class
 *
 * Handles creation and management of custom analytics table
 */
class DB {

	/**
	 * Get table name
	 *
	 * @return string
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'user_analytics';
	}

	/**
	 * Create analytics table on plugin activation
	 *
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			username VARCHAR(255) NOT NULL,
			action_type VARCHAR(20) NOT NULL DEFAULT 'login',
			login_time DATETIME NOT NULL,
			ip_address VARCHAR(45) DEFAULT NULL,
			user_agent VARCHAR(255) DEFAULT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			INDEX user_id_idx (user_id),
			INDEX action_type_idx (action_type),
			INDEX login_time_idx (login_time),
			INDEX created_at_idx (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Get all analytics records with optional filters
	 *
	 * @param array $args Query arguments (limit, offset, orderby, order).
	 * @return array
	 */
	public static function get_records( array $args = [] ): array {
		global $wpdb;

		$defaults = [
			'limit'   => 50,
			'offset'  => 0,
			'orderby' => 'login_time',
			'order'   => 'DESC',
		];

		$args = wp_parse_args( $args, $defaults );

		// Sanitize sorting parameters
		$allowed_columns = [ 'id', 'user_id', 'username', 'action_type', 'login_time', 'ip_address', 'created_at' ];
		$orderby         = in_array( $args['orderby'], $allowed_columns, true ) ? $args['orderby'] : 'login_time';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		$table_name = self::get_table_name();
		$limit      = (int) $args['limit'];
		$offset     = (int) $args['offset'];

		$query = $wpdb->prepare(
			"SELECT * FROM $table_name ORDER BY $orderby $order LIMIT %d OFFSET %d",
			$limit,
			$offset
		);

		return $wpdb->get_results( $query );
	}

	/**
	 * Get total records count
	 *
	 * @return int
	 */
	public static function get_total_count(): int {
		global $wpdb;

		$table_name = self::get_table_name();
		$count      = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );

		return (int) $count;
	}

	/**
	 * Insert a new analytics record
	 *
	 * @param array $data Record data.
	 * @return int|false
	 */
	public static function insert_record( array $data ) {
		global $wpdb;

		$table_name = self::get_table_name();

		// Prepare data for insertion
		$insert_data = [
			'user_id'     => (int) $data['user_id'],
			'username'    => sanitize_text_field( $data['username'] ),
			'action_type' => sanitize_text_field( $data['action_type'] ),
			'login_time'  => sanitize_text_field( $data['login_time'] ),
			'ip_address'  => sanitize_text_field( $data['ip_address'] ),
			'user_agent'  => isset( $data['user_agent'] ) ? sanitize_text_field( $data['user_agent'] ) : '',
		];

		// Define data types
		$format = [ '%d', '%s', '%s', '%s', '%s', '%s' ];

		return $wpdb->insert( $table_name, $insert_data, $format );
	}

	/**
	 * Delete records older than specified days
	 *
	 * @param int $days Number of days to retain.
	 * @return int|false
	 */
	public static function delete_old_records( int $days = 90 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$date       = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $days * DAY_IN_SECONDS ) );

		return $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM $table_name WHERE created_at < %s",
				$date
			)
		);
	}
}
