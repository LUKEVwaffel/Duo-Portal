<?php
defined( 'ABSPATH' ) || exit;

/**
 * Clients repository.
 *
 * Owns client CRUD, access checks, staff assignments, client-user provisioning,
 * billing fields on the client row, and completion rollups.
 * Extracted from Duo_DB. Cross-domain calls route through the Duo_DB facade.
 */
class Duo_Repo_Clients {

	public static function get_clients( ?int $wp_user_id = null, ?int $staff_user_id = null ): array {
		global $wpdb;
		$table = Duo_DB::table( 'clients' );

		if ( $wp_user_id ) {
			return $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE wp_user_id = %d ORDER BY created_at DESC", $wp_user_id )
			);
		}

		if ( $staff_user_id ) {
			$staff_table = Duo_DB::table( 'staff_assignments' );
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

		$wpdb->insert( Duo_DB::table( 'clients' ), array_filter( array_merge( array(
			'name'       => $name,
			'wp_user_id' => $wp_user_id,
			'status'     => 'active',
			'created_at' => current_time( 'mysql' ),
		), array_intersect_key( $extra, array_flip( array( 'business_name', 'email', 'phone', 'website' ) ) ) ), fn( $v ) => $v !== null && $v !== '' ) );

		if ( ! $wpdb->insert_id ) return null;

		// Save before subsequent inserts overwrite $wpdb->insert_id.
		$client_id = (int) $wpdb->insert_id;

		Duo_Repo_Onboarding::create_default_checklist( $client_id );
		Duo_Repo_Onboarding::create_onboarding_submission_if_missing( $client_id );
		Duo_Repo_Projects::create_default_phases( $client_id );

		return self::get_client( $client_id );
	}

	public static function get_client( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'clients' );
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
			$wpdb->update( Duo_DB::table( 'clients' ), $update, array( 'id' => $client_id ) );
		}
	}

	public static function get_client_by_user( int $wp_user_id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'clients' );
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

	/* ── Staff assignments ── */

	public static function get_staff_for_client( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'staff_assignments' );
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
				"SELECT id FROM " . Duo_DB::table( 'staff_assignments' ) . " WHERE client_id = %d AND staff_user_id = %d",
				$client_id, $staff_user_id
			)
		);
		if ( $existing ) return true; // already assigned

		$wpdb->insert( Duo_DB::table( 'staff_assignments' ), array(
			'client_id'     => $client_id,
			'staff_user_id' => $staff_user_id,
			'assigned_at'   => current_time( 'mysql' ),
		) );
		return (bool) $wpdb->insert_id;
	}

	public static function remove_staff_assignment( int $client_id, int $staff_user_id ): void {
		global $wpdb;
		$wpdb->delete( Duo_DB::table( 'staff_assignments' ), array(
			'client_id'     => $client_id,
			'staff_user_id' => $staff_user_id,
		) );
	}

	public static function staff_is_assigned( int $client_id, int $staff_user_id ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM " . Duo_DB::table( 'staff_assignments' ) . " WHERE client_id = %d AND staff_user_id = %d",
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

	/* ── Billing fields on the client row ── */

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

		return (bool) $wpdb->update( Duo_DB::table( 'clients' ), $update, array( 'id' => $client_id ), $formats, array( '%d' ) );
	}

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
			Duo_DB::table( 'clients' ),
			array( 'wp_user_id' => $user_id ),
			array( 'id' => $client_id )
		);

		return array( 'user_id' => $user_id, 'password' => $password );
	}

	public static function get_clients_with_completion(): array {
		global $wpdb;
		$clients    = Duo_DB::table( 'clients' );
		$milestones = Duo_DB::table( 'milestones' );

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
}
