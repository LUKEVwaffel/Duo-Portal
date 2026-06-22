<?php
defined( 'ABSPATH' ) || exit;

/**
 * Duo_DB -- schema authority + thin facade.
 *
 * Owns table naming, activation, and schema (create_tables). All domain query
 * logic was extracted into includes/repos/class-duo-repo-*.php during the
 * god-object split. The query methods below delegate to those repos so existing
 * Duo_DB:: call sites keep working unchanged. New code should call the repos directly.
 *
 * Methods that genuinely belong to schema/dev tooling (seed/reset/reorder) keep
 * their bodies here.
 */
class Duo_DB {

	/* ── Table helpers ─────────────────────────────────── */

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'duo_' . $name;
	}

	/* ── Activation: create tables ─────────────────────── */

	/** Increment whenever the schema changes. */
	const DB_VERSION = 11;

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

			self::backfill_nudge_timestamps();
		}
	}

	/**
	 * One-time backfill: stamp nudge_last_sent = NOW() on all pre-existing
	 * checklist + deliverable rows so the first nudge cron after deploy does not
	 * blast every already-stale item at once. Rows created after this point keep
	 * the NULL default and follow normal nudge timing. Idempotent: only touches
	 * rows where the column is still NULL.
	 */
	private static function backfill_nudge_timestamps(): void {
		if ( get_option( 'duo_nudge_backfilled', '' ) ) {
			return;
		}
		global $wpdb;
		foreach ( array( 'checklist_items', 'deliverables' ) as $name ) {
			$table = self::table( $name );
			$wpdb->query( "UPDATE {$table} SET nudge_last_sent = NOW() WHERE nudge_last_sent IS NULL" );
		}
		update_option( 'duo_nudge_backfilled', '1', false );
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
		$agency_settings = self::table( 'agency_settings' );
		$change_orders   = self::table( 'change_orders' );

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
  scope_status varchar(20) NOT NULL DEFAULT 'in-scope',
  notes text DEFAULT NULL,
  preview_url varchar(1000) DEFAULT NULL,
  sort_order int NOT NULL DEFAULT 0,
  nudge_last_sent datetime DEFAULT NULL,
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
  nudge_last_sent datetime DEFAULT NULL,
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
  pause_flagged_at datetime DEFAULT NULL,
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

CREATE TABLE {$agency_settings} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  setting_key varchar(100) NOT NULL,
  setting_value longtext DEFAULT NULL,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY setting_key (setting_key)
) {$charset};

CREATE TABLE {$change_orders} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  client_id bigint(20) unsigned NOT NULL,
  deliverable_id bigint(20) unsigned DEFAULT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  title varchar(255) NOT NULL,
  description text DEFAULT NULL,
  revision_count int NOT NULL DEFAULT 0,
  amount decimal(10,2) DEFAULT NULL,
  status varchar(30) NOT NULL DEFAULT 'pending',
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY client_id (client_id),
  KEY deliverable_id (deliverable_id)
) {$charset};
";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/* ══════════════════════════════════════════════════════
	   Generic helper -- reorder (kept here; used across domains)
	   ══════════════════════════════════════════════════════ */

	public static function reorder_items( string $table_name, array $ordered_ids ): void {
		global $wpdb;
		$table = self::table( $table_name );
		foreach ( $ordered_ids as $sort => $id ) {
			$wpdb->update( $table, array( 'sort_order' => (int) $sort * 10 ), array( 'id' => (int) $id ) );
		}
	}

	/* ══════════════════════════════════════════════════════
	   Seed / Reset (dev tooling -- kept here, calls facade delegators)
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
		Duo_Repo_Onboarding::create_default_checklist( $client1 );
		Duo_Repo_Onboarding::create_default_checklist( $client2 );

		// Onboarding submission for client 1 (partially filled)
		Duo_Repo_Onboarding::create_onboarding_submission_if_missing( $client1 );
	}

	public static function reset_demo(): void {
		global $wpdb;
		$tables = array( 'messages', 'threads', 'deliverables', 'milestones', 'checklist_items', 'onboarding_submissions', 'files', 'reports', 'contracts', 'project_phases', 'analytics_integrations', 'staff_assignments', 'clients', 'flare_events', 'activity', 'invoices', 'invoice_items', 'projects' );
		foreach ( $tables as $t ) {
			$wpdb->query( "TRUNCATE TABLE " . self::table( $t ) );
		}
	}
}
