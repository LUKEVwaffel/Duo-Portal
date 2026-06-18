<?php
defined( 'ABSPATH' ) || exit;

/**
 * Duo_Email -- transactional email via SendGrid with professional HTML templates.
 *
 * Usage:
 *   Duo_Email::send( $to, $subject, $plain_text );          // plain-text (rare)
 *   Duo_Email::send_html( $to, $subject, $html, $plain );   // HTML + plain fallback
 *   Duo_Email::build( $opts )                               // generate HTML template
 *   Duo_Email::test( $to );
 *   Duo_Email::is_configured();
 */
class Duo_Email {

	/* ── Public API ─────────────────────────────────── */

	public static function send( string $to, string $subject, string $body_text ): bool {
		if ( ! is_email( $to ) ) return false;
		$api_key = get_option( 'duo_sendgrid_api_key', '' );
		if ( $api_key ) return self::via_sendgrid( $to, $subject, $body_text, null, $api_key );
		return self::via_wp_mail( $to, $subject, $body_text );
	}

	public static function send_html( string $to, string $subject, string $html, string $text_fallback = '' ): bool {
		if ( ! is_email( $to ) ) return false;
		$plain   = $text_fallback ?: wp_strip_all_tags( $html );
		$api_key = get_option( 'duo_sendgrid_api_key', '' );
		if ( $api_key ) return self::via_sendgrid( $to, $subject, $plain, $html, $api_key );
		add_filter( 'wp_mail_content_type', fn() => 'text/html' );
		$result = self::via_wp_mail( $to, $subject, $html );
		remove_all_filters( 'wp_mail_content_type' );
		return $result;
	}

	public static function test( string $to ): bool {
		$agency = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$html   = self::build( array(
			'heading'    => 'Email delivery confirmed',
			'intro'      => 'Your Duo Client Portal is correctly configured to send email via SendGrid.',
			'body_lines' => array(
				'If you received this message, transactional emails -- including deliverable notifications, contract signing confirmations, and client messages -- are working as expected.',
			),
			'cta_label'  => 'Open Portal',
			'cta_url'    => home_url( '/' . DUO_PORTAL_SLUG ),
		) );
		return self::send_html( $to, "Email delivery test -- {$agency}", $html );
	}

	public static function is_configured(): bool {
		return ! empty( get_option( 'duo_sendgrid_api_key', '' ) );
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

	/* ── Drivers ────────────────────────────────────── */

	private static function via_sendgrid( string $to, string $subject, string $text, ?string $html, string $api_key ): bool {
		$agency     = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$from_email = get_option( 'duo_from_email', get_option( 'admin_email' ) );

		$content = array( array( 'type' => 'text/plain', 'value' => $text ) );
		if ( $html ) {
			$content[] = array( 'type' => 'text/html', 'value' => $html );
		}

		$payload = array(
			'personalizations' => array( array( 'to' => array( array( 'email' => $to ) ) ) ),
			'from'    => array( 'email' => $from_email, 'name' => $agency ),
			'subject' => $subject,
			'content' => $content,
		);

		$response = wp_remote_post( 'https://api.sendgrid.com/v3/mail/send', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( $payload ),
		) );

		if ( is_wp_error( $response ) ) {
			Duo_Flare::log( 'email_error', 'SendGrid send failed: ' . $response->get_error_message(), array( 'to' => $to ) );
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			Duo_Flare::log( 'email_error', "SendGrid HTTP {$code}", array( 'to' => $to, 'response' => wp_remote_retrieve_body( $response ) ) );
			return false;
		}

		return true;
	}

	private static function via_wp_mail( string $to, string $subject, string $body ): bool {
		$agency     = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
		$from_email = get_option( 'duo_from_email', get_option( 'admin_email' ) );
		$headers    = array(
			'Content-Type: text/plain; charset=UTF-8',
			"Reply-To: {$agency} <{$from_email}>",
		);
		return (bool) wp_mail( $to, $subject, $body, $headers );
	}
}
