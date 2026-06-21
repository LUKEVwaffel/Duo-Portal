<?php
defined( 'ABSPATH' ) || exit;

/**
 * Onboarding repository.
 *
 * Owns the per-client onboarding checklist items and the onboarding intake submission.
 * Extracted from Duo_DB. Cross-domain calls route through the Duo_DB facade.
 */
class Duo_Repo_Onboarding {

	/* ── Checklist ── */

	public static function get_checklist_items( int $client_id ): array {
		global $wpdb;
		$table = Duo_DB::table( 'checklist_items' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d ORDER BY sort_order ASC, created_at ASC", $client_id )
		);
	}

	public static function get_checklist_item( int $id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'checklist_items' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);
	}

	public static function create_checklist_item( array $data ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'checklist_items' );

		// Auto-increment sort_order if not provided.
		if ( ! isset( $data['sort_order'] ) ) {
			$max = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COALESCE(MAX(sort_order), 0) FROM {$table} WHERE client_id = %d", $data['client_id'] )
			);
			$data['sort_order'] = $max + 10;
		}

		$wpdb->insert( $table, array(
			'client_id'   => $data['client_id'],
			'title'       => $data['title'],
			'description' => $data['description'] ?? null,
			'type'        => $data['type'] ?? 'custom',
			'status'      => 'pending',
			'required'    => $data['required'] ?? 1,
			'due_date'    => $data['due_date'] ?? null,
			'sort_order'  => $data['sort_order'],
			'created_at'  => current_time( 'mysql' ),
		) );

		if ( ! $wpdb->insert_id ) {
			return null;
		}

		return self::get_checklist_item( $wpdb->insert_id );
	}

	public static function update_checklist_status( int $item_id, string $status ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			Duo_DB::table( 'checklist_items' ),
			array( 'status' => $status ),
			array( 'id' => $item_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/** Stamp nudge_last_sent = NOW() for the cooldown window. */
	public static function touch_checklist_nudge( int $item_id ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			Duo_DB::table( 'checklist_items' ),
			array( 'nudge_last_sent' => current_time( 'mysql' ) ),
			array( 'id' => $item_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Checklist items still awaiting the client (status 'pending' or 'submitted')
	 * whose last nudge is older than the cooldown window, or never nudged.
	 *
	 * @param int $cooldown_days Minimum days between nudges for the same item.
	 */
	public static function get_stale_for_nudge( int $cooldown_days ): array {
		global $wpdb;
		$table = Duo_DB::table( 'checklist_items' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table}
				 WHERE status IN ( 'pending', 'submitted' )
				   AND ( nudge_last_sent IS NULL OR DATEDIFF( NOW(), nudge_last_sent ) >= %d )",
				$cooldown_days
			)
		);
	}

	public static function update_checklist_item( int $item_id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'description', 'type', 'required', 'due_date', 'sort_order' );
		$update  = array();
		$formats = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = in_array( $key, array( 'required', 'sort_order' ), true ) ? '%d' : '%s';
			}
		}

		if ( empty( $update ) ) {
			return false;
		}

		return (bool) $wpdb->update(
			Duo_DB::table( 'checklist_items' ),
			$update,
			array( 'id' => $item_id ),
			$formats,
			array( '%d' )
		);
	}

	/**
	 * Create default checklist items for a new client.
	 */
	public static function create_default_checklist( int $client_id ): void {
		$defaults = array(
			array( 'title' => 'Submit brand assets (logo, fonts, colors)', 'type' => 'asset',    'sort_order' => 1 ),
			array( 'title' => 'Provide website copy / content',           'type' => 'asset',    'sort_order' => 2 ),
			array( 'title' => 'Grant access to domain registrar',         'type' => 'access',   'sort_order' => 3 ),
			array( 'title' => 'Approve project scope & timeline',         'type' => 'approval', 'sort_order' => 4 ),
			array( 'title' => 'Sign contract / terms of service',         'type' => 'approval', 'sort_order' => 5 ),
		);

		foreach ( $defaults as $item ) {
			self::create_checklist_item( array_merge( $item, array( 'client_id' => $client_id ) ) );
		}
	}

	/* ── Onboarding submission ── */

	public static function get_onboarding_submission( int $client_id ): ?object {
		global $wpdb;
		$table = Duo_DB::table( 'onboarding_submissions' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);
	}

	public static function create_onboarding_submission_if_missing( int $client_id ): object {
		$existing = self::get_onboarding_submission( $client_id );
		if ( $existing ) {
			return $existing;
		}

		global $wpdb;
		$wpdb->insert( Duo_DB::table( 'onboarding_submissions' ), array(
			'client_id'  => $client_id,
			'status'     => 'draft',
			'created_at' => current_time( 'mysql' ),
		) );

		return self::get_onboarding_submission( $client_id );
	}

	public static function update_onboarding_submission( int $client_id, array $fields ): bool {
		global $wpdb;
		$allowed = array(
			'project_type', 'brand_description', 'target_audience', 'status',
			'business_name', 'phone', 'website', 'address', 'service_areas',
			'services_offered', 'offers_promotions', 'brand_colors', 'brand_fonts',
			'logo_url', 'photos_uploaded', 'gbp_access', 'ga4_access', 'gsc_access',
			'ads_access', 'billing_contact_name', 'billing_contact_email',
			'billing_method', 'notes',
		);
		$update  = array();
		$formats = array();

		$int_fields = array( 'photos_uploaded', 'gbp_access', 'ga4_access', 'gsc_access', 'ads_access' );

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
				$formats[]      = in_array( $key, $int_fields, true ) ? '%d' : '%s';
			}
		}

		if ( empty( $update ) ) {
			return false;
		}

		return (bool) $wpdb->update(
			Duo_DB::table( 'onboarding_submissions' ),
			$update,
			array( 'client_id' => $client_id ),
			$formats,
			array( '%d' )
		);
	}
}
