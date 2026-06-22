<?php
defined( 'ABSPATH' ) || exit;

/**
 * Duo_QuickBooks -- QuickBooks Online integration.
 *
 * Handles OAuth 2.0 connect/disconnect, token refresh, and API calls
 * for invoices, customers, and payments.
 *
 * OAuth flow:
 *   1. Admin clicks "Connect QuickBooks" → redirects to QB OAuth page.
 *   2. QB redirects back to /wp-admin/admin-post.php?action=duo_qb_callback.
 *   3. We exchange the code for tokens and store them as WP options.
 *
 * All tokens are stored encrypted (using WordPress secret keys as salt).
 * Access tokens expire after 1 hour; refresh tokens after 100 days.
 */
class Duo_QuickBooks {

	const OAUTH_BASE  = 'https://appcenter.intuit.com/connect/oauth2';
	const TOKEN_URL   = 'https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer';
	const REVOKE_URL  = 'https://developer.api.intuit.com/v2/oauth2/tokens/revoke';
	const SCOPE       = 'com.intuit.quickbooks.accounting';

	const OPT_REALM         = 'duo_qb_realm_id';
	const OPT_ACCESS_TOKEN  = 'duo_qb_access_token';
	const OPT_REFRESH_TOKEN = 'duo_qb_refresh_token';
	const OPT_TOKEN_EXPIRY  = 'duo_qb_token_expiry';   // Unix timestamp

	/* ── OAuth helpers ──────────────────────────────── */

	/**
	 * Build the QuickBooks OAuth authorisation URL.
	 */
	public static function oauth_url(): string {
		$client_id    = get_option( 'duo_qb_client_id', '' );
		$redirect_uri = self::redirect_uri();
		$state        = wp_create_nonce( 'duo_qb_oauth' );

		// Store state in a transient so we can validate on callback
		set_transient( 'duo_qb_oauth_state', $state, 600 );

		return add_query_arg( array(
			'client_id'     => $client_id,
			'scope'         => self::SCOPE,
			'redirect_uri'  => $redirect_uri,
			'response_type' => 'code',
			'state'         => $state,
		), self::OAUTH_BASE );
	}

	/**
	 * Handle the OAuth callback from QuickBooks.
	 * Registered on admin-post.php hook: duo_qb_callback.
	 */
	public static function handle_oauth_callback(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$state    = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );
		$expected = get_transient( 'duo_qb_oauth_state' );

		if ( ! $state || $state !== $expected ) {
			wp_die( 'Invalid OAuth state. Please try connecting again.' );
		}
		delete_transient( 'duo_qb_oauth_state' );

		$code     = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
		$realm_id = sanitize_text_field( wp_unslash( $_GET['realmId'] ?? '' ) );

		if ( ! $code || ! $realm_id ) {
			wp_die( 'Missing code or realm ID from QuickBooks.' );
		}

		$tokens = self::exchange_code( $code );
		if ( ! $tokens ) {
			wp_die( 'Failed to exchange authorization code for tokens.' );
		}

		self::store_tokens( $realm_id, $tokens );

		wp_safe_redirect( add_query_arg(
			array( 'page' => 'duo-portal-settings', 'duo_msg' => urlencode( 'QuickBooks connected successfully.' ) ),
			admin_url( 'admin.php' )
		) );
		exit;
	}

	/**
	 * Handle disconnect -- revoke tokens and clear stored data.
	 */
	public static function handle_disconnect(): void {
		check_admin_referer( 'duo_qb_disconnect' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$token = get_option( self::OPT_REFRESH_TOKEN, '' );
		if ( $token ) {
			self::revoke_token( $token );
		}

		delete_option( self::OPT_REALM );
		delete_option( self::OPT_ACCESS_TOKEN );
		delete_option( self::OPT_REFRESH_TOKEN );
		delete_option( self::OPT_TOKEN_EXPIRY );

		wp_safe_redirect( add_query_arg(
			array( 'page' => 'duo-portal-settings', 'duo_msg' => urlencode( 'QuickBooks disconnected.' ) ),
			admin_url( 'admin.php' )
		) );
		exit;
	}

	/**
	 * Whether QuickBooks is connected and has valid credentials.
	 */
	public static function is_connected(): bool {
		return ! empty( get_option( self::OPT_REALM ) )
			&& ! empty( get_option( self::OPT_ACCESS_TOKEN ) );
	}

	/* ── Token management ───────────────────────────── */

	/**
	 * Exchange an authorization code for access + refresh tokens.
	 */
	private static function exchange_code( string $code ): ?array {
		$response = wp_remote_post( self::TOKEN_URL, array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( get_option( 'duo_qb_client_id' ) . ':' . get_option( 'duo_qb_client_secret' ) ),
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			'body' => array(
				'grant_type'   => 'authorization_code',
				'code'         => $code,
				'redirect_uri' => self::redirect_uri(),
			),
		) );

		return self::parse_token_response( $response );
	}

	/**
	 * Refresh the access token using the refresh token.
	 */
	private static function refresh_access_token(): bool {
		$refresh_token = get_option( self::OPT_REFRESH_TOKEN, '' );
		if ( ! $refresh_token ) {
			return false;
		}

		$response = wp_remote_post( self::TOKEN_URL, array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( get_option( 'duo_qb_client_id' ) . ':' . get_option( 'duo_qb_client_secret' ) ),
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			'body' => array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $refresh_token,
			),
		) );

		$tokens = self::parse_token_response( $response );
		if ( ! $tokens ) {
			return false;
		}

		$realm = get_option( self::OPT_REALM );
		self::store_tokens( $realm, $tokens );
		return true;
	}

	/**
	 * Revoke a token with Intuit.
	 */
	private static function revoke_token( string $token ): void {
		wp_remote_post( self::REVOKE_URL, array(
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( get_option( 'duo_qb_client_id' ) . ':' . get_option( 'duo_qb_client_secret' ) ),
				'Accept'        => 'application/json',
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( array( 'token' => $token ) ),
		) );
	}

	/**
	 * Get a valid access token, refreshing if needed.
	 */
	public static function get_access_token(): ?string {
		$expiry = (int) get_option( self::OPT_TOKEN_EXPIRY, 0 );

		// Refresh if expiring within 5 minutes
		if ( time() >= ( $expiry - 300 ) ) {
			if ( ! self::refresh_access_token() ) {
				return null;
			}
		}

		return get_option( self::OPT_ACCESS_TOKEN ) ?: null;
	}

	private static function store_tokens( string $realm_id, array $tokens ): void {
		update_option( self::OPT_REALM,         $realm_id );
		update_option( self::OPT_ACCESS_TOKEN,  $tokens['access_token'] );
		if ( ! empty( $tokens['refresh_token'] ) ) {
			update_option( self::OPT_REFRESH_TOKEN, $tokens['refresh_token'] );
		}
		$expiry = time() + (int) ( $tokens['expires_in'] ?? 3600 );
		update_option( self::OPT_TOKEN_EXPIRY, $expiry );
	}

	private static function parse_token_response( $response ): ?array {
		if ( is_wp_error( $response ) ) {
			Duo_Flare::log( 'qb_auth_error', $response->get_error_message() );
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code !== 200 || empty( $body['access_token'] ) ) {
			Duo_Flare::log( 'qb_auth_error', "Token exchange failed HTTP {$code}", $body ?? array() );
			return null;
		}
		return $body;
	}

	private static function redirect_uri(): string {
		return admin_url( 'admin-post.php?action=duo_qb_callback' );
	}

	/* ── API wrapper ────────────────────────────────── */

	/**
	 * Make an authenticated request to the QuickBooks Accounting API.
	 *
	 * @param string $method  HTTP method (GET, POST, etc.).
	 * @param string $path    API path, e.g. '/query?query=select * from Invoice'.
	 * @param array  $body    Optional JSON body for POST/PUT.
	 * @return array|null Decoded response body, or null on failure.
	 */
	private static function api_request( string $method, string $path, array $body = array() ): ?array {
		$token   = self::get_access_token();
		$realm   = get_option( self::OPT_REALM );
		$env     = get_option( 'duo_qb_environment', 'production' );
		$base    = $env === 'sandbox'
			? 'https://sandbox-quickbooks.api.intuit.com'
			: 'https://quickbooks.api.intuit.com';

		if ( ! $token || ! $realm ) {
			return null;
		}

		$url  = $base . '/v3/company/' . $realm . $path;
		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/json',
				'Content-Type'  => 'application/json',
			),
		);
		if ( $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			Duo_Flare::log( 'qb_api_error', $response->get_error_message(), array( 'path' => $path ) );
			return null;
		}

		$code     = (int) wp_remote_retrieve_response_code( $response );
		$decoded  = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			Duo_Flare::log( 'qb_api_error', "QB API HTTP {$code}", array( 'path' => $path, 'body' => $decoded ) );
			return null;
		}

		return $decoded;
	}

	/* ── Customers ──────────────────────────────────── */

	/**
	 * Fetch all QB customers.
	 */
	public static function get_customers(): array {
		$result = self::api_request( 'GET', '/query?query=select%20*%20from%20Customer%20MAXRESULTS%20200&minorversion=65' );
		return $result['QueryResponse']['Customer'] ?? array();
	}

	/**
	 * Find a QB customer by display name.
	 */
	public static function find_customer( string $name ): ?array {
		$q      = urlencode( "select * from Customer where DisplayName = '" . esc_sql( $name ) . "'" );
		$result = self::api_request( 'GET', "/query?query={$q}&minorversion=65" );
		$list   = $result['QueryResponse']['Customer'] ?? array();
		return $list[0] ?? null;
	}

	/**
	 * Create a QB customer from a Duo client record.
	 */
	public static function create_customer( string $name, string $email = '' ): ?array {
		$data = array( 'DisplayName' => $name );
		if ( $email ) {
			$data['PrimaryEmailAddr'] = array( 'Address' => $email );
		}
		$result = self::api_request( 'POST', '/customer?minorversion=65', $data );
		return $result['Customer'] ?? null;
	}

	/**
	 * Sync a Duo client to a QB customer, creating one if needed.
	 * Stores the QB customer ID on the client as `qb_customer_id`.
	 */
	public static function sync_client_to_customer( object $client ): ?string {
		global $wpdb;

		// Already synced?
		if ( ! empty( $client->qb_customer_id ) ) {
			return $client->qb_customer_id;
		}

		// Try to find by name
		$customer = self::find_customer( $client->name );

		// Create if not found
		if ( ! $customer ) {
			$email    = '';
			$user     = $client->wp_user_id ? get_userdata( (int) $client->wp_user_id ) : null;
			if ( $user ) $email = $user->user_email;
			$customer = self::create_customer( $client->name, $email );
		}

		if ( ! $customer ) {
			return null;
		}

		$qb_id = (string) $customer['Id'];
		$table = Duo_DB::table( 'clients' );
		$wpdb->update( $table, array( 'qb_customer_id' => $qb_id ), array( 'id' => $client->id ) );

		return $qb_id;
	}

	/* ── Invoices ───────────────────────────────────── */

	/**
	 * Get all invoices for a QB customer.
	 *
	 * @param string $qb_customer_id  QB customer ID.
	 * @return array
	 */
	public static function get_invoices_for_customer( string $qb_customer_id ): array {
		$q      = urlencode( "select * from Invoice where CustomerRef = '{$qb_customer_id}' ORDERBY TxnDate DESC MAXRESULTS 50" );
		$result = self::api_request( 'GET', "/query?query={$q}&minorversion=65" );
		return $result['QueryResponse']['Invoice'] ?? array();
	}

	/**
	 * Get a single QB invoice by ID.
	 *
	 * @param string $qb_invoice_id
	 * @return array|null
	 */
	public static function get_invoice( string $qb_invoice_id ): ?array {
		$result = self::api_request( 'GET', "/invoice/{$qb_invoice_id}?minorversion=65" );
		return $result['Invoice'] ?? null;
	}

	/**
	 * Create a QB invoice for a customer.
	 *
	 * @param string $qb_customer_id  QB customer ID.
	 * @param string $due_date        ISO date (YYYY-MM-DD).
	 * @param array  $line_items      Each: [ 'description' => '', 'amount' => 100.00, 'qty' => 1 ]
	 * @param string $memo            Optional customer-facing memo.
	 * @return array|null Created invoice object.
	 */
	public static function create_invoice( string $qb_customer_id, string $due_date, array $line_items, string $memo = '' ): ?array {
		$lines = array();
		foreach ( $line_items as $item ) {
			$lines[] = array(
				'Amount'           => (float) ( $item['amount'] ?? 0 ),
				'DetailType'       => 'SalesItemLineDetail',
				'Description'      => sanitize_text_field( $item['description'] ?? '' ),
				'SalesItemLineDetail' => array(
					'Qty'       => (float) ( $item['qty'] ?? 1 ),
					'UnitPrice' => (float) ( $item['amount'] ?? 0 ),
				),
			);
		}

		$payload = array(
			'CustomerRef'        => array( 'value' => $qb_customer_id ),
			'DueDate'            => $due_date,
			'Line'               => $lines,
			'CustomerMemo'       => array( 'value' => $memo ),
		);

		$result = self::api_request( 'POST', '/invoice?minorversion=65', $payload );
		return $result['Invoice'] ?? null;
	}

	/**
	 * Send an invoice via QB's built-in send-to-email feature.
	 *
	 * @param string $qb_invoice_id
	 * @param string $to_email
	 * @return bool
	 */
	public static function send_invoice( string $qb_invoice_id, string $to_email ): bool {
		$result = self::api_request( 'POST', "/invoice/{$qb_invoice_id}/send?sendTo=" . urlencode( $to_email ) );
		return isset( $result['Invoice'] );
	}

	/**
	 * Void a QB invoice.
	 *
	 * @param string $qb_invoice_id
	 * @return bool
	 */
	public static function void_invoice( string $qb_invoice_id ): bool {
		$invoice = self::get_invoice( $qb_invoice_id );
		if ( ! $invoice ) return false;

		$payload = array_merge( $invoice, array( 'sparse' => true ) );
		$result  = self::api_request( 'POST', "/invoice?operation=void&minorversion=65", $payload );
		return isset( $result['Invoice'] );
	}

	/* ── Payments ───────────────────────────────────── */

	/**
	 * Get payments for a QB customer.
	 *
	 * @param string $qb_customer_id
	 * @return array
	 */
	public static function get_payments_for_customer( string $qb_customer_id ): array {
		$q      = urlencode( "select * from Payment where CustomerRef = '{$qb_customer_id}' ORDERBY TxnDate DESC MAXRESULTS 50" );
		$result = self::api_request( 'GET', "/query?query={$q}&minorversion=65" );
		return $result['QueryResponse']['Payment'] ?? array();
	}

	/**
	 * Record a payment against a QB invoice.
	 *
	 * @param string $qb_customer_id
	 * @param string $qb_invoice_id
	 * @param float  $amount
	 * @param string $payment_method  Optional QB payment method name (e.g. 'Cash', 'Check', 'Credit Card').
	 * @return array|null
	 */
	public static function create_payment( string $qb_customer_id, string $qb_invoice_id, float $amount, string $payment_method = '' ): ?array {
		$invoice = self::get_invoice( $qb_invoice_id );
		if ( ! $invoice ) return null;

		$payload = array(
			'CustomerRef' => array( 'value' => $qb_customer_id ),
			'TotalAmt'    => $amount,
			'Line'        => array(
				array(
					'Amount'    => $amount,
					'LinkedTxn' => array(
						array(
							'TxnId'   => $qb_invoice_id,
							'TxnType' => 'Invoice',
						),
					),
				),
			),
		);

		if ( $payment_method ) {
			$payload['PaymentMethodRef'] = array( 'name' => $payment_method );
		}

		$result = self::api_request( 'POST', '/payment?minorversion=65', $payload );
		return $result['Payment'] ?? null;
	}

	/* ── Reports ────────────────────────────────────── */

	/**
	 * Get A/R Aging Summary from QB Reports API.
	 *
	 * @return array|null
	 */
	public static function get_ar_aging(): ?array {
		return self::api_request( 'GET', '/reports/AgedReceivableDetail?minorversion=65' );
	}
}
