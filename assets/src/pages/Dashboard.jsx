import { useState, useEffect, useRef } from 'react';
import { useCountUp } from '../hooks/useCountUp';
import { Link, useNavigate } from 'react-router-dom';
import { apiFetch, getBasePath } from '../api';
import { useAuth, useIsStaff } from '../auth-context';
import { SkeletonCard, Skeleton } from '../components/Skeleton';

export default function Dashboard() {
	const { user, loading: authLoading, isAgency } = useAuth();
	const isStaff  = useIsStaff();
	const navigate = useNavigate();
	const base = getBasePath();

	const [ summary, setSummary ] = useState( null );
	const [ clients, setClients ] = useState( [] );
	const [ loading, setLoading ] = useState( true );

	useEffect( () => {
		if ( authLoading ) return;

		if ( isAgency || isStaff ) {
			Promise.all( [
				apiFetch( 'dashboard/summary' ),
				apiFetch( 'clients' ),
			] )
				.then( ( [ s, c ] ) => { setSummary( s ); setClients( c ); } )
				.catch( () => {} )
				.finally( () => setLoading( false ) );
		} else {
			// Client: fetch their client list, then redirect directly to their overview.
			apiFetch( 'clients' )
				.then( ( list ) => {
					setClients( list );
					if ( list.length === 1 ) {
						navigate( `${ base }/clients/${ list[ 0 ].id }`, { replace: true } );
					}
				} )
				.catch( () => {} )
				.finally( () => setLoading( false ) );
		}
	}, [ authLoading, isAgency, isStaff ] );

	if ( loading ) {
		return (
			<div>
				<div className="duo-greeting">
					<Skeleton height="1.75rem" width="280px" style={ { marginBottom: '0.5rem' } } />
					<Skeleton height="0.875rem" width="180px" />
				</div>
				<div className="duo-dashboard-grid">
					<SkeletonCard lines={ 4 } />
					<SkeletonCard lines={ 4 } />
					<SkeletonCard lines={ 4 } />
				</div>
			</div>
		);
	}

	const greeting = getGreeting();

	return (
		<div>
			<div className="duo-greeting">
				<h1>{ greeting }, { user.display_name.split( ' ' )[ 0 ] } 👋</h1>
				<p className="duo-greeting-sub">{ new Date().toLocaleDateString( 'en-US', { weekday: 'long', month: 'long', day: 'numeric' } ) }</p>
			</div>

			{ ( isAgency || isStaff ) && summary ? (
				<>
					<div className="duo-dashboard-grid">
						<DashboardCard title="Needs Action" accent="#ef4444" count={ summary.needs_action.length }>
							{ summary.needs_action.length === 0 ? (
								<EmptyState icon="✓" message="All clear — nothing pending review." />
							) : (
								<ul className="duo-list">
									{ summary.needs_action.slice( 0, 5 ).map( ( item ) => (
										<li key={ `${ item.item_type }-${ item.id }` } className="duo-list-item">
											<div className="duo-list-row">
												<Link to={ `${ base }/clients/${ item.client_id }` } className="duo-summary-link">
													{ item.client_name }
												</Link>
												<span className={ `duo-badge duo-badge--${ item.status }` }>
													{ item.item_type === 'deliverable' ? 'in review' : item.status.replace( /_/g, ' ' ) }
												</span>
											</div>
											<p className="duo-meta">{ item.title }</p>
										</li>
									) ) }
								</ul>
							) }
						</DashboardCard>

						<DashboardCard title="Waiting on Client" accent="#f59e0b" count={ summary.waiting_on_client.length }>
							{ summary.waiting_on_client.length === 0 ? (
								<EmptyState icon="🙌" message="No blockers — clients are on track." />
							) : (
								<ul className="duo-list">
									{ summary.waiting_on_client.slice( 0, 5 ).map( ( item ) => (
										<li key={ item.id } className="duo-list-item">
											<div className="duo-list-row">
												<Link to={ `${ base }/clients/${ item.client_id }` } className="duo-summary-link">
													{ item.client_name }
												</Link>
												<span className="duo-meta">{ item.days_waiting }d</span>
											</div>
											<p className="duo-meta">{ item.title }</p>
											{ item.waiting_reason && (
												<p className="duo-meta duo-meta--warn">{ item.waiting_reason }</p>
											) }
										</li>
									) ) }
								</ul>
							) }
						</DashboardCard>

						<DashboardCard title="Due in 14 Days" accent="#3b82f6" count={ summary.upcoming_due.length }>
							{ summary.upcoming_due.length === 0 ? (
								<EmptyState icon="📅" message="No milestones due this week." />
							) : (
								<ul className="duo-list">
									{ summary.upcoming_due.slice( 0, 5 ).map( ( item ) => (
										<li key={ item.id } className="duo-list-item">
											<div className="duo-list-row">
												<Link to={ `${ base }/clients/${ item.client_id }` } className="duo-summary-link">
													{ item.client_name }
												</Link>
												<span className={ `duo-badge duo-badge--${ item.status }` }>
													{ item.days_until_due }d left
												</span>
											</div>
											<p className="duo-meta">{ item.title } · { item.due_date }</p>
										</li>
									) ) }
								</ul>
							) }
						</DashboardCard>

						<DashboardCard title="Reports Due" accent="#8b5cf6" count={ ( summary.reports_due || [] ).length }>
							{ ! summary.reports_due?.length ? (
								<EmptyState icon="📋" message="No reports due in the next 7 days." />
							) : (
								<ul className="duo-list">
									{ summary.reports_due.slice( 0, 5 ).map( ( r ) => (
										<li key={ r.id } className="duo-list-item">
											<div className="duo-list-row">
												<Link to={ `${ base }/clients/${ r.client_id }/reports` } className="duo-summary-link">
													{ r.client_name }
												</Link>
												<span className={ `duo-badge ${ r.days_until_due <= 0 ? 'duo-badge--danger' : 'duo-badge--warning' }` }>
													{ r.days_until_due <= 0 ? 'Overdue' : `${ r.days_until_due }d` }
												</span>
											</div>
											<p className="duo-meta">{ r.title }</p>
										</li>
									) ) }
								</ul>
							) }
						</DashboardCard>
					</div>

					<div className="duo-section">
						<div className="duo-section-header">
							<h2>All Clients ({ clients.length })</h2>
							<Link to={ `${ base }/clients` } className="duo-link-btn">View all →</Link>
						</div>
						<ClientList clients={ clients } base={ base } />
					</div>
				</>
			) : (
				<div className="duo-section">
					<h2 style={ { fontSize: '1.125rem', fontWeight: 600, marginBottom: '1rem' } }>Your Projects ({ clients.length })</h2>
					<ClientList clients={ clients } base={ base } />
				</div>
			) }
		</div>
	);
}

function DashboardCard( { title, accent, count, children } ) {
	const animated = useCountUp( count, 600 );
	return (
		<div className="duo-card" style={ { borderTop: `3px solid ${ accent }` } }>
			<div className="duo-card-row" style={ { marginBottom: '0.875rem' } }>
				<h3 className="duo-card-title" style={ { margin: 0 } }>{ title }</h3>
				{ count > 0 && (
					<span className="duo-count-badge" style={ { background: accent } }>{ animated }</span>
				) }
			</div>
			{ children }
		</div>
	);
}

function EmptyState( { icon, message } ) {
	return (
		<div className="duo-empty">
			<span className="duo-empty-icon">{ icon }</span>
			<p>{ message }</p>
		</div>
	);
}

function ClientList( { clients, base } ) {
	if ( clients.length === 0 ) {
		return (
			<div className="duo-card" style={ { padding: '2.5rem', textAlign: 'center' } }>
				<span style={ { fontSize: '2rem', display: 'block', marginBottom: '0.75rem' } }>👥</span>
				<p className="duo-placeholder">No clients yet.</p>
			</div>
		);
	}
	return (
		<ul className="duo-client-list">
			{ clients.map( ( c ) => (
				<li key={ c.id } className="duo-client-item">
					<div className="duo-client-item__info">
						<Link to={ `${ base }/clients/${ c.id }` } className="duo-client-name">
							{ c.name }
						</Link>
						{ c.business_name && (
							<span className="duo-meta" style={ { marginTop: 0 } }>{ c.business_name }</span>
						) }
					</div>
					<div className="duo-client-item__meta">
						{ c.completion_pct !== undefined && c.completion_pct < 100 && (
							<span className="duo-client-item__pct" title={ `${ c.completion_pct }% complete` }>
								{ c.completion_pct }%
							</span>
						) }
						<span className={ `duo-badge duo-badge--${ c.status }` }>{ c.status }</span>
					</div>
				</li>
			) ) }
		</ul>
	);
}

function getGreeting() {
	const h = new Date().getHours();
	if ( h < 12 ) return 'Good morning';
	if ( h < 17 ) return 'Good afternoon';
	return 'Good evening';
}
