import { useEffect, useState, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPost, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ClientTabBar from '../components/ClientTabBar';

function fmtCurrency( amount ) {
	return new Intl.NumberFormat( 'en-US', { style: 'currency', currency: 'USD' } ).format( amount ?? 0 );
}

function fmtDate( dateStr ) {
	if ( ! dateStr ) return '';
	return new Date( dateStr ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } );
}

const STATUS_CLS = {
	Paid:         'duo-badge--active',
	Voided:       'duo-badge--inactive',
	Draft:        'duo-badge--inactive',
	Pending:      'duo-badge--warning',
	'In progress': 'duo-badge--warning',
};

export default function Invoices() {
	const { clientId }                  = useParams();
	const [ clientName, setClientName ] = useState( '' );
	const [ data, setData ]             = useState( null );
	const [ loading, setLoading ]       = useState( true );
	const [ showForm, setShowForm ]     = useState( false );
	const base      = getBasePath();
	const isAgency  = useIsAgency();
	const toast     = useToast();

	const reload = useCallback( () => {
		Promise.all( [
			apiFetch( `clients/${ clientId }/overview` ),
			apiFetch( `clients/${ clientId }/qb/invoices` ).catch( () => ( { connected: false, invoices: [] } ) ),
			isAgency
				? apiFetch( `clients/${ clientId }/qb/payments` ).catch( () => ( { payments: [] } ) )
				: Promise.resolve( { payments: [] } ),
		] ).then( ( [ overview, qbInv, qbPay ] ) => {
			if ( overview.client ) setClientName( overview.client.name );
			setData( {
				connected: qbInv.connected,
				invoices:  qbInv.invoices  || [],
				payments:  qbPay.payments  || [],
				qbUrl:     overview.client?.quickbooks_url || '',
			} );
		} ).catch( err => toast( err.message, 'error' ) )
			.finally( () => setLoading( false ) );
	}, [ clientId, isAgency ] );

	useEffect( () => { reload(); }, [ reload ] );

	if ( loading ) return <PageLoading />;

	const { connected, invoices, payments, qbUrl } = data;

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<h1>Invoices</h1>
			</div>
			<ClientTabBar clientId={ clientId } />

			{ ! connected && (
				<div className="duo-card duo-card--full" style={ { textAlign: 'center', padding: '2.5rem 1.5rem', marginBottom: '1.5rem' } }>
					<span style={ { fontSize: '3rem', display: 'block', marginBottom: '1rem' } }>📊</span>
					<h2 style={ { marginBottom: '0.5rem', fontWeight: 700 } }>QuickBooks not connected</h2>
					{ qbUrl ? (
						<>
							<p className="duo-meta" style={ { maxWidth: '420px', margin: '0 auto 1.5rem' } }>
								You can view your invoices directly in QuickBooks.
							</p>
							<a href={ qbUrl } target="_blank" rel="noopener noreferrer" className="duo-btn duo-btn--primary">
								Open QuickBooks ↗
							</a>
						</>
					) : (
						<p className="duo-meta" style={ { maxWidth: '420px', margin: '0 auto' } }>
							{ isAgency
								? 'Connect QuickBooks in Settings → Duo Portal to manage invoices here.'
								: 'Contact your account manager for billing questions.' }
						</p>
					) }
				</div>
			) }

			{ connected && (
				<>
					{ /* Payments summary */ }
					{ payments.length > 0 && (
						<div className="duo-stat-row" style={ { marginBottom: '1.5rem' } }>
							{ [ ...new Map( payments.map( p => [
								p.TotalAmt >= 0 ? 'Collected' : 'Refunded',
								p.TotalAmt,
							] ) ).entries() ].length > 0 && (
								<div className="duo-stat-pill">
									<span className="duo-stat-value">
										{ fmtCurrency( payments.reduce( ( s, p ) => s + ( p.TotalAmt || 0 ), 0 ) ) }
									</span>
									<span className="duo-stat-label">Total Received</span>
								</div>
							) }
							<div className="duo-stat-pill">
								<span className="duo-stat-value">{ payments.length }</span>
								<span className="duo-stat-label">Payments</span>
							</div>
						</div>
					) }

					{ /* New invoice form (agency only) */ }
					{ isAgency && showForm && (
						<NewInvoiceForm
							clientId={ clientId }
							onSaved={ () => { setShowForm( false ); toast( 'Invoice created in QuickBooks.' ); reload(); } }
							onCancel={ () => setShowForm( false ) }
						/>
					) }

					{ isAgency && ! showForm && (
						<div style={ { marginBottom: '1rem' } }>
							<button className="duo-btn duo-btn--primary" onClick={ () => setShowForm( true ) }>
								+ New Invoice
							</button>
						</div>
					) }

					{ invoices.length === 0 ? (
						<div className="duo-card duo-card--full">
							<div className="duo-empty">
								<span className="duo-empty-icon">🧾</span>
								<p>No invoices yet.</p>
							</div>
						</div>
					) : (
						<div className="duo-card duo-card--full">
							<ul className="duo-list">
								{ invoices.map( inv => (
									<InvoiceRow
										key={ inv.Id }
										inv={ inv }
										isAgency={ isAgency }
										onSent={ reload }
										onVoided={ reload }
									/>
								) ) }
							</ul>
						</div>
					) }
				</>
			) }
		</div>
	);
}

function InvoiceRow( { inv, isAgency, onSent, onVoided } ) {
	const toast        = useToast();
	const [ busy, setBusy ] = useState( false );
	const status   = inv.Balance === 0 ? 'Paid' : ( inv.EmailStatus === 'EmailSent' ? 'Sent' : 'Draft' );
	const amount   = inv.TotalAmt || 0;
	const balance  = inv.Balance  || 0;
	const docNum   = inv.DocNumber || inv.Id;
	const dueDate  = inv.DueDate  || '';
	const txnDate  = inv.TxnDate  || '';
	const lineDesc = ( inv.Line || [] )
		.filter( l => l.DetailType === 'SalesItemLineDetail' )
		.map( l => l.Description || '' )
		.filter( Boolean )
		.join( ', ' );

	async function handleSend() {
		const email = window.prompt( 'Send invoice to email:' );
		if ( ! email ) return;
		setBusy( true );
		try {
			await apiPost( `qb/invoices/${ inv.Id }/send`, { email } );
			toast( 'Invoice sent via QuickBooks.' );
			onSent();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally { setBusy( false ); }
	}

	async function handleVoid() {
		if ( ! window.confirm( `Void invoice #${ docNum }?` ) ) return;
		setBusy( true );
		try {
			await apiPost( `qb/invoices/${ inv.Id }/void`, {} );
			toast( 'Invoice voided.' );
			onVoided();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally { setBusy( false ); }
	}

	return (
		<li className="duo-list-item">
			<div className="duo-list-row">
				<div>
					<span className="duo-item-title">Invoice #{ docNum }</span>
					{ lineDesc && <p className="duo-meta" style={ { marginTop: 2 } }>{ lineDesc }</p> }
				</div>
				<div style={ { display: 'flex', alignItems: 'center', gap: '0.5rem' } }>
					<span className={ `duo-badge ${ STATUS_CLS[ status ] || '' }` }>{ status }</span>
					<span className="duo-meta" style={ { fontWeight: 600 } }>{ fmtCurrency( amount ) }</span>
				</div>
			</div>
			<p className="duo-meta">
				{ txnDate && `Issued ${ fmtDate( txnDate ) }` }
				{ dueDate && ` · Due ${ fmtDate( dueDate ) }` }
				{ balance > 0 && status !== 'Voided' && ` · Balance ${ fmtCurrency( balance ) }` }
			</p>
			{ isAgency && status !== 'Voided' && (
				<div className="duo-action-row">
					{ status === 'Draft' && (
						<button className="duo-btn duo-btn--sm duo-btn--primary" onClick={ handleSend } disabled={ busy }>
							{ busy ? '…' : '📧 Send to client' }
						</button>
					) }
					<button className="duo-btn duo-btn--sm duo-btn--danger" onClick={ handleVoid } disabled={ busy }>
						{ busy ? '…' : 'Void' }
					</button>
				</div>
			) }
		</li>
	);
}

function NewInvoiceForm( { clientId, onSaved, onCancel } ) {
	const toast  = useToast();
	const [ dueDate, setDueDate ] = useState( '' );
	const [ memo, setMemo ]       = useState( '' );
	const [ lines, setLines ]     = useState( [ { description: '', amount: '', qty: 1 } ] );
	const [ saving, setSaving ]   = useState( false );

	function addLine() {
		setLines( l => [ ...l, { description: '', amount: '', qty: 1 } ] );
	}
	function removeLine( idx ) {
		setLines( l => l.filter( ( _, i ) => i !== idx ) );
	}
	function updateLine( idx, field, value ) {
		setLines( l => l.map( ( item, i ) => i === idx ? { ...item, [ field ]: value } : item ) );
	}

	const total = lines.reduce( ( s, l ) => s + ( parseFloat( l.amount ) * parseInt( l.qty, 10 ) || 0 ), 0 );

	async function handleSubmit( e ) {
		e.preventDefault();
		const items = lines
			.filter( l => l.description.trim() && parseFloat( l.amount ) > 0 )
			.map( l => ( { description: l.description.trim(), amount: parseFloat( l.amount ), qty: parseInt( l.qty, 10 ) || 1 } ) );
		if ( ! items.length ) return;
		setSaving( true );
		try {
			await apiPost( `clients/${ clientId }/qb/invoices`, { due_date: dueDate, memo, line_items: items } );
			onSaved();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally { setSaving( false ); }
	}

	return (
		<div className="duo-card duo-card--full" style={ { marginBottom: '1.5rem', animation: 'duo-scale-in 150ms var(--ease-spring) both' } }>
			<h3 className="duo-card-title" style={ { marginTop: 0 } }>New Invoice (QuickBooks)</h3>
			<form onSubmit={ handleSubmit } style={ { display: 'flex', flexDirection: 'column', gap: '0.75rem' } }>
				<div style={ { display: 'flex', gap: '0.75rem', flexWrap: 'wrap' } }>
					<div style={ { flex: 1, minWidth: '160px' } }>
						<label className="duo-label">Due date</label>
						<input className="duo-input duo-input--full" type="date" value={ dueDate } onChange={ e => setDueDate( e.target.value ) } />
					</div>
					<div style={ { flex: 2, minWidth: '240px' } }>
						<label className="duo-label">Memo (client-facing)</label>
						<input className="duo-input duo-input--full" type="text" placeholder="e.g. Website project — Phase 1" value={ memo } onChange={ e => setMemo( e.target.value ) } />
					</div>
				</div>

				<div>
					<label className="duo-label">Line items</label>
					{ lines.map( ( line, idx ) => (
						<div key={ idx } style={ { display: 'flex', gap: '0.5rem', marginBottom: '0.375rem', alignItems: 'center' } }>
							<input
								className="duo-input"
								style={ { flex: 3 } }
								type="text"
								placeholder="Description"
								value={ line.description }
								onChange={ e => updateLine( idx, 'description', e.target.value ) }
							/>
							<input
								className="duo-input"
								style={ { flex: 1, minWidth: '80px' } }
								type="number"
								min="0"
								step="0.01"
								placeholder="Amount"
								value={ line.amount }
								onChange={ e => updateLine( idx, 'amount', e.target.value ) }
							/>
							<input
								className="duo-input"
								style={ { width: '60px' } }
								type="number"
								min="1"
								placeholder="Qty"
								value={ line.qty }
								onChange={ e => updateLine( idx, 'qty', e.target.value ) }
							/>
							{ lines.length > 1 && (
								<button type="button" className="duo-btn duo-btn--sm duo-btn--ghost" onClick={ () => removeLine( idx ) }>✕</button>
							) }
						</div>
					) ) }
					<button type="button" className="duo-btn duo-btn--sm duo-btn--ghost" onClick={ addLine }>+ Add line</button>
				</div>

				<div style={ { display: 'flex', justifyContent: 'space-between', alignItems: 'center' } }>
					<span className="duo-meta" style={ { fontWeight: 600 } }>Total: { new Intl.NumberFormat( 'en-US', { style: 'currency', currency: 'USD' } ).format( total ) }</span>
				</div>

				<div className="duo-action-row">
					<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! lines.some( l => l.description.trim() && parseFloat( l.amount ) > 0 ) }>
						{ saving ? 'Creating…' : 'Create in QuickBooks' }
					</button>
					<button className="duo-btn duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
				</div>
			</form>
		</div>
	);
}
