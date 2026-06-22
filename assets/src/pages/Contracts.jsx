import { useState, useEffect, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPost, apiPatch, apiDelete, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ClientTabBar from '../components/ClientTabBar';

const STATUS_OPTIONS = [
	{ value: 'draft',   label: 'Draft' },
	{ value: 'sent',    label: 'Sent' },
	{ value: 'signed',  label: 'Signed' },
	{ value: 'expired', label: 'Expired' },
];

const STATUS_CLS = {
	draft:   'duo-badge--inactive',
	sent:    'duo-badge--warning',
	signed:  'duo-badge--active',
	expired: 'duo-badge--danger',
};

export default function Contracts() {
	const { clientId }              = useParams();
	const [ contracts, setContracts ] = useState( null );
	const [ clientName, setClientName ] = useState( '' );
	const [ loading, setLoading ]   = useState( true );
	const [ showForm, setShowForm ] = useState( false );
	const [ editId, setEditId ]     = useState( null );
	const [ confirmDeleteId, setConfirmDeleteId ] = useState( null );
	const [ signingId, setSigningId ]             = useState( null );
	const base     = getBasePath();
	const isAgency = useIsAgency();
	const toast    = useToast();

	const reload = useCallback( () => {
		Promise.all( [
			apiFetch( `clients/${ clientId }/contracts` ),
			apiFetch( `clients/${ clientId }/overview` ).catch( () => null ),
		] ).then( ( [ list, overview ] ) => {
			setContracts( list );
			if ( overview ) setClientName( overview.client.name );
		} ).catch( err => toast( err.message, 'error' ) )
			.finally( () => setLoading( false ) );
	}, [ clientId ] );

	useEffect( () => { reload(); }, [ reload ] );

	if ( loading ) return <PageLoading />;

	async function handleDelete( id ) {
		try {
			await apiDelete( `contracts/${ id }` );
			setConfirmDeleteId( null );
			toast( 'Contract deleted.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleStatusChange( id, status ) {
		try {
			await apiPatch( `contracts/${ id }`, { status } );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<h1>Contracts</h1>
			</div>
			<ClientTabBar clientId={ clientId } />

			{ isAgency && ! showForm && (
				<div style={ { marginBottom: '1rem' } }>
					<button className="duo-btn duo-btn--primary" onClick={ () => { setShowForm( true ); setEditId( null ); } }>
						+ New contract
					</button>
				</div>
			) }

			{ isAgency && showForm && (
				<ContractForm
					onSave={ async ( data ) => {
						try {
							await apiPost( `clients/${ clientId }/contracts`, data );
							setShowForm( false );
							toast( 'Contract added.' );
							reload();
						} catch ( err ) {
							toast( err.message, 'error' );
						}
					} }
					onCancel={ () => setShowForm( false ) }
				/>
			) }

			{ contracts === null || contracts.length === 0 ? (
				<div className="duo-card duo-card--full">
					<div className="duo-empty">
						<span className="duo-empty-icon">📄</span>
						<p>No contracts yet.{ isAgency ? ' Add one above.' : '' }</p>
					</div>
				</div>
			) : (
				<div className="duo-card duo-card--full">
					<ul className="duo-list">
						{ contracts.map( ( c ) => (
							<li key={ c.id } className="duo-list-item">
								{ editId === c.id ? (
									<ContractForm
										initial={ c }
										onSave={ async ( data ) => {
											try {
												await apiPatch( `contracts/${ c.id }`, data );
												setEditId( null );
												toast( 'Contract updated.' );
												reload();
											} catch ( err ) {
												toast( err.message, 'error' );
											}
										} }
										onCancel={ () => setEditId( null ) }
									/>
								) : confirmDeleteId === c.id ? (
									<div className="duo-confirm-delete">
										<span className="duo-meta">Delete &ldquo;{ c.title }&rdquo;?</span>
										<div className="duo-action-row">
											<button className="duo-btn duo-btn--sm duo-btn--danger-solid" onClick={ () => handleDelete( c.id ) }>
												Yes, delete
											</button>
											<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setConfirmDeleteId( null ) }>
												Cancel
											</button>
										</div>
									</div>
								) : (
									<>
										<div className="duo-list-row">
											<span className="duo-item-title">
												{ c.file_url ? (
													<a href={ c.file_url } target="_blank" rel="noreferrer" className="duo-link">
														{ c.title } ↗
													</a>
												) : c.title }
											</span>
											{ isAgency ? (
												<select
													className="duo-input duo-input--select duo-input--xs"
													value={ c.status }
													onChange={ e => handleStatusChange( c.id, e.target.value ) }
												>
													{ STATUS_OPTIONS.map( s => (
														<option key={ s.value } value={ s.value }>{ s.label }</option>
													) ) }
												</select>
											) : (
												<span className={ `duo-badge ${ STATUS_CLS[ c.status ] || '' }` }>{ c.status }</span>
											) }
										</div>
										{ c.signed_date && (
											<p className="duo-meta">Signed { new Date( c.signed_date ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } ) }</p>
										) }
										{ c.notes && <p className="duo-meta" style={ { fontStyle: 'italic' } }>{ c.notes }</p> }
										{ c.signed_by_name && (
											<p className="duo-meta" style={ { color: 'var(--success)', marginTop: '0.25rem' } }>
												✍ Signed by { c.signed_by_name } ({ c.signed_by_email }){ c.signed_at ? ` on ${ new Date( c.signed_at ).toLocaleDateString() }` : '' }
											</p>
										) }
										{ ! isAgency && c.status === 'sent' && ! c.signed_by_name && (
											<button className="duo-btn duo-btn--sm duo-btn--primary" style={ { marginTop: '0.5rem' } } onClick={ () => setSigningId( c.id ) }>
												✍ Sign this contract
											</button>
										) }
										{ isAgency && (
											<div className="duo-action-row">
												<button
													className="duo-btn duo-btn--sm duo-btn--outline"
													onClick={ () => { setEditId( c.id ); setConfirmDeleteId( null ); } }
												>
													Edit
												</button>
												<button
													className="duo-btn duo-btn--sm duo-btn--danger"
													onClick={ () => { setConfirmDeleteId( c.id ); setEditId( null ); } }
												>
													Delete
												</button>
											</div>
										) }
									</>
								) }
							</li>
						) ) }
					</ul>
				</div>
			) }

			{ signingId && (
				<SigningModal
					contract={ contracts.find( c => c.id === signingId ) }
					onSigned={ () => { setSigningId( null ); toast( 'Contract signed!' ); reload(); } }
					onClose={ () => setSigningId( null ) }
				/>
			) }
		</div>
	);
}

function SigningModal( { contract, onSigned, onClose } ) {
	const [ name, setName ]   = useState( '' );
	const [ email, setEmail ] = useState( '' );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ]   = useState( '' );

	if ( ! contract ) return null;

	async function handleSign( e ) {
		e.preventDefault();
		if ( ! name.trim() || ! email.trim() ) return;
		setSaving( true );
		setError( '' );
		try {
			const { restUrl, nonce } = window.duoPortal || {};
			const res = await fetch( restUrl + `contracts/${ contract.id }/sign`, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
				body: JSON.stringify( { token: contract.signature_token, name: name.trim(), email: email.trim() } ),
			} );
			if ( ! res.ok ) {
				const d = await res.json().catch( () => ( {} ) );
				throw new Error( d.message || 'Failed to sign.' );
			}
			onSigned();
		} catch ( err ) {
			setError( err.message );
		} finally {
			setSaving( false );
		}
	}

	return (
		<div className="duo-tour-overlay" role="dialog" aria-modal="true">
			<div className="duo-signing-modal">
				<div className="duo-signing-header">
					<h2>Sign: { contract.title }</h2>
					<button className="duo-banner-close" onClick={ onClose } aria-label="Close">&times;</button>
				</div>
				{ contract.file_url && (
					<p style={ { marginBottom: '1rem' } }>
						<a href={ contract.file_url } target="_blank" rel="noopener noreferrer" className="duo-link">
							Review document ↗
						</a>
					</p>
				) }
				{ contract.notes && <p className="duo-meta" style={ { marginBottom: '1rem', fontStyle: 'italic' } }>{ contract.notes }</p> }
				<form onSubmit={ handleSign } style={ { display: 'flex', flexDirection: 'column', gap: '0.75rem' } }>
					<div>
						<label className="duo-label">Full legal name *</label>
						<input className="duo-input duo-input--full" type="text" value={ name } onChange={ e => setName( e.target.value ) } placeholder="Your full name" autoFocus required />
					</div>
					<div>
						<label className="duo-label">Email address *</label>
						<input className="duo-input duo-input--full" type="email" value={ email } onChange={ e => setEmail( e.target.value ) } placeholder="your@email.com" required />
					</div>
					{ error && <p style={ { color: '#ef4444', fontSize: '0.875rem' } }>{ error }</p> }
					<p className="duo-meta" style={ { fontStyle: 'italic', marginTop: '0.25rem' } }>
						By clicking "Sign", you agree to the terms of this document and provide your electronic signature.
					</p>
					<div className="duo-card-row">
						<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! name.trim() || ! email.trim() }>
							{ saving ? 'Signing…' : '✍ Sign document' }
						</button>
						<button className="duo-btn duo-btn--ghost" type="button" onClick={ onClose }>Cancel</button>
					</div>
				</form>
			</div>
		</div>
	);
}

function ContractForm( { initial = null, onSave, onCancel } ) {
	const [ title, setTitle ]       = useState( initial?.title || '' );
	const [ status, setStatus ]     = useState( initial?.status || 'draft' );
	const [ signedDate, setSignedDate ] = useState( initial?.signed_date || '' );
	const [ fileUrl, setFileUrl ]   = useState( initial?.file_url || '' );
	const [ notes, setNotes ]       = useState( initial?.notes || '' );
	const [ saving, setSaving ]     = useState( false );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! title.trim() ) return;
		setSaving( true );
		await onSave( {
			title:       title.trim(),
			status,
			signed_date: signedDate || null,
			file_url:    fileUrl.trim() || null,
			notes:       notes.trim() || null,
		} );
		setSaving( false );
	}

	return (
		<div className="duo-card duo-card--full" style={ { marginBottom: '1rem', animation: 'duo-scale-in 150ms var(--ease-spring) both' } }>
			<h3 className="duo-card-title" style={ { marginTop: 0 } }>{ initial ? 'Edit Contract' : 'New Contract' }</h3>
			<form onSubmit={ handleSubmit } style={ { display: 'flex', flexDirection: 'column', gap: '0.625rem' } }>
				<div>
					<label className="duo-label">Title *</label>
					<input
						className="duo-input duo-input--full"
						type="text"
						placeholder="e.g. Website Design Agreement"
						value={ title }
						onChange={ e => setTitle( e.target.value ) }
						autoFocus
					/>
				</div>
				<div style={ { display: 'flex', gap: '0.5rem', flexWrap: 'wrap' } }>
					<div style={ { flex: 1, minWidth: '140px' } }>
						<label className="duo-label">Status</label>
						<select className="duo-input duo-input--select duo-input--full" value={ status } onChange={ e => setStatus( e.target.value ) }>
							{ STATUS_OPTIONS.map( s => <option key={ s.value } value={ s.value }>{ s.label }</option> ) }
						</select>
					</div>
					<div style={ { flex: 1, minWidth: '140px' } }>
						<label className="duo-label">Signed date</label>
						<input className="duo-input duo-input--full" type="date" value={ signedDate } onChange={ e => setSignedDate( e.target.value ) } />
					</div>
				</div>
				<div>
					<label className="duo-label">File URL (PDF / DocuSign link)</label>
					<input
						className="duo-input duo-input--full"
						type="url"
						placeholder="https://…"
						value={ fileUrl }
						onChange={ e => setFileUrl( e.target.value ) }
					/>
				</div>
				<div>
					<label className="duo-label">Notes</label>
					<textarea
						className="duo-input duo-input--full"
						rows="2"
						placeholder="Internal notes…"
						value={ notes }
						onChange={ e => setNotes( e.target.value ) }
					/>
				</div>
				<div className="duo-action-row">
					<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! title.trim() }>
						{ saving ? 'Saving…' : initial ? 'Save changes' : 'Add contract' }
					</button>
					<button className="duo-btn duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
				</div>
			</form>
		</div>
	);
}
