<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reports repository.
 *
 * Owns scheduled client reports and the cross-client "reports due" query. Extracted from Duo_DB.
 */
class Duo_Repo_Reports {

	public static function get_reports( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'reports' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY next_due_date ASC", $client_id )
		);
	}

	public static function get_all_reports_due( int $days = 7, ?int $staff_user_id = null, bool $notify_only = false ): array {
		global $wpdb;
		$reports      = Duo_DB::table( 'reports' );
		$clients      = Duo_DB::table( 'clients' );
		$staff_join   = '';
		$notify_where = $notify_only ? ' AND c.notify_reports = 1' : '';

		if ( $staff_user_id ) {
			$sa         = Duo_DB::table( 'staff_assignments' );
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
		$table = Duo_DB::table( 'reports' );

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

		return (bool) $wpdb->update( Duo_DB::table( 'reports' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_report( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( Duo_DB::table( 'reports' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function get_report( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'reports' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}
}
