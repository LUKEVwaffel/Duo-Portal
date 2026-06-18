<?php
defined( 'ABSPATH' ) || exit;

/**
 * Activity repository.
 *
 * Owns the per-client activity feed and the Flare error-reporting events. Extracted from Duo_DB.
 */
class Duo_Repo_Activity {

	/* ── Activity feed ── */

	public static function log_activity( int $client_id, string $action, string $description, ?int $user_id = null, ?string $user_name = null, ?array $meta = null ): void {
		global $wpdb;
		if ( ! $user_id ) {
			$user_id   = get_current_user_id() ?: null;
			$user_name = $user_id ? ( get_userdata( $user_id )->display_name ?? null ) : null;
		}
		$wpdb->insert( Duo_DB::table( 'activity' ), array(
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
		$table = Duo_DB::table( 'activity' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY created_at DESC LIMIT %d", $client_id, $limit )
		);
	}

	/* ── Flare (error reporting) ── */

	public static function create_flare_event( string $type, string $message, array $data = [] ): ?int {
		global $wpdb;
		$wpdb->insert( Duo_DB::table( 'flare_events' ), array(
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
		$table = Duo_DB::table( 'flare_events' );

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
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . Duo_DB::table( 'flare_events' ) . " WHERE id = %d", $id ) );
	}

	public static function resolve_flare_event( int $id ): void {
		global $wpdb;
		$wpdb->update( Duo_DB::table( 'flare_events' ), array( 'resolved' => 1 ), array( 'id' => $id ) );
	}

	public static function resolve_all_flare_events( string $type = '' ): int {
		global $wpdb;
		$table = Duo_DB::table( 'flare_events' );
		if ( $type ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET resolved = 1 WHERE resolved = 0 AND type = %s", $type ) );
		} else {
			$wpdb->query( "UPDATE {$table} SET resolved = 1 WHERE resolved = 0" );
		}
		return (int) $wpdb->rows_affected;
	}

	public static function count_unresolved_flare_events(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Duo_DB::table( 'flare_events' ) . " WHERE resolved = 0" );
	}

	public static function get_flare_stats(): array {
		global $wpdb;
		$table = Duo_DB::table( 'flare_events' );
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
		$table = Duo_DB::table( 'flare_events' );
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
}
