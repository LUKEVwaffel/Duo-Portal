<?php
defined( 'ABSPATH' ) || exit;

class Duo_DB {

	/* ── Table helpers ─────────────────────────────────── */

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'duo_' . $name;
	}

	/* ── Activation: create tables ─────────────────────── */

	/** Increment whenever the schema changes. */
	const DB_VERSION = 7;

	public static function activate(): void {
		self::create_tables();
		update_option( 'duo_db_version', self::DB_VERSION );
		Duo_Router::add_rewrite_rules();
		flush_rewrite_rules();
	}

	/**
	 * Run on every 'init' -- cheap no-op when version matches.
	 * Ensures existing installs migrate automatically on plugin update.
	 */
	public static function maybe_upgrade(): void {
		if ( (int) get_option( 'duo_db_version', 0 ) < self::DB_VERSION ) {
			self::create_tables(); // dbDelta is idempotent -- adds columns/tables, never drops.
			update_option( 'duo_db_version', self::DB_VERSION );

			// Seed SendGrid key from wp-config constant if the option is not already set.
			// Define DUO_SENDGRID_KEY in wp-config.php -- never hardcode secrets in source.
			if ( empty( get_option( 'duo_sendgrid_api_key', '' ) ) && defined( 'DUO_SENDGRID_KEY' ) && DUO_SENDGRID_KEY ) {
				update_option( 'duo_sendgrid_api_key', DUO_SENDGRID_KEY );
			}
		}
	}

	public static function create_tables(): void {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();

		$clients        = self::table( 'clients' );
		$milestones     = self::table( 'milestones' );
		$deliverables   = self::table( 'deliverables' );
		$threads        = self::table( 'threads' );
		$messages       = self::table( 'messages' );
		$checklist      = self::table( 'checklist_items' );
		$onboarding     = self::table( 'onboarding_submissions' );
		$analytics      = self::table( 'analytics_integrations' );
		$files          = self::table( 'files' );
		$reports        = self::table( 'reports' );
		$contracts      = self::table( 'contracts' );
		$phases         = self::table( 'project_phases' );
		$staff          = self::table( 'staff_assignments' );
		$flare          = self::table( 'flare_events' );
		$activity       = self::table( 'activity' );
		$invoices       = self::table( 'invoices' );
		$invoice_items  = self::table( 'invoice_items' );
		$projects       = self::table( 'projects' );

		$sql = "
CREATE TABLE {$clients} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  wp_user_id bigint(20) unsigned DEFAULT NULL,
  name varchar(255) NOT NULL,
  business_name varchar(255) DEFAULT NULL,
  email varchar(255) DEFAULT NULL,
  phone varchar(100) DEFAULT NULL,
  website varchar(500) DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  billing_status varchar(20) NOT NULL DEFAULT 'active',
  billing_plan varchar(100) DEFAULT NULL,
  next_billing_date date DEFAULT NULL,
  notify_overdue tinyint(1) NOT NULL DEFAULT 1,
  notify_waiting tinyint(1) NOT NULL DEFAULT 1,
  notify_reports tinyint(1) NOT NULL DEFAULT 1,
  quickbooks_url varchar(500) DEFAULT NULL,
  qb_customer_id varchar(50) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY wp_user_id (wp_user_id)
) {$charset};

CREATE TABLE {$milestones} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  title varchar(255) NOT NULL,
  status varchar(30) NOT NULL DEFAULT 'not_started',
  due_date date DEFAULT NULL,
  waiting_reason text DEFAULT NULL,
  sort_order int NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$deliverables} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  title varchar(255) NOT NULL,
  status varchar(30) NOT NULL DEFAULT 'draft',
  revision_limit int NOT NULL DEFAULT 2,
  revision_count int NOT NULL DEFAULT 0,
  notes text DEFAULT NULL,
  preview_url varchar(1000) DEFAULT NULL,
  sort_order int NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$threads} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$messages} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  thread_id bigint(20) unsigned NOT NULL,
  author_type varchar(20) NOT NULL,
  author_name varchar(255) NOT NULL,
  body longtext NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY thread_id (thread_id)
) {$charset};

CREATE TABLE {$checklist} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  title varchar(190) NOT NULL,
  description text DEFAULT NULL,
  type varchar(30) NOT NULL DEFAULT 'custom',
  status varchar(30) NOT NULL DEFAULT 'pending',
  required tinyint(1) NOT NULL DEFAULT 1,
  due_date date DEFAULT NULL,
  sort_order int NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id),
  KEY status (status)
) {$charset};

CREATE TABLE {$onboarding} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  project_type varchar(60) DEFAULT NULL,
  brand_description text DEFAULT NULL,
  target_audience text DEFAULT NULL,
  business_name varchar(255) DEFAULT NULL,
  phone varchar(50) DEFAULT NULL,
  website varchar(500) DEFAULT NULL,
  address text DEFAULT NULL,
  service_areas text DEFAULT NULL,
  services_offered text DEFAULT NULL,
  offers_promotions text DEFAULT NULL,
  brand_colors varchar(255) DEFAULT NULL,
  brand_fonts varchar(255) DEFAULT NULL,
  logo_url varchar(500) DEFAULT NULL,
  photos_uploaded tinyint(1) NOT NULL DEFAULT 0,
  gbp_access tinyint(1) NOT NULL DEFAULT 0,
  ga4_access tinyint(1) NOT NULL DEFAULT 0,
  gsc_access tinyint(1) NOT NULL DEFAULT 0,
  ads_access tinyint(1) NOT NULL DEFAULT 0,
  billing_contact_name varchar(255) DEFAULT NULL,
  billing_contact_email varchar(255) DEFAULT NULL,
  billing_method varchar(100) DEFAULT NULL,
  notes text DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$analytics} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  ga4_property_id varchar(50) DEFAULT NULL,
  ga4_measurement_id varchar(50) DEFAULT NULL,
  gsc_site_url varchar(500) DEFAULT NULL,
  gbp_location_id varchar(255) DEFAULT NULL,
  meta_pixel_id varchar(50) DEFAULT NULL,
  meta_ad_account_id varchar(50) DEFAULT NULL,
  google_ads_customer_id varchar(50) DEFAULT NULL,
  lsa_customer_id varchar(50) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY client_id (client_id)
) {$charset};

CREATE TABLE {$files} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  deliverable_id bigint(20) unsigned DEFAULT NULL,
  context varchar(30) NOT NULL DEFAULT 'general',
  original_name varchar(255) NOT NULL,
  filename varchar(255) NOT NULL,
  url varchar(1000) NOT NULL,
  mime_type varchar(100) DEFAULT NULL,
  size bigint(20) unsigned NOT NULL DEFAULT 0,
  uploaded_by_name varchar(255) NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id),
  KEY deliverable_id (deliverable_id)
) {$charset};

CREATE TABLE {$reports} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  title varchar(255) NOT NULL,
  frequency varchar(20) NOT NULL DEFAULT 'monthly',
  last_sent_date date DEFAULT NULL,
  next_due_date date DEFAULT NULL,
  notes text DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$contracts} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  title varchar(255) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  file_url varchar(1000) DEFAULT NULL,
  sent_date date DEFAULT NULL,
  signed_date date DEFAULT NULL,
  notes text DEFAULT NULL,
  signature_token varchar(64) DEFAULT NULL,
  signed_by_name varchar(255) DEFAULT NULL,
  signed_by_email varchar(255) DEFAULT NULL,
  signed_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id),
  KEY signature_token (signature_token)
) {$charset};

CREATE TABLE {$phases} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  title varchar(255) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  sort_order int NOT NULL DEFAULT 0,
  description text DEFAULT NULL,
  completed_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$staff} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  staff_user_id bigint(20) unsigned NOT NULL,
  assigned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY client_staff (client_id, staff_user_id),
  KEY staff_user_id (staff_user_id)
) {$charset};

CREATE TABLE {$flare} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  type varchar(30) NOT NULL DEFAULT 'js_error',
  message text NOT NULL,
  url varchar(1000) DEFAULT NULL,
  stack text DEFAULT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  user_name varchar(255) DEFAULT NULL,
  context longtext DEFAULT NULL,
  resolved tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY resolved (resolved),
  KEY created_at (created_at)
) {$charset};

CREATE TABLE {$projects} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  title varchar(255) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  sort_order int NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$activity} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  user_name varchar(255) DEFAULT NULL,
  action varchar(60) NOT NULL,
  description varchar(500) NOT NULL,
  meta longtext DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id),
  KEY created_at (created_at)
) {$charset};

CREATE TABLE {$invoices} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  title varchar(255) NOT NULL,
  amount decimal(10,2) NOT NULL DEFAULT 0.00,
  due_date date DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  notes text DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id)
) {$charset};

CREATE TABLE {$invoice_items} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  invoice_id bigint(20) unsigned NOT NULL,
  description varchar(500) NOT NULL,
  quantity decimal(10,2) NOT NULL DEFAULT 1.00,
  unit_price decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY  (id),
  KEY invoice_id (invoice_id)
) {$charset};
";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Clients
	   ══════════════════════════════════════════════════════ */

	public static function get_clients( ?int $wp_user_id = null, ?int $staff_user_id = null ): array {
		global $wpdb;
		$table = self::table( 'clients' );

		if ( $wp_user_id ) {
			return $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE wp_user_id = %d ORDER BY created_at DESC", $wp_user_id )
			);
		}

		if ( $staff_user_id ) {
			$staff_table = self::table( 'staff_assignments' );
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT c.* FROM {$table} c
					 INNER JOIN {$staff_table} sa ON sa.client_id = c.id
					 WHERE sa.staff_user_id = %d
					 ORDER BY c.created_at DESC",
					$staff_user_id
				)
			);
		}

		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC" );
	}

	public static function create_client( string $name, ?int $wp_user_id = null, array $extra = [] ): ?object {
		global $wpdb;

		$wpdb->insert( self::table( 'clients' ), array_filter( array_merge( array(
			'name'       => $name,
			'wp_user_id' => $wp_user_id,
			'status'     => 'active',
			'created_at' => current_time( 'mysql' ),
		), array_intersect_key( $extra, array_flip( array( 'business_name', 'email', 'phone', 'website' ) ) ) ), fn( $v ) => $v !== null && $v !== '' ) );

		if ( ! $wpdb->insert_id ) return null;

		// Save before subsequent inserts overwrite $wpdb->insert_id.
		$client_id = (int) $wpdb->insert_id;

		self::create_default_checklist( $client_id );
		self::create_onboarding_submission_if_missing( $client_id );
		self::create_default_phases( $client_id );

		return self::get_client( $client_id );
	}

	public static function get_client( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'clients' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	public static function update_client_notifications( int $client_id, array $prefs ): void {
		global $wpdb;
		$allowed = array( 'notify_overdue', 'notify_waiting', 'notify_reports' );
		$update  = array();
		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $prefs ) ) {
				$update[ $key ] = $prefs[ $key ] ? 1 : 0;
			}
		}
		if ( $update ) {
			$wpdb->update( self::table( 'clients' ), $update, array( 'id' => $client_id ) );
		}
	}

	public static function get_client_by_user( int $wp_user_id ): ?object {
		global $wpdb;
		$table = self::table( 'clients' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE wp_user_id = %d LIMIT 1", $wp_user_id )
		);
	}

	/**
	 * Check if the current user can access a specific client.
	 * Admin = all. duo_client / others = only their linked clients.
	 */
	public static function user_can_access_client( int $client_id ): bool {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$user_id = get_current_user_id();
		$user    = wp_get_current_user();

		// Staff: check assignment table.
		if ( in_array( 'duo_staff', (array) $user->roles, true ) ) {
			return self::staff_is_assigned( $client_id, $user_id );
		}

		// Client: check wp_user_id on the client record.
		$client = self::get_client( $client_id );
		if ( ! $client ) {
			return false;
		}

		return (int) $client->wp_user_id === $user_id;
	}

	/**
	 * Check if current user is agency (admin). Used for write operations.
	 */
	public static function is_agency(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Check if current user is agency staff.
	 */
	public static function is_staff(): bool {
		return in_array( 'duo_staff', (array) wp_get_current_user()->roles, true );
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Staff assignments
	   ══════════════════════════════════════════════════════ */

	public static function get_staff_for_client( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'staff_assignments' );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT staff_user_id, assigned_at FROM {$table} WHERE client_id = %d ORDER BY assigned_at ASC", $client_id )
		);

		$result = array();
		foreach ( $rows as $row ) {
			$user = get_userdata( (int) $row->staff_user_id );
			if ( $user ) {
				$result[] = array(
					'wp_user_id'  => (int) $row->staff_user_id,
					'display_name' => $user->display_name,
					'user_email'  => $user->user_email,
					'assigned_at' => $row->assigned_at,
				);
			}
		}
		return $result;
	}

	public static function add_staff_assignment( int $client_id, int $staff_user_id ): bool {
		global $wpdb;
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM " . self::table( 'staff_assignments' ) . " WHERE client_id = %d AND staff_user_id = %d",
				$client_id, $staff_user_id
			)
		);
		if ( $existing ) return true; // already assigned

		$wpdb->insert( self::table( 'staff_assignments' ), array(
			'client_id'     => $client_id,
			'staff_user_id' => $staff_user_id,
			'assigned_at'   => current_time( 'mysql' ),
		) );
		return (bool) $wpdb->insert_id;
	}

	public static function remove_staff_assignment( int $client_id, int $staff_user_id ): void {
		global $wpdb;
		$wpdb->delete( self::table( 'staff_assignments' ), array(
			'client_id'     => $client_id,
			'staff_user_id' => $staff_user_id,
		) );
	}

	public static function staff_is_assigned( int $client_id, int $staff_user_id ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM " . self::table( 'staff_assignments' ) . " WHERE client_id = %d AND staff_user_id = %d",
				$client_id, $staff_user_id
			)
		);
	}

	/**
	 * Get all WP users with the duo_staff role.
	 */
	public static function get_staff_users(): array {
		$users = get_users( array( 'role' => 'duo_staff', 'orderby' => 'display_name' ) );
		return array_map( fn( $u ) => array(
			'wp_user_id'   => $u->ID,
			'display_name' => $u->display_name,
			'user_email'   => $u->user_email,
		), $users );
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Milestones
	   ══════════════════════════════════════════════════════ */

	public static function get_milestones( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'milestones' );
		// due_date IS NULL sorts NULLs last; then by date ascending.
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY due_date IS NULL ASC, due_date ASC", $client_id )
		);
	}

	public static function create_milestone( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'milestones' );

		$wpdb->insert( $table, array(
			'client_id'      => $data['client_id'],
			'title'          => $data['title'],
			'status'         => $data['status'] ?? 'not_started',
			'due_date'       => $data['due_date'] ?? null,
			'waiting_reason' => $data['waiting_reason'] ?? null,
			'created_at'     => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;

		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id )
		);
	}

	public static function update_milestone( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'status', 'due_date', 'waiting_reason' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = '%s';
			}
		}

		if ( empty( $update ) ) return false;

		return (bool) $wpdb->update( self::table( 'milestones' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_milestone( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( self::table( 'milestones' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function get_milestone( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'milestones' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Deliverables
	   ══════════════════════════════════════════════════════ */

	public static function get_deliverables( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'deliverables' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC", $client_id )
		);
	}

	public static function get_deliverable( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'deliverables' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	public static function create_deliverable( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'deliverables' );

		$wpdb->insert( $table, array(
			'client_id'      => $data['client_id'],
			'title'          => $data['title'],
			'status'         => $data['status'] ?? 'draft',
			'revision_limit' => $data['revision_limit'] ?? 2,
			'revision_count' => 0,
			'created_at'     => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;

		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id )
		);
	}

	public static function update_deliverable( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'status', 'revision_limit', 'notes' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = $key === 'revision_limit' ? '%d' : '%s';
			}
		}

		if ( empty( $update ) ) return false;

		return (bool) $wpdb->update( self::table( 'deliverables' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function update_deliverable_status( int $id, string $status ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			self::table( 'deliverables' ),
			array( 'status' => $status ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function increment_deliverable_revision( int $id ): bool {
		global $wpdb;
		$table = self::table( 'deliverables' );
		return (bool) $wpdb->query(
			$wpdb->prepare( "UPDATE {$table} SET revision_count = revision_count + 1 WHERE id = %d", $id )
		);
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Messages
	   ══════════════════════════════════════════════════════ */

	public static function get_messages( int $client_id, int $limit = 50 ): array {
		global $wpdb;
		$threads  = self::table( 'threads' );
		$messages = self::table( 'messages' );

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.* FROM {$messages} m
				 INNER JOIN {$threads} t ON m.thread_id = t.id
				 WHERE t.client_id = %d
				 ORDER BY m.created_at ASC
				 LIMIT %d",
				$client_id,
				$limit
			)
		);
	}

	/**
	 * Get or create a thread for a client. Returns thread ID.
	 */
	public static function ensure_thread( int $client_id ): int {
		global $wpdb;
		$table = self::table( 'threads' );

		$thread_id = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);

		if ( $thread_id ) {
			return (int) $thread_id;
		}

		$wpdb->insert( $table, array(
			'client_id'  => $client_id,
			'created_at' => current_time( 'mysql' ),
		) );

		return (int) $wpdb->insert_id;
	}

	public static function create_message( int $thread_id, string $author_type, string $author_name, string $body ): ?object {
		global $wpdb;
		$table = self::table( 'messages' );

		$wpdb->insert( $table, array(
			'thread_id'   => $thread_id,
			'author_type' => $author_type,
			'author_name' => $author_name,
			'body'        => $body,
			'created_at'  => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) {
			return null;
		}

		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id )
		);
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Checklist
	   ══════════════════════════════════════════════════════ */

	public static function get_checklist_items( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'checklist_items' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY sort_order ASC, created_at ASC", $client_id )
		);
	}

	public static function get_checklist_item( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'checklist_items' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	public static function create_checklist_item( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'checklist_items' );

		// Auto-increment sort_order if not provided.
		if ( ! isset( $data['sort_order'] ) ) {
			$max = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COALESCE(MAX(sort_order), 0) FROM {$table} WHERE client_id = %d", $data['client_id'] )
			);
			$data['sort_order'] = $max + 10;
		}

		$wpdb->insert( $table, array(
			'client_id'   => $data['client_id'],
			'title'       => $data['title'],
			'description' => $data['description'] ?? null,
			'type'        => $data['type'] ?? 'custom',
			'status'      => 'pending',
			'required'    => $data['required'] ?? 1,
			'due_date'    => $data['due_date'] ?? null,
			'sort_order'  => $data['sort_order'],
			'created_at'  => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) {
			return null;
		}

		return self::get_checklist_item( $wpdb->insert_id );
	}

	public static function update_checklist_status( int $item_id, string $status ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			self::table( 'checklist_items' ),
			array( 'status' => $status ),
			array( 'id' => $item_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function update_checklist_item( int $item_id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'description', 'type', 'required', 'due_date', 'sort_order' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = in_array( $key, array( 'required', 'sort_order' ), true ) ? '%d' : '%s';
			}
		}

		if ( empty( $update ) ) {
			return false;
		}

		return (bool) $wpdb->update(
			self::table( 'checklist_items' ),
			$update,
			array( 'id' => $item_id ),
			$formats,
			array( '%d' )
		);
	}

	/**
	 * Create default checklist items for a new client.
	 */
	public static function create_default_checklist( int $client_id ): void {
		$defaults = array(
			array( 'title' => 'Submit brand assets (logo, fonts, colors)', 'type' => 'asset',    'sort_order' => 1 ),
			array( 'title' => 'Provide website copy / content',           'type' => 'asset',    'sort_order' => 2 ),
			array( 'title' => 'Grant access to domain registrar',         'type' => 'access',   'sort_order' => 3 ),
			array( 'title' => 'Approve project scope & timeline',         'type' => 'approval', 'sort_order' => 4 ),
			array( 'title' => 'Sign contract / terms of service',         'type' => 'approval', 'sort_order' => 5 ),
		);

		foreach ( $defaults as $item ) {
			self::create_checklist_item( array_merge( $item, array( 'client_id' => $client_id ) ) );
		}
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Onboarding Submissions
	   ══════════════════════════════════════════════════════ */

	public static function get_onboarding_submission( int $client_id ): ?object {
		global $wpdb;
		$table = self::table( 'onboarding_submissions' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);
	}

	public static function create_onboarding_submission_if_missing( int $client_id ): object {
		$existing = self::get_onboarding_submission( $client_id );
		if ( $existing ) {
			return $existing;
		}

		global $wpdb;
		$wpdb->insert( self::table( 'onboarding_submissions' ), array(
			'client_id'  => $client_id,
			'status'     => 'draft',
			'created_at' => current_time( 'mysql' ),
		) );

		return self::get_onboarding_submission( $client_id );
	}

	public static function update_onboarding_submission( int $client_id, array $fields ): bool {
		global $wpdb;
		$allowed = array(
			'project_type', 'brand_description', 'target_audience', 'status',
			'business_name', 'phone', 'website', 'address', 'service_areas',
			'services_offered', 'offers_promotions', 'brand_colors', 'brand_fonts',
			'logo_url', 'photos_uploaded', 'gbp_access', 'ga4_access', 'gsc_access',
			'ads_access', 'billing_contact_name', 'billing_contact_email',
			'billing_method', 'notes',
		);
		$update  = array();
		$formats = array();

		$int_fields = array( 'photos_uploaded', 'gbp_access', 'ga4_access', 'gsc_access', 'ads_access' );

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = in_array( $key, $int_fields, true ) ? '%d' : '%s';
			}
		}

		if ( empty( $update ) ) {
			return false;
		}

		return (bool) $wpdb->update(
			self::table( 'onboarding_submissions' ),
			$update,
			array( 'client_id' => $client_id ),
			$formats,
			array( '%d' )
		);
	}

	/* ══════════════════════════════════════════════════════
	   Dashboard summary
	   ══════════════════════════════════════════════════════ */

	/**
	 * Returns cross-client summary for the agency dashboard.
	 * @return array{ needs_action: array, waiting_on_client: array, upcoming_due: array }
	 */
	public static function get_dashboard_summary( ?int $staff_user_id = null ): array {
		global $wpdb;

		$clients      = self::table( 'clients' );
		$milestones   = self::table( 'milestones' );
		$deliverables = self::table( 'deliverables' );
		$staff_join   = '';
		$staff_where  = '';

		if ( $staff_user_id ) {
			$sa          = self::table( 'staff_assignments' );
			$staff_join  = "INNER JOIN {$sa} sa ON sa.client_id = c.id AND sa.staff_user_id = " . (int) $staff_user_id;
		}

		// Milestones in progress + deliverables awaiting review
		$needs_action_milestones = $wpdb->get_results(
			"SELECT m.id, m.title, m.status, m.due_date, c.id AS client_id, c.name AS client_name, 'milestone' AS item_type
			 FROM {$milestones} m
			 INNER JOIN {$clients} c ON m.client_id = c.id
			 {$staff_join}
			 WHERE m.status = 'in_progress'
			 ORDER BY m.due_date ASC
			 LIMIT 20"
		);

		$needs_action_deliverables = $wpdb->get_results(
			"SELECT d.id, d.title, d.status, d.revision_count, d.revision_limit, c.id AS client_id, c.name AS client_name, 'deliverable' AS item_type
			 FROM {$deliverables} d
			 INNER JOIN {$clients} c ON d.client_id = c.id
			 {$staff_join}
			 WHERE d.status = 'in_review'
			 ORDER BY d.created_at DESC
			 LIMIT 20"
		);

		// Milestones blocked on client
		$waiting = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.title, m.waiting_reason, m.due_date,
				        c.id AS client_id, c.name AS client_name,
				        DATEDIFF(%s, m.created_at) AS days_waiting
				 FROM {$milestones} m
				 INNER JOIN {$clients} c ON m.client_id = c.id
				 {$staff_join}
				 WHERE m.status = 'waiting_on_client'
				 ORDER BY m.due_date ASC
				 LIMIT 20",
				current_time( 'mysql' )
			)
		);

		// Milestones due in the next 14 days (not completed)
		$upcoming = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.title, m.status, m.due_date,
				        c.id AS client_id, c.name AS client_name,
				        DATEDIFF(m.due_date, %s) AS days_until_due
				 FROM {$milestones} m
				 INNER JOIN {$clients} c ON m.client_id = c.id
				 {$staff_join}
				 WHERE m.status NOT IN ('completed')
				   AND m.due_date BETWEEN %s AND DATE_ADD(%s, INTERVAL 14 DAY)
				 ORDER BY m.due_date ASC
				 LIMIT 20",
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' )
			)
		);

		$reports_due = self::get_all_reports_due( 7, $staff_user_id );

		return array(
			'needs_action'     => array_merge(
				array_values( (array) $needs_action_milestones ),
				array_values( (array) $needs_action_deliverables )
			),
			'waiting_on_client' => array_values( (array) $waiting ),
			'upcoming_due'      => array_values( (array) $upcoming ),
			'reports_due'       => array_values( (array) $reports_due ),
		);
	}

	/* ══════════════════════════════════════════════════════
	   Analytics Integrations
	   ══════════════════════════════════════════════════════ */

	public static function get_analytics_integration( int $client_id ): object {
		global $wpdb;
		$table = self::table( 'analytics_integrations' );
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);

		if ( $row ) return $row;

		// Return an empty stub so the UI always has a shape.
		return (object) array(
			'id'                   => null,
			'client_id'            => $client_id,
			'ga4_property_id'      => null,
			'ga4_measurement_id'   => null,
			'gsc_site_url'         => null,
			'gbp_location_id'      => null,
			'meta_pixel_id'        => null,
			'meta_ad_account_id'   => null,
			'google_ads_customer_id' => null,
			'lsa_customer_id'      => null,
		);
	}

	public static function upsert_analytics_integration( int $client_id, array $fields ): object {
		global $wpdb;
		$table   = self::table( 'analytics_integrations' );
		$allowed = array(
			'ga4_property_id', 'ga4_measurement_id', 'gsc_site_url', 'gbp_location_id',
			'meta_pixel_id', 'meta_ad_account_id', 'google_ads_customer_id', 'lsa_customer_id',
		);

		$update = array();
		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ] === '' ? null : sanitize_text_field( $fields[ $key ] );
			}
		}

		$existing = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);

		if ( $existing ) {
			if ( ! empty( $update ) ) {
				$update['updated_at'] = current_time( 'mysql' );
				$wpdb->update( $table, $update, array( 'client_id' => $client_id ) );
			}
		} else {
			$update['client_id']  = $client_id;
			$update['created_at'] = current_time( 'mysql' );
			$update['updated_at'] = current_time( 'mysql' );
			$wpdb->insert( $table, $update );
		}

		return self::get_analytics_integration( $client_id );
	}

	/* ══════════════════════════════════════════════════════
	   Files
	   ══════════════════════════════════════════════════════ */

	public static function get_files( int $client_id, ?string $context = null, ?int $deliverable_id = null ): array {
		global $wpdb;
		$table = self::table( 'files' );

		if ( $deliverable_id ) {
			return $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d AND deliverable_id = %d ORDER BY created_at DESC", $client_id, $deliverable_id )
			);
		}

		if ( $context ) {
			return $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d AND context = %s ORDER BY created_at DESC", $client_id, $context )
			);
		}

		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC", $client_id )
		);
	}

	public static function create_file( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'files' );

		$wpdb->insert( $table, array(
			'client_id'       => $data['client_id'],
			'deliverable_id'  => $data['deliverable_id'] ?? null,
			'context'         => $data['context'] ?? 'general',
			'original_name'   => $data['original_name'],
			'filename'        => $data['filename'],
			'url'             => $data['url'],
			'mime_type'       => $data['mime_type'] ?? null,
			'size'            => $data['size'] ?? 0,
			'uploaded_by_name' => $data['uploaded_by_name'],
			'created_at'      => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id ) );
	}

	public static function get_file( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'files' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function delete_file( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( self::table( 'files' ), array( 'id' => $id ), array( '%d' ) );
	}

	/* ══════════════════════════════════════════════════════
	   Reports
	   ══════════════════════════════════════════════════════ */

	public static function get_reports( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'reports' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY next_due_date ASC", $client_id )
		);
	}

	public static function get_all_reports_due( int $days = 7, ?int $staff_user_id = null, bool $notify_only = false ): array {
		global $wpdb;
		$reports      = self::table( 'reports' );
		$clients      = self::table( 'clients' );
		$staff_join   = '';
		$notify_where = $notify_only ? ' AND c.notify_reports = 1' : '';

		if ( $staff_user_id ) {
			$sa         = self::table( 'staff_assignments' );
			$staff_join = "INNER JOIN {$sa} sa ON sa.client_id = c.id AND sa.staff_user_id = " . (int) $staff_user_id;
		}

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.*, c.name AS client_name,
				        DATEDIFF(r.next_due_date, %s) AS days_until_due
				 FROM {$reports} r
				 INNER JOIN {$clients} c ON r.client_id = c.id
				 {$staff_join}
				 WHERE r.next_due_date BETWEEN %s AND DATE_ADD(%s, INTERVAL %d DAY)
				 {$notify_where}
				 ORDER BY r.next_due_date ASC",
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' ),
				$days
			)
		);
	}

	public static function create_report( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'reports' );

		$wpdb->insert( $table, array(
			'client_id'     => $data['client_id'],
			'title'         => $data['title'],
			'frequency'     => $data['frequency'] ?? 'monthly',
			'last_sent_date' => $data['last_sent_date'] ?? null,
			'next_due_date'  => $data['next_due_date'] ?? null,
			'notes'         => $data['notes'] ?? null,
			'created_at'    => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id ) );
	}

	public static function update_report( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'frequency', 'last_sent_date', 'next_due_date', 'notes' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = '%s';
			}
		}

		if ( empty( $update ) ) return false;

		return (bool) $wpdb->update( self::table( 'reports' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_report( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( self::table( 'reports' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function get_report( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'reports' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Billing
	   ══════════════════════════════════════════════════════ */

	public static function update_client_billing( int $client_id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'billing_status', 'billing_plan', 'next_billing_date' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = '%s';
			}
		}

		if ( empty( $update ) ) return false;

		return (bool) $wpdb->update( self::table( 'clients' ), $update, array( 'id' => $client_id ), $formats, array( '%d' ) );
	}

	/* ══════════════════════════════════════════════════════
	   Contracts
	   ══════════════════════════════════════════════════════ */

	public static function get_contracts( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'contracts' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC", $client_id )
		);
	}

	public static function get_contract( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'contracts' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function create_contract( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'contracts' );

		$wpdb->insert( $table, array(
			'client_id'   => $data['client_id'],
			'title'       => $data['title'],
			'status'      => $data['status'] ?? 'draft',
			'file_url'    => $data['file_url'] ?? null,
			'sent_date'   => $data['sent_date'] ?? null,
			'signed_date' => $data['signed_date'] ?? null,
			'notes'       => $data['notes'] ?? null,
			'created_at'  => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;
		return self::get_contract( (int) $wpdb->insert_id );
	}

	public static function update_contract( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'status', 'file_url', 'sent_date', 'signed_date', 'notes' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = '%s';
			}
		}

		if ( empty( $update ) ) return false;
		return (bool) $wpdb->update( self::table( 'contracts' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_contract( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( self::table( 'contracts' ), array( 'id' => $id ), array( '%d' ) );
	}

	/* ══════════════════════════════════════════════════════
	   Project Phases
	   ══════════════════════════════════════════════════════ */

	public static function get_phases( int $client_id ): array {
		global $wpdb;
		$table = self::table( 'project_phases' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY sort_order ASC, created_at ASC", $client_id )
		);
	}

	public static function get_phase( int $id ): ?object {
		global $wpdb;
		$table = self::table( 'project_phases' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function create_phase( array $data ): ?object {
		global $wpdb;
		$table = self::table( 'project_phases' );

		if ( ! isset( $data['sort_order'] ) ) {
			$max = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COALESCE(MAX(sort_order),0) FROM {$table} WHERE client_id = %d", $data['client_id'] )
			);
			$data['sort_order'] = $max + 10;
		}

		$wpdb->insert( $table, array(
			'client_id'    => $data['client_id'],
			'title'        => $data['title'],
			'status'       => $data['status'] ?? 'pending',
			'sort_order'   => $data['sort_order'],
			'description'  => $data['description'] ?? null,
			'completed_at' => null,
			'created_at'   => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;
		return self::get_phase( (int) $wpdb->insert_id );
	}

	public static function update_phase( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'status', 'sort_order', 'description', 'completed_at' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = $key === 'sort_order' ? '%d' : '%s';
			}
		}

		// Auto-set completed_at when status -> completed
		if ( isset( $fields['status'] ) && $fields['status'] === 'completed' && ! isset( $fields['completed_at'] ) ) {
			$update['completed_at'] = current_time( 'mysql' );
			$formats[]              = '%s';
		} elseif ( isset( $fields['status'] ) && $fields['status'] !== 'completed' && ! isset( $fields['completed_at'] ) ) {
			$update['completed_at'] = null;
			$formats[]              = '%s';
		}

		if ( empty( $update ) ) return false;
		return (bool) $wpdb->update( self::table( 'project_phases' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_phase( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( self::table( 'project_phases' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function create_default_phases( int $client_id ): void {
		$defaults = array(
			array( 'title' => 'Discovery & Strategy',   'status' => 'pending', 'sort_order' => 10 ),
			array( 'title' => 'Access & Data Setup',     'status' => 'pending', 'sort_order' => 20 ),
			array( 'title' => 'Plan & Milestones',       'status' => 'pending', 'sort_order' => 30 ),
			array( 'title' => 'Execution',               'status' => 'pending', 'sort_order' => 40 ),
			array( 'title' => 'Review & Approval',       'status' => 'pending', 'sort_order' => 50 ),
			array( 'title' => 'Launch',                  'status' => 'pending', 'sort_order' => 60 ),
			array( 'title' => 'Reporting & Optimization','status' => 'pending', 'sort_order' => 70 ),
		);
		foreach ( $defaults as $phase ) {
			self::create_phase( array_merge( $phase, array( 'client_id' => $client_id ) ) );
		}
	}

	/* ══════════════════════════════════════════════════════
	   Client Invite
	   ══════════════════════════════════════════════════════ */

	/**
	 * Create a WordPress user for a client and link them to the client record.
	 * Returns array( 'user_id' => int, 'password' => string ) on success.
	 */
	public static function create_client_user( int $client_id, string $email, string $display_name ) {
		if ( email_exists( $email ) ) {
			return array( 'error' => 'A user with that email already exists.' );
		}

		$password = wp_generate_password( 12, false );
		$user_id  = wp_create_user( sanitize_user( $email ), $password, $email );

		if ( is_wp_error( $user_id ) ) {
			return array( 'error' => $user_id->get_error_message() );
		}

		$user = get_user_by( 'id', $user_id );
		$user->set_role( 'duo_client' );

		wp_update_user( array( 'ID' => $user_id, 'display_name' => $display_name ) );

		// Link user to client record.
		global $wpdb;
		$wpdb->update(
			self::table( 'clients' ),
			array( 'wp_user_id' => $user_id ),
			array( 'id' => $client_id )
		);

		return array( 'user_id' => $user_id, 'password' => $password );
	}

	/* ══════════════════════════════════════════════════════
	   Seed / Reset
	   ══════════════════════════════════════════════════════ */

	public static function has_demo_data(): bool {
		global $wpdb;
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::table( 'clients' ) );
		return $count > 0;
	}

	public static function seed_demo(): void {
		global $wpdb;

		if ( self::has_demo_data() ) {
			return;
		}

		$now = current_time( 'mysql' );

		// Clients
		$wpdb->insert( self::table( 'clients' ), array(
			'name'       => 'Acme Corp',
			'status'     => 'active',
			'created_at' => $now,
		) );
		$client1 = $wpdb->insert_id;

		$wpdb->insert( self::table( 'clients' ), array(
			'name'       => 'Starter Labs',
			'status'     => 'active',
			'created_at' => $now,
		) );
		$client2 = $wpdb->insert_id;

		// Milestones for client 1
		$wpdb->insert( self::table( 'milestones' ), array(
			'client_id'  => $client1,
			'title'      => 'Discovery & Strategy',
			'status'     => 'completed',
			'due_date'   => wp_date( 'Y-m-d', strtotime( '-7 days' ) ),
			'created_at' => $now,
		) );
		$wpdb->insert( self::table( 'milestones' ), array(
			'client_id'  => $client1,
			'title'      => 'Design Mockups',
			'status'     => 'in_progress',
			'due_date'   => wp_date( 'Y-m-d', strtotime( '+5 days' ) ),
			'created_at' => $now,
		) );
		$wpdb->insert( self::table( 'milestones' ), array(
			'client_id'      => $client1,
			'title'          => 'Content Collection',
			'status'         => 'waiting_on_client',
			'due_date'       => wp_date( 'Y-m-d', strtotime( '+10 days' ) ),
			'waiting_reason' => 'Waiting for brand assets and copy from client',
			'created_at'     => $now,
		) );

		// Milestone for client 2
		$wpdb->insert( self::table( 'milestones' ), array(
			'client_id'  => $client2,
			'title'      => 'Kickoff Meeting',
			'status'     => 'not_started',
			'due_date'   => wp_date( 'Y-m-d', strtotime( '+3 days' ) ),
			'created_at' => $now,
		) );

		// Deliverables for client 1
		$wpdb->insert( self::table( 'deliverables' ), array(
			'client_id'      => $client1,
			'title'          => 'Homepage Wireframes',
			'status'         => 'in_review',
			'revision_limit' => 2,
			'revision_count' => 1,
			'created_at'     => $now,
		) );
		$wpdb->insert( self::table( 'deliverables' ), array(
			'client_id'      => $client1,
			'title'          => 'Brand Style Guide',
			'status'         => 'changes_requested',
			'revision_limit' => 3,
			'revision_count' => 1,
			'created_at'     => $now,
		) );

		// Thread + messages for client 1
		$wpdb->insert( self::table( 'threads' ), array(
			'client_id'  => $client1,
			'created_at' => $now,
		) );
		$thread_id = $wpdb->insert_id;

		$msgs = array(
			array( 'agency', 'Luke V.', 'Hi Jane! Welcome to your project portal. We\'ll use this thread for all project communication.', '-3 days' ),
			array( 'client', 'Jane Smith', 'Thanks Luke! Excited to get started. I\'ll have the brand assets ready by end of week.', '-2 days' ),
			array( 'agency', 'Luke V.', 'Sounds great. We\'ve uploaded the homepage wireframes for your review. Let us know your thoughts!', '-1 day' ),
			array( 'client', 'Jane Smith', 'Just reviewed the wireframes -- love the layout! Can we adjust the CTA placement?', '-4 hours' ),
		);

		foreach ( $msgs as $m ) {
			$wpdb->insert( self::table( 'messages' ), array(
				'thread_id'   => $thread_id,
				'author_type' => $m[0],
				'author_name' => $m[1],
				'body'        => $m[2],
				'created_at'  => wp_date( 'Y-m-d H:i:s', strtotime( $m[3] ) ),
			) );
		}

		// Default checklists for both clients
		self::create_default_checklist( $client1 );
		self::create_default_checklist( $client2 );

		// Onboarding submission for client 1 (partially filled)
		self::create_onboarding_submission_if_missing( $client1 );
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Flare (error reporting)
	   ══════════════════════════════════════════════════════ */

	public static function create_flare_event( string $type, string $message, array $data = [] ): ?int {
		global $wpdb;
		$wpdb->insert( self::table( 'flare_events' ), array(
			'type'       => $type,
			'message'    => $message,
			'url'        => $data['url'] ?? null,
			'stack'      => $data['stack'] ?? null,
			'user_id'    => $data['user_id'] ?? null,
			'user_name'  => $data['user_name'] ?? null,
			'context'    => isset( $data['context'] ) ? wp_json_encode( $data['context'] ) : null,
			'created_at' => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id ? (int) $wpdb->insert_id : null;
	}

	/**
	 * Get flare events with optional type/resolved filters.
	 *
	 * @param string|null $filter  'unresolved'|'resolved'|type slug|null (all)
	 * @param int         $limit
	 * @param int         $offset
	 */
	public static function get_flare_events( $filter = null, int $limit = 100, int $offset = 0 ): array {
		global $wpdb;
		$table = self::table( 'flare_events' );

		$where = '1=1';
		$args  = array();

		if ( $filter === 'unresolved' ) {
			$where .= ' AND resolved = 0';
		} elseif ( $filter === 'resolved' ) {
			$where .= ' AND resolved = 1';
		} elseif ( $filter !== null ) {
			$where .= ' AND type = %s';
			$args[] = $filter;
		}

		if ( empty( $args ) ) {
			return $wpdb->get_results(
				"SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT {$limit} OFFSET {$offset}"
			);
		}

		$args[] = $limit;
		$args[] = $offset;
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d", ...$args )
		);
	}

	public static function get_flare_event( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table( 'flare_events' ) . " WHERE id = %d", $id ) );
	}

	public static function resolve_flare_event( int $id ): void {
		global $wpdb;
		$wpdb->update( self::table( 'flare_events' ), array( 'resolved' => 1 ), array( 'id' => $id ) );
	}

	public static function resolve_all_flare_events( string $type = '' ): int {
		global $wpdb;
		$table = self::table( 'flare_events' );
		if ( $type ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET resolved = 1 WHERE resolved = 0 AND type = %s", $type ) );
		} else {
			$wpdb->query( "UPDATE {$table} SET resolved = 1 WHERE resolved = 0" );
		}
		return (int) $wpdb->rows_affected;
	}

	public static function count_unresolved_flare_events(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::table( 'flare_events' ) . " WHERE resolved = 0" );
	}

	public static function get_flare_stats(): array {
		global $wpdb;
		$table = self::table( 'flare_events' );
		$rows  = $wpdb->get_results(
			"SELECT type, resolved, COUNT(*) as cnt FROM {$table} GROUP BY type, resolved"
		);
		$stats = array(
			'total'        => 0,
			'unresolved'   => 0,
			'resolved'     => 0,
			'js_error'     => 0,
			'js_promise'   => 0,
			'php_error'    => 0,
			'php_warning'  => 0,
			'php_notice'   => 0,
			'php_exception'=> 0,
			'user_report'  => 0,
			'email_error'  => 0,
		);
		foreach ( $rows as $row ) {
			$cnt = (int) $row->cnt;
			$stats['total'] += $cnt;
			if ( (int) $row->resolved === 0 ) {
				$stats['unresolved'] += $cnt;
			} else {
				$stats['resolved'] += $cnt;
			}
			if ( isset( $stats[ $row->type ] ) ) {
				$stats[ $row->type ] += $cnt;
			}
		}
		return $stats;
	}

	public static function get_flare_top_errors( int $limit = 10 ): array {
		global $wpdb;
		$table = self::table( 'flare_events' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT message, type, COUNT(*) as occurrences, MAX(created_at) as last_seen, SUM(resolved=0) as unresolved
				 FROM {$table}
				 GROUP BY message, type
				 ORDER BY occurrences DESC
				 LIMIT %d",
				$limit
			)
		);
	}

	/* ══════════════════════════════════════════════════════ */

	public static function reset_demo(): void {
		global $wpdb;
		$tables = array( 'messages', 'threads', 'deliverables', 'milestones', 'checklist_items', 'onboarding_submissions', 'files', 'reports', 'contracts', 'project_phases', 'analytics_integrations', 'staff_assignments', 'clients', 'flare_events', 'activity', 'invoices', 'invoice_items', 'projects' );
		foreach ( $tables as $t ) {
			$wpdb->query( "TRUNCATE TABLE " . self::table( $t ) );
		}
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Activity Feed
	   ══════════════════════════════════════════════════════ */

	public static function log_activity( int $client_id, string $action, string $description, ?int $user_id = null, ?string $user_name = null, ?array $meta = null ): void {
		global $wpdb;
		if ( ! $user_id ) {
			$user_id   = get_current_user_id() ?: null;
			$user_name = $user_id ? ( get_userdata( $user_id )->display_name ?? null ) : null;
		}
		$wpdb->insert( self::table( 'activity' ), array(
			'client_id'   => $client_id,
			'user_id'     => $user_id,
			'user_name'   => $user_name,
			'action'      => $action,
			'description' => $description,
			'meta'        => $meta ? wp_json_encode( $meta ) : null,
			'created_at'  => current_time( 'mysql' ),
		) );
	}

	public static function get_activity( int $client_id, int $limit = 40 ): array {
		global $wpdb;
		$table = self::table( 'activity' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC LIMIT %d", $client_id, $limit )
		);
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Invoices
	   ══════════════════════════════════════════════════════ */

	public static function get_invoices( int $client_id ): array {
		global $wpdb;
		$invoices = self::table( 'invoices' );
		$items    = self::table( 'invoice_items' );
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$invoices} WHERE client_id = %d ORDER BY created_at DESC", $client_id ) );
		foreach ( $rows as $inv ) {
			$inv->line_items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items} WHERE invoice_id = %d ORDER BY id ASC", $inv->id ) );
		}
		return $rows;
	}

	public static function get_invoice( int $id ): ?object {
		global $wpdb;
		$inv = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table( 'invoices' ) . " WHERE id = %d", $id ) );
		if ( $inv ) {
			$inv->line_items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::table( 'invoice_items' ) . " WHERE invoice_id = %d ORDER BY id ASC", $id ) );
		}
		return $inv;
	}

	public static function create_invoice( int $client_id, array $data ): ?object {
		global $wpdb;
		$wpdb->insert( self::table( 'invoices' ), array(
			'client_id'  => $client_id,
			'title'      => $data['title'],
			'amount'     => $data['amount'] ?? 0,
			'due_date'   => $data['due_date'] ?? null,
			'status'     => 'draft',
			'notes'      => $data['notes'] ?? null,
			'created_at' => current_time( 'mysql' ),
		) );
		$invoice_id = (int) $wpdb->insert_id;
		if ( ! $invoice_id ) return null;
		if ( ! empty( $data['line_items'] ) ) {
			foreach ( $data['line_items'] as $item ) {
				$wpdb->insert( self::table( 'invoice_items' ), array(
					'invoice_id'  => $invoice_id,
					'description' => sanitize_text_field( $item['description'] ?? '' ),
					'quantity'    => (float) ( $item['quantity'] ?? 1 ),
					'unit_price'  => (float) ( $item['unit_price'] ?? 0 ),
				) );
			}
		}
		return self::get_invoice( $invoice_id );
	}

	public static function update_invoice( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'amount', 'due_date', 'status', 'notes' );
		$update  = array();
		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
			}
		}
		if ( empty( $update ) ) return false;
		return (bool) $wpdb->update( self::table( 'invoices' ), $update, array( 'id' => $id ) );
	}

	public static function delete_invoice( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table( 'invoice_items' ), array( 'invoice_id' => $id ) );
		$wpdb->delete( self::table( 'invoices' ), array( 'id' => $id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Projects
	   ══════════════════════════════════════════════════════ */

	public static function get_projects( int $client_id ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM " . self::table( 'projects' ) . " WHERE client_id = %d ORDER BY sort_order ASC, created_at ASC", $client_id )
		);
	}

	public static function get_project( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table( 'projects' ) . " WHERE id = %d", $id ) );
	}

	public static function create_project( int $client_id, string $title ): ?object {
		global $wpdb;
		$wpdb->insert( self::table( 'projects' ), array(
			'client_id'  => $client_id,
			'title'      => $title,
			'status'     => 'active',
			'created_at' => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id ? self::get_project( (int) $wpdb->insert_id ) : null;
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Reorder
	   ══════════════════════════════════════════════════════ */

	public static function reorder_items( string $table_name, array $ordered_ids ): void {
		global $wpdb;
		$table = self::table( $table_name );
		foreach ( $ordered_ids as $sort => $id ) {
			$wpdb->update( $table, array( 'sort_order' => (int) $sort * 10 ), array( 'id' => (int) $id ) );
		}
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Completion percentage
	   ══════════════════════════════════════════════════════ */

	public static function get_clients_with_completion(): array {
		global $wpdb;
		$clients    = self::table( 'clients' );
		$milestones = self::table( 'milestones' );

		return $wpdb->get_results(
			"SELECT c.*,
			        COUNT(m.id) AS milestone_total,
			        SUM(CASE WHEN m.status = 'completed' THEN 1 ELSE 0 END) AS milestone_done
			 FROM {$clients} c
			 LEFT JOIN {$milestones} m ON m.client_id = c.id
			 GROUP BY c.id
			 ORDER BY c.created_at DESC"
		);
	}

	/* ══════════════════════════════════════════════════════
	   Query helpers -- Contract signing
	   ══════════════════════════════════════════════════════ */

	public static function get_contract_by_token( string $token ): ?object {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM " . self::table( 'contracts' ) . " WHERE signature_token = %s LIMIT 1", $token )
		);
	}

	public static function sign_contract( int $id, string $name, string $email ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			self::table( 'contracts' ),
			array(
				'status'          => 'signed',
				'signed_by_name'  => $name,
				'signed_by_email' => $email,
				'signed_at'       => current_time( 'mysql' ),
				'signed_date'     => current_time( 'Y-m-d' ),
			),
			array( 'id' => $id )
		);
	}
}
