<?php
defined( 'ABSPATH' ) || exit;

class Duo_Assets {

	/**
	 * Dequeue third-party scripts/styles that don't belong on the portal page.
	 * Runs at priority 999 so it fires after plugins have enqueued their assets.
	 * Elementor, for example, loads frontend JS that crashes without its own page config.
	 */
	public static function dequeue_conflicting(): void {
		if ( ! Duo_Router::is_portal() ) {
			return;
		}

		global $wp_scripts, $wp_styles;

		$prefixes = array( 'elementor', 'elementor-pro' );

		foreach ( array_keys( (array) $wp_scripts->registered ) as $handle ) {
			foreach ( $prefixes as $prefix ) {
				if ( strpos( $handle, $prefix ) === 0 ) {
					wp_dequeue_script( $handle );
					break;
				}
			}
		}

		foreach ( array_keys( (array) $wp_styles->registered ) as $handle ) {
			foreach ( $prefixes as $prefix ) {
				if ( strpos( $handle, $prefix ) === 0 ) {
					wp_dequeue_style( $handle );
					break;
				}
			}
		}
	}

	/**
	 * Enqueue React app assets ONLY on portal pages.
	 */
	public static function enqueue(): void {
		if ( ! Duo_Router::is_portal() ) {
			return;
		}

		$asset_file = DUO_PORTAL_DIR . 'build/index.jsx.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		// Approved design-system typography (Bebas Neue / Montserrat / JetBrains Mono / Fraunces).
		// Preconnect first so the font CSS request starts without an extra DNS+TLS round-trip.
		wp_enqueue_style( 'duo-fonts-preconnect', 'https://fonts.googleapis.com', array(), null );
		wp_enqueue_style( 'duo-fonts-preconnect-gstatic', 'https://fonts.gstatic.com', array(), null );
		wp_enqueue_style(
			'duo-portal-fonts',
			'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400&family=JetBrains+Mono:wght@400;500&family=Montserrat:wght@400;500;600;700&display=swap',
			array(),
			null
		);

		wp_enqueue_script(
			'duo-portal-app',
			DUO_PORTAL_URL . 'build/index.jsx.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'duo-portal-app',
			DUO_PORTAL_URL . 'build/index.jsx.css',
			array(),
			$asset['version']
		);

		// Resolve client ID for duo_client users so the frontend can redirect them
		// directly to their own overview page without an extra API round-trip.
		$client_id = null;
		if ( is_user_logged_in() ) {
			$current_user = wp_get_current_user();
			if ( in_array( 'duo_client', (array) $current_user->roles, true ) ) {
				$client    = Duo_Repo_Clients::get_client_by_user( $current_user->ID );
				$client_id = $client ? (int) $client->id : null;
			}
		}

		// Pass config to JS
		wp_localize_script( 'duo-portal-app', 'duoPortal', array(
			'restUrl'      => esc_url_raw( rest_url( 'duo/v1/' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'basePath'     => '/' . DUO_PORTAL_SLUG,
			'loginUrl'     => home_url( '/' . DUO_PORTAL_SLUG . '/login' ),
			'logoutUrl'    => wp_logout_url( home_url( '/' . DUO_PORTAL_SLUG ) ),
			'isAgency'     => current_user_can( 'manage_options' ),
			'isStaff'      => Duo_Repo_Clients::is_staff(),
			'clientId'     => $client_id,
			// White-label
			'agencyName'   => get_option( 'duo_agency_name', get_bloginfo( 'name' ) ),
			'portalName'   => get_option( 'duo_portal_name', '' ) ?: 'Client Portal',
			'logoUrl'      => get_option( 'duo_logo_url', '' ) ?: null,
			'primaryColor' => get_option( 'duo_primary_color', '' ) ?: null,
		) );
	}
}
