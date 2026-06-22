<?php
defined( 'ABSPATH' ) || exit;

/**
 * Projects repository.
 *
 * Owns projects, milestones, and project phases.
 * Extracted from Duo_DB. Cross-domain calls route through the Duo_DB facade.
 */
class Duo_Repo_Projects {

	/* ── Milestones ── */

	public static function get_milestones( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'milestones' );
		// due_date IS NULL sorts NULLs last; then by date ascending.
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY due_date IS NULL ASC, due_date ASC", $client_id )
		);
	}

	public static function create_milestone( array $data ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'milestones' );

		$wpdb->insert( $table, array(
			'client_id'      => $data['client_id'],
			'title'          => $data['title'],
			'status'         => $data['status'] ?? 'not_started',
			'due_date'       => $data['due_date'] ?? null,
			'waiting_reason' => $data['waiting_reason'] ?? null,
			'created_at'     => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;

		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id )
		);
	}

	public static function update_milestone( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'status', 'due_date', 'waiting_reason' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = '%s';
			}
		}

		if ( empty( $update ) ) return false;

		return (bool) $wpdb->update( Duo_DB::table( 'milestones' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_milestone( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( Duo_DB::table( 'milestones' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function get_milestone( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'milestones' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	/* ── Project phases ── */

	public static function get_phases( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'project_phases' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY sort_order ASC, created_at ASC", $client_id )
		);
	}

	public static function get_phase( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'project_phases' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function create_phase( array $data ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'project_phases' );

		if ( ! isset( $data['sort_order'] ) ) {
			$max = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COALESCE(MAX(sort_order),0) FROM {$table} WHERE client_id = %d", $data['client_id'] )
			);
			$data['sort_order'] = $max + 10;
		}

		$wpdb->insert( $table, array(
			'client_id'    => $data['client_id'],
			'title'        => $data['title'],
			'status'       => $data['status'] ?? 'pending',
			'sort_order'   => $data['sort_order'],
			'description'  => $data['description'] ?? null,
			'completed_at' => null,
			'created_at'   => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) return null;
		return self::get_phase( (int) $wpdb->insert_id );
	}

	public static function update_phase( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'status', 'sort_order', 'description', 'completed_at' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = $key === 'sort_order' ? '%d' : '%s';
			}
		}

		// Auto-set completed_at when status -> completed
		if ( isset( $fields['status'] ) && $fields['status'] === 'completed' && ! isset( $fields['completed_at'] ) ) {
			$update['completed_at'] = current_time( 'mysql' );
			$formats[]              = '%s';
		} elseif ( isset( $fields['status'] ) && $fields['status'] !== 'completed' && ! isset( $fields['completed_at'] ) ) {
			$update['completed_at'] = null;
			$formats[]              = '%s';
		}

		if ( empty( $update ) ) return false;
		return (bool) $wpdb->update( Duo_DB::table( 'project_phases' ), $update, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public static function delete_phase( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( Duo_DB::table( 'project_phases' ), array( 'id' => $id ), array( '%d' ) );
	}

	public static function create_default_phases( int $client_id ): void {
		$defaults = array(
			array( 'title' => 'Discovery & Strategy',   'status' => 'pending', 'sort_order' => 10 ),
			array( 'title' => 'Access & Data Setup',     'status' => 'pending', 'sort_order' => 20 ),
			array( 'title' => 'Plan & Milestones',       'status' => 'pending', 'sort_order' => 30 ),
			array( 'title' => 'Execution',               'status' => 'pending', 'sort_order' => 40 ),
			array( 'title' => 'Review & Approval',       'status' => 'pending', 'sort_order' => 50 ),
			array( 'title' => 'Launch',                  'status' => 'pending', 'sort_order' => 60 ),
			array( 'title' => 'Reporting & Optimization','status' => 'pending', 'sort_order' => 70 ),
		);
		foreach ( $defaults as $phase ) {
			self::create_phase( array_merge( $phase, array( 'client_id' => $client_id ) ) );
		}
	}

	/* ── Projects ── */

	public static function get_projects( int $client_id ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM " . Duo_DB::table( 'projects' ) . " WHERE client_id = %d ORDER BY sort_order ASC, created_at ASC", $client_id )
		);
	}

	public static function get_project( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . Duo_DB::table( 'projects' ) . " WHERE id = %d", $id ) );
	}

	public static function create_project( int $client_id, string $title ): ?object {
		global $wpdb;
		$wpdb->insert( Duo_DB::table( 'projects' ), array(
			'client_id'  => $client_id,
			'title'      => $title,
			'status'     => 'active',
			'created_at' => current_time( 'mysql' ),
		) );
		return $wpdb->insert_id ? self::get_project( (int) $wpdb->insert_id ) : null;
	}
}
