import React, { Component } from 'react';
import { Outlet, NavLink, useLocation } from 'react-router-dom';
import { AuthProvider, useAuth } from './auth-context';
import { getBasePath, apiFetch } from './api';
import { PageLoading } from './components/Skeleton';
import { flareReport } from './flare';
import OnboardingTour from './components/OnboardingTour';
import SetupWizard from './pages/SetupWizard';
import Icon from './components/ui/Icon';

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
	// Mobile off-canvas sidebar (collapses below 768px).
	const [ navOpen, setNavOpen ] = React.useState( false );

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

	const navItems = ( isClient && clientId )
		? [
			{ to: `${ base }/clients/${ clientId }`, icon: 'home',  label: 'My Portal' },
			{ to: `${ base }/inbox`,                 icon: 'inbox', label: <InboxNavItem /> },
		]
		: [
			{ to: `${ base }/dashboard`, icon: 'home',    label: 'Dashboard' },
			{ to: `${ base }/clients`,   icon: 'clients', label: 'Clients' },
			{ to: `${ base }/inbox`,     icon: 'inbox',   label: <InboxNavItem /> },
		];

	const sbLinkClass = ( { isActive } ) => `duo-sb-link${ isActive ? ' active' : '' }`;
	const roleLabel = isAgency ? 'Agency' : isStaff ? 'Staff' : 'Client';

	return (
		<div className={ `duo-shell${ navOpen ? ' nav-open' : '' }` }>
			<aside className="duo-sidebar">
				<div className="duo-sb-brand">
					{ portalCfg.logoUrl ? (
						<img src={ portalCfg.logoUrl } alt={ portalName } className="duo-sb-logo" />
					) : (
						<span className="duo-logo">
							<span className="duo-logo-mark">
								<svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z" /><path d="M2 17l10 5 10-5" /><path d="M2 12l10 5 10-5" /></svg>
							</span>
							{ portalName }
						</span>
					) }
					<div className="duo-sb-tag">{ roleLabel } · Duo Portal</div>
				</div>

				<nav className="duo-sb-nav">
					{ navItems.map( ( it, i ) => (
						<NavLink key={ i } to={ it.to } end className={ sbLinkClass } onClick={ () => setNavOpen( false ) }>
							<Icon name={ it.icon } size={ 15 } />
							<span style={ { flex: 1 } }>{ it.label }</span>
						</NavLink>
					) ) }
				</nav>

				<div className="duo-sb-foot">
					<div className="avatar" style={ { background: 'var(--rust)', color: '#fff' } } title={ user.user_email }>{ initials }</div>
					<div style={ { flex: 1, minWidth: 0 } }>
						<div className="truncate" style={ { fontSize: 12.5, color: 'var(--cream)', fontWeight: 600 } }>{ user.display_name }</div>
						<div style={ { fontSize: 10.5, color: 'var(--fg-faint)' } }>{ roleLabel }</div>
					</div>
					<a href={ portalCfg.logoutUrl || '/wp-login.php?action=logout' } className="btn btn--icon btn--quiet" title="Sign out">
						<Icon name="logout" size={ 15 } />
					</a>
				</div>
			</aside>

			{ navOpen && <div className="duo-sb-scrim" onClick={ () => setNavOpen( false ) } /> }

			<div className="duo-shell-main">
				<header className="duo-topbar">
					<button className="btn btn--icon btn--quiet duo-sb-toggle" onClick={ () => setNavOpen( ( o ) => ! o ) } aria-label="Toggle navigation">
						<Icon name="list" size={ 18 } />
					</button>
					<Breadcrumbs base={ base } />
					<div className="duo-topbar-search">
						<Icon name="search" size={ 14 } />
						<input className="input" placeholder="Search clients, deliverables, files…" aria-label="Search" />
					</div>
					<div className="duo-topbar-actions">
						<ReportProblemButton />
						<button className="btn btn--icon btn--quiet" aria-label="Notifications" style={ { position: 'relative' } }>
							<Icon name="bell" size={ 16 } />
						</button>
					</div>
				</header>

				<main className="duo-main">
					<PageTransition>
						<Outlet />
					</PageTransition>
				</main>
			</div>
			{ isClient && <OnboardingTour /> }
		</div>
	);
}

/* ── Breadcrumbs (derived from route) ───────────────────── */

function Breadcrumbs( { base } ) {
	const location = useLocation();
	const rest = location.pathname.replace( base, '' ).split( '/' ).filter( Boolean );

	const TITLES = {
		dashboard: 'Dashboard',
		clients: 'Clients',
		inbox: 'Inbox',
		checklist: 'Onboarding',
		onboarding: 'Onboarding',
		analytics: 'Analytics',
		reports: 'Reports',
		contracts: 'Contracts',
		invoices: 'Invoices',
	};

	const crumbs = [];
	if ( rest[ 0 ] === 'clients' && rest[ 1 ] ) {
		crumbs.push( { label: 'Clients', to: `${ base }/clients` } );
		const leaf = rest[ 2 ] ? TITLES[ rest[ 2 ] ] || 'Client' : 'Client';
		crumbs.push( { label: leaf } );
	} else {
		crumbs.push( { label: TITLES[ rest[ 0 ] ] || 'Dashboard' } );
	}

	return (
		<div className="duo-crumbs">
			{ crumbs.map( ( c, i ) => (
				<React.Fragment key={ i }>
					{ c.to ? (
						<NavLink to={ c.to } className="duo-crumb-link">{ c.label }</NavLink>
					) : (
						<span className="duo-crumb-current">{ c.label }</span>
					) }
					{ i < crumbs.length - 1 && <Icon name="chevR" size={ 12 } stroke={ 1.4 } /> }
				</React.Fragment>
			) ) }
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
