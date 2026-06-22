<?php
defined( 'ABSPATH' ) || exit;

/**
 * Files repository.
 *
 * Owns file metadata rows. Extracted from Duo_DB.
 */
class Duo_Repo_Files {

	public static function get_files( int $client_id, ?string $context = null, ?int $deliverable_id = null ): array {
		global $wpdb;
		$table = Duo_DB::table( 'files' );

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
		$table = Duo_DB::table( 'files' );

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
		$table = Duo_DB::table( 'files' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function delete_file( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( Duo_DB::table( 'files' ), array( 'id' => $id ), array( '%d' ) );
	}
}
