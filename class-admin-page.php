<?php
/**
 * Admin dashboard page
 *
 * @package UserAnalyticsDashboard
 */

namespace UserAnalyticsDashboard;

defined( 'ABSPATH' ) || exit;

/**
 * Admin Page class
 *
 * Creates the admin dashboard and handles display of analytics
 */
class AdminPage {

	/**
	 * Menu page hook suffix
	 *
	 * @var string
	 */
	private string $menu_hook;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Register admin menu
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$this->menu_hook = add_menu_page(
			'User Analytics',
			'User Analytics',
			'manage_options',
			'user-analytics-dashboard',
			[ $this, 'render_dashboard' ],
			'dashicons-chart-line',
			25
		);
	}

	/**
	 * Enqueue CSS and JavaScript
	 *
	 * @param string $hook Current page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		if ( $hook !== $this->menu_hook ) {
			return;
		}

		wp_enqueue_style(
			'uad-admin-style',
			UAD_PLUGIN_URL . 'assets/admin.css',
			[],
			UAD_VERSION
		);
	}

	/**
	 * Render the dashboard page
	 *
	 * @return void
	 */
	public function render_dashboard(): void {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'user-analytics-dashboard' ) );
		}

		// Get pagination parameters
		$paged   = isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1;
		$paged   = max( 1, $paged );
		$limit   = 50;
		$offset  = ( $paged - 1 ) * $limit;

		// Fetch records and total count
		$records = DB::get_records(
			[
				'limit'   => $limit,
				'offset'  => $offset,
				'orderby' => 'login_time',
				'order'   => 'DESC',
			]
		);
		$total   = DB::get_total_count();
		$pages   = ceil( $total / $limit );

		?>
		<div class="wrap uad-dashboard">
			<h1><?php esc_html_e( 'User Analytics Dashboard', 'user-analytics-dashboard' ); ?></h1>
			
			<div class="uad-stats">
				<div class="uad-stat-card">
					<div class="uad-stat-value"><?php echo esc_html( $total ); ?></div>
					<div class="uad-stat-label"><?php esc_html_e( 'Total Events', 'user-analytics-dashboard' ); ?></div>
				</div>
			</div>

			<?php if ( empty( $records ) ) : ?>
				<div class="notice notice-info">
					<p><?php esc_html_e( 'No analytics data available yet. Events will be tracked when users log in and out.', 'user-analytics-dashboard' ); ?></p>
				</div>
			<?php else : ?>
				<table class="wp-list-table widefat striped uad-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Username', 'user-analytics-dashboard' ); ?></th>
							<th><?php esc_html_e( 'Action', 'user-analytics-dashboard' ); ?></th>
							<th><?php esc_html_e( 'Time', 'user-analytics-dashboard' ); ?></th>
							<th><?php esc_html_e( 'IP Address', 'user-analytics-dashboard' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $records as $record ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $record->username ); ?></strong>
								</td>
								<td>
									<span class="uad-badge uad-badge-<?php echo esc_attr( $record->action_type ); ?>">
										<?php echo esc_html( ucfirst( $record->action_type ) ); ?>
									</span>
								</td>
								<td>
									<?php echo esc_html( $this->format_datetime( $record->login_time ) ); ?>
								</td>
								<td>
									<code><?php echo esc_html( $record->ip_address ); ?></code>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php $this->render_pagination( $paged, $pages ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render pagination
	 *
	 * @param int $current Current page.
	 * @param int $total Total pages.
	 * @return void
	 */
	private function render_pagination( int $current, int $total ): void {
		if ( $total <= 1 ) {
			return;
		}

		echo '<div class="tablenav"><div class="tablenav-pages">';
		echo '<span class="displaying-num">';
		printf(
			/* translators: %d: total pages */
			esc_html__( 'Page %1$d of %2$d', 'user-analytics-dashboard' ),
			$current,
			$total
		);
		echo '</span>';

		$page_links = [];

		// Previous page link
		if ( $current > 1 ) {
			$page_links[] = sprintf(
				'<a class="prev-page" href="%s"><span aria-hidden="true">«</span> %s</a>',
				esc_url( admin_url( 'admin.php?page=user-analytics-dashboard&paged=' . ( $current - 1 ) ) ),
				esc_html__( 'Previous', 'user-analytics-dashboard' )
			);
		}

		// Page number links
		for ( $i = 1; $i <= $total; $i++ ) {
			if ( $i === $current ) {
				$page_links[] = sprintf(
					'<span class="page-numbers current"><span>%d</span></span>',
					$i
				);
			} else {
				$page_links[] = sprintf(
					'<a class="page-numbers" href="%s">%d</a>',
					esc_url( admin_url( 'admin.php?page=user-analytics-dashboard&paged=' . $i ) ),
					$i
				);
			}
		}

		// Next page link
		if ( $current < $total ) {
			$page_links[] = sprintf(
				'<a class="next-page" href="%s">%s <span aria-hidden="true">»</span></a>',
				esc_url( admin_url( 'admin.php?page=user-analytics-dashboard&paged=' . ( $current + 1 ) ) ),
				esc_html__( 'Next', 'user-analytics-dashboard' )
			);
		}

		echo implode( ' ', $page_links );
		echo '</div></div>';
	}

	/**
	 * Format datetime for display
	 *
	 * @param string $datetime DateTime string from database.
	 * @return string
	 */
	private function format_datetime( string $datetime ): string {
		$timestamp = strtotime( $datetime );
		if ( ! $timestamp ) {
			return '';
		}

		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}
}
