<?php
defined( 'ABSPATH' ) || exit;

/**
 * Dashboard repository.
 *
 * Owns the cross-client agency dashboard summary aggregation. Extracted from Duo_DB.
 * Cross-domain calls route through the Duo_DB facade.
 */
class Duo_Repo_Dashboard {

	/**
	 * Returns cross-client summary for the agency dashboard.
	 * @return array{ needs_action: array, waiting_on_client: array, upcoming_due: array }
	 */
	public static function get_dashboard_summary( ?int $staff_user_id = null ): array {
		global $wpdb;

		$clients      = Duo_DB::table( 'clients' );
		$milestones   = Duo_DB::table( 'milestones' );
		$deliverables = Duo_DB::table( 'deliverables' );
		$staff_join   = '';
		$staff_where  = '';

		if ( $staff_user_id ) {
			$sa          = Duo_DB::table( 'staff_assignments' );
			$staff_join  = "INNER JOIN {$sa} sa ON sa.client_id = c.id AND sa.staff_user_id = " . (int) $staff_user_id;
		}

		// Milestones in progress + deliverables awaiting review
		$needs_action_milestones = $wpdb->get_results(
			"SELECT m.id, m.title, m.status, m.due_date, c.id AS client_id, c.name AS client_name, 'milestone' AS item_type
			 FROM {$milestones} m
			 INNER JOIN {$clients} c ON m.client_id = c.id
			 {$staff_join}
			 WHERE m.status = 'in_progress'
			 ORDER BY m.due_date ASC
			 LIMIT 20"
		);

		$needs_action_deliverables = $wpdb->get_results(
			"SELECT d.id, d.title, d.status, d.revision_count, d.revision_limit, c.id AS client_id, c.name AS client_name, 'deliverable' AS item_type
			 FROM {$deliverables} d
			 INNER JOIN {$clients} c ON d.client_id = c.id
			 {$staff_join}
			 WHERE d.status = 'in_review'
			 ORDER BY d.created_at DESC
			 LIMIT 20"
		);

		// Milestones blocked on client
		$waiting = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.title, m.waiting_reason, m.due_date,
				        c.id AS client_id, c.name AS client_name,
				        DATEDIFF(%s, m.created_at) AS days_waiting
				 FROM {$milestones} m
				 INNER JOIN {$clients} c ON m.client_id = c.id
				 {$staff_join}
				 WHERE m.status = 'waiting_on_client'
				 ORDER BY m.due_date ASC
				 LIMIT 20",
				current_time( 'mysql' )
			)
		);

		// Milestones due in the next 14 days (not completed)
		$upcoming = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.title, m.status, m.due_date,
				        c.id AS client_id, c.name AS client_name,
				        DATEDIFF(m.due_date, %s) AS days_until_due
				 FROM {$milestones} m
				 INNER JOIN {$clients} c ON m.client_id = c.id
				 {$staff_join}
				 WHERE m.status NOT IN ('completed')
				   AND m.due_date BETWEEN %s AND DATE_ADD(%s, INTERVAL 14 DAY)
				 ORDER BY m.due_date ASC
				 LIMIT 20",
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' )
			)
		);

		$reports_due = Duo_Repo_Reports::get_all_reports_due( 7, $staff_user_id );

		return array(
			'needs_action'     => array_merge(
				array_values( (array) $needs_action_milestones ),
				array_values( (array) $needs_action_deliverables )
			),
			'waiting_on_client' => array_values( (array) $waiting ),
			'upcoming_due'      => array_values( (array) $upcoming ),
			'reports_due'       => array_values( (array) $reports_due ),
		);
	}
}
