<?php
/**
 * Plugin Name: Duo Client Portal
 * Description: Client portal for web design agencies -- onboarding, milestones, deliverables, and inbox.
 * Version:     1.0.1-beta
 * Author:      Duo Creative Studio
 * Text Domain: duo-portal
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

/* ── Constants ─────────────────────────────────────────── */
define( 'DUO_PORTAL_VERSION', '1.0.1-beta' );
define( 'DUO_PORTAL_FILE', __FILE__ );
define( 'DUO_PORTAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'DUO_PORTAL_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'DUO_PORTAL_SLUG' ) ) {
	define( 'DUO_PORTAL_SLUG', 'portal' );
}

/* ── Autoload includes ─────────────────────────────────── */
require_once DUO_PORTAL_DIR . 'includes/class-duo-db.php';

// Domain repositories (Duo_DB god-object split). Loaded before consumers.
foreach ( glob( DUO_PORTAL_DIR . 'includes/repos/class-duo-repo-*.php' ) as $duo_repo_file ) {
	require_once $duo_repo_file;
}
require_once DUO_PORTAL_DIR . 'includes/class-duo-router.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-assets.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-email.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-rest.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-admin.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-automations.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-flare.php';
require_once DUO_PORTAL_DIR . 'includes/class-duo-quickbooks.php';

/* ── Activation / Deactivation ─────────────────────────── */
register_activation_hook( __FILE__, 'duo_portal_activate' );
register_deactivation_hook( __FILE__, 'duo_portal_deactivate' );

function duo_portal_activate(): void {
	Duo_DB::activate();

	// Register duo_client role on activation.
	if ( ! get_role( 'duo_client' ) ) {
		add_role( 'duo_client', 'Duo Client', array( 'read' => true ) );
	}

	// Register duo_staff role on activation.
	if ( ! get_role( 'duo_staff' ) ) {
		add_role( 'duo_staff', 'Duo Staff', array( 'read' => true ) );
	}

	// Register rewrite rules then flush so /portal works immediately.
	Duo_Router::add_rewrite_rules();
	flush_rewrite_rules();
}

function duo_portal_deactivate(): void {
	flush_rewrite_rules();
	Duo_Automations::deactivate();
}

/* ── Boot ──────────────────────────────────────────────── */
add_action( 'init', array( 'Duo_Router', 'init' ) );
add_action( 'template_redirect', array( 'Duo_Router', 'template_redirect' ) );
add_action( 'wp_enqueue_scripts', array( 'Duo_Assets', 'enqueue' ) );
add_action( 'wp_enqueue_scripts', array( 'Duo_Assets', 'dequeue_conflicting' ), 999 );
add_action( 'rest_api_init', array( 'Duo_REST', 'register_routes' ) );
add_action( 'admin_menu', array( 'Duo_Admin', 'register_menu' ) );
add_action( 'admin_enqueue_scripts', array( 'Duo_Admin', 'enqueue_settings_scripts' ) );
add_action( 'admin_post_duo_save_settings', array( 'Duo_Admin', 'handle_save_settings' ) );
add_action( 'admin_post_duo_seed_demo', array( 'Duo_Admin', 'handle_seed' ) );
add_action( 'admin_post_duo_reset_demo', array( 'Duo_Admin', 'handle_reset' ) );
add_action( 'admin_post_duo_resolve_flare',     array( 'Duo_Admin', 'handle_resolve_flare' ) );
add_action( 'admin_post_duo_resolve_all_flare', array( 'Duo_Admin', 'handle_resolve_all_flare' ) );
add_action( 'admin_post_duo_test_email', array( 'Duo_Admin', 'handle_test_email' ) );
add_action( 'admin_post_duo_create_test_users', array( 'Duo_Admin', 'handle_create_test_users' ) );
add_action( 'admin_post_duo_qb_callback', array( 'Duo_QuickBooks', 'handle_oauth_callback' ) );
add_action( 'admin_post_duo_qb_disconnect', array( 'Duo_QuickBooks', 'handle_disconnect' ) );
add_action( 'init', array( 'Duo_DB', 'maybe_upgrade' ) );
add_action( 'init', 'duo_portal_maybe_flush_rewrites' );
function duo_portal_maybe_flush_rewrites(): void {
	if ( get_option( 'duo_portal_rewrite_version' ) !== DUO_PORTAL_VERSION ) {
		flush_rewrite_rules();
		update_option( 'duo_portal_rewrite_version', DUO_PORTAL_VERSION );
	}
}
add_action( 'init', array( 'Duo_Automations', 'init' ) );
add_action( 'init', array( 'Duo_Flare', 'init' ) );

/* ── Client / Staff UX ─────────────────────────────────── */

/**
 * After login, redirect duo_client and duo_staff to the portal
 * instead of the WordPress admin dashboard.
 */
add_filter( 'login_redirect', 'duo_portal_login_redirect', 10, 3 );
function duo_portal_login_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
	if ( ! ( $user instanceof WP_User ) ) {
		return $redirect_to;
	}

	$portal_url = home_url( '/' . DUO_PORTAL_SLUG );

	if ( in_array( 'duo_client', (array) $user->roles, true ) ) {
		return $portal_url;
	}

	if ( in_array( 'duo_staff', (array) $user->roles, true ) ) {
		return $portal_url;
	}

	return $redirect_to;
}

/**
 * Hide the WP admin bar for portal users -- it breaks the white-label
 * experience and confuses clients who shouldn't know WordPress is involved.
 */
add_action( 'after_setup_theme', 'duo_portal_hide_admin_bar' );
function duo_portal_hide_admin_bar(): void {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$user = wp_get_current_user();

	if (
		in_array( 'duo_client', (array) $user->roles, true ) ||
		in_array( 'duo_staff', (array) $user->roles, true )
	) {
		show_admin_bar( false );
	}
}
