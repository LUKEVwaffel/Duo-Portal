<?php
defined( 'ABSPATH' ) || exit;

class Duo_REST {

	const API_NAMESPACE = 'duo/v1';

	/**
	 * Register all REST routes.
	 */
	public static function register_routes(): void {

		$id_arg = array(
			'id' => array( 'validate_callback' => function ( $p ) { return is_numeric( $p ); } ),
		);

		// ── Dashboard ─────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/dashboard/summary', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_dashboard_summary' ),
			'permission_callback' => array( __CLASS__, 'check_staff_or_agency' ),
		) );

		// ── Existing ──────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/me', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_me' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
		) );

		// ── Agency setup wizard + settings ─────────────────
		// Setup state drives the first-login wizard gate.
		register_rest_route( self::API_NAMESPACE, '/agency/setup-state', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_setup_state' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
		) );

		// Mark setup complete (server re-verifies the gates).
		register_rest_route( self::API_NAMESPACE, '/agency/complete-setup', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'complete_setup' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
		) );

		// Agency profile + email-provider settings (secrets never returned).
		register_rest_route( self::API_NAMESPACE, '/agency/settings', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_agency_settings' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
			array(
				'methods'             => 'PUT',
				'callback'            => array( __CLASS__, 'update_agency_settings' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
		) );

		// Mandatory email test-send gate. Returns the real provider error on failure.
		register_rest_route( self::API_NAMESPACE, '/agency/email-test', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'send_email_test' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_clients' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_client' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
		) );

		// ── Client setup wizard (create + invite in one step) ──
		register_rest_route( self::API_NAMESPACE, '/clients/setup', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'setup_client' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
		) );

		// ── Welcome email preview ──────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/email-preview', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_email_preview' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/overview', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_client_overview' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
			'args'                => $id_arg,
		) );

		// ── Onboarding ────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/onboarding', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_onboarding' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_onboarding' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
		) );

		// ── Checklist ─────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/checklist', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_checklist' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_checklist_item' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/checklist/(?P<id>\d+)', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'update_checklist_item' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/checklist/(?P<id>\d+)/submit', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'submit_checklist_item' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/checklist/(?P<id>\d+)/approve', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'approve_checklist_item' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/checklist/(?P<id>\d+)/reject', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'reject_checklist_item' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Milestones ────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/milestones', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'create_milestone' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/milestones/(?P<id>\d+)', array(
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_milestone' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_milestone' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		// ── Deliverable management ─────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/deliverables', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'create_deliverable' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/deliverables/(?P<id>\d+)', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'update_deliverable' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Deliverable approvals ─────────────────────────
		register_rest_route( self::API_NAMESPACE, '/deliverables/(?P<id>\d+)/approve', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'approve_deliverable' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/deliverables/(?P<id>\d+)/request-changes', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'request_deliverable_changes' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
			'args'                => $id_arg,
		) );

		// ── Manual nudge (agency -> client contact) ───────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/nudge', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'send_nudge' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Client invite ────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/invite', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'invite_client' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Contracts ─────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/contracts', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_contracts' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_contract' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/contracts/(?P<id>\d+)', array(
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_contract' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_contract' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		// ── Project phases ────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/phases', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_phases' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_phase' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/phases/(?P<id>\d+)', array(
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_phase' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_phase' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		// ── Files ────────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/files', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_files' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'upload_file' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/files/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_file' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Reports ───────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/reports', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_reports' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_report' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/reports/(?P<id>\d+)', array(
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_report' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_report' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/reports/(?P<id>\d+)/mark-sent', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'mark_report_sent' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Billing ───────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/billing', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'update_billing' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Analytics ────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/analytics', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_analytics' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_analytics' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		// ── Staff ───────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/staff-users', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_staff_users' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/staff', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_client_staff' ),
				'permission_callback' => array( __CLASS__, 'check_staff_or_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'add_staff' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/staff/(?P<user_id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'remove_staff' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => array_merge( $id_arg, array(
				'user_id' => array( 'validate_callback' => function ( $p ) { return is_numeric( $p ); } ),
			) ),
		) );

		// ── Messaging ─────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/messages', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'send_message' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
			'args'                => $id_arg,
		) );

		// ── Notification preferences ─────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/notifications', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'update_notifications' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Inbox unread count ────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/inbox/unread', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_inbox_unread' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
		) );

		register_rest_route( self::API_NAMESPACE, '/inbox/mark-read', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'mark_inbox_read' ),
			'permission_callback' => array( __CLASS__, 'check_read' ),
		) );

		// ── Flare (error reporting) ───────────────────────
		register_rest_route( self::API_NAMESPACE, '/flare', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'flare_log' ),
				// Allow unauthenticated reports so JS errors on login page are caught too.
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'flare_list' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/flare/(?P<id>\d+)/resolve', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'flare_resolve' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );
	

		// ── Activity feed ─────────────────────────────────
		// ── Design preview feedback ───────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/design-feedback', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_design_feedback' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_design_feedback' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/activity', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_activity' ),
			'permission_callback' => array( __CLASS__, 'check_staff_or_agency' ),
			'args'                => $id_arg,
		) );

		// ── Invoices ──────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/invoices', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_invoices' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/invoices/(?P<id>\d+)', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		// ── Digital contract signing ──────────────────────
		register_rest_route( self::API_NAMESPACE, '/contracts/(?P<id>\d+)/sign', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'sign_contract' ),
			'permission_callback' => '__return_true',
			'args'                => $id_arg,
		) );

		// ── Reorder endpoints ─────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/milestones/reorder', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'reorder_milestones' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/phases/reorder', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'reorder_phases' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/checklist/reorder', array(
			'methods'             => 'PATCH',
			'callback'            => array( __CLASS__, 'reorder_checklist' ),
			'permission_callback' => array( __CLASS__, 'check_agency' ),
			'args'                => $id_arg,
		) );

		// ── Projects ──────────────────────────────────────
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/projects', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_projects' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_project' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/projects/(?P<id>\d+)', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_project' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'PATCH',
				'callback'            => array( __CLASS__, 'update_project' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_project' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		/* ── QuickBooks endpoints ── */
		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/qb/sync', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'qb_sync_client' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/qb/invoices', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'qb_get_invoices' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'qb_create_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/clients/(?P<id>\d+)/qb/payments', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'qb_get_payments' ),
				'permission_callback' => array( __CLASS__, 'check_read' ),
				'args'                => $id_arg,
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/qb/invoices/(?P<qb_id>[\w-]+)/send', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'qb_send_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/qb/invoices/(?P<qb_id>[\w-]+)/void', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'qb_void_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
		) );

		register_rest_route( self::API_NAMESPACE, '/qb/status', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'qb_status' ),
				'permission_callback' => array( __CLASS__, 'check_agency' ),
			),
		) );

	}

	/* ══════════════════════════════════════════════════════
	   Permission callbacks
	   ══════════════════════════════════════════════════════ */

	public static function check_read(): bool {
		return is_user_logged_in() && current_user_can( 'read' );
	}

	public static function check_staff_or_agency(): bool {
		if ( ! is_user_logged_in() ) return false;
		$user = wp_get_current_user();
		return current_user_can( 'manage_options' )
			|| in_array( 'duo_staff', (array) $user->roles, true );
	}

	public static function check_agency(): bool {
		return is_user_logged_in() && Duo_Repo_Clients::is_agency();
	}

	/**
	 * Lightweight per-IP rate limit for the public flare endpoint.
	 * Allows FLARE_MAX reports per FLARE_WINDOW seconds per IP. Returns true when over the limit.
	 */
	private static function flare_rate_limited(): bool {
		$max    = 30;   // reports
		$window = 60;   // seconds
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key    = 'duo_flare_rl_' . md5( $ip );
		$count  = (int) get_transient( $key );
		if ( $count >= $max ) {
			return true;
		}
		set_transient( $key, $count + 1, $window );
		return false;
	}

	/* ══════════════════════════════════════════════════════
	   Helpers
	   ══════════════════════════════════════════════════════ */

	private static function forbidden( string $msg = 'You do not have access to this client.' ): \WP_REST_Response {
		return new \WP_REST_Response( array( 'code' => 'forbidden', 'message' => $msg ), 403 );
	}

	private static function not_found( string $msg = 'Not found.' ): \WP_REST_Response {
		return new \WP_REST_Response( array( 'code' => 'not_found', 'message' => $msg ), 404 );
	}

	private static function bad_request( string $msg ): \WP_REST_Response {
		return new \WP_REST_Response( array( 'code' => 'bad_request', 'message' => $msg ), 400 );
	}

	private static function server_error( string $msg, string $context = '' ): \WP_REST_Response {
		Duo_Flare::log( 'php_error', "REST 500: {$msg}" . ( $context ? " [{$context}]" : '' ), array(
			'url' => rest_url( self::API_NAMESPACE ),
		) );
		return new \WP_REST_Response( array( 'code' => 'server_error', 'message' => $msg ), 500 );
	}

	/* ══════════════════════════════════════════════════════
	   GET /me
	   ══════════════════════════════════════════════════════ */

	public static function get_me(): \WP_REST_Response {
		$user = wp_get_current_user();

		// For client users, include their linked client ID so the frontend
		// can redirect them directly to their own overview page.
		$client_id = null;
		if ( in_array( 'duo_client', (array) $user->roles, true ) ) {
			$client    = Duo_Repo_Clients::get_client_by_user( $user->ID );
			$client_id = $client ? (int) $client->id : null;
		}

		return new \WP_REST_Response( array(
			'id'           => $user->ID,
			'display_name' => $user->display_name,
			'user_email'   => $user->user_email,
			'roles'        => $user->roles,
			'client_id'    => $client_id,
		) );
	}

	/* ══════════════════════════════════════════════════════
	   Agency setup wizard + settings
	   ══════════════════════════════════════════════════════ */

	private const EMAIL_PROVIDERS = array( 'sendgrid', 'resend', 'mailgun', 'postmark', 'smtp' );

	/** Count of clients the agency owns -- gate for "First Client" step. */
	private static function agency_client_count(): int {
		return count( Duo_Repo_Clients::get_clients_with_completion() );
	}

	/** Shared setup-state snapshot used by the wizard gate and the completion check. */
	private static function setup_state_array(): array {
		$has_name     = trim( (string) get_option( 'duo_agency_name', '' ) ) !== '';
		$email_ok     = Duo_Email::is_configured();
		$client_count = self::agency_client_count();
		$complete     = Duo_Email::get_setting( 'setup_complete', '' ) === '1';

		return array(
			'complete'        => $complete,
			'has_agency_name' => $has_name,
			'email_configured' => $email_ok,
			'has_client'      => $client_count > 0,
			'client_count'    => $client_count,
		);
	}

	public static function get_setup_state(): \WP_REST_Response {
		return new \WP_REST_Response( self::setup_state_array() );
	}

	/**
	 * Mark setup complete. Server re-verifies every gate so the flag can never be
	 * set with an unconfigured email provider or zero clients, even if the UI is
	 * bypassed.
	 */
	public static function complete_setup(): \WP_REST_Response {
		$state   = self::setup_state_array();
		$missing = array();
		if ( ! $state['has_agency_name'] )  $missing[] = 'agency name';
		if ( ! $state['email_configured'] ) $missing[] = 'a working email provider';
		if ( ! $state['has_client'] )       $missing[] = 'at least one client';

		if ( $missing ) {
			return self::bad_request( 'Setup is incomplete -- still missing: ' . implode( ', ', $missing ) . '.' );
		}

		Duo_Email::set_setting( 'setup_complete', '1' );
		$state['complete'] = true;
		return new \WP_REST_Response( $state );
	}

	/** Current agency profile + email settings. Secrets are never returned -- only presence flags. */
	public static function get_agency_settings(): \WP_REST_Response {
		return new \WP_REST_Response( array(
			// Profile (white-label) -- stored as WP options, mirrors Duo_Assets localize.
			'agency_name'        => get_option( 'duo_agency_name', get_bloginfo( 'name' ) ),
			'portal_name'        => get_option( 'duo_portal_name', '' ),
			'logo_url'           => get_option( 'duo_logo_url', '' ),
			'primary_color'      => get_option( 'duo_primary_color', '' ),
			// Email provider config (from duo_agency_settings).
			'email_provider'     => Duo_Email::get_setting( 'email_provider', 'sendgrid' ),
			'email_from_name'    => Duo_Email::get_setting( 'email_from_name', get_option( 'duo_agency_name', get_bloginfo( 'name' ) ) ),
			'email_from_address' => Duo_Email::get_setting( 'email_from_address', get_option( 'admin_email' ) ),
			'mailgun_domain'     => Duo_Email::get_setting( 'mailgun_domain', '' ),
			'smtp_host'          => Duo_Email::get_setting( 'smtp_host', '' ),
			'smtp_port'          => Duo_Email::get_setting( 'smtp_port', '587' ),
			'smtp_user'          => Duo_Email::get_setting( 'smtp_user', '' ),
			// Presence flags for secrets -- the UI shows "saved" without exposing the value.
			'has_api_key'        => Duo_Email::get_api_key() !== '',
			'has_smtp_pass'      => Duo_Email::get_setting( 'smtp_pass_enc', '' ) !== '',
			'is_configured'      => Duo_Email::is_configured(),
		) );
	}

	/**
	 * Persist agency profile + email settings. Only keys present in the request are
	 * touched. Secrets (API key, SMTP password) are stored encrypted and are left
	 * untouched when the field is omitted or sent empty, so re-saving the form does
	 * not wipe a previously saved key.
	 */
	public static function update_agency_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return self::bad_request( 'Invalid request body.' );
		}

		// ── Profile (white-label) ──
		if ( array_key_exists( 'agency_name', $body ) ) {
			$name = sanitize_text_field( $body['agency_name'] );
			if ( $name !== '' ) {
				update_option( 'duo_agency_name', $name );
			}
		}
		if ( array_key_exists( 'portal_name', $body ) ) {
			update_option( 'duo_portal_name', sanitize_text_field( $body['portal_name'] ) );
		}
		if ( array_key_exists( 'logo_url', $body ) ) {
			update_option( 'duo_logo_url', esc_url_raw( $body['logo_url'] ) );
		}
		if ( array_key_exists( 'primary_color', $body ) ) {
			$hex = sanitize_hex_color( $body['primary_color'] );
			if ( $hex ) {
				update_option( 'duo_primary_color', $hex );
			}
		}

		// ── Email provider ──
		if ( array_key_exists( 'email_provider', $body ) ) {
			$provider = strtolower( sanitize_text_field( $body['email_provider'] ) );
			if ( ! in_array( $provider, self::EMAIL_PROVIDERS, true ) ) {
				return self::bad_request( 'Unsupported email provider.' );
			}
			Duo_Email::set_setting( 'email_provider', $provider );
		}
		if ( array_key_exists( 'email_from_name', $body ) ) {
			Duo_Email::set_setting( 'email_from_name', sanitize_text_field( $body['email_from_name'] ) );
		}
		if ( array_key_exists( 'email_from_address', $body ) ) {
			$from = sanitize_email( $body['email_from_address'] );
			if ( $from === '' && trim( (string) $body['email_from_address'] ) !== '' ) {
				return self::bad_request( 'From-address is not a valid email.' );
			}
			Duo_Email::set_setting( 'email_from_address', $from );
		}
		if ( array_key_exists( 'mailgun_domain', $body ) ) {
			Duo_Email::set_setting( 'mailgun_domain', sanitize_text_field( $body['mailgun_domain'] ) );
		}
		if ( array_key_exists( 'smtp_host', $body ) ) {
			Duo_Email::set_setting( 'smtp_host', sanitize_text_field( $body['smtp_host'] ) );
		}
		if ( array_key_exists( 'smtp_port', $body ) ) {
			Duo_Email::set_setting( 'smtp_port', (string) absint( $body['smtp_port'] ) );
		}
		if ( array_key_exists( 'smtp_user', $body ) ) {
			Duo_Email::set_setting( 'smtp_user', sanitize_text_field( $body['smtp_user'] ) );
		}

		// ── Secrets: only written when a non-empty value is supplied ──
		if ( ! empty( $body['api_key'] ) ) {
			Duo_Email::set_api_key( trim( (string) $body['api_key'] ) );
		}
		if ( ! empty( $body['smtp_pass'] ) ) {
			Duo_Email::set_setting( 'smtp_pass_enc', Duo_Crypto::encrypt( (string) $body['smtp_pass'] ) );
		}

		return self::get_agency_settings();
	}

	/**
	 * Mandatory email gate. Sends a real test message via the saved provider and
	 * surfaces the actual provider error (e.g. SendGrid 403 sender verification) on
	 * failure -- no generic guess.
	 */
	public static function send_email_test( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		$to   = sanitize_email( $body['to'] ?? '' );

		if ( ! is_email( $to ) ) {
			return self::bad_request( 'Enter a valid email address to send the test to.' );
		}

		$result = Duo_Email::test( $to );

		if ( true === $result ) {
			return new \WP_REST_Response( array(
				'ok'      => true,
				'message' => "Test email sent to {$to}. Check the inbox to confirm delivery.",
			) );
		}

		$message  = is_wp_error( $result ) ? $result->get_error_message() : 'Email send failed.';
		$provider = is_wp_error( $result ) ? ( $result->get_error_data()['provider'] ?? '' ) : '';
		return new \WP_REST_Response( array(
			'ok'       => false,
			'code'     => 'email_test_failed',
			'message'  => $message,
			'provider' => $provider,
		), 400 );
	}

	/* ══════════════════════════════════════════════════════
	   GET /dashboard/summary
	   ══════════════════════════════════════════════════════ */

	public static function get_dashboard_summary(): \WP_REST_Response {
		$staff_id = Duo_Repo_Clients::is_staff() ? get_current_user_id() : null;
		return new \WP_REST_Response( Duo_Repo_Dashboard::get_dashboard_summary( $staff_id ) );
	}

	/* ══════════════════════════════════════════════════════
	   GET /clients
	   ══════════════════════════════════════════════════════ */

	public static function get_clients(): \WP_REST_Response {
		$user = wp_get_current_user();

		if ( current_user_can( 'manage_options' ) ) {
			return new \WP_REST_Response( Duo_Repo_Clients::get_clients_with_completion() );
		}

		if ( in_array( 'duo_staff', (array) $user->roles, true ) ) {
			return new \WP_REST_Response( Duo_Repo_Clients::get_clients( null, $user->ID ) );
		}

		// duo_client: only their own client.
		return new \WP_REST_Response( Duo_Repo_Clients::get_clients( $user->ID ) );
	}

	public static function create_client( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		$name = sanitize_text_field( $body['name'] ?? '' );

		if ( empty( $name ) ) {
			return self::bad_request( 'Client name is required.' );
		}

		$wp_user_id = isset( $body['wp_user_id'] ) ? (int) $body['wp_user_id'] : null;
		$client     = Duo_Repo_Clients::create_client( $name, $wp_user_id ?: null );

		if ( ! $client ) {
			return self::bad_request( 'Failed to create client.' );
		}

		return new \WP_REST_Response( $client, 201 );
	}

	/* ══════════════════════════════════════════════════════
	   GET /clients/{id}/overview
	   ══════════════════════════════════════════════════════ */

	public static function get_client_overview( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$client = Duo_Repo_Clients::get_client( $client_id );
		if ( ! $client ) {
			return self::not_found( 'Client not found.' );
		}

		$checklist = Duo_Repo_Onboarding::get_checklist_items( $client_id );
		$approved  = count( array_filter( $checklist, fn( $i ) => $i->status === 'approved' ) );

		return new \WP_REST_Response( array(
			'client'             => $client,
			'milestones'         => Duo_Repo_Projects::get_milestones( $client_id ),
			'deliverables'       => Duo_Repo_Deliverables::get_deliverables( $client_id ),
			'messages'           => Duo_Repo_Messages::get_messages( $client_id, 50 ),
			'checklist'          => $checklist,
			'checklist_approved' => $approved,
			'checklist_total'    => count( $checklist ),
			'phases'             => Duo_Repo_Projects::get_phases( $client_id ),
			'contracts'          => Duo_Repo_Contracts::get_contracts( $client_id ),
			'activity'           => Duo_Repo_Activity::get_activity( $client_id, 20 ),
			'projects'           => Duo_Repo_Projects::get_projects( $client_id ),
		) );
	}

	/* ══════════════════════════════════════════════════════
	   Onboarding endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_onboarding( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$submission = Duo_Repo_Onboarding::create_onboarding_submission_if_missing( $client_id );
		return new \WP_REST_Response( $submission );
	}

	public static function update_onboarding( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$body   = $request->get_json_params();
		$fields = array();

		$text_fields = array(
			'project_type', 'brand_description', 'target_audience', 'business_name',
			'phone', 'website', 'address', 'service_areas', 'services_offered',
			'offers_promotions', 'brand_colors', 'brand_fonts', 'logo_url',
			'billing_contact_name', 'billing_contact_email', 'billing_method', 'notes', 'status',
		);
		$int_fields  = array( 'photos_uploaded', 'gbp_access', 'ga4_access', 'gsc_access', 'ads_access' );

		foreach ( $text_fields as $key ) {
			if ( isset( $body[ $key ] ) ) {
				$fields[ $key ] = sanitize_textarea_field( $body[ $key ] );
			}
		}

		foreach ( $int_fields as $key ) {
			if ( isset( $body[ $key ] ) ) {
				$fields[ $key ] = (int) $body[ $key ];
			}
		}

		Duo_Repo_Onboarding::create_onboarding_submission_if_missing( $client_id );
		Duo_Repo_Onboarding::update_onboarding_submission( $client_id, $fields );

		return new \WP_REST_Response( Duo_Repo_Onboarding::get_onboarding_submission( $client_id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Checklist endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_checklist( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Onboarding::get_checklist_items( $client_id ) );
	}

	public static function create_checklist_item( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$valid_types = array( 'asset', 'access', 'approval', 'custom' );
		$type        = sanitize_text_field( $body['type'] ?? 'custom' );
		if ( ! in_array( $type, $valid_types, true ) ) {
			return self::bad_request( 'Invalid type. Must be one of: ' . implode( ', ', $valid_types ) );
		}

		$item = Duo_Repo_Onboarding::create_checklist_item( array(
			'client_id'   => $client_id,
			'title'       => $title,
			'description' => isset( $body['description'] ) ? wp_kses_post( $body['description'] ) : null,
			'type'        => $type,
			'required'    => isset( $body['required'] ) ? (int) $body['required'] : 1,
			'due_date'    => isset( $body['due_date'] ) ? sanitize_text_field( $body['due_date'] ) : null,
			'sort_order'  => isset( $body['sort_order'] ) ? (int) $body['sort_order'] : 0,
		) );

		if ( ! $item ) {
			return self::bad_request( 'Failed to create checklist item.' );
		}

		return new \WP_REST_Response( $item, 201 );
	}

	public static function update_checklist_item( \WP_REST_Request $request ): \WP_REST_Response {
		$item_id = (int) $request->get_param( 'id' );
		$item    = Duo_Repo_Onboarding::get_checklist_item( $item_id );

		if ( ! $item ) {
			return self::not_found( 'Checklist item not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )       $fields['title']       = sanitize_text_field( $body['title'] );
		if ( isset( $body['description'] ) ) $fields['description'] = wp_kses_post( $body['description'] );
		if ( isset( $body['type'] ) )        $fields['type']        = sanitize_text_field( $body['type'] );
		if ( isset( $body['required'] ) )    $fields['required']    = (int) $body['required'];
		if ( isset( $body['due_date'] ) )    $fields['due_date']    = sanitize_text_field( $body['due_date'] );
		if ( isset( $body['sort_order'] ) )  $fields['sort_order']  = (int) $body['sort_order'];

		Duo_Repo_Onboarding::update_checklist_item( $item_id, $fields );

		return new \WP_REST_Response( Duo_Repo_Onboarding::get_checklist_item( $item_id ) );
	}

	/**
	 * POST /checklist/{id}/submit -- client or agency can submit.
	 * Valid transitions: pending -> submitted, requested -> submitted.
	 */
	public static function submit_checklist_item( \WP_REST_Request $request ): \WP_REST_Response {
		$item_id = (int) $request->get_param( 'id' );
		$item    = Duo_Repo_Onboarding::get_checklist_item( $item_id );

		if ( ! $item ) {
			return self::not_found( 'Checklist item not found.' );
		}

		if ( ! Duo_Repo_Clients::user_can_access_client( (int) $item->client_id ) ) {
			return self::forbidden();
		}

		if ( ! in_array( $item->status, array( 'pending', 'requested' ), true ) ) {
			return self::bad_request( "Cannot submit item with status '{$item->status}'. Must be pending or requested." );
		}

		Duo_Repo_Onboarding::update_checklist_status( $item_id, 'submitted' );

		return new \WP_REST_Response( Duo_Repo_Onboarding::get_checklist_item( $item_id ) );
	}

	/**
	 * POST /checklist/{id}/approve -- agency only.
	 * Valid transition: submitted -> approved.
	 */
	public static function approve_checklist_item( \WP_REST_Request $request ): \WP_REST_Response {
		$item_id = (int) $request->get_param( 'id' );
		$item    = Duo_Repo_Onboarding::get_checklist_item( $item_id );

		if ( ! $item ) {
			return self::not_found( 'Checklist item not found.' );
		}

		if ( $item->status !== 'submitted' ) {
			return self::bad_request( "Cannot approve item with status '{$item->status}'. Must be submitted." );
		}

		Duo_Repo_Onboarding::update_checklist_status( $item_id, 'approved' );

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity(
			(int) $item->client_id,
			'checklist_approved',
			"Checklist item \"{$item->title}\" approved",
			$user->ID,
			$user->display_name
		);

		return new \WP_REST_Response( Duo_Repo_Onboarding::get_checklist_item( $item_id ) );
	}

	/**
	 * POST /checklist/{id}/reject -- agency only.
	 * Valid transition: submitted -> requested (sends it back to client).
	 */
	public static function reject_checklist_item( \WP_REST_Request $request ): \WP_REST_Response {
		$item_id = (int) $request->get_param( 'id' );
		$item    = Duo_Repo_Onboarding::get_checklist_item( $item_id );

		if ( ! $item ) {
			return self::not_found( 'Checklist item not found.' );
		}

		if ( $item->status !== 'submitted' ) {
			return self::bad_request( "Cannot reject item with status '{$item->status}'. Must be submitted." );
		}

		$body  = $request->get_json_params();
		$notes = isset( $body['notes'] ) ? sanitize_textarea_field( $body['notes'] ) : '';

		if ( $notes ) {
			Duo_Repo_Onboarding::update_checklist_item( $item_id, array( 'description' => $notes ) );
		}

		Duo_Repo_Onboarding::update_checklist_status( $item_id, 'requested' );

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity(
			(int) $item->client_id,
			'checklist_returned',
			"Checklist item \"{$item->title}\" returned for revision",
			$user->ID,
			$user->display_name
		);
		self::notify_client(
			(int) $item->client_id,
			'Action required: onboarding item returned for revision',
			array(
				'heading'      => 'An onboarding item requires your attention',
				'intro'        => 'A member of our team has reviewed your submission and returned the following item for revision. Please log in to the client portal and resubmit at your earliest convenience.',
				'details'      => array(
					array( 'label' => 'Item',   'value' => $item->title ),
					array( 'label' => 'Status', 'value' => 'Returned for revision' ),
				),
				'notes'        => $notes ?: '',
				'cta_label'    => 'Review & Resubmit',
				'cta_url'      => self::portal_url(),
			)
		);

		return new \WP_REST_Response( Duo_Repo_Onboarding::get_checklist_item( $item_id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Milestone management endpoints
	   ══════════════════════════════════════════════════════ */

	public static function create_milestone( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$valid_statuses = array( 'not_started', 'in_progress', 'waiting_on_client', 'completed' );
		$status         = sanitize_text_field( $body['status'] ?? 'not_started' );
		if ( ! in_array( $status, $valid_statuses, true ) ) {
			return self::bad_request( 'Invalid status.' );
		}

		$milestone = Duo_Repo_Projects::create_milestone( array(
			'client_id'      => $client_id,
			'title'          => $title,
			'status'         => $status,
			'due_date'       => isset( $body['due_date'] ) ? sanitize_text_field( $body['due_date'] ) : null,
			'waiting_reason' => isset( $body['waiting_reason'] ) ? sanitize_text_field( $body['waiting_reason'] ) : null,
		) );

		if ( ! $milestone ) {
			return self::bad_request( 'Failed to create milestone.' );
		}

		return new \WP_REST_Response( $milestone, 201 );
	}

	public static function update_milestone( \WP_REST_Request $request ): \WP_REST_Response {
		$id   = (int) $request->get_param( 'id' );
		$ms   = Duo_Repo_Projects::get_milestone( $id );

		if ( ! $ms ) {
			return self::not_found( 'Milestone not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )          $fields['title']          = sanitize_text_field( $body['title'] );
		if ( isset( $body['status'] ) )         $fields['status']         = sanitize_text_field( $body['status'] );
		if ( isset( $body['due_date'] ) )       $fields['due_date']       = sanitize_text_field( $body['due_date'] );
		if ( array_key_exists( 'waiting_reason', $body ) ) {
			$fields['waiting_reason'] = $body['waiting_reason'] ? sanitize_text_field( $body['waiting_reason'] ) : null;
		}

		Duo_Repo_Projects::update_milestone( $id, $fields );

		// Log status change to activity feed.
		if ( isset( $fields['status'] ) ) {
			$user = wp_get_current_user();
			Duo_Repo_Activity::log_activity(
				(int) $ms->client_id,
				'milestone_status',
				"Milestone \"{$ms->title}\" moved to " . str_replace( '_', ' ', $fields['status'] ),
				$user->ID,
				$user->display_name
			);
		}

		return new \WP_REST_Response( Duo_Repo_Projects::get_milestone( $id ) );
	}

	public static function delete_milestone( \WP_REST_Request $request ): \WP_REST_Response {
		$id = (int) $request->get_param( 'id' );
		$ms = Duo_Repo_Projects::get_milestone( $id );

		if ( ! $ms ) {
			return self::not_found( 'Milestone not found.' );
		}

		Duo_Repo_Projects::delete_milestone( $id );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Deliverable management endpoints
	   ══════════════════════════════════════════════════════ */

	public static function create_deliverable( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$deliverable = Duo_Repo_Deliverables::create_deliverable( array(
			'client_id'      => $client_id,
			'title'          => $title,
			'revision_limit' => isset( $body['revision_limit'] ) ? (int) $body['revision_limit'] : 2,
		) );

		if ( ! $deliverable ) {
			return self::bad_request( 'Failed to create deliverable.' );
		}

		return new \WP_REST_Response( $deliverable, 201 );
	}

	public static function update_deliverable( \WP_REST_Request $request ): \WP_REST_Response {
		$id  = (int) $request->get_param( 'id' );
		$del = Duo_Repo_Deliverables::get_deliverable( $id );

		if ( ! $del ) {
			return self::not_found( 'Deliverable not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )          $fields['title']          = sanitize_text_field( $body['title'] );
		if ( isset( $body['status'] ) )         $fields['status']         = sanitize_text_field( $body['status'] );
		if ( isset( $body['revision_limit'] ) ) $fields['revision_limit'] = (int) $body['revision_limit'];
		if ( array_key_exists( 'notes', $body ) )  $fields['notes']          = $body['notes'] ? sanitize_textarea_field( $body['notes'] ) : null;

		Duo_Repo_Deliverables::update_deliverable( $id, $fields );

		// Notify client when agency marks deliverable ready for review.
		if ( isset( $fields['status'] ) && $fields['status'] === 'in_review' ) {
			$updated = Duo_Repo_Deliverables::get_deliverable( $id );
			self::notify_client(
				(int) $del->client_id,
				'A deliverable is ready for your review',
				array(
					'heading'   => 'A deliverable requires your approval',
					'intro'     => 'We have completed a deliverable and it is now ready for your review. Please log in to the client portal to approve or provide feedback.',
					'details'   => array(
						array( 'label' => 'Deliverable', 'value' => $updated->title ),
						array( 'label' => 'Status',      'value' => 'Ready for review' ),
					),
					'cta_label' => 'Review Deliverable',
					'cta_url'   => self::portal_url(),
				)
			);
		}

		return new \WP_REST_Response( Duo_Repo_Deliverables::get_deliverable( $id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Deliverable approval endpoints
	   ══════════════════════════════════════════════════════ */

	public static function approve_deliverable( \WP_REST_Request $request ): \WP_REST_Response {
		$del_id = (int) $request->get_param( 'id' );
		$del    = Duo_Repo_Deliverables::get_deliverable( $del_id );

		if ( ! $del ) {
			return self::not_found( 'Deliverable not found.' );
		}

		if ( ! Duo_Repo_Clients::user_can_access_client( (int) $del->client_id ) ) {
			return self::forbidden();
		}

		Duo_Repo_Deliverables::update_deliverable_status( $del_id, 'approved' );

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity(
			(int) $del->client_id,
			'deliverable_approved',
			"Deliverable \"{$del->title}\" was approved",
			$user->ID,
			$user->display_name
		);
		$_client_da = Duo_Repo_Clients::get_client( (int) $del->client_id );
		self::notify_agency(
			"Deliverable approved -- {$del->title}",
			array(
				'heading'   => 'Deliverable approved by client',
				'intro'     => 'Great news -- your client has approved the following deliverable.',
				'details'   => array(
					array( 'label' => 'Deliverable', 'value' => $del->title ),
					array( 'label' => 'Client',      'value' => $_client_da ? $_client_da->name : '' ),
					array( 'label' => 'Approved by', 'value' => wp_get_current_user()->display_name ),
				),
				'cta_label' => 'View in Portal',
				'cta_url'   => self::portal_url(),
			)
		);

		return new \WP_REST_Response( Duo_Repo_Deliverables::get_deliverable( $del_id ) );
	}

	/**
	 * POST /deliverables/{id}/request-changes
	 * Sets status to changes_requested AND increments revision_count.
	 * Returns { ...deliverable, overLimit: bool }.
	 */
	public static function request_deliverable_changes( \WP_REST_Request $request ): \WP_REST_Response {
		$del_id = (int) $request->get_param( 'id' );
		$del    = Duo_Repo_Deliverables::get_deliverable( $del_id );

		if ( ! $del ) {
			return self::not_found( 'Deliverable not found.' );
		}

		if ( ! Duo_Repo_Clients::user_can_access_client( (int) $del->client_id ) ) {
			return self::forbidden();
		}

		$params = $request->get_json_params();
		$notes  = isset( $params['notes'] ) ? sanitize_textarea_field( $params['notes'] ) : null;

		Duo_Repo_Deliverables::update_deliverable_status( $del_id, 'changes_requested' );
		Duo_Repo_Deliverables::increment_deliverable_revision( $del_id );
		if ( $notes !== null ) {
			Duo_Repo_Deliverables::update_deliverable( $del_id, array( 'notes' => $notes ) );
		}

		$updated   = Duo_Repo_Deliverables::get_deliverable( $del_id );
		$over      = (int) $updated->revision_count >= (int) $updated->revision_limit;
		$data      = (array) $updated;
		$data['overLimit'] = $over;

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity(
			(int) $del->client_id,
			'deliverable_changes',
			"Changes requested on \"{$del->title}\"",
			$user->ID,
			$user->display_name
		);

		// Revision limit crossed -- flag out-of-scope + raise a change order once.
		$out_of_scope = false;
		if ( $over ) {
			$out_of_scope = true;

			if ( $updated->scope_status !== 'out-of-scope' ) {
				Duo_Repo_Deliverables::update_deliverable( $del_id, array( 'scope_status' => 'out-of-scope' ) );
			}
			$data['scope_status'] = 'out-of-scope'; // keep response in sync with the flip

			// Idempotent: one change order per deliverable.
			if ( ! Duo_Repo_ChangeOrders::exists_for_deliverable( $del_id ) ) {
				Duo_Repo_ChangeOrders::create( array(
					'client_id'      => (int) $del->client_id,
					'deliverable_id' => $del_id,
					'project_id'     => isset( $del->project_id ) ? (int) $del->project_id : null,
					'title'          => 'Change order -- ' . $del->title,
					'description'    => 'Revision ' . $updated->revision_count . ' exceeds the included limit of ' . $updated->revision_limit . '. Further changes to this deliverable are out of scope and billable.',
					'revision_count' => (int) $updated->revision_count,
					'status'         => 'pending',
				) );

				Duo_Repo_Activity::log_activity(
					(int) $del->client_id,
					'change_order',
					"Change order raised for \"{$del->title}\" (revision {$updated->revision_count} of {$updated->revision_limit})",
					$user->ID,
					$user->display_name
				);

				// Notify the client that further changes are now billable.
				self::notify_client(
					(int) $del->client_id,
					'A change order is required',
					array(
						'heading'   => 'This request is now out of scope',
						'intro'     => 'You have reached the ' . (int) $updated->revision_limit . ' included revisions for this deliverable. We are happy to make further changes under a change order so the additional work is tracked and quoted clearly.',
						'details'   => array(
							array( 'label' => 'Deliverable', 'value' => $del->title ),
							array( 'label' => 'Revisions used', 'value' => $updated->revision_count . ' of ' . $updated->revision_limit ),
						),
						'cta_label' => 'Open Portal',
						'cta_url'   => self::portal_url(),
					)
				);
			}
		}
		$data['out_of_scope'] = $out_of_scope;
		$_client_cr = Duo_Repo_Clients::get_client( (int) $del->client_id );
		self::notify_agency(
			"Changes requested -- {$del->title}",
			array(
				'heading'   => 'A client has requested changes',
				'intro'     => 'Your client has reviewed the following deliverable and requested revisions. Please log in to review their feedback.',
				'details'   => array(
					array( 'label' => 'Deliverable',    'value' => $del->title ),
					array( 'label' => 'Client',         'value' => $_client_cr ? $_client_cr->name : '' ),
					array( 'label' => 'Revision count', 'value' => $updated->revision_count . ' of ' . $updated->revision_limit ),
				),
				'notes'     => $notes ?: '',
				'cta_label' => 'View Changes',
				'cta_url'   => self::portal_url(),
			)
		);

		return new \WP_REST_Response( $data );
	}

	/**
	 * POST /clients/{id}/nudge -- agency only.
	 * Immediately emails the client contact a reminder for a stale checklist item
	 * or deliverable, then stamps nudge_last_sent so the cron cooldown applies.
	 *
	 * Body: { type: 'checklist'|'deliverable', item_id: int, message?: string }
	 */
	public static function send_nudge( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$client    = Duo_Repo_Clients::get_client( $client_id );
		if ( ! $client ) {
			return self::not_found( 'Client not found.' );
		}

		$body    = $request->get_json_params();
		$type    = isset( $body['type'] ) ? sanitize_key( $body['type'] ) : '';
		$item_id = isset( $body['item_id'] ) ? (int) $body['item_id'] : 0;
		$message = isset( $body['message'] ) ? sanitize_textarea_field( $body['message'] ) : '';

		if ( ! in_array( $type, array( 'checklist', 'deliverable' ), true ) || $item_id <= 0 ) {
			return self::bad_request( "Provide type ('checklist' or 'deliverable') and a valid item_id." );
		}

		// Resolve the item + verify it belongs to this client.
		if ( $type === 'checklist' ) {
			$item = Duo_Repo_Onboarding::get_checklist_item( $item_id );
			$title = $item->title ?? '';
		} else {
			$item = Duo_Repo_Deliverables::get_deliverable( $item_id );
			$title = $item->title ?? '';
		}
		if ( ! $item || (int) $item->client_id !== $client_id ) {
			return self::not_found( ucfirst( $type ) . ' not found for this client.' );
		}

		$intro = $message
			?: 'This is a friendly reminder that the following item is awaiting your attention in the client portal.';

		self::notify_client(
			$client_id,
			'A reminder is awaiting your attention',
			array(
				'heading'   => 'A quick reminder',
				'intro'     => $intro,
				'details'   => array(
					array( 'label' => ucfirst( $type ), 'value' => $title ),
				),
				'cta_label' => 'Open Portal',
				'cta_url'   => self::portal_url(),
			)
		);

		// Stamp nudge_last_sent so the daily cron respects the cooldown window.
		if ( $type === 'checklist' ) {
			Duo_Repo_Onboarding::touch_checklist_nudge( $item_id );
		} else {
			Duo_Repo_Deliverables::touch_deliverable_nudge( $item_id );
		}

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity(
			$client_id,
			'system',
			"Nudge sent to client for {$type} \"{$title}\"",
			$user->ID,
			$user->display_name
		);

		return new \WP_REST_Response( array( 'sent' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Analytics endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_analytics( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Integrations::get_analytics_integration( $client_id ) );
	}

	public static function update_analytics( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$body   = $request->get_json_params();
		$fields = array();
		$keys   = array(
			'ga4_property_id', 'ga4_measurement_id', 'gsc_site_url', 'gbp_location_id',
			'meta_pixel_id', 'meta_ad_account_id', 'google_ads_customer_id', 'lsa_customer_id',
		);

		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $body ) ) {
				$fields[ $key ] = sanitize_text_field( $body[ $key ] ?? '' );
			}
		}

		$result = Duo_Repo_Integrations::upsert_analytics_integration( $client_id, $fields );
		return new \WP_REST_Response( $result );
	}

	/* ══════════════════════════════════════════════════════
	   File endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_files( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$context        = sanitize_text_field( $request->get_param( 'context' ) ?? '' );
		$deliverable_id = (int) ( $request->get_param( 'deliverable_id' ) ?? 0 );

		return new \WP_REST_Response( Duo_Repo_Files::get_files( $client_id, $context ?: null, $deliverable_id ?: null ) );
	}

	public static function upload_file( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$files = $request->get_file_params();
		if ( empty( $files['file'] ) ) {
			return self::bad_request( 'No file provided.' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_handle_upload( $files['file'], array( 'test_form' => false ) );

		if ( isset( $upload['error'] ) ) {
			return self::bad_request( $upload['error'] );
		}

		$context        = sanitize_text_field( $request->get_param( 'context' ) ?? 'general' );
		$deliverable_id = (int) ( $request->get_param( 'deliverable_id' ) ?? 0 );
		$user           = wp_get_current_user();

		$file = Duo_Repo_Files::create_file( array(
			'client_id'        => $client_id,
			'deliverable_id'   => $deliverable_id ?: null,
			'context'          => $context,
			'original_name'    => sanitize_file_name( $files['file']['name'] ),
			'filename'         => basename( $upload['file'] ),
			'url'              => $upload['url'],
			'mime_type'        => $upload['type'],
			'size'             => filesize( $upload['file'] ),
			'uploaded_by_name' => $user->display_name,
		) );

		if ( ! $file ) {
			return self::bad_request( 'Failed to save file record.' );
		}

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity(
			$client_id,
			'file_uploaded',
			"{$user->display_name} uploaded \"{$file->original_name}\"",
			$user->ID,
			$user->display_name
		);
		// If agency uploads a file, notify the client.
		if ( ! in_array( 'duo_client', (array) $user->roles, true ) ) {
			self::notify_client(
				$client_id,
				'A new file has been shared with you',
				array(
					'heading'   => 'A new file is available in your portal',
					'intro'     => 'A member of our team has uploaded a new file to your client portal. You may access it at any time by logging in.',
					'details'   => array(
						array( 'label' => 'File name', 'value' => $file->original_name ),
						array( 'label' => 'Shared by', 'value' => wp_get_current_user()->display_name ),
					),
					'cta_label' => 'View File',
					'cta_url'   => self::portal_url(),
				)
			);
		}

		return new \WP_REST_Response( $file, 201 );
	}

	public static function delete_file( \WP_REST_Request $request ): \WP_REST_Response {
		$file_id = (int) $request->get_param( 'id' );
		$file    = Duo_Repo_Files::get_file( $file_id );

		if ( ! $file ) {
			return self::not_found( 'File not found.' );
		}

		// Remove the physical file from the uploads directory.
		$upload_dir = wp_upload_dir();
		$base_url   = $upload_dir['baseurl'];
		$base_dir   = $upload_dir['basedir'];
		$rel_path   = str_replace( $base_url, '', $file->url );
		$full_path  = $base_dir . $rel_path;

		if ( file_exists( $full_path ) ) {
			wp_delete_file( $full_path );
		}

		Duo_Repo_Files::delete_file( $file_id );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Report endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_reports( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Reports::get_reports( $client_id ) );
	}

	public static function create_report( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$valid_freqs = array( 'weekly', 'biweekly', 'monthly', 'quarterly' );
		$frequency   = sanitize_text_field( $body['frequency'] ?? 'monthly' );
		if ( ! in_array( $frequency, $valid_freqs, true ) ) {
			return self::bad_request( 'Invalid frequency.' );
		}

		$report = Duo_Repo_Reports::create_report( array(
			'client_id'      => $client_id,
			'title'          => $title,
			'frequency'      => $frequency,
			'last_sent_date' => isset( $body['last_sent_date'] ) ? sanitize_text_field( $body['last_sent_date'] ) : null,
			'next_due_date'  => isset( $body['next_due_date'] )  ? sanitize_text_field( $body['next_due_date'] )  : null,
			'notes'          => isset( $body['notes'] )          ? sanitize_textarea_field( $body['notes'] )      : null,
		) );

		if ( ! $report ) {
			return self::bad_request( 'Failed to create report.' );
		}

		return new \WP_REST_Response( $report, 201 );
	}

	public static function update_report( \WP_REST_Request $request ): \WP_REST_Response {
		$id     = (int) $request->get_param( 'id' );
		$report = Duo_Repo_Reports::get_report( $id );

		if ( ! $report ) {
			return self::not_found( 'Report not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )          $fields['title']          = sanitize_text_field( $body['title'] );
		if ( isset( $body['frequency'] ) )      $fields['frequency']      = sanitize_text_field( $body['frequency'] );
		if ( isset( $body['last_sent_date'] ) ) $fields['last_sent_date'] = sanitize_text_field( $body['last_sent_date'] );
		if ( isset( $body['next_due_date'] ) )  $fields['next_due_date']  = sanitize_text_field( $body['next_due_date'] );
		if ( isset( $body['notes'] ) )          $fields['notes']          = sanitize_textarea_field( $body['notes'] );

		Duo_Repo_Reports::update_report( $id, $fields );

		return new \WP_REST_Response( Duo_Repo_Reports::get_report( $id ) );
	}

	public static function delete_report( \WP_REST_Request $request ): \WP_REST_Response {
		$id     = (int) $request->get_param( 'id' );
		$report = Duo_Repo_Reports::get_report( $id );

		if ( ! $report ) {
			return self::not_found( 'Report not found.' );
		}

		Duo_Repo_Reports::delete_report( $id );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	public static function mark_report_sent( \WP_REST_Request $request ): \WP_REST_Response {
		$id     = (int) $request->get_param( 'id' );
		$report = Duo_Repo_Reports::get_report( $id );

		if ( ! $report ) {
			return self::not_found( 'Report not found.' );
		}

		$today    = current_time( 'Y-m-d' );
		$next_due = self::calculate_next_due( $report->frequency, $today );

		Duo_Repo_Reports::update_report( $id, array(
			'last_sent_date' => $today,
			'next_due_date'  => $next_due,
		) );

		return new \WP_REST_Response( Duo_Repo_Reports::get_report( $id ) );
	}

	private static function calculate_next_due( string $frequency, string $from_date ): string {
		$ts = strtotime( $from_date );
		switch ( $frequency ) {
			case 'weekly':     return wp_date( 'Y-m-d', strtotime( '+7 days', $ts ) );
			case 'biweekly':   return wp_date( 'Y-m-d', strtotime( '+14 days', $ts ) );
			case 'quarterly':  return wp_date( 'Y-m-d', strtotime( '+3 months', $ts ) );
			default:           return wp_date( 'Y-m-d', strtotime( '+1 month', $ts ) );
		}
	}

	/* ══════════════════════════════════════════════════════
	   Billing endpoint
	   ══════════════════════════════════════════════════════ */

	public static function update_billing( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$body   = $request->get_json_params();
		$fields = array();

		$valid_billing_statuses = array( 'active', 'paused', 'overdue', 'cancelled' );
		if ( isset( $body['billing_status'] ) ) {
			if ( ! in_array( $body['billing_status'], $valid_billing_statuses, true ) ) {
				return self::bad_request( 'Invalid billing_status.' );
			}
			$fields['billing_status'] = sanitize_text_field( $body['billing_status'] );
		}

		if ( isset( $body['billing_plan'] ) )      $fields['billing_plan']      = sanitize_text_field( $body['billing_plan'] );
		if ( isset( $body['next_billing_date'] ) ) $fields['next_billing_date'] = sanitize_text_field( $body['next_billing_date'] );
		if ( isset( $body['quickbooks_url'] ) )    $fields['quickbooks_url']    = esc_url_raw( $body['quickbooks_url'] );

		Duo_Repo_Clients::update_client_billing( $client_id, $fields );

		return new \WP_REST_Response( Duo_Repo_Clients::get_client( $client_id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Client invite
	   ══════════════════════════════════════════════════════ */

	public static function invite_client( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$client    = Duo_Repo_Clients::get_client( $client_id );

		if ( ! $client ) {
			return self::not_found( 'Client not found.' );
		}

		$body  = $request->get_json_params();
		$email = sanitize_email( $body['email'] ?? '' );

		if ( ! is_email( $email ) ) {
			return self::bad_request( 'A valid email address is required.' );
		}

		// Use existing WP user if one exists for this email.
		$existing = get_user_by( 'email', $email );

		if ( $existing ) {
			$wp_user_id = $existing->ID;
			// Ensure the duo_client role is assigned.
			$existing->set_role( 'duo_client' );
		} else {
			$username   = sanitize_user( explode( '@', $email )[0], true );
			$username   = $username ?: 'client_' . $client_id;
			// Ensure uniqueness.
			$base = $username;
			$i    = 1;
			while ( username_exists( $username ) ) {
				$username = $base . '_' . $i++;
			}

			$password   = wp_generate_password( 16, false );
			$wp_user_id = wp_create_user( $username, $password, $email );

			if ( is_wp_error( $wp_user_id ) ) {
				return self::bad_request( $wp_user_id->get_error_message() );
			}

			$new_user = get_user_by( 'id', $wp_user_id );
			$new_user->set_role( 'duo_client' );

			// Send WP's built-in new-user notification.
			wp_send_new_user_notifications( $wp_user_id, 'user' );
		}

		// Link the WP user to the client record.
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'duo_clients',
			array( 'wp_user_id' => $wp_user_id ),
			array( 'id' => $client_id ),
			array( '%d' ),
			array( '%d' )
		);

		return new \WP_REST_Response( array(
			'invited'    => true,
			'wp_user_id' => $wp_user_id,
			'email'      => $email,
			'is_new'     => ! $existing,
		) );
	}

	/* ══════════════════════════════════════════════════════
	   Client setup wizard
	   ══════════════════════════════════════════════════════ */

	/**
	 * POST /clients/setup
	 * Creates the client record, WP user, and sends the welcome email in one step.
	 */
	public static function setup_client( \WP_REST_Request $request ): \WP_REST_Response {
		$body          = $request->get_json_params();
		$name          = sanitize_text_field( $body['name']          ?? '' );
		$business_name = sanitize_text_field( $body['business_name'] ?? '' );
		$email         = sanitize_email( $body['email']              ?? '' );
		$phone         = sanitize_text_field( $body['phone']         ?? '' );
		$website       = esc_url_raw( $body['website']               ?? '' );
		$username      = sanitize_user( $body['username']            ?? '', true );
		$send_invite   = (bool) ( $body['send_invite'] ?? true );

		if ( empty( $name ) )                    return self::bad_request( 'Contact name is required.' );
		if ( empty( $email ) || ! is_email( $email ) ) return self::bad_request( 'A valid email address is required.' );
		if ( empty( $username ) )                return self::bad_request( 'Username is required.' );
		if ( email_exists( $email ) )            return self::bad_request( 'A WordPress user with that email already exists.' );
		if ( username_exists( $username ) )      return self::bad_request( 'That username is already taken. Please choose another.' );

		// Create client record with all fields.
		$client = Duo_Repo_Clients::create_client( $name, null, array(
			'business_name' => $business_name,
			'email'         => $email,
			'phone'         => $phone,
			'website'       => $website,
		) );

		if ( ! $client ) {
			return self::bad_request( 'Failed to create client record.' );
		}

		// Create WP user with a generated temporary password.
		$password   = wp_generate_password( 14, false );
		$wp_user_id = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $wp_user_id ) ) {
			return self::bad_request( $wp_user_id->get_error_message() );
		}

		$new_user = get_user_by( 'id', $wp_user_id );
		$new_user->set_role( 'duo_client' );
		wp_update_user( array( 'ID' => $wp_user_id, 'display_name' => $name ) );

		// Flag: must reset password on first portal login.
		update_user_meta( $wp_user_id, 'duo_must_reset_password', 1 );

		// Link WP user to client.
		global $wpdb;
		$wpdb->update(
			Duo_DB::table( 'clients' ),
			array( 'wp_user_id' => $wp_user_id ),
			array( 'id' => (int) $client->id )
		);

		// Send welcome email.
		if ( $send_invite ) {
			$html    = self::build_welcome_email( $client, $username, $password, $name );
			$agency  = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
			$subject = "Welcome to {$agency}'s Client Portal";
			Duo_Email::send_html( $email, $subject, $html );
		}

		// Return the updated client.
		$client->wp_user_id = $wp_user_id;
		return new \WP_REST_Response( $client, 201 );
	}

	/**
	 * GET /clients/email-preview?name=&username=&email=
	 * Returns the welcome email HTML for preview (does not send).
	 */
	public static function get_email_preview( \WP_REST_Request $request ): \WP_REST_Response {
		$name     = sanitize_text_field( $request->get_param( 'name' )     ?: 'Sarah Johnson' );
		$username = sanitize_user( $request->get_param( 'username' )       ?: 'sarah.johnson' );
		$email    = sanitize_email( $request->get_param( 'email' )         ?: 'client@example.com' );

		$client = (object) array( 'name' => $name, 'id' => 0 );
		$html   = self::build_welcome_email( $client, $username, 'Temp1234Pass', $name );

		return new \WP_REST_Response( array( 'html' => $html ) );
	}

	/**
	 * Build the branded welcome email HTML.
	 */
	private static function build_welcome_email( object $client, string $username, string $password, string $display_name ): string {
		$agency     = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$login_url  = home_url( '/' . DUO_PORTAL_SLUG . '/login' );
		$first_name = explode( ' ', trim( $display_name ) )[0] ?: $display_name;

		return Duo_Email::build( array(
			'recipient'  => $first_name,
			'heading'    => "Welcome to {$agency}'s Client Portal",
			'intro'      => "{$agency} has set up your private client portal -- a dedicated workspace where you can track your project, review deliverables, share files, and stay in sync with our team.",
			'body_lines' => array(
				'<strong style="color:#111827;">Your login details are below. Sign in and you\'ll be prompted to set a new password right away.</strong>',
			),
			'details'    => array(
				array( 'label' => 'Portal URL',         'value' => $login_url ),
				array( 'label' => 'Username',           'value' => $username ),
				array( 'label' => 'Temporary password', 'value' => $password ),
			),
			'notes'      => 'For your security, you\'ll be required to set a new password the first time you sign in.',
			'cta_label'  => 'Sign in to your portal',
			'cta_url'    => $login_url,
			'body_lines_after' => array(
				'<strong style="color:#111827;">A note on communication</strong>',
				"Going forward, all project communication will happen inside the portal through our built-in messaging system. This keeps everything organized and in one place -- no more hunting through email chains.",
				"Don't worry about missing anything -- you'll receive email notifications whenever a new message arrives, files are shared, or deliverables are ready for your review. You can always reply directly in the portal.",
				"If you have any questions before logging in, just reply to this email. We're looking forward to working with you.",
				"-- The {$agency} Team",
			),
		) );
	}

	/* ══════════════════════════════════════════════════════
	   Contract endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_contracts( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Contracts::get_contracts( $client_id ) );
	}

	public static function create_contract( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$valid_statuses = array( 'draft', 'sent', 'signed', 'expired' );
		$status         = sanitize_text_field( $body['status'] ?? 'draft' );
		if ( ! in_array( $status, $valid_statuses, true ) ) {
			return self::bad_request( 'Invalid status.' );
		}

		$contract = Duo_Repo_Contracts::create_contract( array(
			'client_id'   => $client_id,
			'title'       => $title,
			'status'      => $status,
			'signed_date' => isset( $body['signed_date'] ) ? sanitize_text_field( $body['signed_date'] ) : null,
			'file_url'    => isset( $body['file_url'] )    ? esc_url_raw( $body['file_url'] )             : null,
			'notes'       => isset( $body['notes'] )       ? sanitize_textarea_field( $body['notes'] )    : null,
		) );

		if ( ! $contract ) {
			return self::bad_request( 'Failed to create contract.' );
		}

		return new \WP_REST_Response( $contract, 201 );
	}

	public static function update_contract( \WP_REST_Request $request ): \WP_REST_Response {
		$id       = (int) $request->get_param( 'id' );
		$contract = Duo_Repo_Contracts::get_contract( $id );

		if ( ! $contract ) {
			return self::not_found( 'Contract not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )       $fields['title']       = sanitize_text_field( $body['title'] );
		if ( isset( $body['status'] ) )      $fields['status']      = sanitize_text_field( $body['status'] );
		if ( isset( $body['signed_date'] ) ) $fields['signed_date'] = sanitize_text_field( $body['signed_date'] );
		if ( isset( $body['file_url'] ) )    $fields['file_url']    = esc_url_raw( $body['file_url'] );
		if ( isset( $body['notes'] ) )       $fields['notes']       = sanitize_textarea_field( $body['notes'] );

		Duo_Repo_Contracts::update_contract( $id, $fields );

		return new \WP_REST_Response( Duo_Repo_Contracts::get_contract( $id ) );
	}

	public static function delete_contract( \WP_REST_Request $request ): \WP_REST_Response {
		$id       = (int) $request->get_param( 'id' );
		$contract = Duo_Repo_Contracts::get_contract( $id );

		if ( ! $contract ) {
			return self::not_found( 'Contract not found.' );
		}

		Duo_Repo_Contracts::delete_contract( $id );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Project phase endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_phases( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Projects::get_phases( $client_id ) );
	}

	public static function create_phase( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$name = sanitize_text_field( $body['name'] ?? '' );
		if ( empty( $name ) ) {
			return self::bad_request( 'Phase name is required.' );
		}

		$valid_statuses = array( 'pending', 'in_progress', 'completed', 'skipped' );
		$status         = sanitize_text_field( $body['status'] ?? 'pending' );
		if ( ! in_array( $status, $valid_statuses, true ) ) {
			return self::bad_request( 'Invalid status.' );
		}

		$phase = Duo_Repo_Projects::create_phase( array(
			'client_id'   => $client_id,
			'name'        => $name,
			'status'      => $status,
			'sort_order'  => isset( $body['sort_order'] ) ? (int) $body['sort_order'] : 0,
			'start_date'  => isset( $body['start_date'] ) ? sanitize_text_field( $body['start_date'] ) : null,
			'end_date'    => isset( $body['end_date'] )   ? sanitize_text_field( $body['end_date'] )   : null,
			'notes'       => isset( $body['notes'] )      ? sanitize_textarea_field( $body['notes'] )  : null,
		) );

		if ( ! $phase ) {
			return self::bad_request( 'Failed to create phase.' );
		}

		return new \WP_REST_Response( $phase, 201 );
	}

	public static function update_phase( \WP_REST_Request $request ): \WP_REST_Response {
		$id    = (int) $request->get_param( 'id' );
		$phase = Duo_Repo_Projects::get_phase( $id );

		if ( ! $phase ) {
			return self::not_found( 'Phase not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['name'] ) )       $fields['name']       = sanitize_text_field( $body['name'] );
		if ( isset( $body['status'] ) )     $fields['status']     = sanitize_text_field( $body['status'] );
		if ( isset( $body['sort_order'] ) ) $fields['sort_order'] = (int) $body['sort_order'];
		if ( isset( $body['start_date'] ) ) $fields['start_date'] = sanitize_text_field( $body['start_date'] );
		if ( isset( $body['end_date'] ) )   $fields['end_date']   = sanitize_text_field( $body['end_date'] );
		if ( isset( $body['notes'] ) )      $fields['notes']      = sanitize_textarea_field( $body['notes'] );

		Duo_Repo_Projects::update_phase( $id, $fields );

		return new \WP_REST_Response( Duo_Repo_Projects::get_phase( $id ) );
	}

	public static function delete_phase( \WP_REST_Request $request ): \WP_REST_Response {
		$id    = (int) $request->get_param( 'id' );
		$phase = Duo_Repo_Projects::get_phase( $id );

		if ( ! $phase ) {
			return self::not_found( 'Phase not found.' );
		}

		Duo_Repo_Projects::delete_phase( $id );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Messaging
	   ══════════════════════════════════════════════════════ */

	public static function send_message( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$client = Duo_Repo_Clients::get_client( $client_id );
		if ( ! $client ) {
			return self::not_found( 'Client not found.' );
		}

		$params = $request->get_json_params();
		$body   = trim( sanitize_textarea_field( $params['body'] ?? '' ) );

		if ( empty( $body ) ) {
			return self::bad_request( 'Message body is required.' );
		}

		$user        = wp_get_current_user();
		$author_type = in_array( 'duo_client', (array) $user->roles, true ) ? 'client' : 'agency';
		$thread_id   = Duo_Repo_Messages::ensure_thread( $client_id );

		$message = Duo_Repo_Messages::create_message( $thread_id, $author_type, $user->display_name, $body );

		if ( ! $message ) {
			return self::bad_request( 'Failed to create message.' );
		}

		Duo_Repo_Activity::log_activity(
			$client_id,
			'message_sent',
			"{$user->display_name} sent a message",
			$user->ID,
			$user->display_name
		);

		$portal_url = self::portal_url();

		if ( $author_type === 'agency' ) {
			// Notify the client that the agency sent a message.
			self::notify_client(
				$client_id,
				'You have a new message',
				array(
					'heading'   => 'New message from your account team',
					'intro'     => 'You have received a new message in your client portal.',
					'details'   => array(
						array( 'label' => 'From',    'value' => self::agency_name() ),
						array( 'label' => 'Message', 'value' => $body ),
					),
					'cta_label' => 'Reply in Portal',
					'cta_url'   => $portal_url,
				)
			);
		} else {
			// Notify the agency that the client sent a message.
			self::notify_agency(
				"New message from {$client->name}",
				array(
					'heading'   => 'New message from a client',
					'intro'     => 'A client has sent a message via the portal and is awaiting your response.',
					'details'   => array(
						array( 'label' => 'Client',  'value' => $client->name ),
						array( 'label' => 'Message', 'value' => $body ),
					),
					'cta_label' => 'Reply in Portal',
					'cta_url'   => $portal_url,
				)
			);
		}

		return new \WP_REST_Response( $message, 201 );
	}

	/* ══════════════════════════════════════════════════════
	   Staff endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_staff_users(): \WP_REST_Response {
		return new \WP_REST_Response( Duo_Repo_Clients::get_staff_users() );
	}

	public static function get_client_staff( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Clients::get_staff_for_client( $client_id ) );
	}

	public static function add_staff( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();
		$user_id   = (int) ( $body['wp_user_id'] ?? 0 );

		if ( ! $user_id ) {
			return self::bad_request( 'wp_user_id is required.' );
		}

		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( 'duo_staff', (array) $user->roles, true ) ) {
			return self::bad_request( 'User is not a staff member.' );
		}

		$ok = Duo_Repo_Clients::add_staff_assignment( $client_id, $user_id );
		if ( ! $ok ) {
			return self::bad_request( 'Failed to assign staff.' );
		}

		return new \WP_REST_Response( Duo_Repo_Clients::get_staff_for_client( $client_id ), 201 );
	}

	public static function remove_staff( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$user_id   = (int) $request->get_param( 'user_id' );

		Duo_Repo_Clients::remove_staff_assignment( $client_id, $user_id );

		return new \WP_REST_Response( array( 'removed' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Email notification helpers
	   ══════════════════════════════════════════════════════ */

	/**
	 * Send an email to the client linked to a client record (if one exists).
	 */
	private static function portal_url(): string {
		return home_url( '/' . DUO_PORTAL_SLUG );
	}

	private static function agency_name(): string {
		return get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
	}

	/**
	 * Send an HTML-templated email to the client linked to a portal client record.
	 *
	 * @param int    $client_id
	 * @param string $subject      Email subject (no agency prefix -- added here).
	 * @param array  $template_opts Options passed to Duo_Email::build().
	 * @param string $plain_text    Plain-text fallback body.
	 */
	private static function notify_client( int $client_id, string $subject, array $template_opts, string $plain_text = '' ): void {
		$client = Duo_Repo_Clients::get_client( $client_id );
		if ( ! $client || empty( $client->wp_user_id ) ) return;

		$user = get_userdata( (int) $client->wp_user_id );
		if ( ! $user || empty( $user->user_email ) ) return;

		// Personalise with recipient's first name.
		$first = explode( ' ', trim( $user->display_name ) )[0];
		if ( ! isset( $template_opts['recipient'] ) ) {
			$template_opts['recipient'] = $first;
		}

		$agency = self::agency_name();
		$html   = Duo_Email::build( $template_opts );
		$plain  = $plain_text ?: wp_strip_all_tags( $html );
		Duo_Email::send_html( $user->user_email, "{$agency}: {$subject}", $html, $plain );
	}

	/**
	 * Send an HTML-templated email to the agency.
	 *
	 * @param string $subject
	 * @param array  $template_opts Options passed to Duo_Email::build().
	 * @param string $plain_text    Plain-text fallback.
	 */
	private static function notify_agency( string $subject, array $template_opts, string $plain_text = '' ): void {
		$to = get_option( 'duo_from_email', get_option( 'admin_email' ) );
		if ( ! $to ) return;

		$agency = self::agency_name();
		$html   = Duo_Email::build( $template_opts );
		$plain  = $plain_text ?: wp_strip_all_tags( $html );
		Duo_Email::send_html( $to, "{$agency}: {$subject}", $html, $plain );
	}

	/* ══════════════════════════════════════════════════════
	   Notification preferences
	   ══════════════════════════════════════════════════════ */

	public static function update_notifications( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$client    = Duo_Repo_Clients::get_client( $client_id );
		if ( ! $client ) return self::not_found();

		Duo_Repo_Clients::update_client_notifications( $client_id, array(
			'notify_overdue' => $request->get_param( 'notify_overdue' ),
			'notify_waiting' => $request->get_param( 'notify_waiting' ),
			'notify_reports' => $request->get_param( 'notify_reports' ),
		) );

		return new \WP_REST_Response( Duo_Repo_Clients::get_client( $client_id ), 200 );
	}

	/* ══════════════════════════════════════════════════════
	   Inbox -- unread count
	   ══════════════════════════════════════════════════════ */

	/**
	 * GET /inbox/unread -- messages newer than the user's last-read timestamp.
	 */
	public static function get_inbox_unread(): \WP_REST_Response {
		$user_id   = get_current_user_id();
		$last_read = (string) get_user_meta( $user_id, 'duo_inbox_last_read', true );

		global $wpdb;
		$messages = Duo_DB::table( 'messages' );
		$threads  = Duo_DB::table( 'threads' );
		$clients  = Duo_DB::table( 'clients' );

		// Scope: clients the user can see.
		if ( Duo_Repo_Clients::is_agency() ) {
			$join  = "INNER JOIN {$threads} t ON t.id = m.thread_id INNER JOIN {$clients} c ON c.id = t.client_id";
			$where = '';
		} elseif ( Duo_Repo_Clients::is_staff() ) {
			$sa    = Duo_DB::table( 'staff_assignments' );
			$join  = "INNER JOIN {$threads} t ON t.id = m.thread_id INNER JOIN {$clients} c ON c.id = t.client_id INNER JOIN {$sa} sa ON sa.client_id = c.id";
			$where = $wpdb->prepare( " AND sa.staff_user_id = %d", $user_id );
		} else {
			// Client user -- only their thread.
			$client = Duo_Repo_Clients::get_client_by_user( $user_id );
			if ( ! $client ) {
				return new \WP_REST_Response( array( 'count' => 0 ), 200 );
			}
			$join  = "INNER JOIN {$threads} t ON t.id = m.thread_id";
			$where = $wpdb->prepare( " AND t.client_id = %d", $client->id );
		}

		// Don't count the user's own messages.
		$author_exclude = Duo_Repo_Clients::is_agency() || Duo_Repo_Clients::is_staff() ? 'agency' : 'client';

		if ( $last_read ) {
			$count = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$messages} m {$join}
				 WHERE m.created_at > %s AND m.author_type != %s{$where}",
				$last_read, $author_exclude
			) );
		} else {
			$count = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$messages} m {$join}
				 WHERE m.author_type != %s{$where}",
				$author_exclude
			) );
		}

		return new \WP_REST_Response( array( 'count' => $count ), 200 );
	}

	/**
	 * POST /inbox/mark-read -- update user's last-read timestamp to now.
	 */
	public static function mark_inbox_read(): \WP_REST_Response {
		update_user_meta( get_current_user_id(), 'duo_inbox_last_read', current_time( 'mysql' ) );
		return new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/* ══════════════════════════════════════════════════════
	   Flare -- error reporting
	   ══════════════════════════════════════════════════════ */

	/**
	 * POST /flare -- log a JS error or user report.
	 */
	public static function flare_log( \WP_REST_Request $request ): \WP_REST_Response {
		// This route is intentionally public (catches JS errors on the login page),
		// so guard the unauthenticated write against flooding and oversized payloads.
		if ( ! is_user_logged_in() && self::flare_rate_limited() ) {
			return new \WP_REST_Response( array( 'error' => 'rate limited' ), 429 );
		}

		$type    = sanitize_text_field( $request->get_param( 'type' ) ?: 'js_error' );
		$message = sanitize_text_field( $request->get_param( 'message' ) ?: '' );

		if ( ! $message ) {
			return new \WP_REST_Response( array( 'error' => 'message required' ), 400 );
		}

		// Length caps -- prevent flare_events bloat from huge messages/stacks.
		$message = mb_substr( $message, 0, 500 );

		$allowed_types = array( 'js_error', 'js_promise', 'user_report' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'js_error';
		}

		$data = array(
			'url'   => mb_substr( sanitize_text_field( $request->get_param( 'url' ) ?: '' ), 0, 1000 ),
			'stack' => mb_substr( sanitize_textarea_field( $request->get_param( 'stack' ) ?: '' ), 0, 5000 ),
		);

		if ( is_user_logged_in() ) {
			$user            = wp_get_current_user();
			$data['user_id']   = $user->ID;
			$data['user_name'] = $user->display_name;
		}

		$id = Duo_Flare::log( $type, $message, $data );

		return new \WP_REST_Response( array( 'id' => $id ), 201 );
	}

	/**
	 * GET /flare -- list unresolved events (agency only).
	 */
	public static function flare_list( \WP_REST_Request $request ): \WP_REST_Response {
		$resolved = $request->get_param( 'resolved' );
		$filter   = $resolved ? 'resolved' : 'unresolved';
		$events   = Duo_Repo_Activity::get_flare_events( $filter, 200 );
		return new \WP_REST_Response( $events, 200 );
	}

	/**
	 * POST /flare/{id}/resolve -- mark an event resolved.
	 */
	public static function flare_resolve( \WP_REST_Request $request ): \WP_REST_Response {
		$id    = (int) $request->get_param( 'id' );
		$event = Duo_Repo_Activity::get_flare_event( $id );

		if ( ! $event ) {
			return new \WP_REST_Response( array( 'error' => 'Not found' ), 404 );
		}

		Duo_Repo_Activity::resolve_flare_event( $id );
		return new \WP_REST_Response( array( 'resolved' => true ), 200 );
	}
	/* ══════════════════════════════════════════════════════
	   Activity feed
	   ══════════════════════════════════════════════════════ */

	public static function get_activity( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$limit = min( (int) ( $request->get_param( 'limit' ) ?: 40 ), 100 );
		return new \WP_REST_Response( Duo_Repo_Activity::get_activity( $client_id, $limit ) );
	}

	/* ══════════════════════════════════════════════════════
	   Invoice endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_invoices( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Invoices::get_invoices( $client_id ) );
	}

	public static function create_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$valid_statuses = array( 'draft', 'sent', 'paid', 'overdue', 'cancelled' );
		$status         = sanitize_text_field( $body['status'] ?? 'draft' );
		if ( ! in_array( $status, $valid_statuses, true ) ) {
			return self::bad_request( 'Invalid status.' );
		}

		$invoice = Duo_Repo_Invoices::create_invoice( $client_id, array(
			'title'      => $title,
			'status'     => $status,
			'amount'     => isset( $body['amount'] ) ? (float) $body['amount'] : 0,
			'due_date'   => isset( $body['due_date'] ) ? sanitize_text_field( $body['due_date'] ) : null,
			'notes'      => isset( $body['notes'] )    ? sanitize_textarea_field( $body['notes'] )    : null,
			'line_items' => isset( $body['line_items'] ) ? (array) $body['line_items'] : array(),
		) );

		if ( ! $invoice ) {
			return self::bad_request( 'Failed to create invoice.' );
		}

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity( $client_id, 'invoice_created', "Invoice \"{$title}\" created", $user->ID, $user->display_name );

		return new \WP_REST_Response( $invoice, 201 );
	}

	public static function get_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$invoice = Duo_Repo_Invoices::get_invoice( $id );

		if ( ! $invoice ) {
			return self::not_found( 'Invoice not found.' );
		}

		if ( ! Duo_Repo_Clients::user_can_access_client( (int) $invoice->client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( $invoice );
	}

	public static function update_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$invoice = Duo_Repo_Invoices::get_invoice( $id );

		if ( ! $invoice ) {
			return self::not_found( 'Invoice not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )    $fields['title']    = sanitize_text_field( $body['title'] );
		if ( isset( $body['status'] ) )   $fields['status']   = sanitize_text_field( $body['status'] );
		if ( isset( $body['amount'] ) )   $fields['amount']   = (float) $body['amount'];
		if ( isset( $body['due_date'] ) ) $fields['due_date'] = sanitize_text_field( $body['due_date'] );
		if ( isset( $body['notes'] ) )    $fields['notes']    = sanitize_textarea_field( $body['notes'] );

		Duo_Repo_Invoices::update_invoice( $id, $fields );

		if ( isset( $fields['status'] ) && $fields['status'] === 'sent' ) {
			self::notify_client(
				(int) $invoice->client_id,
				"Invoice \"{$invoice->title}\" is ready",
				"Hi,\n\nA new invoice has been sent to you: \"{$invoice->title}\".\n\nLog in to view it: " . self::portal_url() . "\n\n- " . self::agency_name()
			);
		}

		return new \WP_REST_Response( Duo_Repo_Invoices::get_invoice( $id ) );
	}

	public static function delete_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$invoice = Duo_Repo_Invoices::get_invoice( $id );

		if ( ! $invoice ) {
			return self::not_found( 'Invoice not found.' );
		}

		Duo_Repo_Invoices::delete_invoice( $id );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   Contract signing
	   ══════════════════════════════════════════════════════ */

	public static function sign_contract( \WP_REST_Request $request ): \WP_REST_Response {
		$id       = (int) $request->get_param( 'id' );
		$body     = $request->get_json_params();
		$token    = sanitize_text_field( $body['token'] ?? '' );
		$name     = sanitize_text_field( $body['name'] ?? '' );
		$email    = sanitize_email( $body['email'] ?? '' );

		if ( ! $token || ! $name || ! is_email( $email ) ) {
			return self::bad_request( 'token, name, and valid email are required.' );
		}

		$contract = Duo_Repo_Contracts::get_contract_by_token( $token );
		if ( ! $contract || (int) $contract->id !== $id ) {
			return self::bad_request( 'Invalid or expired signing token.' );
		}

		if ( $contract->status === 'signed' ) {
			return self::bad_request( 'Contract is already signed.' );
		}

		$ok = Duo_Repo_Contracts::sign_contract( $id, $name, $email );
		if ( ! $ok ) {
			return self::bad_request( 'Failed to sign contract.' );
		}

		// Notify agency.
		self::notify_agency(
			"Contract signed -- {$contract->title}",
			array(
				'heading'   => 'A contract has been electronically signed',
				'intro'     => 'The following contract has been signed. A record of the signature, including the signatory\'s name and email address, has been saved to the portal.',
				'details'   => array(
					array( 'label' => 'Contract',  'value' => $contract->title ),
					array( 'label' => 'Signed by', 'value' => $name ),
					array( 'label' => 'Email',     'value' => $email ),
					array( 'label' => 'Date',      'value' => current_time( 'F j, Y \a\t g:i a' ) ),
				),
				'cta_label' => 'View Contract',
				'cta_url'   => self::portal_url(),
			)
		);

		Duo_Repo_Activity::log_activity(
			(int) $contract->client_id,
			'contract_signed',
			"Contract \"{$contract->title}\" signed by {$name}",
			null,
			$name
		);

		return new \WP_REST_Response( Duo_Repo_Contracts::get_contract( $id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Reorder endpoints
	   ══════════════════════════════════════════════════════ */

	public static function reorder_milestones( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id  = (int) $request->get_param( 'id' );
		$body       = $request->get_json_params();
		$ordered_ids = array_map( 'intval', (array) ( $body['ids'] ?? array() ) );

		if ( empty( $ordered_ids ) ) {
			return self::bad_request( 'ids array is required.' );
		}

		Duo_DB::reorder_items( 'duo_milestones', $ordered_ids );
		return new \WP_REST_Response( Duo_Repo_Projects::get_milestones( $client_id ) );
	}

	public static function reorder_phases( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id   = (int) $request->get_param( 'id' );
		$body        = $request->get_json_params();
		$ordered_ids = array_map( 'intval', (array) ( $body['ids'] ?? array() ) );

		if ( empty( $ordered_ids ) ) {
			return self::bad_request( 'ids array is required.' );
		}

		Duo_DB::reorder_items( 'duo_phases', $ordered_ids );
		return new \WP_REST_Response( Duo_Repo_Projects::get_phases( $client_id ) );
	}

	public static function reorder_checklist( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id   = (int) $request->get_param( 'id' );
		$body        = $request->get_json_params();
		$ordered_ids = array_map( 'intval', (array) ( $body['ids'] ?? array() ) );

		if ( empty( $ordered_ids ) ) {
			return self::bad_request( 'ids array is required.' );
		}

		Duo_DB::reorder_items( 'duo_checklist_items', $ordered_ids );
		return new \WP_REST_Response( Duo_Repo_Onboarding::get_checklist_items( $client_id ) );
	}

	/* ══════════════════════════════════════════════════════
	   Projects endpoints
	   ══════════════════════════════════════════════════════ */

	public static function get_projects( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( Duo_Repo_Projects::get_projects( $client_id ) );
	}

	public static function create_project( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$body      = $request->get_json_params();

		$title = sanitize_text_field( $body['title'] ?? '' );
		if ( empty( $title ) ) {
			return self::bad_request( 'Title is required.' );
		}

		$project = Duo_Repo_Projects::create_project( $client_id, $title );
		if ( ! $project ) {
			return self::bad_request( 'Failed to create project.' );
		}

		return new \WP_REST_Response( $project, 201 );
	}

	public static function get_project( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$project = Duo_Repo_Projects::get_project( $id );

		if ( ! $project ) {
			return self::not_found( 'Project not found.' );
		}

		if ( ! Duo_Repo_Clients::user_can_access_client( (int) $project->client_id ) ) {
			return self::forbidden();
		}

		return new \WP_REST_Response( $project );
	}

	public static function update_project( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$project = Duo_Repo_Projects::get_project( $id );

		if ( ! $project ) {
			return self::not_found( 'Project not found.' );
		}

		$body   = $request->get_json_params();
		$fields = array();

		if ( isset( $body['title'] ) )      $fields['title']      = sanitize_text_field( $body['title'] );
		if ( isset( $body['status'] ) )     $fields['status']     = sanitize_text_field( $body['status'] );
		if ( isset( $body['sort_order'] ) ) $fields['sort_order'] = (int) $body['sort_order'];

		global $wpdb;
		if ( ! empty( $fields ) ) {
			$wpdb->update( $wpdb->prefix . 'duo_projects', $fields, array( 'id' => $id ) );
		}

		return new \WP_REST_Response( Duo_Repo_Projects::get_project( $id ) );
	}

	public static function delete_project( \WP_REST_Request $request ): \WP_REST_Response {
		$id      = (int) $request->get_param( 'id' );
		$project = Duo_Repo_Projects::get_project( $id );

		if ( ! $project ) {
			return self::not_found( 'Project not found.' );
		}

		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'duo_projects', array( 'id' => $id ), array( '%d' ) );

		return new \WP_REST_Response( array( 'deleted' => true ) );
	}

	/* ══════════════════════════════════════════════════════
	   QuickBooks handlers
	   ══════════════════════════════════════════════════════ */

	/**
	 * GET /qb/status -- whether QB is connected.
	 */
	public static function qb_status(): \WP_REST_Response {
		return new \WP_REST_Response( array(
			'connected' => Duo_QuickBooks::is_connected(),
		) );
	}

	/**
	 * POST /clients/{id}/qb/sync -- sync client → QB customer, return qb_customer_id.
	 */
	public static function qb_sync_client( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$client    = Duo_Repo_Clients::get_client( $client_id );

		if ( ! $client ) return self::not_found( 'Client not found.' );

		if ( ! Duo_QuickBooks::is_connected() ) {
			return new \WP_REST_Response( array( 'error' => 'QuickBooks not connected.' ), 503 );
		}

		$qb_id = Duo_QuickBooks::sync_client_to_customer( $client );
		if ( ! $qb_id ) {
			return new \WP_REST_Response( array( 'error' => 'Failed to sync client to QuickBooks.' ), 500 );
		}

		return new \WP_REST_Response( array( 'qb_customer_id' => $qb_id ) );
	}

	/**
	 * GET /clients/{id}/qb/invoices -- fetch QB invoices for this client.
	 */
	public static function qb_get_invoices( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$client    = Duo_Repo_Clients::get_client( $client_id );

		if ( ! $client ) return self::not_found( 'Client not found.' );
		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) return self::forbidden();

		if ( ! Duo_QuickBooks::is_connected() ) {
			return new \WP_REST_Response( array( 'connected' => false, 'invoices' => array() ) );
		}

		$qb_id = $client->qb_customer_id ?: Duo_QuickBooks::sync_client_to_customer( $client );
		if ( ! $qb_id ) {
			return new \WP_REST_Response( array( 'connected' => true, 'invoices' => array() ) );
		}

		$invoices = Duo_QuickBooks::get_invoices_for_customer( $qb_id );
		return new \WP_REST_Response( array( 'connected' => true, 'invoices' => $invoices ) );
	}

	/**
	 * POST /clients/{id}/qb/invoices -- create a QB invoice for this client.
	 * Body: { due_date, memo, line_items: [ { description, amount, qty } ] }
	 */
	public static function qb_create_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id  = (int) $request->get_param( 'id' );
		$client     = Duo_Repo_Clients::get_client( $client_id );

		if ( ! $client ) return self::not_found( 'Client not found.' );
		if ( ! Duo_QuickBooks::is_connected() ) {
			return new \WP_REST_Response( array( 'error' => 'QuickBooks not connected.' ), 503 );
		}

		$qb_id = $client->qb_customer_id ?: Duo_QuickBooks::sync_client_to_customer( $client );
		if ( ! $qb_id ) {
			return self::bad_request( 'Could not resolve QuickBooks customer.' );
		}

		$due_date   = sanitize_text_field( $request->get_param( 'due_date' ) ?? '' );
		$memo       = sanitize_text_field( $request->get_param( 'memo' ) ?? '' );
		$line_items = (array) ( $request->get_param( 'line_items' ) ?? array() );

		if ( empty( $line_items ) ) {
			return self::bad_request( 'At least one line item is required.' );
		}

		$invoice = Duo_QuickBooks::create_invoice( $qb_id, $due_date, $line_items, $memo );
		if ( ! $invoice ) {
			return new \WP_REST_Response( array( 'error' => 'Failed to create invoice in QuickBooks.' ), 500 );
		}

		$user = wp_get_current_user();
		Duo_Repo_Activity::log_activity( $client_id, 'invoice_created', "QB Invoice #{$invoice['DocNumber']} created", $user->ID, $user->display_name );

		return new \WP_REST_Response( $invoice, 201 );
	}

	/**
	 * GET /clients/{id}/qb/payments -- fetch QB payments for this client.
	 */
	public static function qb_get_payments( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );
		$client    = Duo_Repo_Clients::get_client( $client_id );

		if ( ! $client ) return self::not_found( 'Client not found.' );
		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) return self::forbidden();
		if ( ! Duo_QuickBooks::is_connected() ) {
			return new \WP_REST_Response( array( 'connected' => false, 'payments' => array() ) );
		}

		$qb_id = $client->qb_customer_id;
		if ( ! $qb_id ) {
			return new \WP_REST_Response( array( 'connected' => true, 'payments' => array() ) );
		}

		$payments = Duo_QuickBooks::get_payments_for_customer( $qb_id );
		return new \WP_REST_Response( array( 'connected' => true, 'payments' => $payments ) );
	}

	/**
	 * POST /qb/invoices/{qb_id}/send -- send a QB invoice to the client via QB's email.
	 * Body: { email }
	 */
	public static function qb_send_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$qb_id = sanitize_text_field( $request->get_param( 'qb_id' ) );
		$email = sanitize_email( $request->get_param( 'email' ) ?? '' );

		if ( ! is_email( $email ) ) return self::bad_request( 'Valid email required.' );
		if ( ! Duo_QuickBooks::is_connected() ) {
			return new \WP_REST_Response( array( 'error' => 'QuickBooks not connected.' ), 503 );
		}

		$ok = Duo_QuickBooks::send_invoice( $qb_id, $email );
		return new \WP_REST_Response( array( 'sent' => $ok ) );
	}

	/**
	 * POST /qb/invoices/{qb_id}/void -- void a QB invoice.
	 */
	public static function qb_void_invoice( \WP_REST_Request $request ): \WP_REST_Response {
		$qb_id = sanitize_text_field( $request->get_param( 'qb_id' ) );

		if ( ! Duo_QuickBooks::is_connected() ) {
			return new \WP_REST_Response( array( 'error' => 'QuickBooks not connected.' ), 503 );
		}

		$ok = Duo_QuickBooks::void_invoice( $qb_id );
		return new \WP_REST_Response( array( 'voided' => $ok ) );
	}

	/**
	 * POST /clients/{id}/design-feedback -- save layout preference from client.
	 */
	public static function save_design_feedback( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$params = $request->get_json_params();
		$layout = sanitize_text_field( $params['layout'] ?? '' );
		$notes  = sanitize_textarea_field( $params['notes'] ?? '' );

		if ( empty( $layout ) ) {
			return self::bad_request( 'Layout choice is required.' );
		}

		$valid = array( 'sidebar', 'commandbar', 'focus', 'dock', 'split' );
		if ( ! in_array( $layout, $valid, true ) ) {
			return self::bad_request( 'Invalid layout choice.' );
		}

		$user = wp_get_current_user();
		update_option( "duo_design_feedback_{$client_id}", array(
			'layout'       => $layout,
			'notes'        => $notes,
			'submitted_by' => $user->display_name,
			'submitted_at' => current_time( 'mysql' ),
		) );

		Duo_Repo_Activity::log_activity(
			$client_id,
			'design_feedback',
			"{$user->display_name} submitted layout preference: {$layout}",
			$user->ID,
			$user->display_name
		);

		return new \WP_REST_Response( array( 'saved' => true ) );
	}

	/**
	 * GET /clients/{id}/design-feedback -- retrieve saved layout preference.
	 */
	public static function get_design_feedback( \WP_REST_Request $request ): \WP_REST_Response {
		$client_id = (int) $request->get_param( 'id' );

		if ( ! Duo_Repo_Clients::user_can_access_client( $client_id ) ) {
			return self::forbidden();
		}

		$feedback = get_option( "duo_design_feedback_{$client_id}", null );
		return new \WP_REST_Response( array( 'feedback' => $feedback ) );
	}

}
