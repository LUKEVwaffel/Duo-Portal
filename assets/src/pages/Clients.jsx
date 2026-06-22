import { useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { apiFetch, apiPost, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ProgressRing from '../components/ProgressRing';

export default function Clients() {
	const [ clients, setClients ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ showWizard, setShowWizard ] = useState( false );
	const [ search, setSearch ] = useState( '' );
	const [ statusFilter, setStatusFilter ] = useState( 'all' );
	const base = getBasePath();
	const isAgency = useIsAgency();
	const toast = useToast();

	const reload = useCallback( () => {
		apiFetch( 'clients' )
			.then( setClients )
			.catch( () => toast( 'Failed to load clients.', 'error' ) )
			.finally( () => setLoading( false ) );
	}, [ toast ] );

	useEffect( () => { reload(); }, [ reload ] );

	const filtered = clients.filter( ( c ) => {
		const matchSearch = ! search || c.name.toLowerCase().includes( search.toLowerCase() );
		const matchStatus = statusFilter === 'all' || c.status === statusFilter;
		return matchSearch && matchStatus;
	} );

	if ( loading ) return <PageLoading />;

	return (
		<div>
			<div className="duo-section-header" style={ { marginBottom: '1.25rem' } }>
				<h1 style={ { fontSize: '1.5rem', fontWeight: 700, letterSpacing: '-0.02em' } }>
					Clients
				</h1>
				{ isAgency && (
					<button className="duo-btn duo-btn--primary" onClick={ () => setShowWizard( true ) }>
						+ New Client
					</button>
				) }
			</div>

			{ clients.length > 0 && (
				<div className="duo-client-filters">
					<input
						className="duo-input duo-client-search"
						type="search"
						placeholder="Search clients…"
						value={ search }
						onChange={ ( e ) => setSearch( e.target.value ) }
					/>
					<select
						className="duo-input duo-input--select"
						value={ statusFilter }
						onChange={ ( e ) => setStatusFilter( e.target.value ) }
					>
						<option value="all">All statuses</option>
						<option value="active">Active</option>
						<option value="paused">Paused</option>
						<option value="inactive">Inactive</option>
					</select>
				</div>
			) }

			{ showWizard && (
				<NewClientWizard
					onSuccess={ ( client ) => {
						setShowWizard( false );
						toast( `${ client.name } has been set up and invited.` );
						reload();
					} }
					onCancel={ () => setShowWizard( false ) }
				/>
			) }

			{ clients.length === 0 && ! showWizard ? (
				<div className="duo-card" style={ { padding: '3rem', textAlign: 'center' } }>
					<span style={ { fontSize: '2.5rem', display: 'block', marginBottom: '0.75rem' } }>👥</span>
					<p style={ { color: 'var(--text-muted)', marginBottom: '1rem' } }>No clients yet.</p>
					{ isAgency && (
						<button className="duo-btn duo-btn--primary" onClick={ () => setShowWizard( true ) }>
							Create your first client
						</button>
					) }
				</div>
			) : filtered.length === 0 ? (
				<div className="duo-card" style={ { padding: '2rem', textAlign: 'center' } }>
					<p style={ { color: 'var(--text-muted)' } }>No clients match your search.</p>
				</div>
			) : (
				<div className="duo-client-cards">
					{ filtered.map( ( c ) => (
						<Link
							key={ c.id }
							to={ `${ base }/clients/${ c.id }` }
							className="duo-card duo-card--link"
						>
							<div className="duo-card-row" style={ { marginBottom: '0.5rem' } }>
								<span className="duo-client-name">{ c.name }</span>
								<div style={ { display: 'flex', alignItems: 'center', gap: '0.75rem' } }>
									{ c.billing_status === 'action_needed' && (
										<span className="badge badge--rust" title="An overdue invoice has paused this account">⚠ Billing</span>
									) }
									<span className={ `duo-badge duo-badge--${ c.status }` }>{ c.status }</span>
									{ c.completion_pct !== undefined && (
										<ProgressRing pct={ c.completion_pct } size={ 36 } stroke={ 3 } />
									) }
								</div>
							</div>
							<p className="duo-meta">
								{ c.business_name && <span>{ c.business_name } &nbsp;&middot;&nbsp; </span> }
								Client since { new Date( c.created_at ).toLocaleDateString( 'en-US', { month: 'short', year: 'numeric' } ) }
							</p>
						</Link>
					) ) }
				</div>
			) }
		</div>
	);
}

/* ── Wizard steps ──────────────────────────────────────────── */

const STEPS = [
	{ id: 'details',   label: 'Client Details',  icon: '👤' },
	{ id: 'access',    label: 'Portal Access',   icon: '🔑' },
	{ id: 'preview',   label: 'Email Preview',   icon: '✉️' },
];

function StepIndicator( { current } ) {
	return (
		<div className="ncw-steps">
			{ STEPS.map( ( step, i ) => {
				const idx      = STEPS.findIndex( s => s.id === current );
				const isDone   = i < idx;
				const isActive = i === idx;
				return (
					<div key={ step.id } className={ `ncw-step ${ isActive ? 'ncw-step--active' : '' } ${ isDone ? 'ncw-step--done' : '' }` }>
						<div className="ncw-step-dot">
							{ isDone ? '✓' : <span>{ i + 1 }</span> }
						</div>
						<span className="ncw-step-label">{ step.label }</span>
						{ i < STEPS.length - 1 && <div className="ncw-step-line" /> }
					</div>
				);
			} ) }
		</div>
	);
}

function NewClientWizard( { onSuccess, onCancel } ) {
	const [ step, setStep ]       = useState( 'details' );
	const [ saving, setSaving ]   = useState( false );
	const [ error, setError ]     = useState( '' );
	const [ previewHtml, setPreviewHtml ] = useState( '' );
	const [ previewLoading, setPreviewLoading ] = useState( false );

	// Step 1 fields
	const [ name, setName ]               = useState( '' );
	const [ businessName, setBusinessName ] = useState( '' );
	const [ email, setEmail ]             = useState( '' );
	const [ phone, setPhone ]             = useState( '' );
	const [ website, setWebsite ]         = useState( '' );

	// Step 2 fields
	const [ username, setUsername ]       = useState( '' );

	const agencyName = window.duoPortal?.agencyName || 'your agency';

	// Auto-generate username from email
	function handleEmailBlur() {
		if ( ! username && email.includes( '@' ) ) {
			const base = email.split( '@' )[ 0 ]
				.toLowerCase()
				.replace( /[^a-z0-9._-]/g, '' );
			setUsername( base );
		}
	}

	function goToAccess( e ) {
		e.preventDefault();
		setError( '' );
		if ( ! name.trim() ) { setError( 'Contact name is required.' ); return; }
		if ( ! email.trim() || ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
			setError( 'A valid email address is required.' ); return;
		}
		if ( ! username ) handleEmailBlur();
		setStep( 'access' );
	}

	async function goToPreview( e ) {
		e.preventDefault();
		setError( '' );
		if ( ! username.trim() ) { setError( 'Username is required.' ); return; }

		setStep( 'preview' );
		setPreviewLoading( true );
		try {
			const params = new URLSearchParams( { name: name.trim(), username: username.trim(), email: email.trim() } );
			const res    = await apiFetch( `clients/email-preview?${ params }` );
			setPreviewHtml( res.html || '' );
		} catch {
			setPreviewHtml( '' );
		} finally {
			setPreviewLoading( false );
		}
	}

	async function handleSubmit( sendInvite = true ) {
		setError( '' );
		setSaving( true );
		try {
			const client = await apiPost( 'clients/setup', {
				name:          name.trim(),
				business_name: businessName.trim(),
				email:         email.trim(),
				phone:         phone.trim(),
				website:       website.trim(),
				username:      username.trim(),
				send_invite:   sendInvite,
			} );
			onSuccess( client );
		} catch ( err ) {
			setError( err.message );
			setStep( 'access' );
		} finally {
			setSaving( false );
		}
	}

	return (
		<div className="ncw-overlay" onClick={ e => e.target === e.currentTarget && onCancel() }>
			<div className="ncw-modal">

				{/* Header */}
				<div className="ncw-header">
					<div>
						<h2 className="ncw-title">New Client Setup</h2>
						<p className="ncw-subtitle">Set up their profile, portal access, and welcome email</p>
					</div>
					<button className="ncw-close" onClick={ onCancel } aria-label="Close">✕</button>
				</div>

				{/* Step indicator */}
				<StepIndicator current={ step } />

				{/* Error banner */}
				{ error && (
					<div className="ncw-error">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
						{ error }
					</div>
				) }

				{/* ── Step 1: Client Details ── */}
				{ step === 'details' && (
					<form className="ncw-body" onSubmit={ goToAccess }>
						<div className="ncw-section-label">Contact information</div>

						<div className="ncw-row">
							<div className="ncw-field ncw-field--required">
								<label>Full name</label>
								<input
									className="duo-input"
									type="text"
									placeholder="Sarah Johnson"
									value={ name }
									onChange={ e => setName( e.target.value ) }
									autoFocus
									required
								/>
							</div>
							<div className="ncw-field">
								<label>Business name</label>
								<input
									className="duo-input"
									type="text"
									placeholder="Acme Inc."
									value={ businessName }
									onChange={ e => setBusinessName( e.target.value ) }
								/>
							</div>
						</div>

						<div className="ncw-row">
							<div className="ncw-field ncw-field--required">
								<label>Email address</label>
								<input
									className="duo-input"
									type="email"
									placeholder="sarah@acme.com"
									value={ email }
									onChange={ e => setEmail( e.target.value ) }
									onBlur={ handleEmailBlur }
									required
								/>
								<span className="ncw-hint">Used for portal login and notifications</span>
							</div>
							<div className="ncw-field">
								<label>Phone number</label>
								<input
									className="duo-input"
									type="tel"
									placeholder="+1 (555) 000-0000"
									value={ phone }
									onChange={ e => setPhone( e.target.value ) }
								/>
							</div>
						</div>

						<div className="ncw-field">
							<label>Website</label>
							<input
								className="duo-input"
								type="url"
								placeholder="https://acme.com"
								value={ website }
								onChange={ e => setWebsite( e.target.value ) }
							/>
						</div>

						<div className="ncw-footer">
							<button type="button" className="duo-btn duo-btn--outline" onClick={ onCancel }>Cancel</button>
							<button type="submit" className="duo-btn duo-btn--primary">
								Continue — Portal Access
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
							</button>
						</div>
					</form>
				) }

				{/* ── Step 2: Portal Access ── */}
				{ step === 'access' && (
					<form className="ncw-body" onSubmit={ goToPreview }>
						<div className="ncw-section-label">Login credentials</div>

						<div className="ncw-field ncw-field--required">
							<label>Username</label>
							<input
								className="duo-input"
								type="text"
								placeholder="sarah.johnson"
								value={ username }
								onChange={ e => setUsername( e.target.value.toLowerCase().replace( /\s+/g, '.' ) ) }
								autoFocus
								required
							/>
							<span className="ncw-hint">This is what { name || 'the client' } will use to sign in. Auto-generated from their email.</span>
						</div>

						<div className="ncw-field">
							<label>Email address</label>
							<input className="duo-input" type="email" value={ email } readOnly style={ { opacity: 0.6, cursor: 'default' } } />
						</div>

						<div className="ncw-info-card">
							<div className="ncw-info-icon">🔒</div>
							<div>
								<strong>Temporary password</strong>
								<p>A secure temporary password will be generated automatically and included in the welcome email. { name || 'The client' } will be required to set a new password on their first sign-in.</p>
							</div>
						</div>

						<div className="ncw-footer">
							<button type="button" className="duo-btn duo-btn--outline" onClick={ () => setStep( 'details' ) }>← Back</button>
							<button type="submit" className="duo-btn duo-btn--primary">
								Preview Welcome Email
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
							</button>
						</div>
					</form>
				) }

				{/* ── Step 3: Email Preview ── */}
				{ step === 'preview' && (
					<div className="ncw-body">
						<div className="ncw-preview-header">
							<div>
								<div className="ncw-section-label">Welcome email preview</div>
								<p className="ncw-preview-meta">
									<strong>To:</strong> { name } &lt;{ email }&gt; &nbsp;·&nbsp;
									<strong>Subject:</strong> Welcome to { agencyName }'s Client Portal
								</p>
							</div>
							<button
								className="duo-btn duo-btn--outline duo-btn--sm"
								onClick={ () => setStep( 'access' ) }
								style={ { flexShrink: 0 } }
							>
								← Edit
							</button>
						</div>

						<div className="ncw-email-preview">
							{ previewLoading ? (
								<div style={ { padding: '3rem', textAlign: 'center', color: 'var(--text-muted)' } }>
									Loading preview…
								</div>
							) : previewHtml ? (
								<iframe
									srcDoc={ previewHtml }
									title="Email preview"
									className="ncw-email-frame"
									sandbox="allow-same-origin"
								/>
							) : (
								<div style={ { padding: '2rem', textAlign: 'center', color: 'var(--text-muted)' } }>
									Could not load preview.
								</div>
							) }
						</div>

						<div className="ncw-footer">
							<button
								className="duo-btn duo-btn--outline"
								onClick={ () => handleSubmit( false ) }
								disabled={ saving }
							>
								{ saving ? 'Creating…' : 'Create without sending email' }
							</button>
							<button
								className="duo-btn duo-btn--primary"
								onClick={ () => handleSubmit( true ) }
								disabled={ saving }
							>
								{ saving ? 'Sending…' : '✉️ Create & send invite' }
							</button>
						</div>
					</div>
				) }

			</div>
		</div>
	);
}
