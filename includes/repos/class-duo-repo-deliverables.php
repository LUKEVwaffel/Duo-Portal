<?php
defined( 'ABSPATH' ) || exit;

/**
 * Deliverables repository.
 *
 * Owns deliverable CRUD, status transitions, and revision counting.
 * Extracted from Duo_DB (god-object split). Schema/table naming stays in Duo_DB::table().
 */
class Duo_Repo_Deliverables {

	public static function get_deliverables( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'deliverables' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC", $client_id )
		);
	}

	public static function get_deliverable( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'deliverables' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	public static function create_deliverable( array $data ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'deliverables' );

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
		$allowed = array( 'title', 'status', 'revision_limit', 'notes', 'scope_status' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = $key === 'revision_limit' ? '%d' : '%s';
			}
		}

		if ( empty( $update ) ) return false;

		return (bool) $wpdb->update( Duo_DB::table( 'deliverables' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function update_deliverable_status( int $id, string $status ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			Duo_DB::table( 'deliverables' ),
			array( 'status' => $status ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function increment_deliverable_revision( int $id ): bool {
		global $wpdb;
		$table = Duo_DB::table( 'deliverables' );
		return (bool) $wpdb->query(
			$wpdb->prepare( "UPDATE {$table} SET revision_count = revision_count + 1 WHERE id = %d", $id )
		);
	}

	/** Stamp nudge_last_sent = NOW() for the cooldown window. */
	public static function touch_deliverable_nudge( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			Duo_DB::table( 'deliverables' ),
			array( 'nudge_last_sent' => current_time( 'mysql' ) ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Deliverables awaiting client action (status 'submitted') whose last nudge is
	 * older than the cooldown window, or never nudged.
	 *
	 * @param int $cooldown_days Minimum days between nudges for the same item.
	 */
	public static function get_stale_for_nudge( int $cooldown_days ): array {
		global $wpdb;
		$table = Duo_DB::table( 'deliverables' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table}
				 WHERE status = 'submitted'
				   AND ( nudge_last_sent IS NULL OR DATEDIFF( NOW(), nudge_last_sent ) >= %d )",
				$cooldown_days
			)
		);
	}
}
