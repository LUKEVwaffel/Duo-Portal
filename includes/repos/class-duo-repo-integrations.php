<?php
defined( 'ABSPATH' ) || exit;

/**
 * Integrations repository.
 *
 * Owns the per-client analytics integration row (GA4/GSC/GBP/Ads/Meta ids). Extracted from Duo_DB.
 */
class Duo_Repo_Integrations {

	public static function get_analytics_integration( int $client_id ): object {
		global $wpdb;
		$table = Duo_DB::table( 'analytics_integrations' );
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);

		if ( $row ) return $row;

		// Return an empty stub so the UI always has a shape.
		return (object) array(
			'id'                   => null,
			'client_id'            => $client_id,
			'ga4_property_id'      => null,
			'ga4_measurement_id'   => null,
			'gsc_site_url'         => null,
			'gbp_location_id'      => null,
			'meta_pixel_id'        => null,
			'meta_ad_account_id'   => null,
			'google_ads_customer_id' => null,
			'lsa_customer_id'      => null,
		);
	}

	public static function upsert_analytics_integration( int $client_id, array $fields ): object {
		global $wpdb;
		$table   = Duo_DB::table( 'analytics_integrations' );
		$allowed = array(
			'ga4_property_id', 'ga4_measurement_id', 'gsc_site_url', 'gbp_location_id',
			'meta_pixel_id', 'meta_ad_account_id', 'google_ads_customer_id', 'lsa_customer_id',
		);

		$update = array();
		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ] === '' ? null : sanitize_text_field( $fields[ $key ] );
			}
		}

		$existing = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE client_id = %d LIMIT 1", $client_id )
		);

		if ( $existing ) {
			if ( ! empty( $update ) ) {
				$update['updated_at'] = current_time( 'mysql' );
				$wpdb->update( $table, $update, array( 'client_id' => $client_id ) );
			}
		} else {
			$update['client_id']  = $client_id;
			$update['created_at'] = current_time( 'mysql' );
			$update['updated_at'] = current_time( 'mysql' );
			$wpdb->insert( $table, $update );
		}

		return self::get_analytics_integration( $client_id );
	}
}
