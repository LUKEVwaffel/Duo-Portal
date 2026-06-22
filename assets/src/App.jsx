import React, { Component } from 'react';
import { Outlet, NavLink, useLocation } from 'react-router-dom';
import { AuthProvider, useAuth } from './auth-context';
import { getBasePath, apiFetch } from './api';
import { PageLoading } from './components/Skeleton';
import { flareReport } from './flare';
import OnboardingTour from './components/OnboardingTour';
import SetupWizard from './pages/SetupWizard';

/* ── Error Boundary ─────────────────────────────────────── */

class ErrorBoundary extends Component {
	constructor( props ) {
		super( props );
		this.state = { error: null };
	}

	static getDerivedStateFromError( error ) {
		return { error };
	}

	componentDidCatch( error, info ) {
		flareReport( error.message, 'js_error', error.stack + '\n\nComponent stack:\n' + info.componentStack );
	}

	render() {
		if ( this.state.error ) {
			return (
				<div className="duo-crash-screen">
					<div className="duo-crash-inner">
						<div className="duo-crash-icon">🔥</div>
						<h2>Something went wrong</h2>
						<p>{ String( this.state.error.message ) }</p>
						<div className="duo-crash-actions">
							<button className="duo-btn duo-btn--primary" onClick={ () => window.location.reload() }>
								Reload page
							</button>
							<button className="duo-btn duo-btn--ghost" onClick={ () => this.setState( { error: null } ) }>
								Try again
							</button>
						</div>
						<p className="duo-crash-note">This error has been reported to Duo Beacon automatically.</p>
					</div>
				</div>
			);
		}
		return this.props.children;
	}
}

/* ── Report Problem button ──────────────────────────────── */

function ReportProblemButton() {
	const [ open, setOpen ] = React.useState( false );
	const [ text, setText ] = React.useState( '' );
	const [ sent, setSent ] = React.useState( false );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! text.trim() ) return;
		await flareReport( text.trim(), 'user_report' );
		setSent( true );
		setTimeout( () => { setOpen( false ); setSent( false ); setText( '' ); }, 1800 );
	}

	return (
		<div className="duo-report-wrap">
			<button className="duo-report-btn" onClick={ () => setOpen( o => ! o ) } title="Report via Duo Beacon">
				⚑
			</button>
			{ open && (
				<div className="duo-report-popover">
					{ sent ? (
						<p className="duo-report-sent">✓ Reported — thanks!</p>
					) : (
						<form onSubmit={ handleSubmit }>
							<p className="duo-report-label">Describe the issue:</p>
							<textarea
								className="duo-report-textarea"
								value={ text }
								onChange={ e => setText( e.target.value ) }
								placeholder="What went wrong?"
								rows={ 3 }
								autoFocus
							/>
							<div className="duo-report-footer">
								<button type="submit" className="duo-btn duo-btn--primary duo-btn--sm" disabled={ ! text.trim() }>
									Send report
								</button>
								<button type="button" className="duo-btn duo-btn--ghost duo-btn--sm" onClick={ () => setOpen( false ) }>
									Cancel
								</button>
							</div>
						</form>
					) }
				</div>
			) }
		</div>
	);
}

/* ── Inbox unread badge ─────────────────────────────────── */

function InboxNavItem() {
	const [ unread, setUnread ] = React.useState( 0 );

	React.useEffect( () => {
		function check() {
			const { restUrl, nonce } = window.duoPortal || {};
			if ( ! restUrl ) return;
			fetch( restUrl + 'inbox/unread', {
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': nonce || '' },
			} )
				.then( r => r.ok ? r.json() : { count: 0 } )
				.then( d => setUnread( d.count || 0 ) )
				.catch( () => {} );
		}
		check();
		const id = setInterval( check, 30000 );
		return () => clearInterval( id );
	}, [] );

	return (
		<span style={ { position: 'relative', display: 'inline-flex', alignItems: 'center', gap: 4 } }>
			Inbox
			{ unread > 0 && (
				<span className="duo-unread-badge">{ unread > 9 ? '9+' : unread }</span>
			) }
		</span>
	);
}

function PageTransition( { children } ) {
	const location = useLocation();
	return (
		<div key={ location.pathname } className="duo-page-transition">
			{ children }
		</div>
	);
}

function AppShell() {
	const base      = getBasePath();
	const { user, loading, isAgency, isStaff } = useAuth();
	const isClient  = ! isAgency && ! isStaff;
	const clientId  = window.duoPortal?.clientId;
	const portalCfg = window.duoPortal || {};

	// Agency first-login setup gate. null = still checking.
	const [ setup, setSetup ] = React.useState( null );

	// White-label: apply primary color override if set
	React.useEffect( () => {
		if ( portalCfg.primaryColor ) {
			document.documentElement.style.setProperty( '--primary', portalCfg.primaryColor );
			document.documentElement.style.setProperty( '--primary-hover', portalCfg.primaryColor );
		}
	}, [] );

	// Only agency admins gate on setup. Everyone else passes straight through.
	React.useEffect( () => {
		if ( loading ) return;
		if ( ! user || ! isAgency ) { setSetup( { complete: true } ); return; }
		apiFetch( 'agency/setup-state' )
			.then( setSetup )
			.catch( () => setSetup( { complete: true } ) ); // never hard-block on a fetch error
	}, [ loading, user, isAgency ] );

	const linkClass = ( { isActive } ) =>
		`duo-nav-link${ isActive ? ' active' : '' }`;

	if ( loading ) return <PageLoading />;

	const portalName = portalCfg.portalName || 'Client Portal';

	if ( ! user ) {
		return (
			<div className="duo-login-gate">
				{ portalCfg.logoUrl ? (
					<img src={ portalCfg.logoUrl } alt={ portalName } className="duo-login-logo" />
				) : (
					<div className="duo-logo-mark" style={ { width: 48, height: 48, borderRadius: 12, marginBottom: '1rem' } }>
						<svg viewBox="0 0 24 24" style={ { width: 26, height: 26 } }>
							<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
							<circle cx="9" cy="7" r="4" />
							<path d="M23 21v-2a4 4 0 0 0-3-3.87" />
							<path d="M16 3.13a4 4 0 0 1 0 7.75" />
						</svg>
					</div>
				) }
				<h2>Sign in to access { portalName }</h2>
				<a className="duo-btn duo-btn--primary" href={ portalCfg.loginUrl || '/wp-login.php' }>
					Log in
				</a>
			</div>
		);
	}

	// Agency setup gate: full-screen wizard until setup is complete.
	if ( isAgency && setup === null ) return <PageLoading />;
	if ( isAgency && setup && ! setup.complete ) {
		return (
			<SetupWizard
				initialState={ setup }
				onComplete={ () => setSetup( { ...setup, complete: true } ) }
			/>
		);
	}

	const initials = user.display_name
		.split( ' ' )
		.map( ( n ) => n[ 0 ] )
		.slice( 0, 2 )
		.join( '' )
		.toUpperCase();

	return (
		<div className="duo-app">
			<header className="duo-header">
				<div className="duo-header-inner">
					{ portalCfg.logoUrl ? (
						<img src={ portalCfg.logoUrl } alt={ portalName } className="duo-header-logo" />
					) : (
						<span className="duo-logo">
							<span className="duo-logo-mark">
								<svg viewBox="0 0 24 24">
									<path d="M12 2L2 7l10 5 10-5-10-5z" />
									<path d="M2 17l10 5 10-5" />
									<path d="M2 12l10 5 10-5" />
								</svg>
							</span>
							{ portalName }
						</span>
					) }

					<nav className="duo-nav">
						{ isClient && clientId ? (
							<>
								<NavLink to={ `${ base }/clients/${ clientId }` } className={ linkClass }>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
									My Portal
								</NavLink>
								<NavLink to={ `${ base }/inbox` } className={ linkClass }>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
									<InboxNavItem />
								</NavLink>
							</>
						) : (
							<>
								<NavLink to={ `${ base }/dashboard` } className={ linkClass }>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
									Dashboard
								</NavLink>
								<NavLink to={ `${ base }/clients` } className={ linkClass }>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
									Clients
								</NavLink>
								<NavLink to={ `${ base }/inbox` } className={ linkClass }>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
									<InboxNavItem />
								</NavLink>
							</>
						) }
					</nav>

					<div className="duo-user-badge">
						<ReportProblemButton />
						<span className="duo-user-name">{ user.display_name }</span>
						<div className="duo-avatar" title={ user.user_email }>
							{ initials }
						</div>
						<a
							href={ portalCfg.logoutUrl || '/wp-login.php?action=logout' }
							className="duo-logout-btn"
							title="Sign out"
						>
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
								<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
								<polyline points="16 17 21 12 16 7" />
								<line x1="21" y1="12" x2="9" y2="12" />
							</svg>
						</a>
					</div>
				</div>
			</header>

			<main className="duo-main">
				<PageTransition>
					<Outlet />
				</PageTransition>
			</main>
			{ isClient && <OnboardingTour /> }
		</div>
	);
}

export default function App() {
	return (
		<ErrorBoundary>
			<AuthProvider>
				<AppShell />
			</AuthProvider>
		</ErrorBoundary>
	);
}
