import { useState, useEffect, useCallback, useRef } from 'react';
import { apiFetch, apiPut, apiPost } from '../api';
import { useToast } from '../components/Toast';
import Icon from '../components/ui/Icon';

/**
 * SetupWizard — first-login full-screen takeover for agency admins.
 *
 * Three linear, non-skippable steps:
 *   1. Agency Profile  — name (required), logo, brand colour
 *   2. Email Provider  — MANDATORY test-send gate; Next stays disabled until a
 *                        real test email is accepted by the provider
 *   3. First Client    — create at least one client
 *
 * Wiring only: every action hits the Phase 3 backend over REST. No mock data.
 */

const STEPS = [ 'Agency', 'Email', 'First Client' ];

const PROVIDERS = [
	{ id: 'sendgrid', label: 'SendGrid', kind: 'apikey', keyLabel: 'API Key', keyHint: 'SendGrid API key with Mail Send permission.' },
	{ id: 'resend',   label: 'Resend',   kind: 'apikey', keyLabel: 'API Key', keyHint: 'Resend API key (re_…).' },
	{ id: 'mailgun',  label: 'Mailgun',  kind: 'mailgun', keyLabel: 'API Key', keyHint: 'Mailgun private API key.' },
	{ id: 'postmark', label: 'Postmark', kind: 'apikey', keyLabel: 'Server Token', keyHint: 'Postmark server API token.' },
	{ id: 'smtp',     label: 'SMTP',     kind: 'smtp' },
];

const DEFAULT_COLOR = '#B24C40';

export default function SetupWizard( { initialState, onComplete } ) {
	const toast = useToast();
	const [ step, setStep ] = useState( 0 );
	const [ loading, setLoading ] = useState( true );

	// ── Step 1: agency profile ──
	const [ agencyName, setAgencyName ] = useState( '' );
	const [ logoUrl, setLogoUrl ] = useState( '' );
	const [ color, setColor ] = useState( DEFAULT_COLOR );
	const [ uploadingLogo, setUploadingLogo ] = useState( false );
	const fileRef = useRef( null );

	// ── Step 2: email ──
	const [ provider, setProvider ] = useState( 'sendgrid' );
	const [ fromName, setFromName ] = useState( '' );
	const [ fromAddress, setFromAddress ] = useState( '' );
	const [ apiKey, setApiKey ] = useState( '' );
	const [ mailgunDomain, setMailgunDomain ] = useState( '' );
	const [ smtp, setSmtp ] = useState( { host: '', port: '587', user: '', pass: '' } );
	const [ hasApiKey, setHasApiKey ] = useState( false );
	const [ hasSmtpPass, setHasSmtpPass ] = useState( false );
	const [ testTo, setTestTo ] = useState( '' );
	const [ tested, setTested ] = useState( false );
	const [ testing, setTesting ] = useState( false );
	const [ testError, setTestError ] = useState( '' );

	// ── Step 3: first client ──
	const [ clientName, setClientName ] = useState( '' );
	const [ creatingClient, setCreatingClient ] = useState( false );
	const [ clientCount, setClientCount ] = useState( initialState?.client_count || 0 );

	const [ finishing, setFinishing ] = useState( false );

	// Prefill from saved settings so a resumed wizard shows existing values.
	useEffect( () => {
		let alive = true;
		apiFetch( 'agency/settings' )
			.then( ( s ) => {
				if ( ! alive ) return;
				setAgencyName( s.agency_name || '' );
				setLogoUrl( s.logo_url || '' );
				setColor( s.primary_color || DEFAULT_COLOR );
				setProvider( s.email_provider || 'sendgrid' );
				setFromName( s.email_from_name || s.agency_name || '' );
				setFromAddress( s.email_from_address || '' );
				setMailgunDomain( s.mailgun_domain || '' );
				setSmtp( ( prev ) => ( { ...prev, host: s.smtp_host || '', port: s.smtp_port || '587', user: s.smtp_user || '' } ) );
				setHasApiKey( !! s.has_api_key );
				setHasSmtpPass( !! s.has_smtp_pass );
			} )
			.catch( () => {} )
			.finally( () => alive && setLoading( false ) );
		return () => { alive = false; };
	}, [] );

	// Any change to an email field invalidates a prior successful test.
	const invalidateTest = useCallback( () => {
		setTested( false );
		setTestError( '' );
	}, [] );

	const activeProvider = PROVIDERS.find( ( p ) => p.id === provider ) || PROVIDERS[ 0 ];

	function emailPayload() {
		const payload = {
			email_provider: provider,
			email_from_name: fromName,
			email_from_address: fromAddress,
		};
		if ( activeProvider.kind === 'smtp' ) {
			payload.smtp_host = smtp.host;
			payload.smtp_port = smtp.port;
			payload.smtp_user = smtp.user;
			if ( smtp.pass ) payload.smtp_pass = smtp.pass;
		} else {
			if ( apiKey ) payload.api_key = apiKey;
			if ( activeProvider.kind === 'mailgun' ) payload.mailgun_domain = mailgunDomain;
		}
		return payload;
	}

	// ── Step 1 handlers ──
	async function handleLogoFile( e ) {
		const file = e.target.files?.[ 0 ];
		if ( ! file ) return;
		setUploadingLogo( true );
		try {
			const { restUrl, nonce } = window.duoPortal || {};
			const mediaUrl = ( restUrl || '/wp-json/duo/v1/' ).replace( /duo\/v1\/?$/, 'wp/v2/media' );
			const fd = new FormData();
			fd.append( 'file', file );
			const res = await fetch( mediaUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': nonce || '' },
				body: fd,
			} );
			if ( ! res.ok ) {
				const err = await res.json().catch( () => ( {} ) );
				throw new Error( err.message || `Upload failed (${ res.status })` );
			}
			const media = await res.json();
			setLogoUrl( media.source_url );
			toast( 'Logo uploaded.', 'success' );
		} catch ( err ) {
			toast( err.message || 'Logo upload failed.', 'error' );
		} finally {
			setUploadingLogo( false );
		}
	}

	async function saveAgencyAndNext() {
		if ( ! agencyName.trim() ) {
			toast( 'Agency name is required.', 'error' );
			return;
		}
		try {
			await apiPut( 'agency/settings', {
				agency_name: agencyName.trim(),
				logo_url: logoUrl,
				primary_color: color,
				// Seed a sensible default from-name for the email step.
				email_from_name: fromName || agencyName.trim(),
			} );
			if ( ! fromName ) setFromName( agencyName.trim() );
			setStep( 1 );
		} catch ( err ) {
			toast( err.message || 'Could not save agency profile.', 'error' );
		}
	}

	// ── Step 2 handler: the mandatory gate ──
	async function sendTest() {
		setTestError( '' );
		if ( ! /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test( testTo ) ) {
			setTestError( 'Enter a valid email address to receive the test.' );
			return;
		}
		setTesting( true );
		try {
			// Save the latest config first so the test uses exactly what is on screen.
			await apiPut( 'agency/settings', emailPayload() );
			await apiPost( 'agency/email-test', { to: testTo.trim() } );
			setTested( true );
			setHasApiKey( hasApiKey || ( activeProvider.kind !== 'smtp' && !! apiKey ) );
			setHasSmtpPass( hasSmtpPass || ( activeProvider.kind === 'smtp' && !! smtp.pass ) );
			toast( 'Test email accepted by provider.', 'success' );
		} catch ( err ) {
			// err.message carries the real provider error (e.g. SendGrid 403 sender verification).
			setTestError( err.message || 'Test send failed.' );
			setTested( false );
		} finally {
			setTesting( false );
		}
	}

	// ── Step 3 handler ──
	async function createClient() {
		if ( ! clientName.trim() ) {
			toast( 'Client name is required.', 'error' );
			return;
		}
		setCreatingClient( true );
		try {
			await apiPost( 'clients', { name: clientName.trim() } );
			setClientCount( ( c ) => c + 1 );
			setClientName( '' );
			toast( 'Client created.', 'success' );
		} catch ( err ) {
			toast( err.message || 'Could not create client.', 'error' );
		} finally {
			setCreatingClient( false );
		}
	}

	async function finish() {
		setFinishing( true );
		try {
			await apiPost( 'agency/complete-setup', {} );
			toast( 'Setup complete. Welcome aboard.', 'success' );
			onComplete();
		} catch ( err ) {
			toast( err.message || 'Setup is not complete yet.', 'error' );
			setFinishing( false );
		}
	}

	const progressPct = ( ( step + 1 ) / STEPS.length ) * 100;

	return (
		<div className="duo-setup">
			<div className="duo-setup-card card scale-in">
				{ /* Header + progress */ }
				<div className="duo-setup-head">
					<div className="row" style={ { gap: 12 } }>
						<SunriseMark />
						<div>
							<div className="eyebrow eyebrow--gold">Welcome to Duo</div>
							<h1 className="h-display" style={ { fontSize: 30 } }>Let’s set up your portal</h1>
						</div>
					</div>
					<div className="duo-setup-steps">
						{ STEPS.map( ( label, i ) => (
							<div key={ label } className={ `duo-setup-step${ i === step ? ' is-active' : '' }${ i < step ? ' is-done' : '' }` }>
								<span className="duo-setup-step-dot">{ i < step ? <Icon name="check" size={ 12 } /> : i + 1 }</span>
								<span>{ label }</span>
							</div>
						) ) }
					</div>
					<div className="progress" style={ { marginTop: 14 } }>
						<i style={ { width: `${ progressPct }%` } } />
					</div>
				</div>

				<div className="duo-setup-body">
					{ loading ? (
						<p className="muted">Loading…</p>
					) : step === 0 ? (
						<StepAgency
							{ ...{ agencyName, setAgencyName, logoUrl, setLogoUrl, color, setColor, fileRef, handleLogoFile, uploadingLogo } }
						/>
					) : step === 1 ? (
						<StepEmail
							{ ...{
								provider, setProvider, activeProvider, fromName, setFromName,
								fromAddress, setFromAddress, apiKey, setApiKey, mailgunDomain, setMailgunDomain,
								smtp, setSmtp, hasApiKey, hasSmtpPass, testTo, setTestTo, tested, testing,
								testError, sendTest, invalidateTest,
							} }
						/>
					) : (
						<StepClient
							{ ...{ clientName, setClientName, creatingClient, createClient, clientCount } }
						/>
					) }
				</div>

				<div className="duo-setup-foot">
					<button
						className="btn btn--quiet"
						onClick={ () => setStep( ( s ) => Math.max( 0, s - 1 ) ) }
						disabled={ step === 0 || finishing }
						style={ { visibility: step === 0 ? 'hidden' : 'visible' } }
					>
						<Icon name="arrowL" size={ 14 } /> Back
					</button>

					{ step === 0 && (
						<button className="btn btn--primary" onClick={ saveAgencyAndNext } disabled={ ! agencyName.trim() }>
							Continue <Icon name="arrowR" size={ 14 } />
						</button>
					) }
					{ step === 1 && (
						<button
							className="btn btn--primary"
							onClick={ () => setStep( 2 ) }
							disabled={ ! tested }
							title={ tested ? '' : 'Send a successful test email to continue.' }
						>
							Continue <Icon name="arrowR" size={ 14 } />
						</button>
					) }
					{ step === 2 && (
						<button
							className="btn btn--primary"
							onClick={ finish }
							disabled={ finishing || clientCount < 1 }
							title={ clientCount < 1 ? 'Create at least one client to finish.' : '' }
						>
							{ finishing ? 'Finishing…' : 'Finish setup' } <Icon name="check" size={ 14 } />
						</button>
					) }
				</div>
			</div>
		</div>
	);
}

/* ── Step 1: Agency profile ─────────────────────────────── */

function StepAgency( { agencyName, setAgencyName, logoUrl, setLogoUrl, color, setColor, fileRef, handleLogoFile, uploadingLogo } ) {
	return (
		<div className="col fade-in" style={ { gap: 20 } }>
			<div>
				<label className="field-label" htmlFor="duo-agency-name">Agency name *</label>
				<input
					id="duo-agency-name"
					className="input"
					value={ agencyName }
					onChange={ ( e ) => setAgencyName( e.target.value ) }
					placeholder="Awaken Creative"
					autoFocus
				/>
			</div>

			<div>
				<span className="field-label">Logo</span>
				<div className="row" style={ { gap: 14 } }>
					<div className="duo-setup-logo">
						{ logoUrl ? <img src={ logoUrl } alt="Logo preview" /> : <span className="img-placeholder" style={ { width: '100%', height: '100%' } }>No logo</span> }
					</div>
					<div className="col" style={ { gap: 6, alignItems: 'flex-start' } }>
						<input ref={ fileRef } type="file" accept="image/*" onChange={ handleLogoFile } style={ { display: 'none' } } />
						<button className="btn btn--ghost btn--sm" onClick={ () => fileRef.current?.click() } disabled={ uploadingLogo }>
							<Icon name="upload" size={ 14 } /> { uploadingLogo ? 'Uploading…' : 'Upload logo' }
						</button>
						{ logoUrl && (
							<button className="btn btn--quiet btn--sm" onClick={ () => setLogoUrl( '' ) }>Remove</button>
						) }
					</div>
				</div>
			</div>

			<div>
				<span className="field-label">Brand colour</span>
				<div className="row" style={ { gap: 12 } }>
					<input type="color" value={ color } onChange={ ( e ) => setColor( e.target.value ) } className="duo-setup-color" aria-label="Brand colour" />
					<input className="input mono" style={ { maxWidth: 140 } } value={ color } onChange={ ( e ) => setColor( e.target.value ) } />
				</div>
			</div>
		</div>
	);
}

/* ── Step 2: Email provider (the gate) ──────────────────── */

function StepEmail( props ) {
	const {
		provider, setProvider, activeProvider, fromName, setFromName, fromAddress, setFromAddress,
		apiKey, setApiKey, mailgunDomain, setMailgunDomain, smtp, setSmtp, hasApiKey, hasSmtpPass,
		testTo, setTestTo, tested, testing, testError, sendTest, invalidateTest,
	} = props;

	function pick( id ) {
		setProvider( id );
		invalidateTest();
	}
	function bind( setter ) {
		return ( e ) => { setter( e.target.value ); invalidateTest(); };
	}

	return (
		<div className="col fade-in" style={ { gap: 18 } }>
			<div>
				<span className="field-label">Email provider</span>
				<div className="duo-provider-grid">
					{ PROVIDERS.map( ( p ) => (
						<button
							key={ p.id }
							type="button"
							className={ `duo-provider${ provider === p.id ? ' is-active' : '' }` }
							onClick={ () => pick( p.id ) }
						>
							{ p.label }
						</button>
					) ) }
				</div>
			</div>

			<div className="row" style={ { gap: 12, alignItems: 'flex-start' } }>
				<div style={ { flex: 1 } }>
					<label className="field-label">From name</label>
					<input className="input" value={ fromName } onChange={ bind( setFromName ) } placeholder="Awaken Creative" />
				</div>
				<div style={ { flex: 1 } }>
					<label className="field-label">From address</label>
					<input className="input" type="email" value={ fromAddress } onChange={ bind( setFromAddress ) } placeholder="hello@youragency.com" />
				</div>
			</div>

			{ activeProvider.kind === 'smtp' ? (
				<div className="col" style={ { gap: 12 } }>
					<div className="row" style={ { gap: 12 } }>
						<div style={ { flex: 2 } }>
							<label className="field-label">SMTP host</label>
							<input className="input" value={ smtp.host } onChange={ ( e ) => { setSmtp( { ...smtp, host: e.target.value } ); invalidateTest(); } } placeholder="smtp.mailgun.org" />
						</div>
						<div style={ { flex: 1 } }>
							<label className="field-label">Port</label>
							<input className="input" value={ smtp.port } onChange={ ( e ) => { setSmtp( { ...smtp, port: e.target.value } ); invalidateTest(); } } placeholder="587" />
						</div>
					</div>
					<div className="row" style={ { gap: 12 } }>
						<div style={ { flex: 1 } }>
							<label className="field-label">Username</label>
							<input className="input" value={ smtp.user } onChange={ ( e ) => { setSmtp( { ...smtp, user: e.target.value } ); invalidateTest(); } } />
						</div>
						<div style={ { flex: 1 } }>
							<label className="field-label">Password { hasSmtpPass && <span className="faint">(saved — leave blank to keep)</span> }</label>
							<input className="input" type="password" value={ smtp.pass } onChange={ ( e ) => { setSmtp( { ...smtp, pass: e.target.value } ); invalidateTest(); } } placeholder={ hasSmtpPass ? '••••••••' : '' } />
						</div>
					</div>
				</div>
			) : (
				<div className="col" style={ { gap: 12 } }>
					<div>
						<label className="field-label">{ activeProvider.keyLabel } { hasApiKey && <span className="faint">(saved — leave blank to keep)</span> }</label>
						<input className="input mono" type="password" value={ apiKey } onChange={ bind( setApiKey ) } placeholder={ hasApiKey ? '••••••••••••' : '' } />
						{ activeProvider.keyHint && <p className="faint" style={ { fontSize: 11, marginTop: 6 } }>{ activeProvider.keyHint }</p> }
					</div>
					{ activeProvider.kind === 'mailgun' && (
						<div>
							<label className="field-label">Mailgun domain</label>
							<input className="input" value={ mailgunDomain } onChange={ bind( setMailgunDomain ) } placeholder="mg.youragency.com" />
						</div>
					) }
				</div>
			) }

			{ /* The gate */ }
			<div className="duo-gate">
				<div className="row between" style={ { alignItems: 'flex-end', gap: 12 } }>
					<div style={ { flex: 1 } }>
						<label className="field-label">Send a test to</label>
						<input className="input" type="email" value={ testTo } onChange={ ( e ) => setTestTo( e.target.value ) } placeholder="you@youragency.com" />
					</div>
					<button className="btn btn--ghost" onClick={ sendTest } disabled={ testing }>
						<Icon name="send" size={ 14 } /> { testing ? 'Sending…' : 'Send test email' }
					</button>
				</div>

				{ tested && (
					<p className="duo-gate-ok"><Icon name="check" size={ 14 } /> Provider accepted the test. You can continue.</p>
				) }
				{ testError && (
					<div className="duo-gate-err">
						<strong>Provider rejected the send:</strong>
						<p className="mono">{ testError }</p>
					</div>
				) }
				{ ! tested && ! testError && (
					<p className="faint" style={ { fontSize: 12, marginTop: 10 } }>
						A successful test send is required before you can continue. This proves clients will actually receive email.
					</p>
				) }
			</div>
		</div>
	);
}

/* ── Step 3: First client ───────────────────────────────── */

function StepClient( { clientName, setClientName, creatingClient, createClient, clientCount } ) {
	return (
		<div className="col fade-in" style={ { gap: 18 } }>
			<p className="muted" style={ { margin: 0 } }>
				Create your first client so you can see the portal in action. You can add more any time.
			</p>
			<div className="row" style={ { gap: 12, alignItems: 'flex-end' } }>
				<div style={ { flex: 1 } }>
					<label className="field-label">Client / business name *</label>
					<input
						className="input"
						value={ clientName }
						onChange={ ( e ) => setClientName( e.target.value ) }
						placeholder="Riverside Dental"
						onKeyDown={ ( e ) => { if ( e.key === 'Enter' ) createClient(); } }
						autoFocus
					/>
				</div>
				<button className="btn btn--ghost" onClick={ createClient } disabled={ creatingClient || ! clientName.trim() }>
					<Icon name="plus" size={ 14 } /> { creatingClient ? 'Creating…' : 'Add client' }
				</button>
			</div>
			<div className={ `duo-gate${ clientCount > 0 ? '' : '' }` }>
				{ clientCount > 0 ? (
					<p className="duo-gate-ok"><Icon name="check" size={ 14 } /> { clientCount } client{ clientCount > 1 ? 's' : '' } ready. You’re all set.</p>
				) : (
					<p className="faint" style={ { fontSize: 12, margin: 0 } }>Add at least one client to finish setup.</p>
				) }
			</div>
		</div>
	);
}

/* ── Awaken sunrise mark ────────────────────────────────── */

function SunriseMark() {
	return (
		<svg className="awaken-mark" viewBox="0 0 36 36" fill="none" aria-hidden="true">
			<circle cx="18" cy="20" r="7" stroke="var(--gold)" strokeWidth="1.6" />
			<path d="M4 28 H32" stroke="var(--rust-soft)" strokeWidth="1.6" strokeLinecap="round" />
			<path d="M18 5 V9 M7 9 L9.5 11.5 M29 9 L26.5 11.5" stroke="var(--gold-soft)" strokeWidth="1.4" strokeLinecap="round" />
		</svg>
	);
}
