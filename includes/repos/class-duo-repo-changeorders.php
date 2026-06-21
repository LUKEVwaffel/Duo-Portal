<?php
defined( 'ABSPATH' ) || exit;

/**
 * Change orders repository.
 *
 * Owns change-order records raised when a deliverable exceeds its revision limit
 * and the work crosses from in-scope into billable out-of-scope territory.
 */
class Duo_Repo_ChangeOrders {

	public static function create( array $data ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'change_orders' );

		$row = array(
			'client_id'      => (int) ( $data['client_id'] ?? 0 ),
			'deliverable_id' => isset( $data['deliverable_id'] ) ? (int) $data['deliverable_id'] : null,
			'project_id'     => isset( $data['project_id'] ) ? (int) $data['project_id'] : null,
			'title'          => (string) ( $data['title'] ?? 'Change order' ),
			'description'    => isset( $data['description'] ) ? (string) $data['description'] : null,
			'revision_count' => (int) ( $data['revision_count'] ?? 0 ),
			'amount'         => isset( $data['amount'] ) ? (float) $data['amount'] : null,
			'status'         => (string) ( $data['status'] ?? 'pending' ),
			'created_at'     => current_time( 'mysql' ),
		);

		$ok = $wpdb->insert( $table, $row, array( '%d', '%d', '%d', '%s', '%s', '%d', '%f', '%s', '%s' ) );
		if ( ! $ok ) {
			return null;
		}
		return self::get( (int) $wpdb->insert_id );
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'change_orders' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function get_for_client( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'change_orders' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC", $client_id )
		);
	}

	/** True if a change order already exists for this deliverable (idempotency guard). */
	public static function exists_for_deliverable( int $deliverable_id ): bool {
		global $wpdb;
		$table = Duo_DB::table( 'change_orders' );
		return (bool) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE deliverable_id = %d", $deliverable_id )
		);
	}
}
