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
	   Facade delegators -- Clients (Duo_Repo_Clients)
	   ══════════════════════════════════════════════════════ */

	public static function get_clients( ?int $wp_user_id = null, ?int $staff_user_id = null ): array {
		return Duo_Repo_Clients::get_clients( $wp_user_id, $staff_user_id );
	}

	public static function create_client( string $name, ?int $wp_user_id = null, array $extra = [] ): ?object {
		return Duo_Repo_Clients::create_client( $name, $wp_user_id, $extra );
	}

	public static function get_client( int $id ): ?object {
		return Duo_Repo_Clients::get_client( $id );
	}

	public static function update_client_notifications( int $client_id, array $prefs ): void {
		Duo_Repo_Clients::update_client_notifications( $client_id, $prefs );
	}

	public static function get_client_by_user( int $wp_user_id ): ?object {
		return Duo_Repo_Clients::get_client_by_user( $wp_user_id );
	}

	public static function user_can_access_client( int $client_id ): bool {
		return Duo_Repo_Clients::user_can_access_client( $client_id );
	}

	public static function is_agency(): bool {
		return Duo_Repo_Clients::is_agency();
	}

	public static function is_staff(): bool {
		return Duo_Repo_Clients::is_staff();
	}

	public static function get_staff_for_client( int $client_id ): array {
		return Duo_Repo_Clients::get_staff_for_client( $client_id );
	}

	public static function add_staff_assignment( int $client_id, int $staff_user_id ): bool {
		return Duo_Repo_Clients::add_staff_assignment( $client_id, $staff_user_id );
	}

	public static function remove_staff_assignment( int $client_id, int $staff_user_id ): void {
		Duo_Repo_Clients::remove_staff_assignment( $client_id, $staff_user_id );
	}

	public static function staff_is_assigned( int $client_id, int $staff_user_id ): bool {
		return Duo_Repo_Clients::staff_is_assigned( $client_id, $staff_user_id );
	}

	public static function get_staff_users(): array {
		return Duo_Repo_Clients::get_staff_users();
	}

	public static function update_client_billing( int $client_id, array $fields ): bool {
		return Duo_Repo_Clients::update_client_billing( $client_id, $fields );
	}

	public static function create_client_user( int $client_id, string $email, string $display_name ) {
		return Duo_Repo_Clients::create_client_user( $client_id, $email, $display_name );
	}

	public static function get_clients_with_completion(): array {
		return Duo_Repo_Clients::get_clients_with_completion();
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Projects / Milestones / Phases (Duo_Repo_Projects)
	   ══════════════════════════════════════════════════════ */

	public static function get_milestones( int $client_id ): array {
		return Duo_Repo_Projects::get_milestones( $client_id );
	}

	public static function create_milestone( array $data ): ?object {
		return Duo_Repo_Projects::create_milestone( $data );
	}

	public static function update_milestone( int $id, array $fields ): bool {
		return Duo_Repo_Projects::update_milestone( $id, $fields );
	}

	public static function delete_milestone( int $id ): bool {
		return Duo_Repo_Projects::delete_milestone( $id );
	}

	public static function get_milestone( int $id ): ?object {
		return Duo_Repo_Projects::get_milestone( $id );
	}

	public static function get_phases( int $client_id ): array {
		return Duo_Repo_Projects::get_phases( $client_id );
	}

	public static function get_phase( int $id ): ?object {
		return Duo_Repo_Projects::get_phase( $id );
	}

	public static function create_phase( array $data ): ?object {
		return Duo_Repo_Projects::create_phase( $data );
	}

	public static function update_phase( int $id, array $fields ): bool {
		return Duo_Repo_Projects::update_phase( $id, $fields );
	}

	public static function delete_phase( int $id ): bool {
		return Duo_Repo_Projects::delete_phase( $id );
	}

	public static function create_default_phases( int $client_id ): void {
		Duo_Repo_Projects::create_default_phases( $client_id );
	}

	public static function get_projects( int $client_id ): array {
		return Duo_Repo_Projects::get_projects( $client_id );
	}

	public static function get_project( int $id ): ?object {
		return Duo_Repo_Projects::get_project( $id );
	}

	public static function create_project( int $client_id, string $title ): ?object {
		return Duo_Repo_Projects::create_project( $client_id, $title );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Deliverables (Duo_Repo_Deliverables)
	   ══════════════════════════════════════════════════════ */

	public static function get_deliverables( int $client_id ): array {
		return Duo_Repo_Deliverables::get_deliverables( $client_id );
	}

	public static function get_deliverable( int $id ): ?object {
		return Duo_Repo_Deliverables::get_deliverable( $id );
	}

	public static function create_deliverable( array $data ): ?object {
		return Duo_Repo_Deliverables::create_deliverable( $data );
	}

	public static function update_deliverable( int $id, array $fields ): bool {
		return Duo_Repo_Deliverables::update_deliverable( $id, $fields );
	}

	public static function update_deliverable_status( int $id, string $status ): bool {
		return Duo_Repo_Deliverables::update_deliverable_status( $id, $status );
	}

	public static function increment_deliverable_revision( int $id ): bool {
		return Duo_Repo_Deliverables::increment_deliverable_revision( $id );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Messages (Duo_Repo_Messages)
	   ══════════════════════════════════════════════════════ */

	public static function get_messages( int $client_id, int $limit = 50 ): array {
		return Duo_Repo_Messages::get_messages( $client_id, $limit );
	}

	public static function ensure_thread( int $client_id ): int {
		return Duo_Repo_Messages::ensure_thread( $client_id );
	}

	public static function create_message( int $thread_id, string $author_type, string $author_name, string $body ): ?object {
		return Duo_Repo_Messages::create_message( $thread_id, $author_type, $author_name, $body );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Onboarding / Checklist (Duo_Repo_Onboarding)
	   ══════════════════════════════════════════════════════ */

	public static function get_checklist_items( int $client_id ): array {
		return Duo_Repo_Onboarding::get_checklist_items( $client_id );
	}

	public static function get_checklist_item( int $id ): ?object {
		return Duo_Repo_Onboarding::get_checklist_item( $id );
	}

	public static function create_checklist_item( array $data ): ?object {
		return Duo_Repo_Onboarding::create_checklist_item( $data );
	}

	public static function update_checklist_status( int $item_id, string $status ): bool {
		return Duo_Repo_Onboarding::update_checklist_status( $item_id, $status );
	}

	public static function update_checklist_item( int $item_id, array $fields ): bool {
		return Duo_Repo_Onboarding::update_checklist_item( $item_id, $fields );
	}

	public static function create_default_checklist( int $client_id ): void {
		Duo_Repo_Onboarding::create_default_checklist( $client_id );
	}

	public static function get_onboarding_submission( int $client_id ): ?object {
		return Duo_Repo_Onboarding::get_onboarding_submission( $client_id );
	}

	public static function create_onboarding_submission_if_missing( int $client_id ): object {
		return Duo_Repo_Onboarding::create_onboarding_submission_if_missing( $client_id );
	}

	public static function update_onboarding_submission( int $client_id, array $fields ): bool {
		return Duo_Repo_Onboarding::update_onboarding_submission( $client_id, $fields );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Dashboard (Duo_Repo_Dashboard)
	   ══════════════════════════════════════════════════════ */

	public static function get_dashboard_summary( ?int $staff_user_id = null ): array {
		return Duo_Repo_Dashboard::get_dashboard_summary( $staff_user_id );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Integrations (Duo_Repo_Integrations)
	   ══════════════════════════════════════════════════════ */

	public static function get_analytics_integration( int $client_id ): object {
		return Duo_Repo_Integrations::get_analytics_integration( $client_id );
	}

	public static function upsert_analytics_integration( int $client_id, array $fields ): object {
		return Duo_Repo_Integrations::upsert_analytics_integration( $client_id, $fields );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Files (Duo_Repo_Files)
	   ══════════════════════════════════════════════════════ */

	public static function get_files( int $client_id, ?string $context = null, ?int $deliverable_id = null ): array {
		return Duo_Repo_Files::get_files( $client_id, $context, $deliverable_id );
	}

	public static function create_file( array $data ): ?object {
		return Duo_Repo_Files::create_file( $data );
	}

	public static function get_file( int $id ): ?object {
		return Duo_Repo_Files::get_file( $id );
	}

	public static function delete_file( int $id ): bool {
		return Duo_Repo_Files::delete_file( $id );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Reports (Duo_Repo_Reports)
	   ══════════════════════════════════════════════════════ */

	public static function get_reports( int $client_id ): array {
		return Duo_Repo_Reports::get_reports( $client_id );
	}

	public static function get_all_reports_due( int $days = 7, ?int $staff_user_id = null, bool $notify_only = false ): array {
		return Duo_Repo_Reports::get_all_reports_due( $days, $staff_user_id, $notify_only );
	}

	public static function create_report( array $data ): ?object {
		return Duo_Repo_Reports::create_report( $data );
	}

	public static function update_report( int $id, array $fields ): bool {
		return Duo_Repo_Reports::update_report( $id, $fields );
	}

	public static function delete_report( int $id ): bool {
		return Duo_Repo_Reports::delete_report( $id );
	}

	public static function get_report( int $id ): ?object {
		return Duo_Repo_Reports::get_report( $id );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Contracts (Duo_Repo_Contracts)
	   ══════════════════════════════════════════════════════ */

	public static function get_contracts( int $client_id ): array {
		return Duo_Repo_Contracts::get_contracts( $client_id );
	}

	public static function get_contract( int $id ): ?object {
		return Duo_Repo_Contracts::get_contract( $id );
	}

	public static function create_contract( array $data ): ?object {
		return Duo_Repo_Contracts::create_contract( $data );
	}

	public static function update_contract( int $id, array $fields ): bool {
		return Duo_Repo_Contracts::update_contract( $id, $fields );
	}

	public static function delete_contract( int $id ): bool {
		return Duo_Repo_Contracts::delete_contract( $id );
	}

	public static function get_contract_by_token( string $token ): ?object {
		return Duo_Repo_Contracts::get_contract_by_token( $token );
	}

	public static function sign_contract( int $id, string $name, string $email ): bool {
		return Duo_Repo_Contracts::sign_contract( $id, $name, $email );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Invoices (Duo_Repo_Invoices)
	   ══════════════════════════════════════════════════════ */

	public static function get_invoices( int $client_id ): array {
		return Duo_Repo_Invoices::get_invoices( $client_id );
	}

	public static function get_invoice( int $id ): ?object {
		return Duo_Repo_Invoices::get_invoice( $id );
	}

	public static function create_invoice( int $client_id, array $data ): ?object {
		return Duo_Repo_Invoices::create_invoice( $client_id, $data );
	}

	public static function update_invoice( int $id, array $fields ): bool {
		return Duo_Repo_Invoices::update_invoice( $id, $fields );
	}

	public static function delete_invoice( int $id ): void {
		Duo_Repo_Invoices::delete_invoice( $id );
	}

	/* ══════════════════════════════════════════════════════
	   Facade delegators -- Activity + Flare (Duo_Repo_Activity)
	   ══════════════════════════════════════════════════════ */

	public static function log_activity( int $client_id, string $action, string $description, ?int $user_id = null, ?string $user_name = null, ?array $meta = null ): void {
		Duo_Repo_Activity::log_activity( $client_id, $action, $description, $user_id, $user_name, $meta );
	}

	public static function get_activity( int $client_id, int $limit = 40 ): array {
		return Duo_Repo_Activity::get_activity( $client_id, $limit );
	}

	public static function create_flare_event( string $type, string $message, array $data = [] ): ?int {
		return Duo_Repo_Activity::create_flare_event( $type, $message, $data );
	}

	public static function get_flare_events( $filter = null, int $limit = 100, int $offset = 0 ): array {
		return Duo_Repo_Activity::get_flare_events( $filter, $limit, $offset );
	}

	public static function get_flare_event( int $id ): ?object {
		return Duo_Repo_Activity::get_flare_event( $id );
	}

	public static function resolve_flare_event( int $id ): void {
		Duo_Repo_Activity::resolve_flare_event( $id );
	}

	public static function resolve_all_flare_events( string $type = '' ): int {
		return Duo_Repo_Activity::resolve_all_flare_events( $type );
	}

	public static function count_unresolved_flare_events(): int {
		return Duo_Repo_Activity::count_unresolved_flare_events();
	}

	public static function get_flare_stats(): array {
		return Duo_Repo_Activity::get_flare_stats();
	}

	public static function get_flare_top_errors( int $limit = 10 ): array {
		return Duo_Repo_Activity::get_flare_top_errors( $limit );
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
		self::create_default_checklist( $client1 );
		self::create_default_checklist( $client2 );

		// Onboarding submission for client 1 (partially filled)
		self::create_onboarding_submission_if_missing( $client1 );
	}

	public static function reset_demo(): void {
		global $wpdb;
		$tables = array( 'messages', 'threads', 'deliverables', 'milestones', 'checklist_items', 'onboarding_submissions', 'files', 'reports', 'contracts', 'project_phases', 'analytics_integrations', 'staff_assignments', 'clients', 'flare_events', 'activity', 'invoices', 'invoice_items', 'projects' );
		foreach ( $tables as $t ) {
			$wpdb->query( "TRUNCATE TABLE " . self::table( $t ) );
		}
	}
}
