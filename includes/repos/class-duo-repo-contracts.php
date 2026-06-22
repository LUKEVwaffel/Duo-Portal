<?php
defined( 'ABSPATH' ) || exit;

/**
 * Contracts repository.
 *
 * Owns contracts, signing-token lookups, and signature capture. Extracted from Duo_DB.
 */
class Duo_Repo_Contracts {

	public static function get_contracts( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'contracts' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC", $client_id )
		);
	}

	public static function get_contract( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'contracts' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function create_contract( array $data ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'contracts' );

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
		return (bool) $wpdb->update( Duo_DB::table( 'contracts' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_contract( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( Duo_DB::table( 'contracts' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function get_contract_by_token( string $token ): ?object {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM " . Duo_DB::table( 'contracts' ) . " WHERE signature_token = %s LIMIT 1", $token )
		);
	}

	public static function sign_contract( int $id, string $name, string $email ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			Duo_DB::table( 'contracts' ),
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
