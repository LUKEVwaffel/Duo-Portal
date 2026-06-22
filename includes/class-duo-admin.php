<?php
defined( 'ABSPATH' ) || exit;

class Duo_Admin {

	/**
	 * Register the top-level admin menu and sub-pages.
	 */
	public static function register_menu(): void {
		add_menu_page(
			'Duo Client Portal',
			'Duo Portal',
			'manage_options',
			'duo-portal',
			array( __CLASS__, 'render_portal_frame' ),
			'dashicons-groups',
			30
		);

		add_submenu_page(
			'duo-portal',
			'Client Portal',
			'Portal',
			'manage_options',
			'duo-portal',
			array( __CLASS__, 'render_portal_frame' )
		);

		add_submenu_page(
			'duo-portal',
			'Settings -- Duo Portal',
			'Settings',
			'manage_options',
			'duo-portal-settings',
			array( __CLASS__, 'render_settings_page' )
		);

		add_submenu_page(
			'duo-portal',
			'Error Log -- Duo Portal',
			'Error Log',
			'manage_options',
			'duo-portal-errors',
			array( __CLASS__, 'render_errors_page' )
		);
	}

	/**
	 * Render the main portal as a full-screen iframe inside wp-admin.
	 */
	public static function render_portal_frame(): void {
		$url         = home_url( '/' . DUO_PORTAL_SLUG );
		$unresolved  = Duo_Repo_Activity::count_unresolved_flare_events();
		?>
		<style>
			/* Stretch iframe to fill the admin content area */
			#wpcontent { padding: 0 !important; }
			#wpfooter  { display: none !important; }
			#duo-admin-frame {
				display: block;
				width: 100%;
				height: calc(100vh - 32px);
				border: none;
			}
		</style>
		<?php if ( $unresolved > 0 ) : ?>
			<div style="background:#312e81;color:#e0e7ff;padding:6px 16px;font-size:13px;display:flex;align-items:center;gap:10px;">
				<strong>◉ <?php echo esc_html( $unresolved ); ?> unresolved Beacon alert<?php echo $unresolved > 1 ? 's' : ''; ?></strong>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=duo-portal-errors' ) ); ?>" style="color:#fff;text-decoration:underline;">View &rarr;</a>
			</div>
		<?php endif; ?>
		<iframe id="duo-admin-frame" src="<?php echo esc_url( $url ); ?>"></iframe>
		<?php
	}

	/**
	 * Enqueue the WP media uploader on the Duo Portal settings page.
	 */
	public static function enqueue_settings_scripts( string $hook ): void {
		if ( $hook !== 'duo-portal_page_duo-portal-settings' ) {
			return;
		}
		wp_enqueue_media();
	}

	/**
	 * Render the Settings sub-page.
	 */
	public static function render_settings_page(): void {
		$has_data           = Duo_DB::has_demo_data();
		$logo_val           = get_option( 'duo_logo_url', '' );
		$test_admin_exists  = get_user_by( 'login', 'duo.admin' );
		$test_client_exists = get_user_by( 'login', 'duo.client' );
		$test_notice        = get_transient( 'duo_test_users_created' );
		if ( $test_notice ) {
			delete_transient( 'duo_test_users_created' );
		}
		?>
		<style>
		*{box-sizing:border-box;}
		.dp-wrap{max-width:1100px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;}
		/* ── Page header ── */
		.dp-head{background:linear-gradient(135deg,#0f0c29 0%,#1a1050 60%,#24243e 100%);border-radius:14px;padding:28px 32px;margin:20px 0 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;}
		.dp-head-left h1{margin:0;font-size:20px;font-weight:800;color:#fff;display:flex;align-items:center;gap:10px;letter-spacing:-.01em;}
		.dp-head-badge{background:rgba(255,255,255,.12);color:rgba(255,255,255,.65);font-size:11px;font-weight:600;padding:3px 10px;border-radius:999px;letter-spacing:.05em;}
		.dp-head-sub{color:rgba(255,255,255,.45);font-size:13px;margin:5px 0 0;}
		/* ── Notices ── */
		.dp-notice{padding:12px 16px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px;}
		.dp-notice--success{background:#f0fdf4;border:1px solid #86efac;color:#166534;}
		.dp-notice--error{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;}
		/* ── Grid layout ── */
		.dp-grid{display:grid;grid-template-columns:1fr 288px;gap:20px;align-items:start;}
		/* ── Section cards ── */
		.dp-section{background:#fff;border:1px solid #e5e7eb;border-radius:12px;margin-bottom:16px;overflow:hidden;}
		.dp-section-hd{padding:14px 22px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:10px;}
		.dp-section-icon{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
		.dp-section-hd h2{font-size:13px;font-weight:700;color:#111827;margin:0;}
		.dp-section-hd p{font-size:12px;color:#9ca3af;margin:1px 0 0;}
		.dp-section-body{padding:20px 22px;}
		/* ── Fields ── */
		.dp-field{margin-bottom:18px;}
		.dp-field:last-child{margin-bottom:0;}
		.dp-label{display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;}
		.dp-desc{font-size:12px;color:#9ca3af;margin-top:5px;line-height:1.4;}
		.dp-input{display:block;width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;color:#111827;background:#fff;transition:border-color .15s,box-shadow .15s;}
		.dp-input:focus{outline:none;border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,.1);}
		.dp-input-row{display:flex;gap:8px;align-items:center;}
		.dp-input-row .dp-input{flex:1;}
		.dp-select{display:block;width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;color:#111827;background:#fff;appearance:auto;}
		.dp-color-row{display:flex;align-items:center;gap:10px;}
		.dp-color-input{width:44px;height:38px;border:1px solid #d1d5db;border-radius:8px;padding:2px;cursor:pointer;background:#fff;}
		/* ── Buttons ── */
		.dp-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;border:1px solid transparent;transition:all .15s;line-height:1;}
		.dp-btn--primary{background:#4f46e5;color:#fff;border-color:#4f46e5;}
		.dp-btn--primary:hover{background:#4338ca;color:#fff;}
		.dp-btn--ghost{background:#fff;color:#374151;border-color:#e5e7eb;}
		.dp-btn--ghost:hover{background:#f9fafb;color:#111;}
		.dp-btn--danger{background:#fff;color:#dc2626;border-color:#fca5a5;}
		.dp-btn--danger:hover{background:#fef2f2;}
		.dp-btn--sm{padding:6px 12px;font-size:12px;border-radius:7px;}
		.dp-btn--outline-indigo{background:#eff6ff;color:#4338ca;border-color:#c7d2fe;font-size:12px;padding:6px 12px;border-radius:7px;}
		.dp-btn--outline-indigo:hover{background:#e0e7ff;color:#3730a3;}
		/* ── Save bar ── */
		.dp-save-bar{padding:14px 22px;background:#f9fafb;border-top:1px solid #f3f4f6;display:flex;align-items:center;gap:12px;}
		/* ── Sidebar cards ── */
		.dp-side-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px;margin-bottom:14px;overflow:hidden;}
		.dp-side-card-hd{display:flex;align-items:center;gap:8px;margin-bottom:14px;}
		.dp-side-card-hd h3{font-size:13px;font-weight:700;color:#111827;margin:0;}
		/* ── Link list ── */
		.dp-link-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:2px;}
		.dp-link-list li a{display:flex;align-items:center;gap:6px;padding:7px 10px;border-radius:8px;font-size:13px;color:#4f46e5;text-decoration:none;transition:background .1s;}
		.dp-link-list li a:hover{background:#f5f3ff;text-decoration:none;}
		/* ── Status rows ── */
		.dp-status-row{display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f3f4f6;font-size:13px;}
		.dp-status-row:last-child{border-bottom:none;}
		.dp-status-label{color:#6b7280;}
		.dp-status-pill{font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;}
		.dp-pill--green{background:#dcfce7;color:#16a34a;}
		.dp-pill--red{background:#fee2e2;color:#dc2626;}
		.dp-pill--gray{background:#f3f4f6;color:#6b7280;}
		/* ── QB connected ── */
		.dp-connected{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;background:#f0fdf4;border:1px solid #86efac;border-radius:999px;color:#16a34a;font-size:12px;font-weight:700;}
		/* ── Creds table ── */
		.dp-creds{width:100%;border-collapse:collapse;font-size:13px;margin-top:8px;}
		.dp-creds td{padding:5px 0;}
		.dp-creds td:first-child{color:#9ca3af;width:120px;font-size:12px;}
		.dp-creds code{background:#f3f4f6;padding:2px 8px;border-radius:5px;font-size:12px;color:#111827;}
		/* ── Logo preview ── */
		#duo-logo-preview{max-height:56px;max-width:220px;border-radius:6px;background:#111827;padding:8px;margin-top:8px;display:none;}
		/* ── Portal URL badge ── */
		.dp-url-badge{display:flex;align-items:center;gap:8px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;padding:10px 12px;font-size:12px;color:#374151;word-break:break-all;}
		.dp-url-badge svg{flex-shrink:0;color:#9ca3af;}
		/* ── Demo status ── */
		.dp-demo-status{font-size:13px;color:#6b7280;margin-bottom:12px;}
		.dp-demo-status strong{color:#111827;}
		</style>

		<div class="dp-wrap">

		<!-- Page header -->
		<div class="dp-head">
			<div class="dp-head-left">
				<h1>
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.9)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>
					Duo Portal
					<span class="dp-head-badge">v<?php echo esc_html( DUO_PORTAL_VERSION ); ?></span>
				</h1>
				<p class="dp-head-sub">Configure branding, email, and integrations for your client portal.</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/' . DUO_PORTAL_SLUG ) ); ?>" target="_blank" class="dp-btn dp-btn--ghost" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.15);color:#fff;">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
				Open Portal
			</a>
		</div>

		<?php if ( isset( $_GET['duo_msg'] ) ) : ?>
			<div class="dp-notice dp-notice--success">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
				<?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['duo_msg'] ) ) ); ?>
			</div>
		<?php endif; ?>
		<?php if ( isset( $_GET['duo_err'] ) ) : ?>
			<div class="dp-notice dp-notice--error">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
				<?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['duo_err'] ) ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $test_notice ) : ?>
			<div class="dp-notice dp-notice--success" style="flex-direction:column;align-items:flex-start;gap:10px;">
				<div style="display:flex;align-items:center;gap:8px;font-weight:700;">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
					Test accounts created!
				</div>
				<table class="dp-creds">
					<tr><td>Admin login</td><td><code>duo.admin</code></td></tr>
					<tr><td>Admin password</td><td><code>DuoAdmin2025!</code></td></tr>
					<tr><td>Client login</td><td><code>duo.client</code></td></tr>
					<tr><td>Client password</td><td><code>DuoClient2025!</code></td></tr>
				</table>
			</div>
		<?php endif; ?>


		<!-- ── Main grid ── -->
		<div class="dp-grid">

			<!-- Left: settings form -->
			<div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'duo_save_settings' ); ?>
					<input type="hidden" name="action" value="duo_save_settings">

					<!-- Branding section -->
					<div class="dp-section">
						<div class="dp-section-hd">
							<div class="dp-section-icon" style="background:#f0f0ff;">&#127912;</div>
							<div>
								<h2>Branding</h2>
								<p>Logo, name, and portal accent color</p>
							</div>
						</div>
						<div class="dp-section-body">
							<div class="dp-field">
								<label class="dp-label" for="duo_agency_name">Agency Name</label>
								<input type="text" id="duo_agency_name" name="duo_agency_name"
									value="<?php echo esc_attr( get_option( 'duo_agency_name', get_bloginfo( 'name' ) ) ); ?>"
									class="dp-input" placeholder="Your Agency">
								<p class="dp-desc">Used as the sender name in email notifications.</p>
							</div>
							<div class="dp-field">
								<label class="dp-label" for="duo_portal_name">Portal Name</label>
								<input type="text" id="duo_portal_name" name="duo_portal_name"
									value="<?php echo esc_attr( get_option( 'duo_portal_name', '' ) ); ?>"
									class="dp-input" placeholder="Client Portal">
								<p class="dp-desc">Shown in the portal header and login screen.</p>
							</div>
							<div class="dp-field">
								<label class="dp-label" for="duo_logo_url">Portal Logo</label>
								<div class="dp-input-row">
									<input type="url" id="duo_logo_url" name="duo_logo_url"
										value="<?php echo esc_attr( $logo_val ); ?>"
										class="dp-input" placeholder="https://&hellip;">
									<button type="button" id="duo-logo-pick" class="dp-btn dp-btn--outline-indigo" style="white-space:nowrap;">
										<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
										Media Library
									</button>
								</div>
								<img id="duo-logo-preview"
									src="<?php echo esc_url( $logo_val ); ?>"
									alt="Logo preview"
									style="<?php echo $logo_val ? '' : 'display:none;'; ?>">
								<p class="dp-desc">PNG or SVG with transparent background recommended.</p>
							</div>
							<div class="dp-field">
								<label class="dp-label" for="duo_primary_color">Accent Color</label>
								<div class="dp-color-row">
									<input type="color" id="duo_primary_color" name="duo_primary_color"
										value="<?php echo esc_attr( get_option( 'duo_primary_color', '#4f46e5' ) ); ?>"
										class="dp-color-input">
									<span class="dp-desc" style="margin:0;">Used for buttons, active states, and highlights in the portal.</span>
								</div>
							</div>
						</div>
					</div>

					<!-- Email section -->
					<div class="dp-section">
						<div class="dp-section-hd">
							<div class="dp-section-icon" style="background:#fff7ed;">&#9993;</div>
							<div>
								<h2>Email &amp; Notifications</h2>
								<p>SendGrid and outbound email settings</p>
							</div>
						</div>
						<div class="dp-section-body">
							<div class="dp-field">
								<label class="dp-label" for="duo_from_email">From Email</label>
								<input type="email" id="duo_from_email" name="duo_from_email"
									value="<?php echo esc_attr( get_option( 'duo_from_email', get_option( 'admin_email' ) ) ); ?>"
									class="dp-input">
								<p class="dp-desc">Reply-to address on client notifications.</p>
							</div>
							<div class="dp-field">
								<label class="dp-label" for="duo_sendgrid_api_key">SendGrid API Key</label>
								<input type="password" id="duo_sendgrid_api_key" name="duo_sendgrid_api_key"
									value="<?php echo esc_attr( get_option( 'duo_sendgrid_api_key', '' ) ); ?>"
									class="dp-input" autocomplete="new-password" placeholder="SG.xxxxxx">
								<p class="dp-desc">From <a href="https://app.sendgrid.com/settings/api_keys" target="_blank" style="color:#4f46e5;">SendGrid &rarr; API Keys</a>. Leave blank to use WP default mail.</p>
							</div>
							<?php if ( Duo_Email::is_configured() ) : ?>
								<div class="dp-field" style="padding-top:4px;border-top:1px solid #f3f4f6;margin-top:4px;">
									<label class="dp-label">Test Email</label>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;">
										<?php wp_nonce_field( 'duo_test_email' ); ?>
										<input type="hidden" name="action" value="duo_test_email">
										<input type="email" name="duo_test_email_to"
											value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"
											class="dp-input" placeholder="Send test to&hellip;" style="max-width:260px;">
										<button type="submit" class="dp-btn dp-btn--ghost dp-btn--sm">&#10003; Send</button>
									</form>
								</div>
							<?php else : ?>
								<p class="dp-desc" style="margin-top:0;">Add a SendGrid key above to enable test email.</p>
							<?php endif; ?>
						</div>
					</div>

					<!-- QuickBooks section -->
					<?php
					$qb_realm = get_option( 'duo_qb_realm_id', '' );
					$qb_token = get_option( 'duo_qb_access_token', '' );
					?>
					<div class="dp-section">
						<div class="dp-section-hd">
							<div class="dp-section-icon" style="background:#f0fdf4;">&#128188;</div>
							<div>
								<h2>QuickBooks</h2>
								<p>Invoice sync and OAuth connection</p>
							</div>
							<?php if ( $qb_realm && $qb_token ) : ?>
								<span class="dp-connected" style="margin-left:auto;">&#10003; Connected</span>
							<?php endif; ?>
						</div>
						<div class="dp-section-body">
							<div class="dp-field">
								<label class="dp-label" for="duo_qb_client_id">Client ID</label>
								<input type="text" id="duo_qb_client_id" name="duo_qb_client_id"
									value="<?php echo esc_attr( get_option( 'duo_qb_client_id', '' ) ); ?>"
									class="dp-input" placeholder="QB app Client ID">
							</div>
							<div class="dp-field">
								<label class="dp-label" for="duo_qb_client_secret">Client Secret</label>
								<input type="password" id="duo_qb_client_secret" name="duo_qb_client_secret"
									value="<?php echo esc_attr( get_option( 'duo_qb_client_secret', '' ) ); ?>"
									class="dp-input" autocomplete="new-password" placeholder="QB app Client Secret">
							</div>
							<div class="dp-field">
								<label class="dp-label" for="duo_qb_environment">Environment</label>
								<select id="duo_qb_environment" name="duo_qb_environment" class="dp-select">
									<option value="production" <?php selected( get_option( 'duo_qb_environment', 'production' ), 'production' ); ?>>Production</option>
									<option value="sandbox" <?php selected( get_option( 'duo_qb_environment', 'production' ), 'sandbox' ); ?>>Sandbox</option>
								</select>
								<p class="dp-desc">Use Sandbox for testing; switch to Production when live.</p>
							</div>
							<div class="dp-field" style="padding-top:4px;border-top:1px solid #f3f4f6;margin-top:4px;">
								<label class="dp-label">OAuth Status</label>
								<?php if ( $qb_realm && $qb_token ) : ?>
									<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
										<span class="dp-connected">&#10003; Connected &middot; <code style="font-size:11px;background:none;padding:0;"><?php echo esc_html( $qb_realm ); ?></code></span>
										<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=duo_qb_disconnect&_wpnonce=' . wp_create_nonce( 'duo_qb_disconnect' ) ) ); ?>" class="dp-btn dp-btn--danger dp-btn--sm">Disconnect</a>
									</div>
								<?php else : ?>
									<div>
										<a href="<?php echo esc_url( Duo_QuickBooks::oauth_url() ); ?>" class="dp-btn dp-btn--ghost">
											<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
											Connect QuickBooks
										</a>
										<p class="dp-desc" style="margin-top:8px;">Save your Client ID &amp; Secret first, then click Connect.</p>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="dp-save-bar">
						<button type="submit" class="dp-btn dp-btn--primary">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
							Save Settings
						</button>
					</div>
				</form>
			</div><!-- /left col -->

			<!-- Right: sidebar -->
			<div>

				<!-- Portal URL -->
				<div class="dp-side-card">
					<div class="dp-side-card-hd">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
						<h3>Portal URL</h3>
					</div>
					<div class="dp-url-badge">
						<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
						<?php echo esc_html( home_url( '/' . DUO_PORTAL_SLUG ) ); ?>
					</div>
					<p class="dp-desc" style="margin-top:8px;">Set <code>DUO_PORTAL_SLUG</code> in wp-config.php to change the slug.</p>
				</div>

				<!-- Quick links -->
				<div class="dp-side-card">
					<div class="dp-side-card-hd">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
						<h3>Quick Links</h3>
					</div>
					<ul class="dp-link-list">
						<li><a href="<?php echo esc_url( home_url( '/' . DUO_PORTAL_SLUG ) ); ?>" target="_blank">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
							Open Portal
						</a></li>
						<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=duo-portal-errors' ) ); ?>">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
							Error Log (Beacon)
						</a></li>
						<li><a href="<?php echo esc_url( admin_url( 'users.php?role=duo_staff' ) ); ?>">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
							Manage Staff Users
						</a></li>
						<li><a href="<?php echo esc_url( admin_url( 'users.php?role=duo_client' ) ); ?>">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
							Manage Client Users
						</a></li>
					</ul>
				</div>

				<!-- Demo data -->
				<div class="dp-side-card">
					<div class="dp-side-card-hd">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
						<h3>Demo Data</h3>
					</div>
					<div class="dp-status-row">
						<span class="dp-status-label">Status</span>
						<?php if ( $has_data ) : ?>
							<span class="dp-status-pill dp-pill--green">Data seeded</span>
						<?php else : ?>
							<span class="dp-status-pill dp-pill--gray">No data</span>
						<?php endif; ?>
					</div>
					<div style="margin-top:14px;">
						<?php if ( $has_data ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'duo_reset_demo' ); ?>
								<input type="hidden" name="action" value="duo_reset_demo">
								<button type="submit" class="dp-btn dp-btn--danger dp-btn--sm" onclick="return confirm('This will delete all portal data. Continue?');">Reset Demo Data</button>
							</form>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'duo_seed_demo' ); ?>
								<input type="hidden" name="action" value="duo_seed_demo">
								<button type="submit" class="dp-btn dp-btn--primary dp-btn--sm">Seed Demo Data</button>
							</form>
						<?php endif; ?>
					</div>
				</div>

				<!-- Test accounts -->
				<div class="dp-side-card">
					<div class="dp-side-card-hd">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
						<h3>Test Accounts</h3>
					</div>
					<div class="dp-status-row">
						<span class="dp-status-label">duo.admin</span>
						<span class="dp-status-pill <?php echo $test_admin_exists ? 'dp-pill--green' : 'dp-pill--gray'; ?>">
							<?php echo $test_admin_exists ? 'Exists' : 'None'; ?>
						</span>
					</div>
					<div class="dp-status-row">
						<span class="dp-status-label">duo.client</span>
						<span class="dp-status-pill <?php echo $test_client_exists ? 'dp-pill--green' : 'dp-pill--gray'; ?>">
							<?php echo $test_client_exists ? 'Exists' : 'None'; ?>
						</span>
					</div>
					<?php if ( $test_admin_exists || $test_client_exists ) : ?>
						<p class="dp-desc" style="margin:10px 0 12px;">Passwords: <code>DuoAdmin2025!</code> / <code>DuoClient2025!</code></p>
					<?php else : ?>
						<p class="dp-desc" style="margin:10px 0 12px;">Fixed credentials for local testing.</p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'duo_create_test_users' ); ?>
						<input type="hidden" name="action" value="duo_create_test_users">
						<button type="submit" class="dp-btn dp-btn--ghost dp-btn--sm" style="width:100%;justify-content:center;">
							<?php echo ( $test_admin_exists || $test_client_exists ) ? 'Re-create Accounts' : 'Create Test Accounts'; ?>
						</button>
					</form>
				</div>

			</div><!-- /sidebar -->
		</div><!-- /grid -->
		</div><!-- /dp-wrap -->

		<script>
		(function(){
			var btn  = document.getElementById('duo-logo-pick');
			var inp  = document.getElementById('duo_logo_url');
			var prev = document.getElementById('duo-logo-preview');
			if ( ! btn || ! window.wp || ! wp.media ) return;
			var frame;
			btn.addEventListener('click', function(e){
				e.preventDefault();
				if ( frame ) { frame.open(); return; }
				frame = wp.media({
					title: 'Select Portal Logo',
					button: { text: 'Use this logo' },
					multiple: false,
					library: { type: ['image'] }
				});
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					inp.value = att.url;
					prev.src  = att.url;
					prev.style.display = 'block';
				});
				frame.open();
			});
		})();
		</script>
		<?php
	}

	/**
	 * Render the Error Log sub-page.
	 */
	public static function render_errors_page(): void {
		$filter  = sanitize_text_field( wp_unslash( $_GET['filter'] ?? 'unresolved' ) );
		$page    = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
		$per     = 25;
		$offset  = ( $page - 1 ) * $per;

		$stats  = Duo_Repo_Activity::get_flare_stats();
		$events = Duo_Repo_Activity::get_flare_events( $filter === 'all' ? null : $filter, $per, $offset );
		$top    = Duo_Repo_Activity::get_flare_top_errors( 5 );

		$type_meta = array(
			'js_error'      => array( 'label' => 'JS Error',      'color' => '#dc2626', 'bg' => '#fef2f2' ),
			'js_promise'    => array( 'label' => 'JS Promise',     'color' => '#dc2626', 'bg' => '#fef2f2' ),
			'user_report'   => array( 'label' => 'User Report',    'color' => '#92400e', 'bg' => '#fffbeb' ),
			'php_error'     => array( 'label' => 'PHP Error',      'color' => '#9b1c1c', 'bg' => '#fef2f2' ),
			'php_warning'   => array( 'label' => 'PHP Warning',    'color' => '#c2410c', 'bg' => '#fff7ed' ),
			'php_notice'    => array( 'label' => 'PHP Notice',     'color' => '#1d4ed8', 'bg' => '#eff6ff' ),
			'php_exception' => array( 'label' => 'PHP Exception',  'color' => '#7c2d12', 'bg' => '#fef2f2' ),
			'email_error'   => array( 'label' => 'Email Error',    'color' => '#6d28d9', 'bg' => '#f5f3ff' ),
		);

		$filters = array(
			'unresolved' => array( 'label' => 'Unresolved', 'count' => $stats['unresolved'], 'danger' => true ),
			'all'        => array( 'label' => 'All Events', 'count' => $stats['total'],      'danger' => false ),
			'js_error'   => array( 'label' => 'JS Errors',  'count' => $stats['js_error'] + $stats['js_promise'], 'danger' => false ),
			'php_error'  => array( 'label' => 'PHP Errors', 'count' => $stats['php_error'] + $stats['php_exception'], 'danger' => false ),
			'php_warning'=> array( 'label' => 'Warnings',   'count' => $stats['php_warning'] + $stats['php_notice'], 'danger' => false ),
			'user_report'=> array( 'label' => 'User Reports','count' => $stats['user_report'], 'danger' => false ),
			'resolved'   => array( 'label' => 'Resolved',   'count' => $stats['resolved'],   'danger' => false ),
		);

		$base_url = admin_url( 'admin.php?page=duo-portal-errors' );
		?>
		<style>
		#duo-flare-wrap { max-width: 1100px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
		#duo-flare-wrap * { box-sizing: border-box; }
		.flare-header { display: flex; align-items: center; justify-content: space-between; margin: 20px 0 24px; }
		.flare-title { margin: 0; font-size: 22px; font-weight: 700; color: #111; display: flex; align-items: center; gap: 10px; }
		.flare-title-badge { background: #dc2626; color: #fff; font-size: 12px; font-weight: 700; border-radius: 999px; padding: 3px 10px; }
		.flare-stats-row { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 24px; }
		.flare-stat { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px 18px; }
		.flare-stat-value { font-size: 28px; font-weight: 800; line-height: 1; margin-bottom: 4px; }
		.flare-stat-label { font-size: 12px; color: #6b7280; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
		.flare-stat--red   { border-top: 3px solid #dc2626; } .flare-stat--red .flare-stat-value { color: #dc2626; }
		.flare-stat--orange{ border-top: 3px solid #f97316; } .flare-stat--orange .flare-stat-value { color: #ea580c; }
		.flare-stat--yellow{ border-top: 3px solid #f59e0b; } .flare-stat--yellow .flare-stat-value { color: #d97706; }
		.flare-stat--green { border-top: 3px solid #16a34a; } .flare-stat--green .flare-stat-value { color: #16a34a; }
		.flare-stat--gray  { border-top: 3px solid #9ca3af; } .flare-stat--gray .flare-stat-value  { color: #374151; }
		.flare-filter-bar { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 20px; align-items: center; }
		.flare-filter-tab { padding: 6px 14px; border-radius: 999px; border: 1px solid #e5e7eb; background: #fff; color: #6b7280; font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all .15s; }
		.flare-filter-tab:hover { border-color: #374151; color: #111; }
		.flare-filter-tab--active { background: #111827; border-color: #111827; color: #fff; }
		.flare-filter-tab--active:hover { background: #111827; color: #fff; }
		.flare-filter-count { background: rgba(255,255,255,.25); border-radius: 999px; padding: 0 7px; font-size: 11px; }
		.flare-filter-tab:not(.flare-filter-tab--active) .flare-filter-count { background: #f3f4f6; color: #374151; }
		.flare-actions { margin-left: auto; display: flex; gap: 8px; }
		.flare-top { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; margin-bottom: 20px; overflow: hidden; }
		.flare-top-header { padding: 14px 18px; border-bottom: 1px solid #e5e7eb; font-size: 13px; font-weight: 600; color: #374151; display: flex; align-items: center; gap: 8px; }
		.flare-top-row { display: grid; grid-template-columns: 1fr 90px 90px 90px; align-items: center; padding: 10px 18px; border-bottom: 1px solid #f3f4f6; font-size: 13px; }
		.flare-top-row:last-child { border-bottom: none; }
		.flare-top-msg { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #111; font-weight: 500; }
		.flare-top-count { text-align: right; font-weight: 700; color: #374151; }
		.flare-top-unresolved { text-align: right; color: #dc2626; font-weight: 600; }
		.flare-top-last { text-align: right; color: #9ca3af; }
		.flare-list { display: flex; flex-direction: column; gap: 10px; }
		.flare-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; transition: box-shadow .15s; }
		.flare-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,.08); }
		.flare-card--resolved { opacity: .6; }
		.flare-card-top { display: flex; align-items: flex-start; gap: 12px; padding: 16px 18px 0; }
		.flare-type-badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: .03em; white-space: nowrap; flex-shrink: 0; }
		.flare-card-message { flex: 1; min-width: 0; font-size: 14px; font-weight: 600; color: #111827; line-height: 1.4; word-break: break-word; }
		.flare-card-resolve { flex-shrink: 0; }
		.flare-card-meta { display: flex; flex-wrap: wrap; gap: 12px; padding: 8px 18px 4px; }
		.flare-card-meta-item { font-size: 12px; color: #6b7280; display: flex; align-items: center; gap: 4px; }
		.flare-card-meta-item strong { color: #374151; font-weight: 600; }
		.flare-card-url { padding: 0 18px 8px; font-size: 12px; color: #6b7280; word-break: break-all; }
		.flare-card-url a { color: #4f46e5; text-decoration: none; }
		.flare-card-url a:hover { text-decoration: underline; }
		.flare-card-context { margin: 0 18px 8px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 12px; color: #374151; font-family: "SFMono-Regular", Consolas, monospace; }
		.flare-card-stack details { margin: 0 18px 12px; }
		.flare-card-stack summary { font-size: 12px; color: #6b7280; cursor: pointer; padding: 4px 0; user-select: none; }
		.flare-card-stack summary:hover { color: #111; }
		.flare-card-stack pre { margin: 6px 0 0; font-size: 11px; line-height: 1.5; overflow: auto; max-height: 200px; background: #1e1e2e; color: #cdd6f4; padding: 12px; border-radius: 6px; border: none; white-space: pre; }
		.flare-resolved-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 12px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 999px; color: #16a34a; font-size: 12px; font-weight: 600; }
		.flare-empty { text-align: center; padding: 48px 24px; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; }
		.flare-empty-icon { font-size: 40px; display: block; margin-bottom: 12px; }
		.flare-empty-title { font-size: 16px; font-weight: 600; color: #111827; margin: 0 0 6px; }
		.flare-empty-sub { font-size: 13px; color: #6b7280; margin: 0; }
		.flare-pagination { display: flex; gap: 6px; align-items: center; margin-top: 20px; font-size: 13px; color: #6b7280; }
		.flare-pagination a { padding: 5px 12px; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; background: #fff; }
		.flare-pagination a:hover { background: #f9fafb; }
		.flare-btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 7px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; border: none; transition: all .15s; }
		.flare-btn--ghost { background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; }
		.flare-btn--ghost:hover { background: #e5e7eb; }
		.flare-btn--danger { background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5; }
		.flare-btn--danger:hover { background: #fee2e2; }
		.flare-btn--resolve { background: #f0fdf4; color: #16a34a; border: 1px solid #86efac; padding: 4px 10px; font-size: 12px; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all .15s; }
		.flare-btn--resolve:hover { background: #dcfce7; }
		</style>

		<div id="duo-flare-wrap">
			<div class="flare-header">
				<h1 class="flare-title">
					🔥 Flare -- Error Monitoring
					<?php if ( $stats['unresolved'] > 0 ) : ?>
						<span class="flare-title-badge"><?php echo esc_html( $stats['unresolved'] ); ?> unresolved</span>
					<?php endif; ?>
				</h1>
				<div class="flare-actions">
					<?php if ( $stats['unresolved'] > 0 ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
							<?php wp_nonce_field( 'duo_resolve_all_flare' ); ?>
							<input type="hidden" name="action" value="duo_resolve_all_flare">
							<button type="submit" class="flare-btn flare-btn--danger" onclick="return confirm('Mark all <?php echo esc_attr( $stats['unresolved'] ); ?> unresolved events as resolved?')">
								✓ Resolve All (<?php echo esc_html( $stats['unresolved'] ); ?>)
							</button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( isset( $_GET['duo_msg'] ) ) : ?>
				<div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:10px 16px;margin-bottom:20px;color:#166534;font-size:13px;font-weight:600;">
					✓ <?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['duo_msg'] ) ) ); ?>
				</div>
			<?php endif; ?>

			<!-- Stats row -->
			<div class="flare-stats-row">
				<div class="flare-stat flare-stat--red">
					<div class="flare-stat-value"><?php echo esc_html( $stats['unresolved'] ); ?></div>
					<div class="flare-stat-label">Unresolved</div>
				</div>
				<div class="flare-stat flare-stat--orange">
					<div class="flare-stat-value"><?php echo esc_html( $stats['js_error'] + $stats['js_promise'] ); ?></div>
					<div class="flare-stat-label">JS Errors</div>
				</div>
				<div class="flare-stat flare-stat--red">
					<div class="flare-stat-value"><?php echo esc_html( $stats['php_error'] + $stats['php_exception'] ); ?></div>
					<div class="flare-stat-label">PHP Errors</div>
				</div>
				<div class="flare-stat flare-stat--yellow">
					<div class="flare-stat-value"><?php echo esc_html( $stats['user_report'] ); ?></div>
					<div class="flare-stat-label">User Reports</div>
				</div>
				<div class="flare-stat flare-stat--gray">
					<div class="flare-stat-value"><?php echo esc_html( $stats['total'] ); ?></div>
					<div class="flare-stat-label">Total Events</div>
				</div>
			</div>

			<!-- Top recurring errors -->
			<?php if ( ! empty( $top ) ) : ?>
			<div class="flare-top">
				<div class="flare-top-header">
					📊 Top Recurring Errors
					<span style="font-weight:400;color:#9ca3af;">most frequently occurring messages</span>
				</div>
				<div class="flare-top-row" style="background:#f9fafb;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#9ca3af;">
					<span>Message</span><span style="text-align:right;">Occurrences</span><span style="text-align:right;">Unresolved</span><span style="text-align:right;">Last seen</span>
				</div>
				<?php foreach ( $top as $t ) :
					$tm = $type_meta[ $t->type ] ?? array( 'color' => '#6b7280', 'bg' => '#f3f4f6', 'label' => $t->type );
				?>
				<div class="flare-top-row">
					<div class="flare-top-msg">
						<span class="flare-type-badge" style="color:<?php echo esc_attr( $tm['color'] ); ?>;background:<?php echo esc_attr( $tm['bg'] ); ?>;margin-right:8px;">
							<?php echo esc_html( $tm['label'] ); ?>
						</span>
						<?php echo esc_html( wp_trim_words( $t->message, 12 ) ); ?>
					</div>
					<div class="flare-top-count"><?php echo esc_html( $t->occurrences ); ?>×</div>
					<div class="flare-top-unresolved"><?php echo (int) $t->unresolved > 0 ? esc_html( $t->unresolved ) : '--'; ?></div>
					<div class="flare-top-last"><?php echo esc_html( human_time_diff( strtotime( $t->last_seen ), current_time( 'timestamp' ) ) . ' ago' ); ?></div>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<!-- Filter tabs -->
			<div class="flare-filter-bar">
				<?php foreach ( $filters as $key => $f ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'filter', $key, $base_url ) ); ?>"
					   class="flare-filter-tab<?php echo $filter === $key ? ' bcn-filter-tab--active' : ''; ?>">
						<?php echo esc_html( $f['label'] ); ?>
						<?php if ( $f['count'] > 0 ) : ?>
							<span class="flare-filter-count"><?php echo esc_html( $f['count'] ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>

			<!-- Event list -->
			<?php if ( empty( $events ) ) : ?>
				<div class="flare-empty">
					<span class="flare-empty-icon">✅</span>
					<p class="flare-empty-title">
						<?php echo $filter === 'unresolved' ? 'No unresolved errors -- all clear!' : 'No events found.'; ?>
					</p>
					<p class="flare-empty-sub">
						<?php echo $filter === 'unresolved'
							? 'Beacon is actively monitoring JS errors, PHP errors, and user reports.'
							: 'Try a different filter.'; ?>
					</p>
				</div>
			<?php else : ?>
				<div class="flare-list">
					<?php foreach ( $events as $event ) :
						$tm      = $type_meta[ $event->type ] ?? array( 'color' => '#6b7280', 'bg' => '#f3f4f6', 'label' => $event->type );
						$time    = human_time_diff( strtotime( $event->created_at ), current_time( 'timestamp' ) ) . ' ago';
						$context = $event->context ? json_decode( $event->context, true ) : null;
						$is_resolved = (int) $event->resolved === 1;
					?>
					<div class="flare-card<?php echo $is_resolved ? ' bcn-card--resolved' : ''; ?>">
						<div class="flare-card-top">
							<span class="flare-type-badge" style="color:<?php echo esc_attr( $tm['color'] ); ?>;background:<?php echo esc_attr( $tm['bg'] ); ?>;">
								<?php echo esc_html( $tm['label'] ); ?>
							</span>
							<span class="flare-card-message"><?php echo esc_html( $event->message ); ?></span>
							<div class="flare-card-resolve">
								<?php if ( $is_resolved ) : ?>
									<span class="flare-resolved-badge">✓ Resolved</span>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
										<?php wp_nonce_field( 'duo_resolve_flare_' . $event->id ); ?>
										<input type="hidden" name="action" value="duo_resolve_flare">
										<input type="hidden" name="event_id" value="<?php echo esc_attr( $event->id ); ?>">
										<input type="hidden" name="filter" value="<?php echo esc_attr( $filter ); ?>">
										<button type="submit" class="flare-btn--resolve">✓ Resolve</button>
									</form>
								<?php endif; ?>
							</div>
						</div>

						<div class="flare-card-meta">
							<span class="flare-card-meta-item">🕐 <strong title="<?php echo esc_attr( $event->created_at ); ?>"><?php echo esc_html( $time ); ?></strong></span>
							<span class="flare-card-meta-item">👤 <strong><?php echo esc_html( $event->user_name ?: 'Anonymous' ); ?></strong>
								<?php if ( $event->user_id ) : ?>
									<span style="color:#9ca3af;">(ID <?php echo esc_html( $event->user_id ); ?>)</span>
								<?php endif; ?>
							</span>
							<span class="flare-card-meta-item">🆔 <strong>#<?php echo esc_html( $event->id ); ?></strong></span>
						</div>

						<?php if ( $event->url ) : ?>
							<div class="flare-card-url">
								🔗 <a href="<?php echo esc_url( $event->url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $event->url ); ?></a>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $context ) ) :
							$file  = $context['file'] ?? '';
							$line  = $context['line'] ?? '';
							$class = $context['class'] ?? '';
						?>
							<div class="flare-card-context">
								<?php if ( $file ) : ?>
									📄 <strong><?php echo esc_html( $file ); ?></strong><?php if ( $line ) echo ' : line ' . esc_html( $line ); ?>
								<?php endif; ?>
								<?php if ( $class ) : ?>
									&nbsp; · &nbsp; <?php echo esc_html( $class ); ?>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( $event->stack ) : ?>
							<div class="flare-card-stack">
								<details>
									<summary>↓ Stack trace</summary>
									<pre><?php echo esc_html( $event->stack ); ?></pre>
								</details>
							</div>
						<?php endif; ?>
					</div>
					<?php endforeach; ?>
				</div>

				<!-- Pagination -->
				<?php
				$total_count = $stats[ $filter ] ?? $stats['total'];
				$total_pages = max( 1, (int) ceil( $total_count / $per ) );
				if ( $total_pages > 1 ) :
				?>
				<div class="flare-pagination">
					Page <?php echo esc_html( $page ); ?> of <?php echo esc_html( $total_pages ); ?>
					&nbsp;
					<?php if ( $page > 1 ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'filter' => $filter, 'paged' => $page - 1 ), $base_url ) ); ?>">← Prev</a>
					<?php endif; ?>
					<?php if ( $page < $total_pages ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'filter' => $filter, 'paged' => $page + 1 ), $base_url ) ); ?>">Next →</a>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Handle: save settings.
	 */
	public static function handle_save_settings(): void {
		check_admin_referer( 'duo_save_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$agency_name   = sanitize_text_field( wp_unslash( $_POST['duo_agency_name'] ?? '' ) );
		$from_email    = sanitize_email( wp_unslash( $_POST['duo_from_email'] ?? '' ) );
		$portal_name   = sanitize_text_field( wp_unslash( $_POST['duo_portal_name'] ?? '' ) );
		$logo_url      = esc_url_raw( wp_unslash( $_POST['duo_logo_url'] ?? '' ) );
		$primary_color = sanitize_hex_color( wp_unslash( $_POST['duo_primary_color'] ?? '' ) );
		$sendgrid_key  = sanitize_text_field( wp_unslash( $_POST['duo_sendgrid_api_key'] ?? '' ) );

		if ( $agency_name ) {
			update_option( 'duo_agency_name', $agency_name );
		}
		update_option( 'duo_portal_name', $portal_name );
		update_option( 'duo_logo_url', $logo_url );
		// Allow clearing the key by saving an empty string.
		update_option( 'duo_sendgrid_api_key', $sendgrid_key );

		// QuickBooks settings
		$qb_client_id     = sanitize_text_field( wp_unslash( $_POST['duo_qb_client_id'] ?? '' ) );
		$qb_client_secret = sanitize_text_field( wp_unslash( $_POST['duo_qb_client_secret'] ?? '' ) );
		$qb_environment   = in_array( $_POST['duo_qb_environment'] ?? '', array( 'production', 'sandbox' ), true )
			? sanitize_text_field( wp_unslash( $_POST['duo_qb_environment'] ) )
			: 'production';
		update_option( 'duo_qb_client_id',    $qb_client_id );
		if ( ! empty( $qb_client_secret ) ) {
			update_option( 'duo_qb_client_secret', $qb_client_secret );
		}
		update_option( 'duo_qb_environment', $qb_environment );
		if ( $primary_color ) {
			update_option( 'duo_primary_color', $primary_color );
		}

		if ( is_email( $from_email ) ) {
			update_option( 'duo_from_email', $from_email );
		} elseif ( ! empty( $_POST['duo_from_email'] ) ) {
			wp_safe_redirect( add_query_arg( 'duo_err', urlencode( 'Invalid from email.' ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'duo_msg', urlencode( 'Settings saved.' ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
		exit;
	}

	/**
	 * Handle: seed demo data.
	 */
	public static function handle_seed(): void {
		check_admin_referer( 'duo_seed_demo' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		Duo_DB::seed_demo();

		wp_safe_redirect( add_query_arg( 'duo_msg', urlencode( 'Demo data created.' ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
		exit;
	}

	/**
	 * Handle: resolve a Flare event.
	 */
	public static function handle_resolve_flare(): void {
		$event_id = (int) ( $_POST['event_id'] ?? 0 );
		check_admin_referer( 'duo_resolve_flare_' . $event_id );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		Duo_Repo_Activity::resolve_flare_event( $event_id );

		$redirect = add_query_arg(
			array( 'duo_msg' => urlencode( 'Event resolved.' ), 'filter' => sanitize_text_field( wp_unslash( $_POST['filter'] ?? 'unresolved' ) ) ),
			admin_url( 'admin.php?page=duo-portal-errors' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle: resolve ALL unresolved Flare events.
	 */
	public static function handle_resolve_all_flare(): void {
		check_admin_referer( 'duo_resolve_all_flare' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$count = Duo_Repo_Activity::resolve_all_flare_events();

		wp_safe_redirect( add_query_arg(
			array( 'duo_msg' => urlencode( "{$count} events resolved." ), 'filter' => 'resolved' ),
			admin_url( 'admin.php?page=duo-portal-errors' )
		) );
		exit;
	}

	/**
	 * Handle: reset demo data.
	 */
	public static function handle_reset(): void {
		check_admin_referer( 'duo_reset_demo' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		Duo_DB::reset_demo();

		wp_safe_redirect( add_query_arg( 'duo_msg', urlencode( 'Demo data reset.' ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
		exit;
	}

	/**
	 * Handle: create test accounts (duo.admin + duo.client).
	 */
	public static function handle_create_test_users(): void {
		check_admin_referer( 'duo_create_test_users' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		// ── Admin test user ──────────────────────────────────────
		$admin_login    = 'duo.admin';
		$admin_password = 'DuoAdmin2025!';
		$admin_email    = 'duo.admin@example.com';

		$existing_admin = get_user_by( 'login', $admin_login );
		if ( $existing_admin ) {
			wp_set_password( $admin_password, $existing_admin->ID );
		} else {
			$admin_id = wp_create_user( $admin_login, $admin_password, $admin_email );
			if ( ! is_wp_error( $admin_id ) ) {
				$u = new WP_User( $admin_id );
				$u->set_role( 'administrator' );
			}
		}

		// ── Client test user ─────────────────────────────────────
		$client_login    = 'duo.client';
		$client_password = 'DuoClient2025!';
		$client_email    = 'duo.client@example.com';

		$existing_client = get_user_by( 'login', $client_login );
		if ( $existing_client ) {
			wp_set_password( $client_password, $existing_client->ID );
			// Make sure they still have the right role.
			$u = new WP_User( $existing_client->ID );
			$u->set_role( 'duo_client' );
		} else {
			$client_id = wp_create_user( $client_login, $client_password, $client_email );
			if ( ! is_wp_error( $client_id ) ) {
				$u = new WP_User( $client_id );
				$u->set_role( 'duo_client' );

				// Create a linked client record so the portal has something to show.
				$record_id = Duo_Repo_Clients::create_client( 'Test Client', $client_id, [
					'business_name' => 'Test Business',
					'email'         => $client_email,
					'status'        => 'active',
				] );
				if ( $record_id ) {
					update_user_meta( $client_id, 'duo_client_id', $record_id );
				}
			}
		}

		set_transient( 'duo_test_users_created', 1, 60 );

		wp_safe_redirect( admin_url( 'admin.php?page=duo-portal-settings' ) );
		exit;
	}

	/**
	 * Handle: send a test email.
	 */
	public static function handle_test_email(): void {
		check_admin_referer( 'duo_test_email' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$to = sanitize_email( wp_unslash( $_POST['duo_test_email_to'] ?? '' ) );

		if ( ! is_email( $to ) ) {
			wp_safe_redirect( add_query_arg( 'duo_err', urlencode( 'Invalid email address.' ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
			exit;
		}

		$result = Duo_Email::test( $to );

		if ( true === $result ) {
			wp_safe_redirect( add_query_arg( 'duo_msg', urlencode( "Test email sent to {$to}." ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
		} else {
			$detail = is_wp_error( $result ) ? $result->get_error_message() : 'Unknown error.';
			wp_safe_redirect( add_query_arg( 'duo_err', urlencode( 'Test email failed: ' . $detail ), admin_url( 'admin.php?page=duo-portal-settings' ) ) );
		}
		exit;
	}
}
