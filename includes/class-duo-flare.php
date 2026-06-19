<?php
/**
 * Flare -- Duo Portal error reporting system.
 *
 * Catches PHP errors/exceptions inside the plugin, stores them in the DB,
 * and emails the admin on first occurrence of each unique error.
 *
 * JS errors are received via the REST API (see Duo_REST::flare_*).
 */
defined( 'ABSPATH' ) || exit;

class Duo_Flare {

	/** How many seconds between duplicate-error emails. */
	const EMAIL_THROTTLE = 3600;

	/**
	 * Boot: register PHP error / exception handlers.
	 * Called on 'init' so WP is fully loaded.
	 */
	public static function init(): void {
		// Only intercept errors that originate inside our plugin directory.
		set_error_handler( array( __CLASS__, 'handle_php_error' ), E_ALL );
		set_exception_handler( array( __CLASS__, 'handle_php_exception' ) );
	}

	/**
	 * PHP error handler -- only logs errors from within the plugin dir.
	 *
	 * @return bool  False to let PHP continue with its own handler.
	 */
	public static function handle_php_error( int $errno, string $errstr, string $errfile = '', int $errline = 0 ): bool {
		// Ignore errors from outside our plugin.
		if ( strpos( $errfile, DUO_PORTAL_DIR ) === false ) {
			return false;
		}

		// Respect @ operator.
		if ( ! ( error_reporting() & $errno ) ) {
			return false;
		}

		$type_map = array(
			E_ERROR   => 'php_error',   E_WARNING   => 'php_warning',
			E_NOTICE  => 'php_notice',  E_DEPRECATED => 'php_deprecated',
		);
		$type = $type_map[ $errno ] ?? 'php_error';

		$message = $errstr;
		$context = array(
			'file' => str_replace( DUO_PORTAL_DIR, '', $errfile ),
			'line' => $errline,
		);

		self::log( $type, $message, array( 'context' => $context ) );

		// Don't suppress default handling for fatal-level errors.
		return in_array( $errno, array( E_WARNING, E_NOTICE, E_DEPRECATED ), true );
	}

	/**
	 * PHP exception handler -- catches uncaught exceptions from the plugin.
	 */
	public static function handle_php_exception( Throwable $e ): void {
		if ( strpos( $e->getFile(), DUO_PORTAL_DIR ) === false ) {
			return;
		}

		self::log( 'php_exception', $e->getMessage(), array(
			'stack'   => $e->getTraceAsString(),
			'context' => array(
				'file'  => str_replace( DUO_PORTAL_DIR, '', $e->getFile() ),
				'line'  => $e->getLine(),
				'class' => get_class( $e ),
			),
		) );
	}

	/**
	 * Core logging method -- stores event + maybe emails admin.
	 *
	 * @param string $type    One of: js_error, js_promise, user_report, php_error,
	 *                        php_warning, php_notice, php_exception.
	 * @param string $message Human-readable error message.
	 * @param array  $data    Optional: url, stack, user_id, user_name, context.
	 */
	public static function log( string $type, string $message, array $data = [] ): ?int {
		// Inject current user info if not already supplied.
		if ( empty( $data['user_id'] ) && is_user_logged_in() ) {
			$user              = wp_get_current_user();
			$data['user_id']   = $user->ID;
			$data['user_name'] = $user->display_name;
		}

		$event_id = Duo_Repo_Activity::create_flare_event( $type, $message, $data );

		self::maybe_email_admin( $type, $message, $data );

		return $event_id;
	}

	/**
	 * Send an alert email to the admin, throttled per unique message.
	 */
	private static function maybe_email_admin( string $type, string $message, array $data ): void {
		$throttle_key = 'duo_flare_' . md5( $type . $message );

		if ( get_transient( $throttle_key ) ) {
			return;
		}

		set_transient( $throttle_key, 1, self::EMAIL_THROTTLE );

		$admin_email  = get_option( 'duo_from_email', get_option( 'admin_email' ) );
		$agency_name  = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$portal_admin = admin_url( 'admin.php?page=duo-portal-errors' );

		$label_map = array(
			'js_error'      => '🔴 JS Error',
			'js_promise'    => '🔴 Unhandled Promise',
			'user_report'   => '🟡 User Report',
			'php_error'     => '🔴 PHP Error',
			'php_warning'   => '🟠 PHP Warning',
			'php_notice'    => '🔵 PHP Notice',
			'php_exception' => '🔴 PHP Exception',
		);
		$label = $label_map[ $type ] ?? '⚪ Error';

		$url_line  = ! empty( $data['url'] ) ? "\nURL:     " . $data['url'] : '';
		$user_line = ! empty( $data['user_name'] ) ? "\nUser:    " . $data['user_name'] . ' (ID ' . ( $data['user_id'] ?? '?' ) . ')' : '';

		$body = <<<TEXT
Flare caught a new event on {$agency_name}.

Type:    {$label}
Message: {$message}{$url_line}{$user_line}

View & resolve in the portal admin:
{$portal_admin}

-- Flare by Duo Portal
TEXT;

		Duo_Email::send(
			$admin_email,
			"[Flare] {$label}: " . wp_trim_words( $message, 10, '…' ),
			$body
		);
	}
}
