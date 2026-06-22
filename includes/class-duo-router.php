<?php
defined( 'ABSPATH' ) || exit;

class Duo_Router {

	/**
	 * Register rewrite rules and query var on init.
	 */
	public static function init(): void {
		self::add_rewrite_rules();
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
	}

	/**
	 * Add rewrite rules for /portal, /portal/login, and /portal/*.
	 */
	public static function add_rewrite_rules(): void {
		$slug = DUO_PORTAL_SLUG;
		add_rewrite_rule( "^{$slug}/login/?$", 'index.php?duo_portal=1&duo_login=1', 'top' );
		add_rewrite_rule( "^{$slug}/?$", 'index.php?duo_portal=1', 'top' );
		add_rewrite_rule( "^{$slug}/(.+)/?$", 'index.php?duo_portal=1', 'top' );
	}

	/**
	 * Whitelist our query vars.
	 */
	public static function query_vars( array $vars ): array {
		$vars[] = 'duo_portal';
		$vars[] = 'duo_login';
		return $vars;
	}

	/**
	 * Intercept the request and load the portal shell template.
	 */
	public static function template_redirect(): void {
		if ( ! get_query_var( 'duo_portal' ) ) {
			return;
		}

		// Custom login page -- must be checked before the auth guard.
		if ( get_query_var( 'duo_login' ) ) {
			// Already logged in? Send straight to the portal.
			if ( is_user_logged_in() ) {
				wp_safe_redirect( home_url( '/' . DUO_PORTAL_SLUG ) );
				exit;
			}
			include DUO_PORTAL_DIR . 'templates/portal-login.php';
			exit;
		}

		// Auth guard: must be logged in — send straight to login, no landing page.
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( home_url( '/' . DUO_PORTAL_SLUG . '/login' ) );
			exit;
		}

		// Auth guard: must have read capability
		if ( ! current_user_can( 'read' ) ) {
			status_header( 403 );
			self::render_gate(
				'Access Denied',
				'<p>You do not have permission to access the client portal.</p>'
			);
			return;
		}

		// Load the portal shell template
		include DUO_PORTAL_DIR . 'templates/portal-shell.php';
		exit;
	}

	/**
	 * Render a simple full-page gate message (login / 403).
	 */
	private static function render_gate( string $title, string $body ): void {
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( $title ); ?> — Duo Client Portal</title>
			<style>
				body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f9fafb; color: #111827; }
				.gate { text-align: center; max-width: 400px; padding: 2rem; }
				.gate h1 { font-size: 1.5rem; margin-bottom: 1rem; }
				.gate a { color: #2563eb; text-decoration: none; font-weight: 500; }
				.gate a:hover { text-decoration: underline; }
			</style>
		</head>
		<body>
			<div class="gate">
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php echo wp_kses_post( $body ); ?>
			</div>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Helper: check if the current request is a portal page.
	 */
	public static function is_portal(): bool {
		return (bool) get_query_var( 'duo_portal' );
	}
}
