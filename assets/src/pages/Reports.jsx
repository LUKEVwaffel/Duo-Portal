import { useState, useEffect, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPost, apiPatch, apiDelete, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ClientTabBar from '../components/ClientTabBar';

const FREQ_LABELS = {
	weekly:    'Weekly',
	biweekly:  'Bi-weekly',
	monthly:   'Monthly',
	quarterly: 'Quarterly',
};

const FREQ_DAYS = {
	weekly:    7,
	biweekly:  14,
	monthly:   30,
	quarterly: 90,
};

function daysUntil( dateStr ) {
	if ( ! dateStr ) return null;
	// Parse as local midnight to avoid UTC-offset off-by-one errors.
	const due  = new Date( dateStr + 'T00:00:00' );
	const now  = new Date();
	now.setHours( 0, 0, 0, 0 );
	return Math.ceil( ( due - now ) / 86400000 );
}

function dueBadge( dateStr ) {
	const days = daysUntil( dateStr );
	if ( days === null ) return null;
	if ( days < 0 )  return { label: `${ Math.abs( days ) }d overdue`, cls: 'duo-badge--danger' };
	if ( days === 0 ) return { label: 'Due today', cls: 'duo-badge--warning' };
	if ( days <= 3 )  return { label: `Due in ${ days }d`, cls: 'duo-badge--warning' };
	return { label: `Due ${ new Date( dateStr ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric' } ) }`, cls: 'duo-badge--info' };
}

export default function Reports() {
	const { clientId } = useParams();
	const base         = getBasePath();
	const isAgency     = useIsAgency();
	const toast        = useToast();

	const [ reports, setReports ]         = useState( [] );
	const [ loading, setLoading ]         = useState( true );
	const [ showForm, setShowForm ]       = useState( false );
	const [ confirmDeleteId, setConfirmDeleteId ] = useState( null );

	const reload = useCallback( () => {
		apiFetch( `clients/${ clientId }/reports` )
			.then( setReports )
			.catch( () => toast( 'Failed to load reports.', 'error' ) )
			.finally( () => setLoading( false ) );
	}, [ clientId, toast ] );

	useEffect( () => { reload(); }, [ reload ] );

	async function handleMarkSent( id ) {
		try {
			await apiPost( `reports/${ id }/mark-sent` );
			toast( 'Report marked as sent. Next due date updated.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleDelete( id ) {
		try {
			await apiDelete( `reports/${ id }` );
			setConfirmDeleteId( null );
			toast( 'Report schedule deleted.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleAdd( data ) {
		try {
			await apiPost( `clients/${ clientId }/reports`, data );
			setShowForm( false );
			toast( 'Report schedule added.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	if ( loading ) return <PageLoading />;

	const overdue  = reports.filter( r => daysUntil( r.next_due_date ) < 0 );
	const dueSoon  = reports.filter( r => { const d = daysUntil( r.next_due_date ); return d !== null && d >= 0 && d <= 7; } );

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<h1>Reports</h1>
			</div>
			<ClientTabBar clientId={ clientId } />

			{ overdue.length > 0 && (
				<div className="duo-banner duo-banner--warn" style={ { marginBottom: '1.25rem' } }>
					⚠️ { overdue.length } report{ overdue.length > 1 ? 's are' : ' is' } overdue. Mark as sent when delivered.
				</div>
			) }

			{ reports.length === 0 ? (
				<div className="duo-card" style={ { padding: '3rem', textAlign: 'center' } }>
					<span style={ { fontSize: '2.5rem', display: 'block', marginBottom: '0.75rem' } }>📅</span>
					<p className="duo-placeholder">No report schedules yet.</p>
					{ isAgency && (
						<button className="duo-btn duo-btn--primary" style={ { marginTop: '1rem' } } onClick={ () => setShowForm( true ) }>
							+ Add first report
						</button>
					) }
				</div>
			) : (
				<div className="duo-card" style={ { padding: 0, overflow: 'hidden', marginBottom: '1.25rem' } }>
					<table className="duo-table">
						<thead>
							<tr>
								<th>Report</th>
								<th>Frequency</th>
								<th>Last Sent</th>
								<th>Next Due</th>
								{ isAgency && <th style={ { textAlign: 'right', paddingRight: '1.125rem' } }>Actions</th> }
							</tr>
						</thead>
						<tbody>
							{ reports.map( ( r, i ) => {
								const badge = dueBadge( r.next_due_date );
								return (
									<tr key={ r.id } style={ { animation: `duo-fade-in-up 220ms var(--ease-out) ${ i * 40 }ms both` } }>
										<td>
											<span className="duo-checklist-title">{ r.title }</span>
											{ r.notes && <p className="duo-meta" style={ { marginTop: '0.2rem' } }>{ r.notes }</p> }
										</td>
										<td><span className="duo-badge duo-badge--type">{ FREQ_LABELS[ r.frequency ] ?? r.frequency }</span></td>
										<td className="duo-meta">{ r.last_sent_date ? new Date( r.last_sent_date ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } ) : '—' }</td>
										<td>
											{ badge
												? <span className={ `duo-badge ${ badge.cls }` }>{ badge.label }</span>
												: <span className="duo-meta">—</span>
											}
										</td>
										{ isAgency && (
											<td style={ { textAlign: 'right', paddingRight: '1.125rem' } }>
												<div style={ { display: 'flex', gap: '0.5rem', justifyContent: 'flex-end' } }>
													<button
														className="duo-btn duo-btn--sm duo-btn--green"
														onClick={ () => handleMarkSent( r.id ) }
														title="Mark as sent and update next due date"
													>
														✓ Sent
													</button>
													<ReportEditInline report={ r } onSaved={ reload } toast={ toast } />
													{ confirmDeleteId === r.id ? (
														<>
															<button className="duo-btn duo-btn--sm duo-btn--danger-solid" onClick={ () => handleDelete( r.id ) }>
																Yes, delete
															</button>
															<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setConfirmDeleteId( null ) }>
																Cancel
															</button>
														</>
													) : (
														<button
															className="duo-btn duo-btn--sm duo-btn--outline"
															style={ { color: 'var(--danger)', borderColor: 'var(--danger)' } }
															onClick={ () => setConfirmDeleteId( r.id ) }
														>
															Delete
														</button>
													) }
												</div>
											</td>
										) }
									</tr>
								);
							} ) }
						</tbody>
					</table>
				</div>
			) }

			{ isAgency && (
				<div style={ { marginTop: '1rem' } }>
					{ showForm ? (
						<AddReportForm onSubmit={ handleAdd } onCancel={ () => setShowForm( false ) } />
					) : reports.length > 0 && (
						<button className="duo-btn duo-btn--outline" onClick={ () => setShowForm( true ) }>
							+ Add report schedule
						</button>
					) }
				</div>
			) }
		</div>
	);
}

function AddReportForm( { onSubmit, onCancel } ) {
	const [ title, setTitle ]     = useState( '' );
	const [ freq, setFreq ]       = useState( 'monthly' );
	const [ nextDue, setNextDue ] = useState( '' );
	const [ saving, setSaving ]   = useState( false );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! title.trim() ) return;
		setSaving( true );
		await onSubmit( { title: title.trim(), frequency: freq, next_due_date: nextDue || null } );
		setSaving( false );
	}

	return (
		<div className="duo-card" style={ { animation: 'duo-scale-in 180ms var(--ease-spring) both' } }>
			<h3 className="duo-card-title">Add report schedule</h3>
			<form onSubmit={ handleSubmit }>
				<div style={ { display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '0.75rem', marginBottom: '0.875rem' } }>
					<div className="duo-field">
						<label className="duo-label">Report name</label>
						<input className="duo-input duo-input--full" type="text" placeholder="e.g. Monthly SEO Report" value={ title } onChange={ e => setTitle( e.target.value ) } autoFocus />
					</div>
					<div className="duo-field">
						<label className="duo-label">Frequency</label>
						<select className="duo-input duo-input--select duo-input--full" value={ freq } onChange={ e => setFreq( e.target.value ) }>
							{ Object.entries( FREQ_LABELS ).map( ( [ v, l ] ) => <option key={ v } value={ v }>{ l }</option> ) }
						</select>
					</div>
					<div className="duo-field">
						<label className="duo-label">Next due date</label>
						<input className="duo-input duo-input--full" type="date" value={ nextDue } onChange={ e => setNextDue( e.target.value ) } />
					</div>
				</div>
				<div className="duo-inline-form">
					<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! title.trim() }>
						{ saving ? 'Adding…' : 'Add' }
					</button>
					<button className="duo-btn duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
				</div>
			</form>
		</div>
	);
}

function ReportEditInline( { report, onSaved, toast } ) {
	const [ editing, setEditing ]   = useState( false );
	const [ nextDue, setNextDue ]   = useState( report.next_due_date || '' );
	const [ saving, setSaving ]     = useState( false );

	async function handleSave() {
		setSaving( true );
		try {
			await apiPatch( `reports/${ report.id }`, { next_due_date: nextDue || null } );
			toast( 'Due date updated.' );
			setEditing( false );
			onSaved();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	if ( ! editing ) {
		return (
			<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setEditing( true ) }>
				Edit
			</button>
		);
	}

	return (
		<div style={ { display: 'flex', gap: '0.375rem', alignItems: 'center' } }>
			<input
				type="date"
				className="duo-input"
				style={ { fontSize: '0.8125rem', padding: '0.3rem 0.5rem' } }
				value={ nextDue }
				onChange={ e => setNextDue( e.target.value ) }
				autoFocus
			/>
			<button className="duo-btn duo-btn--sm duo-btn--primary" onClick={ handleSave } disabled={ saving }>
				{ saving ? '…' : 'Save' }
			</button>
			<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setEditing( false ) }>✕</button>
		</div>
	);
}
