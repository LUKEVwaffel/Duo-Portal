<?php
defined( 'ABSPATH' ) || exit;

/**
 * Duo_Email -- provider-agnostic transactional email with professional HTML templates.
 *
 * Routes every send through a configured Duo_Email_Provider (SendGrid, Resend,
 * Mailgun, Postmark, or SMTP/wp_mail). Provider + credentials are read from the
 * duo_agency_settings table, falling back to legacy WP options so existing
 * installs keep working without a data migration. API keys / SMTP passwords are
 * stored AES-256-CBC encrypted at rest (Duo_Crypto), keyed off the WP salts.
 *
 * Usage:
 *   Duo_Email::send( $to, $subject, $plain_text );          // plain-text (rare)
 *   Duo_Email::send_html( $to, $subject, $html, $plain );   // HTML + plain fallback
 *   Duo_Email::build( $opts )                               // generate HTML template
 *   Duo_Email::test( $to );
 *   Duo_Email::is_configured();
 */
class Duo_Email {

	/**
	 * Human-readable detail of the most recent provider failure (e.g. a SendGrid
	 * 403 sender-verification message). Captured by the providers via
	 * Duo_Email_Http / SMTP so test() can surface the real cause to the caller
	 * instead of a generic guess. Empty when the last send succeeded.
	 */
	public static string $last_error = '';

	/* ── Public API ─────────────────────────────────── */

	public static function send( string $to, string $subject, string $body_text ): bool {
		if ( ! is_email( $to ) ) return false;
		return self::get_provider()->send( $to, $subject, null, $body_text );
	}

	public static function send_html( string $to, string $subject, string $html, string $text_fallback = '' ): bool {
		if ( ! is_email( $to ) ) return false;
		$plain = $text_fallback ?: wp_strip_all_tags( $html );
		return self::get_provider()->send( $to, $subject, $html, $plain );
	}

	/**
	 * Send a test email and report the real outcome.
	 *
	 * @return true|WP_Error True on accepted-for-delivery; WP_Error carrying the
	 *                       actual provider error message on failure (e.g. the
	 *                       SendGrid 403 sender-verification body). No bare bool
	 *                       false -- callers get the cause, not a guess.
	 */
	public static function test( string $to ) {
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'duo_email_invalid_recipient', 'Enter a valid email address to send the test to.' );
		}

		$agency   = self::get_setting( 'email_from_name', get_option( 'duo_agency_name', get_bloginfo( 'name' ) ) );
		$provider = self::get_setting( 'email_provider', 'sendgrid' );
		$html     = self::build( array(
			'heading'    => 'Email delivery confirmed',
			'intro'      => 'Your Duo Client Portal is correctly configured to send email via ' . ucfirst( $provider ) . '.',
			'body_lines' => array(
				'If you received this message, transactional emails -- including deliverable notifications, contract signing confirmations, and client messages -- are working as expected.',
			),
			'cta_label'  => 'Open Portal',
			'cta_url'    => home_url( '/' . DUO_PORTAL_SLUG ),
		) );

		self::$last_error = '';
		$sent = self::send_html( $to, "Email delivery test -- {$agency}", $html );

		if ( $sent ) {
			return true;
		}

		$detail = self::$last_error !== ''
			? self::$last_error
			: 'The email provider rejected the send. Check your API key / credentials and that your from-address is a verified sender.';
		return new WP_Error( 'duo_email_test_failed', $detail, array( 'provider' => $provider ) );
	}

	public static function is_configured(): bool {
		$provider = self::get_setting( 'email_provider', 'sendgrid' );
		if ( $provider === 'smtp' ) {
			return ! empty( self::get_setting( 'smtp_host', '' ) );
		}
		return ! empty( self::get_api_key() );
	}

	/* ── Provider selection + settings ──────────────── */

	/**
	 * Build the active provider from agency settings. Defaults to SendGrid when
	 * configured, else falls back to wp_mail so a send never silently no-ops.
	 */
	public static function get_provider(): Duo_Email_Provider {
		$name = strtolower( self::get_setting( 'email_provider', 'sendgrid' ) );

		switch ( $name ) {
			case 'resend':
				$key = self::get_api_key();
				if ( $key ) return new Duo_Email_Resend( $key );
				break;
			case 'mailgun':
				$key    = self::get_api_key();
				$domain = self::get_setting( 'mailgun_domain', '' );
				if ( $key && $domain ) return new Duo_Email_Mailgun( $key, $domain );
				break;
			case 'postmark':
				$key = self::get_api_key();
				if ( $key ) return new Duo_Email_Postmark( $key );
				break;
			case 'smtp':
				if ( self::get_setting( 'smtp_host', '' ) ) return new Duo_Email_SMTP();
				break;
			case 'sendgrid':
			default:
				$key = self::get_api_key();
				if ( $key ) return new Duo_Email_SendGrid( $key );
				break;
		}

		// No credentials for the chosen provider -- fall back to wp_mail.
		return new Duo_Email_SMTP();
	}

	/**
	 * Read a setting from duo_agency_settings, falling back to a legacy WP option.
	 *
	 * @param string $key     Setting key (email_provider, email_from_name, ...).
	 * @param string $default Default when neither the row nor the legacy option is set.
	 */
	public static function get_setting( string $key, string $default = '' ): string {
		global $wpdb;
		$table = Duo_DB::table( 'agency_settings' );
		$val   = $wpdb->get_var( $wpdb->prepare( "SELECT setting_value FROM {$table} WHERE setting_key = %s", $key ) );
		if ( $val !== null && $val !== '' ) {
			return (string) $val;
		}

		// Legacy WP-option fallbacks so existing installs keep working.
		$legacy = array(
			'email_provider'     => '',
			'email_from_address' => get_option( 'duo_from_email', get_option( 'admin_email' ) ),
			'email_from_name'    => get_option( 'duo_agency_name', get_bloginfo( 'name' ) ),
		);
		if ( isset( $legacy[ $key ] ) && $legacy[ $key ] !== '' ) {
			return (string) $legacy[ $key ];
		}
		return $default;
	}

	/** Persist a setting to duo_agency_settings (upsert). */
	public static function set_setting( string $key, string $value ): void {
		global $wpdb;
		$table = Duo_DB::table( 'agency_settings' );
		$wpdb->query( $wpdb->prepare(
			"INSERT INTO {$table} (setting_key, setting_value, updated_at) VALUES (%s, %s, NOW())
			 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()",
			$key,
			$value
		) );
	}

	/**
	 * Resolve the active provider's API key. Prefers the encrypted agency setting,
	 * then the legacy plaintext SendGrid option.
	 */
	public static function get_api_key(): string {
		$enc = self::get_setting( 'email_api_key_enc', '' );
		if ( $enc ) {
			$dec = Duo_Crypto::decrypt( $enc );
			if ( $dec !== '' ) return $dec;
		}
		return (string) get_option( 'duo_sendgrid_api_key', '' );
	}

	/** Store an API key encrypted at rest. */
	public static function set_api_key( string $plain ): void {
		self::set_setting( 'email_api_key_enc', Duo_Crypto::encrypt( $plain ) );
	}

	/** From-address + name read once for all providers. */
	public static function from(): array {
		return array(
			'email' => self::get_setting( 'email_from_address', get_option( 'admin_email' ) ),
			'name'  => self::get_setting( 'email_from_name', get_bloginfo( 'name' ) ),
		);
	}

	/* ── HTML template builder ──────────────────────── */

	/**
	 * Build a branded HTML email.
	 *
	 * @param array $opts {
	 *   string   $heading      Large heading text (e.g. "A deliverable is ready for your review").
	 *   string   $intro        Opening paragraph.
	 *   string[] $body_lines   Additional paragraphs / lines.
	 *   string   $detail_label Optional label for a highlighted detail block (e.g. "Deliverable").
	 *   string   $detail_value Optional value for the detail block.
	 *   array[]  $details      Optional array of [ 'label' => '', 'value' => '' ] rows.
	 *   string   $notes        Optional italic note block.
	 *   string   $cta_label    CTA button label.
	 *   string   $cta_url      CTA button URL.
	 *   string   $recipient    Recipient first name (if known).
	 * }
	 * @return string  Full HTML email string.
	 */
	public static function build( array $opts ): string {
		$agency      = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$logo_url    = get_option( 'duo_logo_url', '' );
		$primary     = get_option( 'duo_primary_color', '#4f46e5' );
		$from_email  = get_option( 'duo_from_email', get_option( 'admin_email' ) );
		$year        = date( 'Y' );

		$heading      = esc_html( $opts['heading']      ?? '' );
		$intro        = esc_html( $opts['intro']        ?? '' );
		$body_lines        = $opts['body_lines']        ?? array();
		$body_lines_after  = $opts['body_lines_after']  ?? array();
		$detail_label = $opts['detail_label'] ?? '';
		$detail_value = $opts['detail_value'] ?? '';
		$details      = $opts['details']      ?? array();
		$notes        = $opts['notes']        ?? '';
		$cta_label    = $opts['cta_label']    ?? '';
		$cta_url      = $opts['cta_url']      ?? '';
		$recipient    = $opts['recipient']    ?? '';

		// Header branding
		if ( $logo_url ) {
			$header_inner = '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $agency ) . '" style="max-height:48px; max-width:220px; display:block; margin:0 auto;">';
		} else {
			$header_inner = '<span style="font-size:20px; font-weight:700; color:#ffffff; letter-spacing:-0.02em;">' . esc_html( $agency ) . '</span>';
		}

		// Greeting
		$greeting = $recipient
			? 'Dear ' . esc_html( $recipient ) . ','
			: 'Dear Client,';

		// Body paragraphs
		$body_html = '';
		foreach ( $body_lines as $line ) {
			$body_html .= '<p style="margin:0 0 16px; color:#374151; font-size:15px; line-height:1.65;">' . nl2br( wp_kses( $line, array( 'strong' => array( 'style' => array() ), 'a' => array( 'href' => array(), 'style' => array() ), 'em' => array() ) ) ) . '</p>';
		}

		// Body paragraphs after details/CTA
		$body_after_html = '';
		foreach ( $body_lines_after as $line ) {
			$body_after_html .= '<p style="margin:0 0 16px; color:#374151; font-size:15px; line-height:1.65;">' . nl2br( wp_kses( $line, array( 'strong' => array( 'style' => array() ), 'a' => array( 'href' => array(), 'style' => array() ), 'em' => array() ) ) ) . '</p>';
		}

		// Detail rows (single or multi)
		$detail_rows = array();
		if ( $detail_label && $detail_value ) {
			$detail_rows[] = array( 'label' => $detail_label, 'value' => $detail_value );
		}
		foreach ( $details as $d ) {
			if ( ! empty( $d['label'] ) ) $detail_rows[] = $d;
		}

		$detail_html = '';
		if ( $detail_rows ) {
			$rows_inner = '';
			foreach ( $detail_rows as $i => $d ) {
				$border = $i > 0 ? 'border-top:1px solid #e5e7eb;' : '';
				$rows_inner .= '
					<tr>
						<td style="' . $border . ' padding:10px 0; font-size:13px; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.06em; width:130px; vertical-align:top;">' . esc_html( $d['label'] ) . '</td>
						<td style="' . $border . ' padding:10px 0; font-size:14px; color:#111827; vertical-align:top;">' . nl2br( esc_html( $d['value'] ) ) . '</td>
					</tr>';
			}
			$detail_html = '
				<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0; background:#f9fafb; border-radius:8px; border:1px solid #e5e7eb;">
					<tr><td style="padding:16px 20px;">
						<table width="100%" cellpadding="0" cellspacing="0" border="0">' . $rows_inner . '</table>
					</td></tr>
				</table>';
		}

		// Notes block
		$notes_html = '';
		if ( $notes ) {
			$notes_html = '<p style="margin:20px 0 0; padding:14px 18px; background:#fffbeb; border-left:3px solid #f59e0b; border-radius:0 6px 6px 0; font-size:14px; color:#92400e; line-height:1.6; font-style:italic;">' . nl2br( esc_html( $notes ) ) . '</p>';
		}

		// CTA button
		$cta_html = '';
		if ( $cta_label && $cta_url ) {
			$cta_html = '
				<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0 8px;">
					<tr>
						<td align="center">
							<a href="' . esc_url( $cta_url ) . '" target="_blank"
							   style="display:inline-block; background:' . esc_attr( $primary ) . '; color:#ffffff; text-decoration:none;
							          font-size:15px; font-weight:600; padding:14px 36px; border-radius:8px;
							          letter-spacing:0.01em; line-height:1;">' . esc_html( $cta_label ) . '</a>
						</td>
					</tr>
				</table>
				<p style="margin:12px 0 0; text-align:center; font-size:12px; color:#9ca3af;">
					Button not working? <a href="' . esc_url( $cta_url ) . '" style="color:#6b7280;">' . esc_url( $cta_url ) . '</a>
				</p>';
		}

		// Divider
		$divider = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:28px 0;"><tr><td style="border-top:1px solid #e5e7eb;"></td></tr></table>';

		return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . esc_attr( $heading ) . '</title>
</head>
<body style="margin:0; padding:0; background:#f3f4f6; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif;">

<!-- Wrapper -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f3f4f6; padding:40px 16px;">
<tr><td align="center">

	<!-- Card -->
	<table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">

		<!-- Header -->
		<tr>
			<td style="background:' . esc_attr( $primary ) . '; padding:28px 40px; text-align:center;">
				' . $header_inner . '
			</td>
		</tr>

		<!-- Body -->
		<tr>
			<td style="padding:40px 40px 32px;">

				<h1 style="margin:0 0 24px; font-size:22px; font-weight:700; color:#111827; letter-spacing:-0.02em; line-height:1.3;">' . $heading . '</h1>

				<p style="margin:0 0 16px; color:#374151; font-size:15px; line-height:1.65;">' . $greeting . '</p>

				<p style="margin:0 0 16px; color:#374151; font-size:15px; line-height:1.65;">' . nl2br( esc_html( $intro ) ) . '</p>

				' . $body_html . '
				' . $detail_html . '
				' . $notes_html . '
				' . $cta_html . '

				' . ( $body_after_html ? '<div style="margin-top:28px;">' . $body_after_html . '</div>' : '' ) . '

				' . $divider . '

				<p style="margin:0; color:#374151; font-size:15px; line-height:1.65;">Best regards,<br>
				<strong style="color:#111827;">' . esc_html( $agency ) . '</strong></p>

			</td>
		</tr>

		<!-- Footer -->
		<tr>
			<td style="background:#f9fafb; border-top:1px solid #e5e7eb; padding:24px 40px; text-align:center;">
				<p style="margin:0 0 6px; font-size:12px; color:#9ca3af;">
					This message was sent by <strong style="color:#6b7280;">' . esc_html( $agency ) . '</strong> via Duo Client Portal.
				</p>
				<p style="margin:0; font-size:12px; color:#d1d5db;">
					&copy; ' . $year . ' ' . esc_html( $agency ) . '. All rights reserved.
				</p>
			</td>
		</tr>

	</table>
	<!-- /Card -->

</td></tr>
</table>
<!-- /Wrapper -->

</body>
</html>';
	}

}

/* ══════════════════════════════════════════════════════
   Email provider adapter pattern
   ══════════════════════════════════════════════════════ */

interface Duo_Email_Provider {
	/**
	 * Send one message. $html null = plain-text only.
	 *
	 * @return bool True on accepted-for-delivery.
	 */
	public function send( string $to, string $subject, ?string $html, string $text ): bool;
}

/** SendGrid v3 mail/send. Wraps the original Duo_Email SendGrid logic. */
class Duo_Email_SendGrid implements Duo_Email_Provider {
	private string $api_key;
	public function __construct( string $api_key ) { $this->api_key = $api_key; }

	public function send( string $to, string $subject, ?string $html, string $text ): bool {
		$from = Duo_Email::from();

		$content = array( array( 'type' => 'text/plain', 'value' => $text ) );
		if ( $html ) {
			$content[] = array( 'type' => 'text/html', 'value' => $html );
		}

		$payload = array(
			'personalizations' => array( array( 'to' => array( array( 'email' => $to ) ) ) ),
			'from'    => array( 'email' => $from['email'], 'name' => $from['name'] ),
			'subject' => $subject,
			'content' => $content,
		);

		$response = wp_remote_post( 'https://api.sendgrid.com/v3/mail/send', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( $payload ),
		) );

		return Duo_Email_Http::ok( $response, 'SendGrid', $to );
	}
}

/** Resend API (https://resend.com/docs/api-reference/emails/send-email). */
class Duo_Email_Resend implements Duo_Email_Provider {
	private string $api_key;
	public function __construct( string $api_key ) { $this->api_key = $api_key; }

	public function send( string $to, string $subject, ?string $html, string $text ): bool {
		$from    = Duo_Email::from();
		$payload = array(
			'from'    => $from['name'] . ' <' . $from['email'] . '>',
			'to'      => array( $to ),
			'subject' => $subject,
			'text'    => $text,
		);
		if ( $html ) $payload['html'] = $html;

		$response = wp_remote_post( 'https://api.resend.com/emails', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( $payload ),
		) );

		return Duo_Email_Http::ok( $response, 'Resend', $to );
	}
}

/** Mailgun messages API (HTTP form, domain-scoped). */
class Duo_Email_Mailgun implements Duo_Email_Provider {
	private string $api_key;
	private string $domain;
	public function __construct( string $api_key, string $domain ) {
		$this->api_key = $api_key;
		$this->domain  = $domain;
	}

	public function send( string $to, string $subject, ?string $html, string $text ): bool {
		$from = Duo_Email::from();
		$body = array(
			'from'    => $from['name'] . ' <' . $from['email'] . '>',
			'to'      => $to,
			'subject' => $subject,
			'text'    => $text,
		);
		if ( $html ) $body['html'] = $html;

		$response = wp_remote_post( 'https://api.mailgun.net/v3/' . rawurlencode( $this->domain ) . '/messages', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( 'api:' . $this->api_key ),
			),
			'body' => $body,
		) );

		return Duo_Email_Http::ok( $response, 'Mailgun', $to );
	}
}

/** Postmark email API (X-Postmark-Server-Token). */
class Duo_Email_Postmark implements Duo_Email_Provider {
	private string $api_key;
	public function __construct( string $api_key ) { $this->api_key = $api_key; }

	public function send( string $to, string $subject, ?string $html, string $text ): bool {
		$from    = Duo_Email::from();
		$payload = array(
			'From'          => $from['name'] . ' <' . $from['email'] . '>',
			'To'            => $to,
			'Subject'       => $subject,
			'TextBody'      => $text,
			'MessageStream' => 'outbound',
		);
		if ( $html ) $payload['HtmlBody'] = $html;

		$response = wp_remote_post( 'https://api.postmarkapp.com/email', array(
			'timeout' => 15,
			'headers' => array(
				'Accept'                  => 'application/json',
				'Content-Type'            => 'application/json',
				'X-Postmark-Server-Token' => $this->api_key,
			),
			'body' => wp_json_encode( $payload ),
		) );

		return Duo_Email_Http::ok( $response, 'Postmark', $to );
	}
}

/**
 * SMTP / wp_mail fallback. Routes through wp_mail; when SMTP settings are
 * present it wires PHPMailer to the configured host via phpmailer_init.
 */
class Duo_Email_SMTP implements Duo_Email_Provider {

	public function send( string $to, string $subject, ?string $html, string $text ): bool {
		$from = Duo_Email::from();
		$host = Duo_Email::get_setting( 'smtp_host', '' );

		$configure = function ( $phpmailer ) use ( $host ) {
			$phpmailer->isSMTP();
			$phpmailer->Host       = $host;
			$phpmailer->Port       = (int) ( Duo_Email::get_setting( 'smtp_port', '587' ) );
			$user                  = Duo_Email::get_setting( 'smtp_user', '' );
			$pass_enc              = Duo_Email::get_setting( 'smtp_pass_enc', '' );
			if ( $user ) {
				$phpmailer->SMTPAuth = true;
				$phpmailer->Username = $user;
				$phpmailer->Password = $pass_enc ? Duo_Crypto::decrypt( $pass_enc ) : '';
			}
			$phpmailer->SMTPSecure = (int) $phpmailer->Port === 465 ? 'ssl' : 'tls';
		};

		$reply = function ( $h ) use ( $from ) {
			$h[] = "Reply-To: {$from['name']} <{$from['email']}>";
			return $h;
		};

		if ( $host ) add_action( 'phpmailer_init', $configure );
		add_filter( 'wp_mail', $reply );

		if ( $html ) {
			$ct = fn() => 'text/html';
			add_filter( 'wp_mail_content_type', $ct );
			$body = $html;
		} else {
			$body = $text;
		}

		$result = (bool) wp_mail( $to, $subject, $body );

		if ( $html ) remove_filter( 'wp_mail_content_type', $ct );
		remove_filter( 'wp_mail', $reply );
		if ( $host ) remove_action( 'phpmailer_init', $configure );

		if ( ! $result ) {
			Duo_Email::$last_error = $host
				? "SMTP send via {$host} failed. Check host, port, username and password."
				: 'wp_mail() failed. No SMTP host configured and the site cannot send mail.';
			Duo_Flare::log( 'email_error', 'wp_mail/SMTP send failed', array( 'to' => $to ) );
		}
		return $result;
	}
}

/** Shared HTTP-response check + error logging for API providers. */
class Duo_Email_Http {
	public static function ok( $response, string $provider, string $to ): bool {
		if ( is_wp_error( $response ) ) {
			$msg = "{$provider}: " . $response->get_error_message();
			Duo_Email::$last_error = $msg;
			Duo_Flare::log( 'email_error', "{$provider} send failed: " . $response->get_error_message(), array( 'to' => $to ) );
			return false;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			$body = wp_remote_retrieve_body( $response );
			Duo_Email::$last_error = "{$provider} HTTP {$code}: " . self::extract_detail( $body );
			Duo_Flare::log( 'email_error', "{$provider} HTTP {$code}", array( 'to' => $to, 'response' => $body ) );
			return false;
		}
		return true;
	}

	/**
	 * Pull a human-readable reason out of a provider error body. SendGrid/Resend/
	 * Postmark return JSON; fall back to a trimmed raw body for anything else.
	 */
	private static function extract_detail( string $body ): string {
		$body = trim( $body );
		if ( $body === '' ) {
			return 'no response body';
		}
		$json = json_decode( $body, true );
		if ( is_array( $json ) ) {
			// SendGrid / Mailgun-style { errors: [ { message } ] }.
			if ( ! empty( $json['errors'][0]['message'] ) ) {
				return (string) $json['errors'][0]['message'];
			}
			// Resend / Postmark-style { message } or { Message }.
			if ( ! empty( $json['message'] ) ) {
				return (string) $json['message'];
			}
			if ( ! empty( $json['Message'] ) ) {
				return (string) $json['Message'];
			}
		}
		return mb_substr( $body, 0, 300 );
	}
}

/**
 * Duo_Crypto -- AES-256-CBC encryption for credentials at rest.
 *
 * Key derived from the WP auth salts so no extra secret needs managing. Output
 * is base64( iv . ciphertext ) so it is safe to store in a text column.
 */
class Duo_Crypto {

	private const CIPHER = 'aes-256-cbc';

	private static function key(): string {
		$material = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' )
			. ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' )
			. ( defined( 'AUTH_SALT' ) ? AUTH_SALT : '' );
		if ( $material === '' ) {
			$material = (string) get_option( 'duo_crypto_fallback_key' );
			if ( $material === '' ) {
				$material = wp_generate_password( 64, true, true );
				update_option( 'duo_crypto_fallback_key', $material, false );
			}
		}
		return hash( 'sha256', $material, true ); // 32 raw bytes for AES-256.
	}

	public static function encrypt( string $plain ): string {
		if ( $plain === '' ) return '';
		$iv  = random_bytes( openssl_cipher_iv_length( self::CIPHER ) );
		$ct  = openssl_encrypt( $plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv );
		if ( $ct === false ) return '';
		return base64_encode( $iv . $ct );
	}

	public static function decrypt( string $stored ): string {
		if ( $stored === '' ) return '';
		$raw = base64_decode( $stored, true );
		if ( $raw === false ) return '';
		$ivlen = openssl_cipher_iv_length( self::CIPHER );
		if ( strlen( $raw ) <= $ivlen ) return '';
		$iv  = substr( $raw, 0, $ivlen );
		$ct  = substr( $raw, $ivlen );
		$out = openssl_decrypt( $ct, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv );
		return $out === false ? '' : $out;
	}
}
