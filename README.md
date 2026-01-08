# User Analytics Dashboard

A production-ready WordPress plugin that tracks and displays comprehensive user login/logout analytics with IP addresses and timestamps.

## Features

- **Real-time Tracking**: Automatically captures user login and logout events
- **Detailed Analytics**: Records username, action type, timestamp, and IP address for each event
- **Admin Dashboard**: Beautiful, paginated dashboard to view all user activities
- **Security First**: Implements WordPress security best practices:
  - Input sanitization on all data
  - Output escaping on all display
  - Capability checks (admin-only access)
  - SQL injection prevention with prepared statements
- **Performance Optimized**: Database table with strategic indexes for fast queries
- **WordPress Coding Standards**: 100% WPCS compliant code
- **PHP 8+ Compatible**: Modern PHP syntax with type declarations
- **Dark Mode Support**: Admin dashboard adapts to system dark mode preference

## Installation

1. Download or clone this plugin to your WordPress plugins directory:
   ```
   wp-content/plugins/user-analytics-dashboard/
   ```

2. Navigate to **Plugins** in your WordPress admin dashboard

3. Find "User Analytics Dashboard" and click **Activate**

4. The plugin will automatically create the necessary database table

5. Go to **User Analytics** in the left admin menu to view the dashboard

## Database Schema

The plugin creates a custom table with the following structure:

```sql
wp_user_analytics
├── id (Primary Key)
├── user_id (User ID)
├── username (Username)
├── action_type (login/logout)
├── login_time (Timestamp)
├── ip_address (Client IP)
├── user_agent (Browser info)
└── created_at (Record creation time)
```

**Indexed columns** for optimal performance:
- user_id
- action_type
- login_time
- created_at

## How Data is Tracked

### Login Events
Triggered by the `wp_login` WordPress hook:
- Captures user ID and username
- Records current timestamp
- Extracts client IP address (handles proxy scenarios)
- Stores user agent string

### Logout Events
Triggered by the `wp_logout` WordPress hook:
- Records logout action for the current user
- Captures same metadata as login events

### IP Address Detection
The plugin intelligently detects client IP addresses:
- Direct connection: `REMOTE_ADDR`
- Shared internet: `HTTP_CLIENT_IP`
- Proxy/Load balancer: `HTTP_X_FORWARDED_FOR` (first IP)
- Validation: IP format verification using PHP filters
- Fallback: "unknown" for invalid IPs

## Admin Dashboard Features

### Analytics View
- Paginated table (50 records per page)
- Shows: Username | Action | Time | IP Address
- Total event count at the top
- Sortable and filterable data

### Security
- Administrator-only access
- Nonce verification on all forms
- Proper capability checks
- Safe output escaping

### User Experience
- Responsive design (mobile-friendly)
- Dark mode support
- Clean, WordPress-standard UI
- Action badges for visual distinction
- Timezone-aware timestamp display

## Code Structure

```
user-analytics-dashboard/
├── user-analytics-dashboard.php    # Main plugin file (initialization)
├── includes/
│   ├── class-db.php                # Database operations
│   ├── class-tracker.php           # Event tracking hooks
│   └── class-admin-page.php        # Admin dashboard UI
├── assets/
│   └── admin.css                   # Dashboard styling
└── README.md                       # Documentation
```

### Class Overview

**DB Class** (`class-db.php`)
- `create_table()` - Creates custom analytics table
- `get_records()` - Retrieves analytics records with pagination
- `get_total_count()` - Gets total records count
- `insert_record()` - Safely inserts new analytics event
- `delete_old_records()` - Maintenance for old data

**Tracker Class** (`class-tracker.php`)
- `track_login()` - Hooks into wp_login event
- `track_logout()` - Hooks into wp_logout event
- `record_event()` - Core event recording logic
- `get_client_ip()` - Intelligent IP detection

**AdminPage Class** (`class-admin-page.php`)
- `register_menu()` - Creates admin menu item
- `render_dashboard()` - Generates dashboard HTML
- `enqueue_assets()` - Loads CSS/JS
- `render_pagination()` - Handles pagination UI
- `format_datetime()` - Timezone-aware date formatting

## Security Considerations

### Input Security
- `sanitize_text_field()` on all user data
- IP validation with `filter_var()`
- Prepared statements via `$wpdb->prepare()`

### Output Security
- `esc_html()` for all displayed text
- `esc_url()` for all links
- `esc_attr()` for HTML attributes

### Access Control
- `current_user_can('manage_options')` checks
- Admin-only menu registration
- Capability verification on page load

### Data Integrity
- Type declarations (PHP 8+)
- Database indexes on frequently queried columns
- Proper charset and collation handling

## Performance Notes

- **Database Indexes**: Strategic indexes on user_id, action_type, login_time, and created_at
- **Pagination**: Default 50 records per page to prevent memory issues
- **Query Optimization**: Uses efficient SELECT queries with LIMIT/OFFSET
- **Lazy Loading**: Admin styles only load on plugin page

## Maintenance

### Data Retention
The plugin stores data indefinitely by default. For maintenance, you can:

1. Manually delete old records via direct database access
2. Use the `delete_old_records()` method programmatically:
   ```php
   \UserAnalyticsDashboard\DB::delete_old_records( 90 ); // Keep last 90 days
   ```

### Uninstallation
The plugin does NOT delete the analytics table on deactivation (data preservation). To remove all data:
1. Deactivate the plugin
2. Connect to WordPress database
3. Run: `DROP TABLE wp_user_analytics;`

## Compatibility

- **WordPress**: 5.9+
- **PHP**: 8.0+
- **MySQL**: 5.7+
- **Browsers**: All modern browsers with dark mode support

## WordPress Coding Standards

This plugin follows [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/):

✓ PSR-4 autoloading (namespaced classes)
✓ Type declarations
✓ Proper hook usage
✓ Security best practices
✓ Documentation standards
✓ WPCS compliant formatting

## Troubleshooting

**"Permission denied" error on plugin page**
- Ensure you're logged in as an Administrator
- Check user role in wp_usermeta table

**No data appearing in dashboard**
- Ensure plugin is activated
- Test by logging in/out of WordPress
- Check database table exists: `wp_user_analytics`

**IP addresses showing as "unknown"**
- May occur with reverse proxies or unusual configurations
- Check server's `$_SERVER` superglobal configuration

## Development Notes

### Adding Custom Hooks
The plugin can be extended with custom hooks. To add your own:

```php
do_action( 'uad_before_record_event', $user_id, $action_type );
do_action( 'uad_after_record_event', $record_id );
```

### Extending the Dashboard
To add custom columns or filters, hook into the admin page rendering:

```php
add_filter( 'uad_dashboard_columns', function( $columns ) {
    $columns['custom_column'] = 'Custom Header';
    return $columns;
});
```

## License

This plugin is licensed under the GPL v2 or later. See [LICENSE](LICENSE) for details.

## Author

Created as a production-ready plugin example demonstrating:
- Enterprise WordPress development practices
- Security-first approach
- Clean code architecture
- User experience focus

## Support

For issues, feature requests, or questions:
1. Check the Troubleshooting section above
2. Review the inline code documentation
3. Check WordPress plugin standards for custom modifications

---

**Version**: 1.0.0  
**Last Updated**: January 2026  
**Status**: Production Ready ✓
