<?php
defined( 'ABSPATH' ) || exit;

/**
 * Messages repository.
 *
 * Owns client threads and messages. Extracted from Duo_DB.
 */
class Duo_Repo_Messages {

	public static function get_messages( int $client_id, int $limit = 50 ): array {
		global $wpdb;
		$threads  = Duo_DB::table( 'threads' );
		$messages = Duo_DB::table( 'messages' );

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
		$table = Duo_DB::table( 'threads' );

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
		$table = Duo_DB::table( 'messages' );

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
}
