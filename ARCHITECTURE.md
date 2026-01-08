# User Analytics Dashboard - Architecture & Flow

## PLUGIN ARCHITECTURE

```
┌─────────────────────────────────────────────────────────────────┐
│                    WORDPRESS ENVIRONMENT                         │
│                                                                   │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │            user-analytics-dashboard.php                    │ │
│  │  (Main Plugin Entry Point - Initialization & Constants)    │ │
│  └─────────────────┬────────────────────────────────────────┘ │
│                    │                                            │
│        ┌───────────┼───────────┬───────────┐                  │
│        │           │           │           │                  │
│        ▼           ▼           ▼           ▼                  │
│  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐        │
│  │ class-   │ │ class-   │ │ class-   │ │ hooks.   │        │
│  │ db.php   │ │tracker.  │ │admin-    │ │php       │        │
│  │          │ │php       │ │page.php  │ │(optional)│        │
│  └──────────┘ └──────────┘ └──────────┘ └──────────┘        │
│                                                                │
└─────────────────────────────────────────────────────────────────┘
```

## CLASS STRUCTURE

### 1. DB Class (Database Handler)
```
DB (Static Methods)
├── get_table_name()
├── create_table()
├── get_records(args)
│   ├── limit
│   ├── offset
│   ├── orderby
│   └── order
├── get_total_count()
├── insert_record(data)
│   ├── user_id
│   ├── username
│   ├── action_type
│   ├── login_time
│   ├── ip_address
│   └── user_agent
└── delete_old_records(days)
```

### 2. Tracker Class (Event Hooks)
```
Tracker
├── __construct()
│   ├── Hook: wp_login
│   └── Hook: wp_logout
├── track_login(user_login, user)
├── track_logout()
└── Private:
    ├── record_event()
    └── get_client_ip()
```

### 3. AdminPage Class (Dashboard UI)
```
AdminPage
├── __construct()
├── register_menu()
├── enqueue_assets()
├── render_dashboard()
└── Private:
    ├── render_pagination()
    └── format_datetime()
```

## DATA FLOW DIAGRAM

### Login Event Flow
```
User Login Form
    │
    ├─> WordPress wp_login hook
    │
    ├─> Tracker::track_login()
    │
    ├─> Tracker::record_event()
    │
    ├─> Get Client IP
    │   └─> Check REMOTE_ADDR, HTTP_CLIENT_IP, HTTP_X_FORWARDED_FOR
    │
    ├─> Sanitize all input
    │   └─> sanitize_text_field()
    │
    ├─> Call DB::insert_record()
    │
    ├─> Prepare statement with $wpdb->prepare()
    │
    └─> Insert into wp_user_analytics table
```

### Admin Dashboard Flow
```
Admin clicks "User Analytics"
    │
    ├─> AdminPage::register_menu()
    │
    ├─> WordPress calls render_dashboard()
    │
    ├─> Check: current_user_can('manage_options')
    │
    ├─> Get pagination parameters (paged, limit)
    │
    ├─> Call DB::get_records(limit, offset, orderby, order)
    │
    ├─> Call DB::get_total_count()
    │
    ├─> Calculate pagination pages
    │
    ├─> Loop through records
    │   ├─> Escape username with esc_html()
    │   ├─> Escape IP with esc_html()
    │   ├─> Format timestamp with wp_date()
    │   └─> Display in table row
    │
    └─> Render pagination controls
```

## DATABASE SCHEMA

```
wp_user_analytics
│
├─ id (BIGINT PRIMARY KEY AUTO_INCREMENT)
│
├─ user_id (BIGINT) ──> INDEX: user_id_idx
│
├─ username (VARCHAR 255)
│
├─ action_type (VARCHAR 20) ──> INDEX: action_type_idx
│   └─ Values: 'login' or 'logout'
│
├─ login_time (DATETIME) ──> INDEX: login_time_idx
│
├─ ip_address (VARCHAR 45)
│
├─ user_agent (VARCHAR 255)
│
└─ created_at (DATETIME) ──> INDEX: created_at_idx
```

## SECURITY LAYERS

```
INPUT → [Sanitization] → [Validation] → [DB Preparation] → STORAGE
         ├─ sanitize_text_field()
         ├─ filter_var(IP)
         └─ Type casting

OUTPUT → [Query] → [Escaping] → [Template] → DISPLAY
         ├─ prepared statements
         ├─ esc_html()
         ├─ esc_url()
         └─ esc_attr()

ACCESS → [Capability Check] → [Admin Only]
         └─ current_user_can('manage_options')
```

## FILE DEPENDENCIES

```
WordPress Core
    │
    ├─> wp-load.php (ABSPATH check)
    │
user-analytics-dashboard.php (Main Plugin)
    │
    ├─> /includes/class-db.php
    │   └─> Uses: global $wpdb, dbDelta()
    │
    ├─> /includes/class-tracker.php
    │   ├─> Hooks: wp_login, wp_logout
    │   └─> Calls: DB::insert_record()
    │
    └─> /includes/class-admin-page.php
        ├─> Hooks: admin_menu, admin_enqueue_scripts
        ├─> Calls: DB::get_records(), DB::get_total_count()
        └─> Loads: /assets/admin.css
```

## HOOK INTEGRATION POINTS

### WordPress Hooks Used

```
Plugin Lifecycle:
├─ plugins_loaded
│   └─> Initialize Tracker & AdminPage classes
├─ register_activation_hook
│   └─> Call DB::create_table()
└─ register_deactivation_hook
    └─> Optional cleanup

User Events:
├─ wp_login (user_login, user object)
│   └─> Tracker::track_login()
└─ wp_logout (none)
    └─> Tracker::track_logout()

Admin Interface:
├─ admin_menu
│   └─> AdminPage::register_menu()
└─ admin_enqueue_scripts
    └─> AdminPage::enqueue_assets()
```

## IP ADDRESS DETECTION LOGIC

```
get_client_ip()
│
├─ Check: $_SERVER['HTTP_CLIENT_IP']?
│   └─ YES: Shared internet connection
│       └─ Return sanitized IP
│   └─ NO: Continue
│
├─ Check: $_SERVER['HTTP_X_FORWARDED_FOR']?
│   └─ YES: Proxy or load balancer
│       ├─ Split by comma (multiple IPs)
│       ├─ Take first IP
│       └─ Return sanitized IP
│   └─ NO: Continue
│
├─ Check: $_SERVER['REMOTE_ADDR']?
│   └─ YES: Direct connection
│       └─ Return sanitized IP
│   └─ NO: Continue
│
├─ Validate IP format
│   └─ filter_var($ip, FILTER_VALIDATE_IP)
│
└─ Return result
    ├─ Valid IP: Return IP
    └─ Invalid: Return 'unknown'
```

## QUERY EXECUTION FLOW

### Insert Record Query
```
insert_record(data)
│
├─ Prepare insert data
│   ├─ Cast user_id to (int)
│   ├─ Sanitize text fields
│   └─ Build array with values
│
├─ Define format array
│   ├─ '%d' for integers
│   └─ '%s' for strings
│
├─ Call $wpdb->insert()
│   ├─ Applies format escaping
│   ├─ Builds INSERT query
│   └─ Executes safely
│
└─ Return result (true/false or id)
```

### Retrieve Records Query
```
get_records(args)
│
├─ Parse args with defaults
│   ├─ limit (default 50)
│   ├─ offset (default 0)
│   ├─ orderby (default login_time)
│   └─ order (default DESC)
│
├─ Validate orderby parameter
│   └─ Check against whitelist: id, user_id, username, action_type, login_time, ip_address, created_at
│
├─ Validate order parameter
│   └─ Ensure ASC or DESC
│
├─ Build query string (dynamic columns)
│
├─ Use $wpdb->prepare()
│   └─ Escapes LIMIT and OFFSET values
│
├─ Execute query
│
└─ Return array of results
    └─ Each row as object with: id, user_id, username, action_type, login_time, ip_address, user_agent, created_at
```

## ADMIN DASHBOARD RENDERING FLOW

```
render_dashboard()
│
├─ Check: current_user_can('manage_options')
│   └─ NO: wp_die() with error message
│   └─ YES: Continue
│
├─ Get pagination: $_GET['paged'] (sanitized)
│
├─ Calculate offset = (page - 1) * 50
│
├─ Fetch records = DB::get_records(limit, offset)
│
├─ Fetch total = DB::get_total_count()
│
├─ Calculate pages = ceil(total / limit)
│
├─ Render HTML structure
│   ├─ Page title
│   ├─ Statistics cards
│   │   └─ Total events count
│   │
│   ├─ Check if records empty
│   │   ├─ YES: Show "No data" message
│   │   └─ NO: Show table
│   │
│   ├─ Table structure
│   │   ├─ Header row
│   │   │   └─ Username | Action | Time | IP Address
│   │   │
│   │   └─ Data rows (loop through records)
│   │       ├─ Escape username with esc_html()
│   │       ├─ Create badge with action type
│   │       ├─ Format datetime with wp_date()
│   │       └─ Display IP in code tag (esc_html)
│   │
│   └─ Pagination controls
│       ├─ Previous link (if current > 1)
│       ├─ Page numbers (1...N)
│       └─ Next link (if current < total)
│
└─ Output to screen
```

## SECURITY CHECKPOINT DIAGRAM

```
REQUEST → SANITIZATION → VALIDATION → STORAGE
│         ├─ sanitize_text_field()
│         ├─ filter_var(IP)
│         └─ Type casting
│
└─────────┘

RETRIEVAL → ESCAPING → DISPLAY
│           ├─ esc_html()
│           ├─ esc_url()
│           ├─ esc_attr()
│           └─ HTML entities
│
ACCESS CONTROL:
├─ File level: defined('ABSPATH') || exit;
├─ Function level: current_user_can('manage_options')
└─ Nonce: wp_verify_nonce() (recommended for POST)
```

## PERFORMANCE OPTIMIZATION

```
Database:
├─ Indexes on: user_id, action_type, login_time, created_at
├─ LIMIT/OFFSET pagination
└─ Prepared statements (no extra parsing)

Server:
├─ Static methods for DB class (no object overhead)
├─ Conditional CSS loading (only on plugin page)
└─ No external API calls

Frontend:
├─ Native HTML tables (no JavaScript)
├─ CSS only (no extra assets)
└─ Minimal DOM elements
```

## EXTENSIBILITY POINTS

```
Available Hooks for Extensions:
│
├─ do_action('uad_before_record_event', user_id, action_type)
│   └─ Add custom logic before recording
│
└─ do_action('uad_after_record_event', record_id)
    └─ Add custom logic after recording

Available Methods for Extension:
│
├─ DB::get_records()
│   └─ Query with custom parameters
│
├─ DB::insert_record()
│   └─ Insert custom event data
│
└─ DB::delete_old_records()
    └─ Data maintenance and cleanup
```

---

This architecture ensures:
✓ Clean separation of concerns
✓ Security at every layer
✓ Performance optimization
✓ Easy maintenance and updates
✓ Extensibility for future features
✓ WordPress standards compliance
