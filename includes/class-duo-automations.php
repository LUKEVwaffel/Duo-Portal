<?php
defined( 'ABSPATH' ) || exit;

/**
 * Duo Portal Automations
 *
 * Registers daily WordPress cron events and sends reminder emails for:
 *   - Milestones waiting on client for more than N days
 *   - Overdue milestones
 *   - Reports due within 2 days
 */
class Duo_Automations {

	const HOOK_DAILY = 'duo_daily_automations';

	/** Min days a checklist/deliverable item must wait before a (re)nudge fires. */
	const NUDGE_DAYS = 3;

	/** Days past an invoice due date before the account is flagged for pause. */
	const INVOICE_PAUSE_DAYS = 7;

	/* ── Bootstrap ─────────────────────────────────── */

	public static function init(): void {
		add_action( self::HOOK_DAILY, array( __CLASS__, 'run_daily' ) );

		if ( ! wp_next_scheduled( self::HOOK_DAILY ) ) {
			wp_schedule_event( strtotime( 'tomorrow 08:00:00' ), 'daily', self::HOOK_DAILY );
		}
	}

	public static function deactivate(): void {
		$ts = wp_next_scheduled( self::HOOK_DAILY );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::HOOK_DAILY );
		}
	}

	/* ── Daily runner ──────────────────────────────── */

	public static function run_daily(): void {
		self::remind_waiting_on_client();
		self::remind_overdue_milestones();
		self::remind_reports_due();
		self::nudge_stale_client_items();
		self::flag_overdue_invoices();
	}

	/* ── Invoice pause flagging ─────────────────────────── */

	/**
	 * Flag clients whose invoices are more than INVOICE_PAUSE_DAYS past due and
	 * email the agency admin an internal heads-up (not the client). Sets the
	 * client's billing_status to 'action_needed' and logs activity. Each invoice
	 * is flagged once (pause_flagged_at) so the agency is not re-alerted daily.
	 *
	 * Note: actual client access revocation is a V1.5 feature (requires portal
	 * gating) -- this step only raises the internal flag + heads-up.
	 */
	private static function flag_overdue_invoices(): void {
		$invoices = Duo_Repo_Invoices::get_overdue_for_pause( self::INVOICE_PAUSE_DAYS );
		if ( empty( $invoices ) ) return;

		$agency = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );

		foreach ( $invoices as $inv ) {
			$client = Duo_Repo_Clients::get_client( (int) $inv->client_id );
			if ( ! $client ) continue;

			// Raise the internal billing flag (idempotent if already set).
			if ( $client->billing_status !== 'action_needed' ) {
				Duo_Repo_Clients::update_client_billing( (int) $inv->client_id, array( 'billing_status' => 'action_needed' ) );
			}

			Duo_Repo_Activity::log_activity(
				(int) $inv->client_id,
				'system',
				"Invoice \"{$inv->title}\" is over " . self::INVOICE_PAUSE_DAYS . ' days past due -- account flagged for action'
			);

			// Internal heads-up to the agency admin -- never the client.
			$days = (int) ( ( strtotime( 'today' ) - strtotime( $inv->due_date ) ) / DAY_IN_SECONDS );
			Duo_Email::send_html(
				get_option( 'duo_from_email', get_option( 'admin_email' ) ),
				"{$agency}: Overdue invoice needs attention -- {$client->name}",
				Duo_Email::build( array(
					'heading'   => 'An invoice is significantly overdue',
					'intro'     => 'The following invoice is more than ' . self::INVOICE_PAUSE_DAYS . ' days past due. The client account has been flagged as action-needed. Review before pausing access.',
					'details'   => array(
						array( 'label' => 'Client',   'value' => $client->name ),
						array( 'label' => 'Invoice',  'value' => $inv->title ),
						array( 'label' => 'Amount',   'value' => '$' . number_format( (float) $inv->amount, 2 ) ),
						array( 'label' => 'Due date', 'value' => $inv->due_date ),
						array( 'label' => 'Days overdue', 'value' => (string) $days ),
					),
					'cta_label' => 'Open Admin',
					'cta_url'   => admin_url( 'admin.php?page=duo-portal' ),
				) )
			);

			Duo_Repo_Invoices::flag_paused( (int) $inv->id );
		}
	}

	/* ── Stale-item client nudges ──────────────────────── */

	/**
	 * Email each client a reminder about checklist items + deliverables that have
	 * been awaiting their action longer than NUDGE_DAYS. Per-item nudge_last_sent
	 * enforces the cooldown so the same stale item is not nudged daily. Logs each
	 * nudge to activity with kind 'system'.
	 */
	private static function nudge_stale_client_items(): void {
		$checklist    = Duo_Repo_Onboarding::get_stale_for_nudge( self::NUDGE_DAYS );
		$deliverables = Duo_Repo_Deliverables::get_stale_for_nudge( self::NUDGE_DAYS );

		// Group stale items per client.
		$by_client = array();
		foreach ( $checklist as $row ) {
			$by_client[ (int) $row->client_id ]['checklist'][] = $row;
		}
		foreach ( $deliverables as $row ) {
			$by_client[ (int) $row->client_id ]['deliverables'][] = $row;
		}
		if ( empty( $by_client ) ) return;

		$portal_url = home_url( '/' . DUO_PORTAL_SLUG );

		foreach ( $by_client as $client_id => $groups ) {
			$client = Duo_Repo_Clients::get_client( $client_id );
			if ( ! $client || empty( $client->wp_user_id ) ) continue;
			$user = get_userdata( (int) $client->wp_user_id );
			if ( ! $user || empty( $user->user_email ) ) continue;

			$details = array();
			foreach ( $groups['checklist'] ?? array() as $r ) {
				$details[] = array( 'label' => 'Checklist', 'value' => $r->title );
			}
			foreach ( $groups['deliverables'] ?? array() as $r ) {
				$details[] = array( 'label' => 'Deliverable', 'value' => $r->title );
			}

			$count  = count( $details );
			$first  = explode( ' ', trim( $user->display_name ) )[0];
			$agency = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );

			$html = Duo_Email::build( array(
				'recipient' => $first,
				'heading'   => 'A friendly reminder',
				'intro'     => 'The following ' . $count . ' item' . ( $count !== 1 ? 's are' : ' is' ) . ' awaiting your attention in the client portal. When you have a moment, please log in to keep your project moving.',
				'details'   => $details,
				'cta_label' => 'Open Portal',
				'cta_url'   => $portal_url,
			) );

			$sent = Duo_Email::send_html( $user->user_email, "{$agency}: You have " . $count . ' item' . ( $count !== 1 ? 's' : '' ) . ' awaiting your attention', $html );
			if ( ! $sent ) continue;

			// Stamp + log only on successful send so a failure retries next run.
			foreach ( $groups['checklist'] ?? array() as $r ) {
				Duo_Repo_Onboarding::touch_checklist_nudge( (int) $r->id );
				Duo_Repo_Activity::log_activity( $client_id, 'system', "Nudge sent to client for checklist \"{$r->title}\"" );
			}
			foreach ( $groups['deliverables'] ?? array() as $r ) {
				Duo_Repo_Deliverables::touch_deliverable_nudge( (int) $r->id );
				Duo_Repo_Activity::log_activity( $client_id, 'system', "Nudge sent to client for deliverable \"{$r->title}\"" );
			}
		}
	}

	/* ── Waiting-on-client reminders ───────────────── */

	/**
	 * Email agency when a milestone has been in "waiting_on_client" for >= 3 days.
	 */
	private static function remind_waiting_on_client(): void {
		global $wpdb;
		$milestones = Duo_DB::table( 'milestones' );
		$clients    = Duo_DB::table( 'clients' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.title, m.waiting_reason, m.due_date,
				        c.id AS client_id, c.name AS client_name,
				        DATEDIFF(%s, m.created_at) AS days_waiting
				 FROM {$milestones} m
				 INNER JOIN {$clients} c ON m.client_id = c.id
				 WHERE m.status = 'waiting_on_client'
				   AND c.notify_waiting = 1
				   AND DATEDIFF(%s, m.created_at) >= 3
				   AND DATEDIFF(%s, m.created_at) %% 3 = 0",
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' )
			)
		);

		if ( empty( $rows ) ) return;

		$agency_email = get_option( 'admin_email' );
		$site_name    = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$portal_url   = home_url( '/' . DUO_PORTAL_SLUG );

		$trows = '';
		foreach ( $rows as $row ) {
			$days  = (int) $row->days_waiting;
			$label = $days . ' day' . ( $days !== 1 ? 's' : '' );
			$trows .= '<tr style="border-top:1px solid #e5e7eb;">'
				. '<td style="padding:10px 0;font-size:14px;color:#111827;">' . esc_html( $row->client_name ) . '</td>'
				. '<td style="padding:10px 0;font-size:14px;color:#374151;">' . esc_html( $row->title ) . '</td>'
				. '<td style="padding:10px 0;font-size:14px;color:#6b7280;white-space:nowrap;">' . esc_html( $label ) . '</td>'
				. '</tr>';
		}

		$count     = count( $rows );
		$tbl_html  = '<p style="margin:0 0 16px;color:#374151;font-size:15px;line-height:1.65;">The following ' . $count . ' milestone' . ( $count !== 1 ? 's are' : ' is' ) . ' awaiting a client response.</p>'
			. '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;border-collapse:collapse;">'
			. '<thead><tr>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Client</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Milestone</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Waiting</th>'
			. '</tr></thead><tbody>' . $trows . '</tbody></table>';

		$html = Duo_Email::build( array(
			'heading'    => $count . ' milestone' . ( $count !== 1 ? 's' : '' ) . ' awaiting client response',
			'intro'      => 'This is an automated reminder from your Duo Client Portal.',
			'body_lines' => array(),
			'cta_label'  => 'View Portal',
			'cta_url'    => $portal_url,
		) );
		$html = str_replace( '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">', $tbl_html . '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">', $html );

		Duo_Email::send_html( $agency_email, "{$site_name}: " . $count . ' milestone' . ( $count !== 1 ? 's' : '' ) . ' awaiting client response', $html );
	}

	/* ── Overdue milestone reminders ───────────────── */

	private static function remind_overdue_milestones(): void {
		global $wpdb;
		$milestones = Duo_DB::table( 'milestones' );
		$clients    = Duo_DB::table( 'clients' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.title, m.status, m.due_date,
				        c.id AS client_id, c.name AS client_name,
				        DATEDIFF(%s, m.due_date) AS days_overdue
				 FROM {$milestones} m
				 INNER JOIN {$clients} c ON m.client_id = c.id
				 WHERE m.status NOT IN ('completed')
				   AND c.notify_overdue = 1
				   AND m.due_date < %s
				 ORDER BY m.due_date ASC",
				current_time( 'Y-m-d' ),
				current_time( 'Y-m-d' )
			)
		);

		if ( empty( $rows ) ) return;

		$agency_email = get_option( 'admin_email' );
		$site_name    = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$portal_url   = home_url( '/' . DUO_PORTAL_SLUG );

		$trows = '';
		foreach ( $rows as $row ) {
			$days  = (int) $row->days_overdue;
			$slbl  = self::milestone_status_label( $row->status );
			$trows .= '<tr style="border-top:1px solid #e5e7eb;">'
				. '<td style="padding:10px 0;font-size:14px;color:#111827;">' . esc_html( $row->client_name ) . '</td>'
				. '<td style="padding:10px 0;font-size:14px;color:#374151;">' . esc_html( $row->title ) . '</td>'
				. '<td style="padding:10px 0;font-size:14px;color:#6b7280;">' . esc_html( $slbl ) . '</td>'
				. '<td style="padding:10px 0;white-space:nowrap;"><span style="background:#fef2f2;color:#dc2626;font-size:12px;font-weight:600;padding:2px 8px;border-radius:4px;">' . $days . 'd overdue</span></td>'
				. '</tr>';
		}

		$count    = count( $rows );
		$tbl_html = '<p style="margin:0 0 16px;color:#374151;font-size:15px;line-height:1.65;">The following ' . $count . ' milestone' . ( $count !== 1 ? 's are' : ' is' ) . ' past their due date and require immediate attention.</p>'
			. '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;border-collapse:collapse;">'
			. '<thead><tr>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Client</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Milestone</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Status</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Overdue</th>'
			. '</tr></thead><tbody>' . $trows . '</tbody></table>';

		$html = Duo_Email::build( array(
			'heading'    => $count . ' overdue milestone' . ( $count !== 1 ? 's' : '' ) . ' require attention',
			'intro'      => 'This is an automated reminder from your Duo Client Portal.',
			'body_lines' => array(),
			'cta_label'  => 'Review Milestones',
			'cta_url'    => $portal_url,
		) );
		$html = str_replace( '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">', $tbl_html . '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">', $html );

		Duo_Email::send_html( $agency_email, "{$site_name}: " . $count . ' overdue milestone' . ( $count !== 1 ? 's' : '' ), $html );

	}

	/* ── Report due reminders ──────────────────────── */

	private static function remind_reports_due(): void {
		$due = Duo_Repo_Reports::get_all_reports_due( 2, null, true ); // true = only notify_reports=1

		if ( empty( $due ) ) return;

		$agency_email = get_option( 'admin_email' );
		$site_name    = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$portal_url   = home_url( '/' . DUO_PORTAL_SLUG );

		$trows = '';
		foreach ( $due as $r ) {
			$days     = (int) $r->days_until_due;
			$when     = $days === 0 ? 'Today' : 'In ' . $days . ' day' . ( $days !== 1 ? 's' : '' );
			$badge_bg = $days === 0 ? '#fef2f2' : '#fffbeb';
			$badge_cl = $days === 0 ? '#dc2626' : '#d97706';
			$trows   .= '<tr style="border-top:1px solid #e5e7eb;">'
				. '<td style="padding:10px 0;font-size:14px;color:#111827;">' . esc_html( $r->client_name ) . '</td>'
				. '<td style="padding:10px 0;font-size:14px;color:#374151;">' . esc_html( $r->title ) . '</td>'
				. '<td style="padding:10px 0;white-space:nowrap;"><span style="background:' . $badge_bg . ';color:' . $badge_cl . ';font-size:12px;font-weight:600;padding:2px 8px;border-radius:4px;">' . esc_html( $when ) . '</span></td>'
				. '</tr>';
		}

		$count    = count( $due );
		$tbl_html = '<p style="margin:0 0 16px;color:#374151;font-size:15px;line-height:1.65;">The following ' . $count . ' report' . ( $count !== 1 ? 's are' : ' is' ) . ' due within the next 48 hours. Please prepare and deliver them on schedule.</p>'
			. '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;border-collapse:collapse;">'
			. '<thead><tr>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Client</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Report</th>'
			. '<th style="padding:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:2px solid #e5e7eb;">Due</th>'
			. '</tr></thead><tbody>' . $trows . '</tbody></table>';

		$html = Duo_Email::build( array(
			'heading'    => $count . ' report' . ( $count !== 1 ? 's' : '' ) . ' due within 48 hours',
			'intro'      => 'This is an automated reminder from your Duo Client Portal.',
			'body_lines' => array(),
			'cta_label'  => 'Deliver Reports',
			'cta_url'    => $portal_url,
		) );
		$html = str_replace( '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">', $tbl_html . '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">', $html );

		Duo_Email::send_html( $agency_email, "{$site_name}: " . $count . ' report' . ( $count !== 1 ? 's' : '' ) . ' due within 48 hours', $html );

	}

	/* ── Helpers ───────────────────────────────────── */

	private static function milestone_status_label( string $status ): string {
		$labels = array(
			'not_started'       => 'Not Started',
			'in_progress'       => 'In Progress',
			'waiting_on_client' => 'Waiting on Client',
			'completed'         => 'Completed',
		);
		return $labels[ $status ] ?? $status;
	}
}
