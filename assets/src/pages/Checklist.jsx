import { useState, useEffect, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPost, apiPatch, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ClientTabBar from '../components/ClientTabBar';
import { DndContext, closestCenter, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { SortableContext, useSortable, verticalListSortingStrategy, arrayMove } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

const TYPE_LABELS = { asset: 'Asset', access: 'Access', approval: 'Approval', custom: 'Custom' };
const TYPE_ICONS  = { asset: '📁', access: '🔑', approval: '✅', custom: '📋' };

function SortableChecklistRow( { item, onSubmit } ) {
	const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable( { id: item.id } );
	const style = {
		transform: CSS.Transform.toString( transform ),
		transition,
		opacity: isDragging ? 0.4 : 1,
	};
	return (
		<tr ref={ setNodeRef } style={ style }>
			<td style={ { paddingLeft: '1.125rem', width: '28px', cursor: 'grab' } } { ...attributes } { ...listeners }>
				<span className="duo-drag-handle" title="Drag to reorder">⠿</span>
			</td>
			<td style={ { paddingLeft: '0.5rem', width: '28px' } }>{ TYPE_ICONS[ item.type ] ?? '📋' }</td>
			<td>
				<span className="duo-checklist-title">{ item.title }</span>
				{ item.description && <p className="duo-meta">{ item.description }</p> }
			</td>
			<td><span className="duo-badge duo-badge--type">{ TYPE_LABELS[ item.type ] ?? item.type }</span></td>
			<td style={ { paddingRight: '1.125rem', textAlign: 'right' } }>
				<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => onSubmit( item.id ) }>Submit</button>
			</td>
		</tr>
	);
}

export default function Checklist() {
	const { clientId } = useParams();
	const [ items, setItems ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ showForm, setShowForm ] = useState( false );
	const [ rejectId, setRejectId ] = useState( null );
	const [ rejectNotes, setRejectNotes ] = useState( '' );
	const base = getBasePath();
	const isAgency = useIsAgency();
	const toast = useToast();
	const sensors = useSensors( useSensor( PointerSensor, { activationConstraint: { distance: 5 } } ) );

	const reload = useCallback( () => {
		apiFetch( `clients/${ clientId }/checklist` )
			.then( setItems )
			.catch( () => toast( 'Failed to load checklist.', 'error' ) )
			.finally( () => setLoading( false ) );
	}, [ clientId, toast ] );

	async function handleDragEnd( event ) {
		const { active, over } = event;
		if ( ! over || active.id === over.id ) return;
		const pending = items.filter( i => i.status === 'pending' );
		const others  = items.filter( i => i.status !== 'pending' );
		const oldIdx  = pending.findIndex( i => i.id === active.id );
		const newIdx  = pending.findIndex( i => i.id === over.id );
		const reordered = arrayMove( pending, oldIdx, newIdx );
		setItems( [ ...reordered, ...others ] );
		try {
			await apiPatch( `clients/${ clientId }/checklist/reorder`, { ids: reordered.map( i => i.id ) } );
		} catch {
			toast( 'Failed to save order.', 'error' );
			reload();
		}
	}

	useEffect( () => { reload(); }, [ reload ] );

	async function handleSubmit( itemId ) {
		try {
			await apiPost( `checklist/${ itemId }/submit` );
			toast( 'Item submitted for review.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleApprove( itemId ) {
		try {
			await apiPost( `checklist/${ itemId }/approve` );
			toast( 'Item approved.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleReject( itemId, notes ) {
		try {
			await apiPost( `checklist/${ itemId }/reject`, notes ? { notes } : undefined );
			toast( 'Sent back to client for revision.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleAddItem( formData ) {
		try {
			await apiPost( `clients/${ clientId }/checklist`, formData );
			setShowForm( false );
			toast( 'Checklist item added.' );
			reload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	if ( loading ) return <PageLoading />;

	const approved = items.filter( ( i ) => i.status === 'approved' ).length;
	const pct = items.length ? Math.round( ( approved / items.length ) * 100 ) : 0;

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<h1>Checklist</h1>
			</div>
			<ClientTabBar clientId={ clientId } />

			{/* Progress */}
			<div className="duo-card" style={ { marginBottom: '1.25rem', padding: '1.125rem 1.375rem' } }>
				<div style={ { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.75rem' } }>
					<span style={ { fontWeight: 600, fontSize: '0.9375rem' } }>
						{ approved === items.length && items.length > 0 ? '🎉 All complete!' : `${ pct }% complete` }
					</span>
					<span className="duo-meta">{ approved } of { items.length } items</span>
				</div>
				<div className="duo-progress-row">
					<div className="duo-progress-bar">
						<div className="duo-progress-fill" style={ { width: `${ pct }%` } } />
					</div>
				</div>
			</div>

			{/* Items by status group */}
			{/* Items by status group */}
			{ [ 'pending', 'requested', 'submitted', 'approved' ].map( ( statusGroup ) => {
				const group = items.filter( ( i ) => i.status === statusGroup );
				if ( group.length === 0 ) return null;
				const isPending = statusGroup === 'pending';

				return (
					<div key={ statusGroup } style={ { marginBottom: '1rem' } }>
						<p style={ { fontSize: '0.75rem', fontWeight: 600, textTransform: 'uppercase', letterSpacing: '0.06em', color: 'var(--text-muted)', marginBottom: '0.5rem' } }>
							{ { pending: 'To Do', requested: 'Sent Back — Needs Revision', submitted: 'Submitted', approved: 'Approved' }[ statusGroup ] } ({ group.length })
						</p>
						<div className="duo-card" style={ { padding: 0, overflow: 'hidden' } }>
							{ isPending && isAgency ? (
								<DndContext sensors={ sensors } collisionDetection={ closestCenter } onDragEnd={ handleDragEnd }>
									<SortableContext items={ group.map( i => i.id ) } strategy={ verticalListSortingStrategy }>
										<table className="duo-table">
											<tbody>
												{ group.map( item => (
													<SortableChecklistRow key={ item.id } item={ item } onSubmit={ handleSubmit } />
												) ) }
											</tbody>
										</table>
									</SortableContext>
								</DndContext>
							) : (
								<table className="duo-table">
									<tbody>
										{ group.map( ( item, i ) => (
											<tr key={ item.id } style={ { animation: `duo-fade-in-up 220ms var(--ease-out) ${ i * 40 }ms both` } }>
												<td style={ { paddingLeft: '1.125rem', width: '36px' } }>
													{ TYPE_ICONS[ item.type ] ?? '📋' }
												</td>
												<td>
													<span className="duo-checklist-title">{ item.title }</span>
													{ item.description && <p className="duo-meta">{ item.description }</p> }
												</td>
												<td>
													<span className="duo-badge duo-badge--type">{ TYPE_LABELS[ item.type ] ?? item.type }</span>
												</td>
												<td style={ { paddingRight: '1.125rem', textAlign: 'right' } }>
													{ ( item.status === 'pending' || item.status === 'requested' ) && (
														<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => handleSubmit( item.id ) }>Submit</button>
													) }
													{ item.status === 'submitted' && isAgency && (
														rejectId === item.id ? (
															<div style={ { display: 'flex', flexDirection: 'column', gap: '0.375rem', alignItems: 'flex-end' } }>
																<textarea
																	className="duo-input"
																	rows={ 2 }
																	placeholder="Reason for sending back (optional)…"
																	style={ { fontSize: '0.8125rem', minWidth: '220px' } }
																	value={ rejectNotes }
																	onChange={ e => setRejectNotes( e.target.value ) }
																	autoFocus
																/>
																<div style={ { display: 'flex', gap: '0.375rem' } }>
																	<button className="duo-btn duo-btn--sm duo-btn--danger-solid" onClick={ () => { handleReject( item.id, rejectNotes ); setRejectId( null ); setRejectNotes( '' ); } }>Send back</button>
																	<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => { setRejectId( null ); setRejectNotes( '' ); } }>Cancel</button>
																</div>
															</div>
														) : (
															<div style={ { display: 'flex', gap: '0.375rem', justifyContent: 'flex-end' } }>
																<button className="duo-btn duo-btn--sm duo-btn--green" onClick={ () => handleApprove( item.id ) }>✓ Approve</button>
																<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setRejectId( item.id ) }>↩ Send back</button>
															</div>
														)
													) }
													{ item.status === 'submitted' && ! isAgency && (
														<span className="duo-meta">Awaiting review</span>
													) }
													{ item.status === 'approved' && (
														<span className="duo-meta duo-meta--success">✓ Done</span>
													) }
												</td>
											</tr>
										) ) }
									</tbody>
								</table>
							) }
						</div>
					</div>
				);
			} ) }

			{ items.length === 0 && (
				<div className="duo-card" style={ { padding: '3rem', textAlign: 'center' } }>
					<span style={ { fontSize: '2.5rem', display: 'block', marginBottom: '0.75rem' } }>📋</span>
					<p className="duo-placeholder">No checklist items yet.</p>
				</div>
			) }

			{ isAgency && (
				<div style={ { marginTop: '1.25rem' } }>
					{ showForm ? (
						<AddItemForm onSubmit={ handleAddItem } onCancel={ () => setShowForm( false ) } />
					) : (
						<button className="duo-btn duo-btn--outline" onClick={ () => setShowForm( true ) }>
							+ Add item
						</button>
					) }
				</div>
			) }
		</div>
	);
}

function AddItemForm( { onSubmit, onCancel } ) {
	const [ title, setTitle ] = useState( '' );
	const [ type, setType ] = useState( 'custom' );
	const [ saving, setSaving ] = useState( false );

	async function handleFormSubmit( e ) {
		e.preventDefault();
		if ( ! title.trim() ) return;
		setSaving( true );
		await onSubmit( { title: title.trim(), type } );
		setSaving( false );
	}

	return (
		<div className="duo-card" style={ { animation: 'duo-scale-in 180ms var(--ease-spring) both' } }>
			<h3 className="duo-card-title">Add checklist item</h3>
			<form className="duo-inline-form" onSubmit={ handleFormSubmit }>
				<input
					className="duo-input"
					type="text"
					placeholder="Item title…"
					value={ title }
					onChange={ ( e ) => setTitle( e.target.value ) }
					autoFocus
					style={ { flex: 1 } }
				/>
				<select className="duo-input duo-input--select" value={ type } onChange={ ( e ) => setType( e.target.value ) }>
					<option value="custom">📋 Custom</option>
					<option value="asset">📁 Asset</option>
					<option value="access">🔑 Access</option>
					<option value="approval">✅ Approval</option>
				</select>
				<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! title.trim() }>
					{ saving ? 'Adding…' : 'Add' }
				</button>
				<button className="duo-btn duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
			</form>
		</div>
	);
}
