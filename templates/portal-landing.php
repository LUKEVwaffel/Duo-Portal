<?php
defined( 'ABSPATH' ) || exit;

$portal_name = get_option( 'duo_portal_name', '' ) ?: 'Client Portal';
$agency_name = get_option( 'duo_agency_name', get_bloginfo( 'name' ) );
$logo_url    = get_option( 'duo_logo_url', '' ) ?: null;
$login_url   = home_url( '/' . DUO_PORTAL_SLUG . '/login' );
$year        = date( 'Y' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $agency_name ); ?> — <?php echo esc_html( $portal_name ); ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
	<style>
		*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

		:root {
			--bg:         #07080d;
			--bg-2:       #0e1018;
			--bg-3:       #161820;
			--border:     rgba(255,255,255,0.07);
			--text:       #f0f2f8;
			--muted:      #8b90a7;
			--accent:     #6366f1;
			--accent-2:   #8b5cf6;
			--accent-glow:rgba(99,102,241,0.35);
			--green:      #10b981;
			--amber:      #f59e0b;
			--blue:       #3b82f6;
		}

		html { scroll-behavior: smooth; }

		body {
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
			background: var(--bg);
			color: var(--text);
			min-height: 100vh;
			overflow-x: hidden;
			line-height: 1.6;
		}

		/* ── Noise texture overlay ── */
		body::before {
			content: '';
			position: fixed;
			inset: 0;
			background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.035'/%3E%3C/svg%3E");
			pointer-events: none;
			z-index: 0;
		}

		/* ── Nav ── */
		nav {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			z-index: 100;
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 1.1rem 2rem;
			background: rgba(7,8,13,0.7);
			backdrop-filter: blur(16px);
			border-bottom: 1px solid var(--border);
		}

		.nav-brand {
			display: flex;
			align-items: center;
			gap: 0.6rem;
			text-decoration: none;
			color: var(--text);
			font-weight: 700;
			font-size: 1.05rem;
			letter-spacing: -0.01em;
		}

		.nav-brand img {
			height: 32px;
			width: auto;
		}

		.nav-logo-dot {
			width: 30px;
			height: 30px;
			border-radius: 8px;
			background: linear-gradient(135deg, var(--accent), var(--accent-2));
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
		}

		.nav-logo-dot svg {
			width: 16px;
			height: 16px;
			stroke: #fff;
			fill: none;
			stroke-width: 2;
			stroke-linecap: round;
			stroke-linejoin: round;
		}

		.nav-login {
			display: inline-flex;
			align-items: center;
			gap: 0.4rem;
			padding: 0.5rem 1.2rem;
			border-radius: 8px;
			background: rgba(255,255,255,0.06);
			border: 1px solid var(--border);
			color: var(--text);
			text-decoration: none;
			font-size: 0.875rem;
			font-weight: 500;
			transition: background 0.15s, border-color 0.15s;
		}

		.nav-login:hover {
			background: rgba(255,255,255,0.1);
			border-color: rgba(255,255,255,0.15);
		}

		/* ── Hero ── */
		.hero {
			position: relative;
			min-height: 100vh;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			text-align: center;
			padding: 8rem 1.5rem 6rem;
			overflow: hidden;
			z-index: 1;
		}

		/* Glow orbs */
		.hero::after {
			content: '';
			position: absolute;
			top: 20%;
			left: 50%;
			transform: translateX(-50%);
			width: 700px;
			height: 500px;
			background: radial-gradient(ellipse, rgba(99,102,241,0.18) 0%, transparent 70%);
			pointer-events: none;
		}

		.hero-eyebrow {
			display: inline-flex;
			align-items: center;
			gap: 0.5rem;
			padding: 0.35rem 0.9rem;
			border-radius: 999px;
			background: rgba(99,102,241,0.12);
			border: 1px solid rgba(99,102,241,0.3);
			color: #a5b4fc;
			font-size: 0.8rem;
			font-weight: 600;
			letter-spacing: 0.06em;
			text-transform: uppercase;
			margin-bottom: 1.75rem;
		}

		.hero-eyebrow::before {
			content: '';
			width: 6px;
			height: 6px;
			border-radius: 50%;
			background: var(--accent);
			animation: pulse-dot 2s ease-in-out infinite;
		}

		@keyframes pulse-dot {
			0%, 100% { opacity: 1; transform: scale(1); }
			50% { opacity: 0.5; transform: scale(0.7); }
		}

		.hero h1 {
			font-size: clamp(2.4rem, 6vw, 4.5rem);
			font-weight: 800;
			line-height: 1.08;
			letter-spacing: -0.04em;
			max-width: 820px;
			margin-bottom: 1.5rem;
		}

		.hero h1 .gradient-text {
			background: linear-gradient(135deg, #a5b4fc 0%, #c084fc 50%, #818cf8 100%);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
		}

		.hero-sub {
			font-size: clamp(1rem, 2vw, 1.2rem);
			color: var(--muted);
			max-width: 560px;
			margin: 0 auto 2.5rem;
			line-height: 1.7;
		}

		.hero-cta {
			display: inline-flex;
			align-items: center;
			gap: 0.5rem;
			padding: 0.9rem 2rem;
			border-radius: 10px;
			background: linear-gradient(135deg, var(--accent), var(--accent-2));
			color: #fff;
			font-size: 1rem;
			font-weight: 600;
			text-decoration: none;
			box-shadow: 0 0 32px var(--accent-glow), 0 4px 16px rgba(0,0,0,0.4);
			transition: transform 0.15s, box-shadow 0.15s, filter 0.15s;
		}

		.hero-cta:hover {
			transform: translateY(-2px);
			box-shadow: 0 0 48px rgba(99,102,241,0.5), 0 8px 24px rgba(0,0,0,0.5);
			filter: brightness(1.08);
		}

		/* ── Dashboard preview card ── */
		.hero-preview {
			margin-top: 4rem;
			width: 100%;
			max-width: 900px;
			border-radius: 16px;
			border: 1px solid var(--border);
			background: var(--bg-2);
			overflow: hidden;
			box-shadow: 0 24px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.04);
			position: relative;
		}

		.preview-bar {
			display: flex;
			align-items: center;
			gap: 0.4rem;
			padding: 0.75rem 1rem;
			background: var(--bg-3);
			border-bottom: 1px solid var(--border);
		}

		.preview-dot {
			width: 10px;
			height: 10px;
			border-radius: 50%;
		}

		.preview-dot:nth-child(1) { background: #ff5f57; }
		.preview-dot:nth-child(2) { background: #febc2e; }
		.preview-dot:nth-child(3) { background: #28c840; }

		.preview-url {
			flex: 1;
			text-align: center;
			font-size: 0.75rem;
			color: var(--muted);
			background: rgba(0,0,0,0.3);
			border-radius: 4px;
			padding: 0.2rem 0.8rem;
			max-width: 240px;
			margin: 0 auto;
		}

		.preview-inner {
			padding: 1.25rem 1.5rem;
			display: grid;
			grid-template-columns: 1fr 1fr 1fr;
			gap: 1rem;
		}

		.preview-card {
			background: var(--bg-3);
			border: 1px solid var(--border);
			border-radius: 10px;
			padding: 1rem;
		}

		.preview-card-label {
			font-size: 0.7rem;
			color: var(--muted);
			text-transform: uppercase;
			letter-spacing: 0.06em;
			font-weight: 600;
			margin-bottom: 0.5rem;
		}

		.preview-card-val {
			font-size: 1.6rem;
			font-weight: 800;
			letter-spacing: -0.03em;
		}

		.preview-card-val.green  { color: var(--green); }
		.preview-card-val.accent { color: #a5b4fc; }
		.preview-card-val.amber  { color: var(--amber); }

		.preview-card-sub {
			font-size: 0.75rem;
			color: var(--muted);
			margin-top: 0.2rem;
		}

		.preview-progress {
			grid-column: 1 / -1;
			background: var(--bg-3);
			border: 1px solid var(--border);
			border-radius: 10px;
			padding: 1rem;
		}

		.preview-progress-label {
			display: flex;
			justify-content: space-between;
			font-size: 0.8rem;
			margin-bottom: 0.6rem;
		}

		.preview-progress-label span:last-child { color: #a5b4fc; font-weight: 600; }

		.preview-bar-track {
			height: 6px;
			background: rgba(255,255,255,0.06);
			border-radius: 999px;
			overflow: hidden;
		}

		.preview-bar-fill {
			height: 100%;
			background: linear-gradient(90deg, var(--accent), var(--accent-2));
			border-radius: 999px;
			width: 68%;
			animation: bar-grow 2s ease-out forwards;
		}

		@keyframes bar-grow {
			from { width: 0%; }
			to { width: 68%; }
		}

		.preview-milestone-list {
			grid-column: 1 / -1;
			display: flex;
			flex-direction: column;
			gap: 0.5rem;
		}

		.preview-milestone {
			display: flex;
			align-items: center;
			gap: 0.75rem;
			background: var(--bg-3);
			border: 1px solid var(--border);
			border-radius: 8px;
			padding: 0.65rem 0.9rem;
			font-size: 0.8rem;
		}

		.preview-dot-status {
			width: 8px;
			height: 8px;
			border-radius: 50%;
			flex-shrink: 0;
		}

		.preview-milestone-title { flex: 1; color: var(--text); }
		.preview-milestone-badge {
			padding: 0.15rem 0.55rem;
			border-radius: 4px;
			font-size: 0.7rem;
			font-weight: 600;
		}

		/* ── Stats strip ── */
		.stats {
			position: relative;
			z-index: 1;
			border-top: 1px solid var(--border);
			border-bottom: 1px solid var(--border);
			background: var(--bg-2);
			padding: 3rem 2rem;
			display: flex;
			justify-content: center;
			gap: 0;
		}

		.stat {
			flex: 1;
			max-width: 220px;
			text-align: center;
			padding: 0 2rem;
			border-right: 1px solid var(--border);
		}

		.stat:last-child { border-right: none; }

		.stat-num {
			font-size: 2.5rem;
			font-weight: 800;
			letter-spacing: -0.04em;
			background: linear-gradient(135deg, #f0f2f8, #8b90a7);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
		}

		.stat-label {
			font-size: 0.85rem;
			color: var(--muted);
			margin-top: 0.3rem;
		}

		/* ── Features ── */
		.features {
			position: relative;
			z-index: 1;
			padding: 6rem 2rem;
			max-width: 1100px;
			margin: 0 auto;
		}

		.section-eyebrow {
			text-align: center;
			font-size: 0.75rem;
			font-weight: 700;
			letter-spacing: 0.1em;
			text-transform: uppercase;
			color: #a5b4fc;
			margin-bottom: 1rem;
		}

		.section-title {
			text-align: center;
			font-size: clamp(1.6rem, 3.5vw, 2.4rem);
			font-weight: 800;
			letter-spacing: -0.03em;
			margin-bottom: 0.75rem;
		}

		.section-sub {
			text-align: center;
			font-size: 1rem;
			color: var(--muted);
			max-width: 520px;
			margin: 0 auto 3.5rem;
			line-height: 1.7;
		}

		.features-grid {
			display: grid;
			grid-template-columns: repeat(3, 1fr);
			gap: 1.25rem;
		}

		@media (max-width: 900px) {
			.features-grid { grid-template-columns: 1fr 1fr; }
		}

		@media (max-width: 600px) {
			.features-grid { grid-template-columns: 1fr; }
			.stats { flex-wrap: wrap; gap: 2rem; }
			.stat { border-right: none; border-bottom: 1px solid var(--border); padding-bottom: 1.5rem; }
			.stat:last-child { border-bottom: none; }
			.preview-inner { grid-template-columns: 1fr 1fr; }
		}

		.feature-card {
			background: var(--bg-2);
			border: 1px solid var(--border);
			border-radius: 14px;
			padding: 1.75rem;
			transition: border-color 0.2s, transform 0.2s, box-shadow 0.2s;
		}

		.feature-card:hover {
			border-color: rgba(99,102,241,0.3);
			transform: translateY(-3px);
			box-shadow: 0 12px 32px rgba(0,0,0,0.3), 0 0 0 1px rgba(99,102,241,0.1);
		}

		.feature-icon {
			width: 42px;
			height: 42px;
			border-radius: 10px;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 1.2rem;
			margin-bottom: 1rem;
		}

		.feature-card h3 {
			font-size: 0.95rem;
			font-weight: 700;
			margin-bottom: 0.5rem;
			letter-spacing: -0.01em;
		}

		.feature-card p {
			font-size: 0.85rem;
			color: var(--muted);
			line-height: 1.65;
		}

		/* ── Workflow section ── */
		.workflow {
			position: relative;
			z-index: 1;
			padding: 5rem 2rem 6rem;
			background: var(--bg-2);
			border-top: 1px solid var(--border);
			border-bottom: 1px solid var(--border);
		}

		.workflow-inner {
			max-width: 820px;
			margin: 0 auto;
		}

		.workflow-steps {
			display: flex;
			flex-direction: column;
			gap: 0;
			margin-top: 3rem;
		}

		.workflow-step {
			display: flex;
			gap: 1.5rem;
			position: relative;
		}

		.workflow-step + .workflow-step { padding-top: 2rem; }

		.step-line-wrap {
			display: flex;
			flex-direction: column;
			align-items: center;
			flex-shrink: 0;
		}

		.step-num {
			width: 36px;
			height: 36px;
			border-radius: 50%;
			background: linear-gradient(135deg, var(--accent), var(--accent-2));
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 0.8rem;
			font-weight: 800;
			color: #fff;
			flex-shrink: 0;
			box-shadow: 0 0 20px var(--accent-glow);
		}

		.step-connector {
			width: 1px;
			flex: 1;
			min-height: 2rem;
			background: linear-gradient(to bottom, rgba(99,102,241,0.4), transparent);
			margin-top: 0.4rem;
		}

		.step-body {
			padding-bottom: 0.5rem;
		}

		.step-body h3 {
			font-size: 1rem;
			font-weight: 700;
			margin-bottom: 0.35rem;
			letter-spacing: -0.01em;
		}

		.step-body p {
			font-size: 0.875rem;
			color: var(--muted);
			line-height: 1.65;
		}

		/* ── CTA section ── */
		.cta-section {
			position: relative;
			z-index: 1;
			padding: 7rem 2rem;
			text-align: center;
			overflow: hidden;
		}

		.cta-section::before {
			content: '';
			position: absolute;
			bottom: -100px;
			left: 50%;
			transform: translateX(-50%);
			width: 600px;
			height: 400px;
			background: radial-gradient(ellipse, rgba(139,92,246,0.15) 0%, transparent 70%);
			pointer-events: none;
		}

		.cta-section h2 {
			font-size: clamp(1.8rem, 4vw, 3rem);
			font-weight: 800;
			letter-spacing: -0.04em;
			margin-bottom: 1rem;
		}

		.cta-section p {
			color: var(--muted);
			font-size: 1.05rem;
			margin-bottom: 2rem;
		}

		/* ── Footer ── */
		footer {
			position: relative;
			z-index: 1;
			border-top: 1px solid var(--border);
			padding: 1.75rem 2rem;
			text-align: center;
			font-size: 0.8rem;
			color: var(--muted);
		}
	</style>
</head>
<body>

<!-- Nav -->
<nav>
	<a href="#" class="nav-brand">
		<?php if ( $logo_url ) : ?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $agency_name ); ?>">
		<?php else : ?>
			<div class="nav-logo-dot">
				<svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
			</div>
			<?php echo esc_html( $agency_name ); ?>
		<?php endif; ?>
	</a>
	<a href="<?php echo esc_url( $login_url ); ?>" class="nav-login">
		Sign in &rarr;
	</a>
</nav>

<!-- Hero -->
<section class="hero">
	<span class="hero-eyebrow">Client Portal by <?php echo esc_html( $agency_name ); ?></span>

	<h1>
		Your project.<br>
		<span class="gradient-text">Total clarity.</span>
	</h1>

	<p class="hero-sub">
		A dedicated workspace where you see exactly what's happening with your project — approvals, milestones, files, and conversations, all in one beautiful place.
	</p>

	<a href="<?php echo esc_url( $login_url ); ?>" class="hero-cta">
		Sign in to your portal
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
	</a>

	<!-- Dashboard preview mockup -->
	<div class="hero-preview">
		<div class="preview-bar">
			<div class="preview-dot"></div>
			<div class="preview-dot"></div>
			<div class="preview-dot"></div>
			<div class="preview-url">portal.youragency.com</div>
		</div>
		<div class="preview-inner">
			<div class="preview-card">
				<div class="preview-card-label">Deliverables</div>
				<div class="preview-card-val accent">12</div>
				<div class="preview-card-sub">3 ready for review</div>
			</div>
			<div class="preview-card">
				<div class="preview-card-label">Approved</div>
				<div class="preview-card-val green">8</div>
				<div class="preview-card-sub">of 12 complete</div>
			</div>
			<div class="preview-card">
				<div class="preview-card-label">Messages</div>
				<div class="preview-card-val amber">4</div>
				<div class="preview-card-sub">unread</div>
			</div>
			<div class="preview-progress">
				<div class="preview-progress-label">
					<span>Brand Identity — Phase 2</span>
					<span>68%</span>
				</div>
				<div class="preview-bar-track">
					<div class="preview-bar-fill"></div>
				</div>
			</div>
			<div class="preview-milestone-list">
				<div class="preview-milestone">
					<div class="preview-dot-status" style="background:#10b981;"></div>
					<span class="preview-milestone-title">Discovery & Strategy</span>
					<span class="preview-milestone-badge" style="background:rgba(16,185,129,0.12);color:#10b981;">Completed</span>
				</div>
				<div class="preview-milestone">
					<div class="preview-dot-status" style="background:#6366f1;"></div>
					<span class="preview-milestone-title">Logo & Visual Identity</span>
					<span class="preview-milestone-badge" style="background:rgba(99,102,241,0.12);color:#a5b4fc;">In Progress</span>
				</div>
				<div class="preview-milestone">
					<div class="preview-dot-status" style="background:#374151;"></div>
					<span class="preview-milestone-title">Brand Guidelines</span>
					<span class="preview-milestone-badge" style="background:rgba(255,255,255,0.05);color:#6b7280;">Not Started</span>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Stats -->
<div class="stats">
	<div class="stat">
		<div class="stat-num">100%</div>
		<div class="stat-label">Real-time project visibility</div>
	</div>
	<div class="stat">
		<div class="stat-num">0</div>
		<div class="stat-label">Emails chasing status updates</div>
	</div>
	<div class="stat">
		<div class="stat-num">1</div>
		<div class="stat-label">Place for everything</div>
	</div>
	<div class="stat">
		<div class="stat-num">∞</div>
		<div class="stat-label">Client confidence</div>
	</div>
</div>

<!-- Features -->
<section class="features">
	<div class="section-eyebrow">Everything you need</div>
	<h2 class="section-title">Built for how agencies actually work</h2>
	<p class="section-sub">Every feature designed to reduce back-and-forth and give clients the confidence to say yes faster.</p>

	<div class="features-grid">
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(99,102,241,0.12);">🗓</div>
			<h3>Milestone Tracking</h3>
			<p>Clients see exactly where their project stands at every stage. No more "where are we?" emails.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(16,185,129,0.12);">✅</div>
			<h3>Deliverable Approvals</h3>
			<p>Send work for review, collect feedback, and track revisions — all in a single clear interface.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(59,130,246,0.12);">💬</div>
			<h3>Direct Messaging</h3>
			<p>Threaded conversations tied to the project. No more digging through email chains.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(245,158,11,0.12);">📄</div>
			<h3>Contract Signing</h3>
			<p>Send, review, and collect e-signatures on contracts without leaving the portal.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(236,72,153,0.12);">📁</div>
			<h3>Secure File Sharing</h3>
			<p>Deliver assets, receive uploads. Every file versioned and organized by project.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(139,92,246,0.12);">📊</div>
			<h3>Reports & Analytics</h3>
			<p>Scheduled performance reports delivered automatically. Clients always know their ROI.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(20,184,166,0.12);">📋</div>
			<h3>Client Checklists</h3>
			<p>Clearly communicate what you need from clients and track completion — no spreadsheets needed.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(239,68,68,0.12);">🔔</div>
			<h3>Smart Notifications</h3>
			<p>Automated reminders for overdue milestones, waiting approvals, and upcoming reports.</p>
		</div>
		<div class="feature-card">
			<div class="feature-icon" style="background:rgba(99,102,241,0.12);">🎨</div>
			<h3>White Labelled</h3>
			<p>Your logo, your colors, your domain. Clients see your brand — not a third-party SaaS tool.</p>
		</div>
	</div>
</section>

<!-- Workflow -->
<section class="workflow">
	<div class="workflow-inner">
		<div class="section-eyebrow">The workflow</div>
		<h2 class="section-title">From kickoff to delivery — in one place</h2>
		<p class="section-sub">Replace scattered tools and endless email threads with a single streamlined process.</p>

		<div class="workflow-steps">
			<div class="workflow-step">
				<div class="step-line-wrap">
					<div class="step-num">1</div>
					<div class="step-connector"></div>
				</div>
				<div class="step-body">
					<h3>Onboard your client</h3>
					<p>Client gets a login to their private portal. You start the project with phases, milestones, and a checklist of everything you need from them.</p>
				</div>
			</div>
			<div class="workflow-step">
				<div class="step-line-wrap">
					<div class="step-num">2</div>
					<div class="step-connector"></div>
				</div>
				<div class="step-body">
					<h3>Deliver work for review</h3>
					<p>Mark a deliverable as ready. Your client gets notified, reviews it inside the portal, and approves — or sends back clear, structured feedback.</p>
				</div>
			</div>
			<div class="workflow-step">
				<div class="step-line-wrap">
					<div class="step-num">3</div>
					<div class="step-connector"></div>
				</div>
				<div class="step-body">
					<h3>Stay aligned without meetings</h3>
					<p>Clients see live milestone progress, read your messages, and sign contracts — without a single status-update call.</p>
				</div>
			</div>
			<div class="workflow-step">
				<div class="step-line-wrap">
					<div class="step-num">4</div>
				</div>
				<div class="step-body">
					<h3>Deliver and report</h3>
					<p>Close milestones, share final files, and send scheduled performance reports. Every engagement ends on a high note.</p>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- CTA -->
<section class="cta-section">
	<h2>Ready to get started?</h2>
	<p>Sign in to access your project portal.</p>
	<a href="<?php echo esc_url( $login_url ); ?>" class="hero-cta">
		Sign in &rarr;
	</a>
</section>

<!-- Footer -->
<footer>
	&copy; <?php echo esc_html( $year ); ?> <?php echo esc_html( $agency_name ); ?>. All rights reserved. &nbsp;&middot;&nbsp; Powered by <strong>Duo Client Portal</strong>.
</footer>

</body>
</html>
