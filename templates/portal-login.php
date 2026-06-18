<?php
defined( 'ABSPATH' ) || exit;

$portal_name = get_option( 'duo_portal_name', '' ) ?: 'Client Portal';
$agency_name = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
$logo_url    = plugin_dir_url( DUO_PORTAL_FILE ) . 'assets/awaken-logo.png?v=' . filemtime( DUO_PORTAL_DIR . 'assets/awaken-logo.png' );
$portal_url  = home_url( '/' . DUO_PORTAL_SLUG );
$login_url   = home_url( '/' . DUO_PORTAL_SLUG . '/login' );
$forgot_url  = wp_lostpassword_url( $portal_url );

$error  = '';
$notice = '';

/* ── Handle POST ────────────────────────────────────────── */

if ( $_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer( 'duo_login' ) ) {
	$username = sanitize_user( wp_unslash( $_POST['log'] ?? '' ) );
	$password = wp_unslash( $_POST['pwd'] ?? '' );

	if ( empty( $username ) || empty( $password ) ) {
		$error = 'Please enter your email and password.';
	} else {
		$user = wp_signon(
			array(
				'user_login'    => $username,
				'user_password' => $password,
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			$code = $user->get_error_code();
			if ( $code === 'invalid_username' || $code === 'incorrect_password' || $code === 'invalid_email' ) {
				$error = 'Incorrect email or password. Please try again.';
			} else {
				$error = 'Something went wrong. Please try again.';
			}
		} else {
			wp_safe_redirect( $portal_url );
			exit;
		}
	}
}

/* ── URL-based notice (e.g., after password reset) ──────── */

if ( isset( $_GET['checkemail'] ) && $_GET['checkemail'] === 'confirm' ) {
	$notice = 'Password reset email sent. Please check your inbox.';
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Sign in &mdash; <?php echo esc_html( $agency_name ); ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
	<style>
		*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

		:root {
			--bg:            #0D0D0D;
			--bg-2:          #171717;
			--bg-3:          #1F1F1F;
			--border:        rgba(200, 96, 80, 0.15);
			--border-focus:  rgba(200, 96, 80, 0.5);
			--text:          #EDE4D4;
			--muted:         #8A7E6E;
			--accent:        #C86050;
			--accent-2:      #A84A3C;
			--accent-glow:   rgba(200, 96, 80, 0.22);
			--terra:         #C04A38;
			--error-bg:      rgba(160, 50, 40, 0.12);
			--error-border:  rgba(160, 50, 40, 0.3);
			--error-text:    #E08878;
			--notice-bg:     rgba(60, 140, 90, 0.1);
			--notice-border: rgba(60, 140, 90, 0.25);
			--notice-text:   #6DB88A;
		}

		html { height: 100%; }

		body {
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
			background: var(--bg);
			color: var(--text);
			min-height: 100vh;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 1.5rem;
			position: relative;
			overflow: hidden;
		}

		/* Warm ambient glow from below */
		body::before {
			content: '';
			position: fixed;
			bottom: -10%;
			left: 50%;
			transform: translateX(-50%);
			width: 900px;
			height: 500px;
			background: radial-gradient(ellipse, rgba(212, 160, 32, 0.07) 0%, transparent 65%);
			pointer-events: none;
		}

		/* Subtle top glow */
		body::after {
			content: '';
			position: fixed;
			top: -15%;
			left: 50%;
			transform: translateX(-50%);
			width: 700px;
			height: 400px;
			background: radial-gradient(ellipse, rgba(192, 74, 56, 0.06) 0%, transparent 70%);
			pointer-events: none;
		}

		/* ── Card ── */
		.card {
			position: relative;
			z-index: 1;
			width: 100%;
			max-width: 420px;
			background: var(--bg-2);
			border: 1px solid rgba(212, 160, 32, 0.15);
			border-radius: 18px;
			padding: 2.5rem 2.5rem 2rem;
			box-shadow:
				0 24px 80px rgba(0, 0, 0, 0.5),
				0 0 0 1px rgba(255, 255, 255, 0.03) inset;
		}

		/* ── Branding ── */
		.brand {
			display: flex;
			flex-direction: column;
			align-items: center;
			text-align: center;
			margin-bottom: 2rem;
		}

		.brand-logo {
			margin-bottom: 1.25rem;
		}

		.brand-logo img {
			max-height: 140px;
			max-width: 260px;
			width: auto;
			object-fit: contain;
			display: block;
		}

		.brand p {
			font-size: 0.875rem;
			color: var(--muted);
			letter-spacing: 0.01em;
		}

		/* ── Error / notice ── */
		.alert {
			border-radius: 10px;
			padding: 0.75rem 1rem;
			font-size: 0.85rem;
			font-weight: 500;
			display: flex;
			align-items: center;
			gap: 0.5rem;
			margin-bottom: 1.25rem;
			line-height: 1.5;
		}

		.alert--error {
			background: var(--error-bg);
			border: 1px solid var(--error-border);
			color: var(--error-text);
		}

		.alert--notice {
			background: var(--notice-bg);
			border: 1px solid var(--notice-border);
			color: var(--notice-text);
		}

		/* ── Form ── */
		.form-group {
			margin-bottom: 1rem;
		}

		label {
			display: block;
			font-size: 0.78rem;
			font-weight: 600;
			color: var(--muted);
			letter-spacing: 0.04em;
			text-transform: uppercase;
			margin-bottom: 0.4rem;
		}

		.input-wrap {
			position: relative;
		}

		.input-icon {
			position: absolute;
			left: 0.9rem;
			top: 50%;
			transform: translateY(-50%);
			color: var(--muted);
			pointer-events: none;
			display: flex;
			align-items: center;
		}

		.input-icon svg {
			width: 15px;
			height: 15px;
			stroke: currentColor;
			fill: none;
			stroke-width: 1.75;
			stroke-linecap: round;
			stroke-linejoin: round;
		}

		input[type="text"],
		input[type="password"],
		input[type="email"] {
			width: 100%;
			padding: 0.75rem 0.9rem 0.75rem 2.4rem;
			background: var(--bg-3);
			border: 1px solid var(--border);
			border-radius: 9px;
			color: var(--text);
			font-family: inherit;
			font-size: 0.9rem;
			outline: none;
			transition: border-color 0.15s, box-shadow 0.15s;
			-webkit-appearance: none;
		}

		input[type="text"]::placeholder,
		input[type="password"]::placeholder,
		input[type="email"]::placeholder {
			color: rgba(138, 126, 110, 0.45);
		}

		input[type="text"]:focus,
		input[type="password"]:focus,
		input[type="email"]:focus {
			border-color: var(--border-focus);
			box-shadow: 0 0 0 3px rgba(212, 160, 32, 0.1);
		}

		/* ── Remember + Forgot row ── */
		.form-footer-row {
			display: flex;
			align-items: center;
			justify-content: space-between;
			margin-bottom: 1.5rem;
		}

		.remember-label {
			display: flex;
			align-items: center;
			gap: 0.45rem;
			cursor: pointer;
			font-size: 0.825rem;
			color: var(--muted);
			margin: 0;
			font-weight: 400;
			text-transform: none;
			letter-spacing: 0;
		}

		.remember-label input[type="checkbox"] {
			width: 15px;
			height: 15px;
			border-radius: 4px;
			accent-color: var(--accent);
			cursor: pointer;
		}

		.forgot-link {
			font-size: 0.825rem;
			color: var(--muted);
			text-decoration: none;
			transition: color 0.15s;
		}

		.forgot-link:hover { color: var(--accent); }

		/* ── Submit button ── */
		.btn-submit {
			width: 100%;
			padding: 0.85rem;
			background: var(--accent);
			border: none;
			border-radius: 9px;
			color: #fff;
			font-family: inherit;
			font-size: 0.9rem;
			font-weight: 700;
			letter-spacing: 0.04em;
			text-transform: uppercase;
			cursor: pointer;
			box-shadow: 0 2px 12px var(--accent-glow);
			transition: transform 0.15s, box-shadow 0.15s, filter 0.15s;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 0.5rem;
		}

		.btn-submit:hover {
			transform: translateY(-1px);
			box-shadow: 0 4px 20px rgba(212, 160, 32, 0.35);
			filter: brightness(1.06);
		}

		.btn-submit:active { transform: translateY(0); }

		.btn-submit svg {
			width: 15px;
			height: 15px;
			stroke: currentColor;
			fill: none;
			stroke-width: 2.5;
			stroke-linecap: round;
			stroke-linejoin: round;
		}

		/* ── Divider ── */
		.divider {
			border: none;
			border-top: 1px solid rgba(255,255,255,0.05);
			margin: 1.5rem 0 1.25rem;
		}

		/* ── Footer ── */
		.page-footer {
			position: relative;
			z-index: 1;
			margin-top: 1.75rem;
			font-size: 0.72rem;
			color: rgba(138, 126, 110, 0.4);
			text-align: center;
			letter-spacing: 0.02em;
		}
	</style>
</head>
<body>

<div class="card">

	<!-- Branding -->
	<div class="brand">
		<div class="brand-logo">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $agency_name ); ?>">
		</div>
		<p>Sign in to access your portal</p>
	</div>

	<!-- Error / Notice -->
	<?php if ( $error ) : ?>
		<div class="alert alert--error">
			<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
			<?php echo esc_html( $error ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $notice ) : ?>
		<div class="alert alert--notice">
			<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
			<?php echo esc_html( $notice ); ?>
		</div>
	<?php endif; ?>

	<!-- Login form -->
	<form method="post" action="<?php echo esc_url( $login_url ); ?>">
		<?php wp_nonce_field( 'duo_login' ); ?>

		<div class="form-group">
			<label for="user_login">Email or username</label>
			<div class="input-wrap">
				<span class="input-icon">
					<svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
				</span>
				<input
					type="text"
					id="user_login"
					name="log"
					autocomplete="username"
					placeholder="you@company.com"
					value="<?php echo isset( $_POST['log'] ) ? esc_attr( sanitize_user( wp_unslash( $_POST['log'] ) ) ) : ''; ?>"
					required
					autofocus
				>
			</div>
		</div>

		<div class="form-group">
			<label for="user_pass">Password</label>
			<div class="input-wrap">
				<span class="input-icon">
					<svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
				</span>
				<input
					type="password"
					id="user_pass"
					name="pwd"
					autocomplete="current-password"
					placeholder="Your password"
					required
				>
			</div>
		</div>

		<div class="form-footer-row">
			<label class="remember-label">
				<input type="checkbox" name="rememberme" value="forever">
				Keep me signed in
			</label>
			<a href="<?php echo esc_url( $forgot_url ); ?>" class="forgot-link">Forgot password?</a>
		</div>

		<button type="submit" name="wp-submit" class="btn-submit">
			Sign in
			<svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
		</button>
	</form>

	<hr class="divider">

	<p style="text-align:center; font-size:0.8rem; color:var(--muted);">
		Need help? Contact <a href="mailto:<?php echo esc_attr( get_option('duo_from_email', get_bloginfo('admin_email')) ); ?>" style="color:var(--accent); text-decoration:none;"><?php echo esc_html( $agency_name ); ?></a>
	</p>

</div>

<div class="page-footer">
	&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $agency_name ); ?>. All rights reserved.
</div>

</body>
</html>
