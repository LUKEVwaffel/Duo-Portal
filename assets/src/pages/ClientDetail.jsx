import { useState, useEffect, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPost, apiPatch, apiDelete, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import FileUploader from '../components/FileUploader';
import ActivityFeed from '../components/ActivityFeed';
import ClientTabBar from '../components/ClientTabBar';
import {
	DndContext, closestCenter, PointerSensor, useSensor, useSensors,
} from '@dnd-kit/core';
import {
	SortableContext, useSortable, verticalListSortingStrategy, arrayMove,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

const MILESTONE_STATUSES = [
	{ value: 'not_started',       label: 'Not Started' },
	{ value: 'in_progress',       label: 'In Progress' },
	{ value: 'waiting_on_client', label: 'Waiting on Client' },
	{ value: 'completed',         label: 'Completed' },
];

export default function ClientDetail() {
	const { clientId } = useParams();
	const [ data, setData ]         = useState( null );
	const [ loading, setLoading ]   = useState( true );
	const [ error, setError ]       = useState( null );
	const [ actionMsg, setActionMsg ] = useState( null );
	const [ actionIsWarn, setActionIsWarn ] = useState( false );
	const [ files, setFiles ]               = useState( [] );
	const [ generalFiles, setGeneralFiles ] = useState( [] );
	const [ activeProjectId, setActiveProjectId ] = useState( null );
	const base     = getBasePath();
	const isAgency = useIsAgency();
	const toast    = useToast();

	const reload = useCallback( () => {
		apiFetch( `clients/${ clientId }/overview` )
			.then( setData )
			.catch( ( err ) => setError( err.message ) )
			.finally( () => setLoading( false ) );
	}, [ clientId ] );

	const reloadFiles = useCallback( () => {
		apiFetch( `clients/${ clientId }/files?context=onboarding` )
			.then( setFiles )
			.catch( () => {} );
		apiFetch( `clients/${ clientId }/files?context=general` )
			.then( setGeneralFiles )
			.catch( () => {} );
	}, [ clientId ] );

	useEffect( () => { reloadFiles(); }, [ reloadFiles ] );

	useEffect( () => { reload(); }, [ reload ] );

	if ( loading ) return <PageLoading />;
	if ( error )   return <p className="duo-error duo-error--page">{ error }</p>;
	if ( ! data )  return <p className="duo-error duo-error--page">Client not found.</p>;

	const { client, milestones: allMilestones, deliverables: allDeliverables, messages, checklist_approved, checklist_total, checklist, phases, contracts, activity = [], projects = [] } = data;
	const milestones   = activeProjectId ? allMilestones.filter( m => m.project_id === activeProjectId ) : allMilestones;
	const deliverables = activeProjectId ? allDeliverables.filter( d => d.project_id === activeProjectId ) : allDeliverables;
	const pendingItems = checklist.filter( ( i ) => i.status !== 'approved' ).slice( 0, 3 );
	const pct = checklist_total ? Math.round( ( checklist_approved / checklist_total ) * 100 ) : 0;

	async function nudgeChecklist( itemId ) {
		try {
			await apiPost( `clients/${ clientId }/nudge`, { type: 'checklist', item_id: itemId } );
			toast( 'Reminder sent to the client.' );
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	function showBanner( msg, warn = false ) {
		setActionMsg( msg );
		setActionIsWarn( warn );
	}

	async function handleDeliverableAction( id, action, notes = null ) {
		setActionMsg( null );
		try {
			const result = await apiPost( `deliverables/${ id }/${ action }`, notes ? { notes } : undefined );
			if ( result.overLimit ) {
				showBanner( 'Revision limit exceeded — additional revisions may be billed.', true );
			} else {
				toast( action === 'approve' ? 'Deliverable approved.' : 'Changes requested.' );
			}
			reload();
		} catch ( err ) {
			toast( `Error: ${ err.message }`, 'error' );
		}
	}

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<div className="duo-page-header__row">
					<h1>{ client.name }</h1>
					<span className={ `duo-badge duo-badge--${ client.status }` }>{ client.status }</span>
					{ client.business_name && (
						<span className="duo-page-header__sub">{ client.business_name }</span>
					) }
				</div>
			</div>

			<ClientTabBar clientId={ clientId } />

			{ actionMsg && (
				<div className={ `duo-banner duo-banner--${ actionIsWarn ? 'warn' : 'success' }` }>
					{ actionMsg }
					<button className="duo-banner-close" onClick={ () => setActionMsg( null ) }>&times;</button>
				</div>
			) }

			{/* Billing status bar */}
			<BillingPanel client={ client } isAgency={ isAgency } toast={ toast } onReload={ reload } />

			{/* Notification preferences (agency only) */}
			{ isAgency && <NotificationPrefs client={ client } toast={ toast } onReload={ reload } /> }


			{/* Projects switcher */}
			<ProjectSwitcher
				projects={ projects }
				activeId={ activeProjectId }
				onSelect={ setActiveProjectId }
				isAgency={ isAgency }
				clientId={ clientId }
				onCreated={ reload }
				toast={ toast }
			/>
			{/* Onboarding progress */}
			<div className="duo-card duo-card--full" style={ { marginBottom: '1.25rem' } }>
				<div className="duo-card-row" style={ { marginBottom: '1rem' } }>
					<div>
						<h3 className="duo-card-title" style={ { margin: 0, marginBottom: '0.25rem' } }>Onboarding Progress</h3>
						<span className="duo-meta">{ pct }% complete &mdash; { checklist_approved } of { checklist_total } items</span>
					</div>
					<Link to={ `${ base }/clients/${ clientId }/checklist` } className="duo-btn duo-btn--outline duo-btn--sm">
						View Checklist →
					</Link>
				</div>
				<div className="duo-progress-row" style={ { marginBottom: pendingItems.length ? '1rem' : 0 } }>
					<div className="duo-progress-bar">
						<div className="duo-progress-fill" style={ { width: `${ pct }%` } } />
					</div>
					<span className="duo-meta" style={ { flexShrink: 0 } }>{ pct }%</span>
				</div>
				{ checklist_approved === checklist_total && checklist_total > 0 ? (
					<p className="duo-meta duo-meta--success">All onboarding items complete ✓</p>
				) : pendingItems.length > 0 && (
					<ul className="duo-list">
						{ pendingItems.map( ( item ) => (
							<li key={ item.id } className="duo-list-item">
								<div className="duo-list-row">
									<span className="duo-item-title">{ item.title }</span>
									<span style={ { display: 'inline-flex', gap: 8, alignItems: 'center' } }>
										<span className={ `duo-badge duo-badge--${ item.status }` }>{ item.status }</span>
										{ isAgency && (
											<button
												className="duo-btn duo-btn--sm duo-btn--outline"
												onClick={ () => nudgeChecklist( item.id ) }
												title="Email the client a reminder about this item"
											>
												🔔 Nudge
											</button>
										) }
									</span>
								</div>
							</li>
						) ) }
					</ul>
				) }
			</div>

			{/* Files */}
			<div className="duo-detail-grid" style={ { marginBottom: '1.25rem' } }>
				<div className="duo-card">
					<h3 className="duo-card-title">Brand Assets</h3>
					<FileUploader
						clientId={ clientId }
						context="onboarding"
						files={ files }
						onFilesChange={ setFiles }
						readOnly={ ! isAgency }
						toast={ toast }
					/>
				</div>
				<div className="duo-card">
					<h3 className="duo-card-title">Shared Files</h3>
					<FileUploader
						clientId={ clientId }
						context="general"
						files={ generalFiles }
						onFilesChange={ setGeneralFiles }
						readOnly={ ! isAgency }
						toast={ toast }
					/>
				</div>
			</div>

			{/* Access & team */}
			{ isAgency && (
				<div className="duo-detail-grid" style={ { marginBottom: '1.25rem' } }>
					<div className="duo-card">
						<h3 className="duo-card-title">Portal Access</h3>
						<InvitePanel clientId={ clientId } client={ client } toast={ toast } onReload={ reload } />
					</div>
					<div className="duo-card">
						<h3 className="duo-card-title">Team</h3>
						<StaffPanel clientId={ clientId } isAgency={ isAgency } toast={ toast } onReload={ reload } inline />
					</div>
				</div>
			) }
			{ ! isAgency && (
				<StaffPanel clientId={ clientId } isAgency={ isAgency } toast={ toast } onReload={ reload } />
			) }

			{/* Project phases timeline */}
			<PhasesTimeline
				clientId={ clientId }
				phases={ phases }
				isAgency={ isAgency }
				onReload={ reload }
				toast={ toast }
			/>

			<div className="duo-detail-grid">
				<MilestonesCard
					clientId={ clientId }
					milestones={ milestones }
					isAgency={ isAgency }
					onReload={ reload }
					toast={ toast }
				/>
				<DeliverablesCard
					clientId={ clientId }
					deliverables={ deliverables }
					isAgency={ isAgency }
					onAction={ handleDeliverableAction }
					onReload={ reload }
					toast={ toast }
				/>
			</div>

			{/* Contracts summary */}
			<ContractsSummary
				clientId={ clientId }
				contracts={ contracts }
				isAgency={ isAgency }
				base={ base }
			/>

			{/* Messages preview */}
			<div className="duo-card duo-card--full">
				<div className="duo-card-row" style={ { marginBottom: '0.875rem' } }>
					<h3 className="duo-card-title" style={ { margin: 0 } }>Recent Messages</h3>
					<Link to={ `${ base }/inbox?client=${ clientId }` } className="duo-link-btn">
						Open inbox →
					</Link>
				</div>
				{ messages.length === 0 ? (
					<div className="duo-empty">
						<span className="duo-empty-icon">💬</span>
						<p>No messages yet. Start the conversation in the inbox.</p>
					</div>
				) : (
					<div className="duo-messages">
						{ messages.slice( -4 ).map( ( msg ) => (
							<div key={ msg.id } className={ `duo-message duo-message--${ msg.author_type }` }>
								<div className="duo-message-header">
									<strong>{ msg.author_name }</strong>
									<span>{ new Date( msg.created_at ).toLocaleString() }</span>
								</div>
								<p>{ msg.body }</p>
							</div>
						) ) }
					</div>
				) }
			</div>

			{/* Activity feed */}
			<div className="duo-card duo-card--full" style={ { marginBottom: '1.5rem' } }>
				<h3 className="duo-card-title">Activity</h3>
				<ActivityFeed events={ activity } />
			</div>
		</div>
	);
}

/* ── Milestones ─────────────────────────────────────────── */

function SortableMilestoneItem( { ms, isAgency, editId, confirmDeleteId, savingStatusId, onStatusChange, onEdit, onDelete, onCancelDelete, onSave, onSaveError, onCancelEdit } ) {
	const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable( { id: ms.id } );
	const style = {
		transform: CSS.Transform.toString( transform ),
		transition,
		opacity: isDragging ? 0.5 : 1,
	};

	return (
		<li ref={ setNodeRef } style={ style } className="duo-list-item">
			{ editId === ms.id ? (
				<MilestoneEditForm
					milestone={ ms }
					onSave={ async ( fields ) => {
						await apiPatch( `milestones/${ ms.id }`, fields );
						onSave();
					} }
					onError={ onSaveError }
					onCancel={ onCancelEdit }
				/>
			) : confirmDeleteId === ms.id ? (
				<div className="duo-confirm-delete">
					<span className="duo-meta">Delete &ldquo;{ ms.title }&rdquo;?</span>
					<div className="duo-action-row">
						<button className="duo-btn duo-btn--sm duo-btn--danger-solid" onClick={ () => onDelete( ms.id ) }>Yes, delete</button>
						<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ onCancelDelete }>Cancel</button>
					</div>
				</div>
			) : (
				<>
					<div className="duo-list-row">
						{ isAgency && (
							<span className="duo-drag-handle" { ...attributes } { ...listeners } title="Drag to reorder">⠿</span>
						) }
						<span className="duo-item-title">{ ms.title }</span>
						{ isAgency ? (
							<select
								className="duo-input duo-input--select duo-input--xs"
								value={ ms.status }
								disabled={ savingStatusId === ms.id }
								onChange={ ( e ) => onStatusChange( ms.id, e.target.value ) }
							>
								{ MILESTONE_STATUSES.map( ( s ) => (
									<option key={ s.value } value={ s.value }>{ s.label }</option>
								) ) }
							</select>
						) : (
							<span className={ `duo-badge duo-badge--${ ms.status }` }>
								{ ms.status.replace( /_/g, ' ' ) }
							</span>
						) }
					</div>
					{ ms.due_date && <p className="duo-meta">Due { ms.due_date }</p> }
					{ ms.status === 'waiting_on_client' && ms.waiting_reason && (
						<p className="duo-meta duo-meta--warn">⏳ { ms.waiting_reason }</p>
					) }
					{ isAgency && (
						<div className="duo-action-row">
							<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => onEdit( ms.id ) }>Edit</button>
							<button className="duo-btn duo-btn--sm duo-btn--danger" onClick={ () => onDelete( ms.id, true ) }>Delete</button>
						</div>
					) }
				</>
			) }
		</li>
	);
}

function MilestonesCard( { clientId, milestones: initialMilestones, isAgency, onReload, toast } ) {
	const [ showForm, setShowForm ]         = useState( false );
	const [ editId, setEditId ]             = useState( null );
	const [ confirmDeleteId, setConfirmDeleteId ] = useState( null );
	const [ savingStatusId, setSavingStatusId ]   = useState( null );
	const [ viewMode, setViewMode ]         = useState( 'list' ); // 'list' | 'timeline'
	const [ milestones, setMilestones ]     = useState( initialMilestones );

	// Sync when parent reloads
	useState( () => setMilestones( initialMilestones ), [ initialMilestones ] );

	const sensors = useSensors( useSensor( PointerSensor, { activationConstraint: { distance: 5 } } ) );

	async function handleAdd( data ) {
		try {
			await apiPost( `clients/${ clientId }/milestones`, data );
			setShowForm( false );
			toast( 'Milestone added.' );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleStatusChange( id, status ) {
		setSavingStatusId( id );
		try {
			const payload = { status };
			if ( status !== 'waiting_on_client' ) payload.waiting_reason = null;
			await apiPatch( `milestones/${ id }`, payload );
			toast( 'Status updated.' );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSavingStatusId( null );
		}
	}

	async function handleDelete( id, needsConfirm = false ) {
		if ( needsConfirm ) { setConfirmDeleteId( id ); setEditId( null ); return; }
		try {
			await apiDelete( `milestones/${ id }` );
			setConfirmDeleteId( null );
			toast( 'Milestone deleted.' );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function handleDragEnd( event ) {
		const { active, over } = event;
		if ( ! over || active.id === over.id ) return;
		const oldIdx = milestones.findIndex( m => m.id === active.id );
		const newIdx = milestones.findIndex( m => m.id === over.id );
		const reordered = arrayMove( milestones, oldIdx, newIdx );
		setMilestones( reordered );
		try {
			await apiPatch( `clients/${ clientId }/milestones/reorder`, { ids: reordered.map( m => m.id ) } );
		} catch {
			toast( 'Failed to save order.', 'error' );
			setMilestones( initialMilestones );
		}
	}

	const completed = milestones.filter( m => m.status === 'completed' ).length;

	return (
		<div className="duo-card">
			<div className="duo-card-row" style={ { marginBottom: '0.875rem' } }>
				<h3 className="duo-card-title" style={ { margin: 0 } }>
					Milestones
					{ milestones.length > 0 && (
						<span style={ { fontSize: '0.8125rem', color: 'var(--text-muted)', fontWeight: 400, marginLeft: '0.5rem' } }>
							{ completed }/{ milestones.length } done
						</span>
					) }
				</h3>
				<div style={ { display: 'flex', gap: '0.5rem' } }>
					{ milestones.length > 1 && (
						<div className="duo-view-toggle">
							<button className={ `duo-view-btn${ viewMode === 'list' ? ' active' : '' }` } onClick={ () => setViewMode( 'list' ) } title="List view">≡</button>
							<button className={ `duo-view-btn${ viewMode === 'timeline' ? ' active' : '' }` } onClick={ () => setViewMode( 'timeline' ) } title="Timeline view">⟿</button>
						</div>
					) }
					{ isAgency && ! showForm && (
						<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setShowForm( true ) }>+ Add</button>
					) }
				</div>
			</div>

			{ milestones.length === 0 && ! showForm ? (
				<div className="duo-empty">
					<span className="duo-empty-icon">🏁</span>
					<p>No milestones yet.</p>
				</div>
			) : viewMode === 'timeline' ? (
				<div className="duo-ms-timeline">
					{ milestones.map( ( ms, idx ) => (
						<div key={ ms.id } className={ `duo-ms-timeline-item duo-ms-timeline-item--${ ms.status }` }>
							<div className="duo-ms-timeline-dot">{ ms.status === 'completed' ? '✓' : idx + 1 }</div>
							{ idx < milestones.length - 1 && <div className="duo-ms-timeline-line" /> }
							<div className="duo-ms-timeline-body">
								<p className="duo-item-title">{ ms.title }</p>
								<span className={ `duo-badge duo-badge--${ ms.status }` }>{ ms.status.replace( /_/g, ' ' ) }</span>
								{ ms.due_date && <p className="duo-meta">Due { ms.due_date }</p> }
							</div>
						</div>
					) ) }
				</div>
			) : (
				<DndContext sensors={ sensors } collisionDetection={ closestCenter } onDragEnd={ handleDragEnd }>
					<SortableContext items={ milestones.map( m => m.id ) } strategy={ verticalListSortingStrategy }>
						<ul className="duo-list">
							{ milestones.map( ( ms ) => (
								<SortableMilestoneItem
									key={ ms.id }
									ms={ ms }
									isAgency={ isAgency }
									editId={ editId }
									confirmDeleteId={ confirmDeleteId }
									savingStatusId={ savingStatusId }
									onStatusChange={ handleStatusChange }
									onEdit={ id => { setEditId( id ); setConfirmDeleteId( null ); } }
									onDelete={ handleDelete }
									onCancelDelete={ () => setConfirmDeleteId( null ) }
									onSave={ () => { setEditId( null ); toast( 'Milestone updated.' ); onReload(); } }
									onSaveError={ msg => toast( msg, 'error' ) }
									onCancelEdit={ () => setEditId( null ) }
								/>
							) ) }
						</ul>
					</SortableContext>
				</DndContext>
			) }

			{ isAgency && showForm && (
				<MilestoneAddForm onSubmit={ handleAdd } onCancel={ () => setShowForm( false ) } />
			) }
		</div>
	);
}

function MilestoneAddForm( { onSubmit, onCancel } ) {
	const [ title, setTitle ] = useState( '' );
	const [ status, setStatus ] = useState( 'not_started' );
	const [ dueDate, setDueDate ] = useState( '' );
	const [ saving, setSaving ] = useState( false );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! title.trim() ) return;
		setSaving( true );
		await onSubmit( { title: title.trim(), status, due_date: dueDate || null } );
		setSaving( false );
	}

	return (
		<form style={ { marginTop: '1rem', display: 'flex', flexDirection: 'column', gap: '0.5rem', animation: 'duo-scale-in 150ms var(--ease-spring) both' } } onSubmit={ handleSubmit }>
			<input
				className="duo-input duo-input--full"
				type="text"
				placeholder="Milestone title…"
				value={ title }
				onChange={ ( e ) => setTitle( e.target.value ) }
				autoFocus
			/>
			<div style={ { display: 'flex', gap: '0.5rem', flexWrap: 'wrap' } }>
				<select className="duo-input duo-input--select" value={ status } onChange={ ( e ) => setStatus( e.target.value ) }>
					{ MILESTONE_STATUSES.map( ( s ) => <option key={ s.value } value={ s.value }>{ s.label }</option> ) }
				</select>
				<input className="duo-input" type="date" value={ dueDate } onChange={ ( e ) => setDueDate( e.target.value ) } />
				<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! title.trim() }>
					{ saving ? 'Adding…' : 'Add' }
				</button>
				<button className="duo-btn duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
			</div>
		</form>
	);
}

function MilestoneEditForm( { milestone, onSave, onError, onCancel } ) {
	const [ title, setTitle ] = useState( milestone.title );
	const [ status, setStatus ] = useState( milestone.status );
	const [ dueDate, setDueDate ] = useState( milestone.due_date || '' );
	const [ waitingReason, setWaitingReason ] = useState( milestone.waiting_reason || '' );
	const [ saving, setSaving ] = useState( false );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! title.trim() ) return;
		setSaving( true );
		try {
			await onSave( {
				title: title.trim(),
				status,
				due_date: dueDate || null,
				waiting_reason: status === 'waiting_on_client' ? ( waitingReason || null ) : null,
			} );
		} catch ( err ) {
			onError( `Failed to save: ${ err.message }` );
		} finally {
			setSaving( false );
		}
	}

	return (
		<form onSubmit={ handleSubmit } style={ { display: 'flex', flexDirection: 'column', gap: '0.5rem', animation: 'duo-scale-in 150ms var(--ease-spring) both' } }>
			<input className="duo-input duo-input--full" type="text" value={ title } onChange={ ( e ) => setTitle( e.target.value ) } autoFocus />
			<div style={ { display: 'flex', gap: '0.5rem', flexWrap: 'wrap' } }>
				<select className="duo-input duo-input--select" value={ status } onChange={ ( e ) => setStatus( e.target.value ) }>
					{ MILESTONE_STATUSES.map( ( s ) => <option key={ s.value } value={ s.value }>{ s.label }</option> ) }
				</select>
				<input className="duo-input" type="date" value={ dueDate } onChange={ ( e ) => setDueDate( e.target.value ) } />
			</div>
			{ status === 'waiting_on_client' && (
				<input
					className="duo-input duo-input--full"
					type="text"
					placeholder="What are you waiting on? (visible to client)"
					value={ waitingReason }
					onChange={ ( e ) => setWaitingReason( e.target.value ) }
					style={ { animation: 'duo-fade-in-up 150ms var(--ease-spring) both' } }
				/>
			) }
			<div className="duo-action-row">
				<button className="duo-btn duo-btn--sm duo-btn--primary" type="submit" disabled={ saving }>
					{ saving ? 'Saving…' : 'Save changes' }
				</button>
				<button className="duo-btn duo-btn--sm duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
			</div>
		</form>
	);
}

/* ── Deliverables ───────────────────────────────────────── */

const KANBAN_COLS = [
	{ status: 'not_started',        label: 'Not Started' },
	{ status: 'in_progress',        label: 'In Progress' },
	{ status: 'in_review',          label: 'In Review' },
	{ status: 'changes_requested',  label: 'Changes' },
	{ status: 'approved',           label: 'Approved' },
];

function DeliverablesCard( { clientId, deliverables, isAgency, onAction, onReload, toast } ) {
	const [ showForm, setShowForm ]                 = useState( false );
	const [ requestChangesId, setRequestChangesId ] = useState( null );
	const [ viewMode, setViewMode ]                 = useState( 'list' ); // 'list' | 'kanban'

	async function handleAdd( data ) {
		try {
			await apiPost( `clients/${ clientId }/deliverables`, data );
			setShowForm( false );
			toast( 'Deliverable added.' );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	const [ nudgingId, setNudgingId ] = useState( null );

	async function nudge( id ) {
		setNudgingId( id );
		try {
			await apiPost( `clients/${ clientId }/nudge`, { type: 'deliverable', item_id: id } );
			toast( 'Reminder sent to the client.' );
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setNudgingId( null );
		}
	}

	const approved = deliverables.filter( d => d.status === 'approved' ).length;

	return (
		<div className="duo-card">
			<div className="duo-card-row" style={ { marginBottom: '0.875rem' } }>
				<h3 className="duo-card-title" style={ { margin: 0 } }>
					Deliverables
					{ deliverables.length > 0 && (
						<span style={ { fontSize: '0.8125rem', color: 'var(--text-muted)', fontWeight: 400, marginLeft: '0.5rem' } }>
							{ approved }/{ deliverables.length } approved
						</span>
					) }
				</h3>
				<div style={ { display: 'flex', gap: '0.5rem' } }>
					{ deliverables.length > 0 && (
						<div className="duo-view-toggle">
							<button className={ `duo-view-btn${ viewMode === 'list' ? ' active' : '' }` } onClick={ () => setViewMode( 'list' ) } title="List view">≡</button>
							<button className={ `duo-view-btn${ viewMode === 'kanban' ? ' active' : '' }` } onClick={ () => setViewMode( 'kanban' ) } title="Kanban view">⊞</button>
						</div>
					) }
					{ isAgency && ! showForm && (
						<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setShowForm( true ) }>+ Add</button>
					) }
				</div>
			</div>

			{ deliverables.length === 0 && ! showForm ? (
				<div className="duo-empty">
					<span className="duo-empty-icon">📦</span>
					<p>No deliverables yet.</p>
				</div>
			) : viewMode === 'kanban' ? (
				<div className="duo-kanban">
					{ KANBAN_COLS.filter( col => deliverables.some( d => d.status === col.status ) ).map( col => (
						<div key={ col.status } className="duo-kanban-col">
							<div className="duo-kanban-col-header">
								<span>{ col.label }</span>
								<span className="duo-kanban-count">{ deliverables.filter( d => d.status === col.status ).length }</span>
							</div>
							{ deliverables.filter( d => d.status === col.status ).map( d => (
								<div key={ d.id } className={ `duo-kanban-card${ d.scope_status === 'out-of-scope' ? ' duo-oos' : '' }` }>
									<p className="duo-item-title" style={ { marginBottom: '0.25rem' } }>{ d.title }</p>
									{ d.scope_status === 'out-of-scope' && (
										<span className="badge badge--rust" style={ { marginBottom: 4 } }>⚑ Change order</span>
									) }
									{ d.preview_url && (
										<a href={ d.preview_url } target="_blank" rel="noopener noreferrer" className="duo-preview-link">Preview →</a>
									) }
									<p className="duo-meta">Rev { d.revision_count }/{ d.revision_limit }</p>
								</div>
							) ) }
						</div>
					) ) }
				</div>
			) : (
				<ul className="duo-list">
					{ deliverables.map( ( d ) => (
						<li key={ d.id } className={ `duo-list-item${ d.scope_status === 'out-of-scope' ? ' duo-oos' : '' }` }>
							<div className="duo-list-row">
								<span className="duo-item-title">{ d.title }</span>
								<span style={ { display: 'inline-flex', gap: 6, alignItems: 'center' } }>
									{ d.scope_status === 'out-of-scope' && (
										<span className="badge badge--rust" title="Exceeded its revision limit — needs a change order">⚑ Change order</span>
									) }
									<span className={ `duo-badge duo-badge--${ d.status }` }>
										{ d.status.replace( /_/g, ' ' ) }
									</span>
								</span>
							</div>
							{ d.preview_url && (
								<a href={ d.preview_url } target="_blank" rel="noopener noreferrer" className="duo-preview-link">
									🔗 Preview link
								</a>
							) }
							<p className="duo-meta">
								Revisions: { d.revision_count } / { d.revision_limit }
								{ +d.revision_count >= +d.revision_limit && d.status !== 'approved' && (
									<span className="duo-meta--warn"> · Limit reached</span>
								) }
							</p>
							{ d.notes && (
								<p className="duo-meta" style={ { marginTop: '0.25rem', fontStyle: 'italic' } }>
									💬 { d.notes }
								</p>
							) }
							{ d.status !== 'approved' && requestChangesId !== d.id && (
								<div className="duo-action-row">
									<button className="duo-btn duo-btn--sm duo-btn--green" onClick={ () => { onAction( d.id, 'approve' ); setRequestChangesId( null ); } }>
										✓ Approve
									</button>
									<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setRequestChangesId( d.id ) }>
										Request Changes
									</button>
								</div>
							) }
							{ requestChangesId === d.id && (
								<RequestChangesForm
									deliverable={ d }
									onSubmit={ ( notes ) => { onAction( d.id, 'request-changes', notes ); setRequestChangesId( null ); } }
									onCancel={ () => setRequestChangesId( null ) }
								/>
							) }
							{ isAgency && d.status !== 'approved' && (
								<div className="duo-action-row">
									<button
										className="duo-btn duo-btn--sm duo-btn--outline"
										onClick={ () => nudge( d.id ) }
										disabled={ nudgingId === d.id }
										title="Email the client a reminder about this deliverable"
									>
										{ nudgingId === d.id ? 'Sending…' : '🔔 Nudge client' }
									</button>
								</div>
							) }
						</li>
					) ) }
				</ul>
			) }

			{ isAgency && showForm && (
				<DeliverableAddForm
					onSubmit={ handleAdd }
					onCancel={ () => setShowForm( false ) }
				/>
			) }
		</div>
	);
}

function DeliverableAddForm( { onSubmit, onCancel } ) {
	const [ title, setTitle ] = useState( '' );
	const [ revisionLimit, setRevisionLimit ] = useState( 2 );
	const [ saving, setSaving ] = useState( false );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! title.trim() ) return;
		setSaving( true );
		await onSubmit( { title: title.trim(), revision_limit: revisionLimit } );
		setSaving( false );
	}

	return (
		<form style={ { marginTop: '1rem', display: 'flex', flexDirection: 'column', gap: '0.5rem', animation: 'duo-scale-in 150ms var(--ease-spring) both' } } onSubmit={ handleSubmit }>
			<input
				className="duo-input duo-input--full"
				type="text"
				placeholder="Deliverable title…"
				value={ title }
				onChange={ ( e ) => setTitle( e.target.value ) }
				autoFocus
			/>
			<div style={ { display: 'flex', gap: '0.5rem', alignItems: 'center', flexWrap: 'wrap' } }>
				<label className="duo-label" style={ { margin: 0 } }>Revisions:</label>
				<input className="duo-input" type="number" min="1" max="10" value={ revisionLimit } onChange={ ( e ) => setRevisionLimit( Number( e.target.value ) ) } style={ { width: '72px' } } />
				<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! title.trim() }>
					{ saving ? 'Adding…' : 'Add' }
				</button>
				<button className="duo-btn duo-btn--outline" type="button" onClick={ onCancel }>Cancel</button>
			</div>
		</form>
	);
}

function RequestChangesForm( { deliverable, onSubmit, onCancel } ) {
	const [ notes, setNotes ] = useState( '' );

	const revCount  = deliverable ? +deliverable.revision_count  : 0;
	const revLimit  = deliverable ? +deliverable.revision_limit  : Infinity;
	const atLimit   = revCount >= revLimit;
	const nearLimit = ! atLimit && revCount === revLimit - 1;

	return (
		<div style={ { marginTop: '0.625rem', animation: 'duo-fade-in-up 150ms var(--ease-spring) both' } }>
			{ atLimit && (
				<div className="duo-scope-warn duo-scope-warn--over">
					⚠️ You have used all { revLimit } included revision{ revLimit !== 1 ? 's' : '' }. Additional revisions may be billed at your agency's standard rate.
				</div>
			) }
			{ nearLimit && (
				<div className="duo-scope-warn">
					This is your last included revision ({ revLimit } total). Additional requests after this may be billed.
				</div>
			) }
			<textarea
				className="duo-input duo-input--full"
				rows="2"
				placeholder="Describe what needs to change… (optional)"
				value={ notes }
				onChange={ ( e ) => setNotes( e.target.value ) }
				autoFocus
			/>
			<div className="duo-action-row" style={ { marginTop: '0.375rem' } }>
				<button
					className={ `duo-btn duo-btn--sm ${ atLimit ? 'duo-btn--danger-solid' : 'duo-btn--outline' }` }
					onClick={ () => onSubmit( notes.trim() || null ) }
				>
					{ atLimit ? '⚠️ Submit (may be billed)' : 'Submit request' }
				</button>
				<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ onCancel }>Cancel</button>
			</div>
		</div>
	);
}


/* ── Projects Switcher ──────────────────────────────────── */

function ProjectSwitcher( { projects, activeId, onSelect, isAgency, clientId, onCreated, toast } ) {
	const [ showNew, setShowNew ] = useState( false );
	const [ newTitle, setNewTitle ] = useState( '' );
	const [ saving, setSaving ] = useState( false );

	// Only render if there are projects or the agency can create one
	if ( projects.length === 0 && ! isAgency ) return null;

	async function handleCreate( e ) {
		e.preventDefault();
		if ( ! newTitle.trim() ) return;
		setSaving( true );
		try {
			await apiPost( `clients/${ clientId }/projects`, { title: newTitle.trim() } );
			setNewTitle( '' );
			setShowNew( false );
			onCreated();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	if ( projects.length === 0 ) {
		return (
			<div style={ { marginBottom: '1rem' } }>
				{ showNew ? (
					<form onSubmit={ handleCreate } style={ { display: 'flex', gap: '0.5rem', alignItems: 'center' } }>
						<input
							className="duo-input"
							type="text"
							value={ newTitle }
							onChange={ e => setNewTitle( e.target.value ) }
							placeholder="Project name (e.g. Website Redesign)…"
							style={ { flex: 1 } }
							autoFocus
						/>
						<button className="duo-btn duo-btn--sm duo-btn--primary" type="submit" disabled={ saving || ! newTitle.trim() }>{ saving ? 'Creating…' : 'Create' }</button>
						<button className="duo-btn duo-btn--sm duo-btn--ghost" type="button" onClick={ () => setShowNew( false ) }>Cancel</button>
					</form>
				) : (
					<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ () => setShowNew( true ) }>+ Create first project</button>
				) }
			</div>
		);
	}

	return (
		<div className="duo-project-tabs" style={ { marginBottom: '1rem' } }>
			<button
				className={ `duo-project-tab${ activeId === null ? ' duo-project-tab--active' : '' }` }
				onClick={ () => onSelect( null ) }
			>
				All
			</button>
			{ projects.map( p => (
				<button
					key={ p.id }
					className={ `duo-project-tab${ activeId === p.id ? ' duo-project-tab--active' : '' }${ p.status === 'completed' ? ' duo-project-tab--done' : '' }` }
					onClick={ () => onSelect( p.id ) }
				>
					{ p.title }
					{ p.status === 'completed' && <span style={ { marginLeft: '0.35rem', opacity: 0.6 } }>✓</span> }
				</button>
			) ) }
			{ isAgency && (
				showNew ? (
					<form onSubmit={ handleCreate } style={ { display: 'flex', gap: '0.5rem', alignItems: 'center', marginLeft: '0.5rem' } }>
						<input
							className="duo-input duo-input--sm"
							type="text"
							value={ newTitle }
							onChange={ e => setNewTitle( e.target.value ) }
							placeholder="New project name…"
							autoFocus
						/>
						<button className="duo-btn duo-btn--sm duo-btn--primary" type="submit" disabled={ saving || ! newTitle.trim() }>{ saving ? '…' : 'Create' }</button>
						<button className="duo-btn duo-btn--sm duo-btn--ghost" type="button" onClick={ () => setShowNew( false ) }>✕</button>
					</form>
				) : (
					<button className="duo-project-tab duo-project-tab--add" onClick={ () => setShowNew( true ) }>+ New project</button>
				)
			) }
		</div>
	);
}


function BillingPanel( { client, isAgency, toast, onReload } ) {
	const [ saving, setSaving ]   = useState( false );
	const [ qbUrl, setQbUrl ]     = useState( client.quickbooks_url || '' );
	const [ savingQb, setSavingQb ] = useState( false );
	const status = client.billing_status || 'active';

	async function togglePause() {
		setSaving( true );
		try {
			const next = status === 'paused' ? 'active' : 'paused';
			await apiPatch( `clients/${ client.id }/billing`, { billing_status: next } );
			toast( next === 'paused' ? 'Service paused.' : 'Service reactivated.' );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	async function saveQbUrl() {
		setSavingQb( true );
		try {
			await apiPatch( `clients/${ client.id }/billing`, { quickbooks_url: qbUrl.trim() } );
			toast( 'QuickBooks link saved.' );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSavingQb( false );
		}
	}

	const statusConfig = {
		active:    { label: 'Active',    cls: 'duo-badge--active' },
		paused:    { label: 'Paused',    cls: 'duo-badge--paused' },
		overdue:   { label: 'Overdue',   cls: 'duo-badge--danger' },
		cancelled: { label: 'Cancelled', cls: 'duo-badge--inactive' },
	};
	const cfg = statusConfig[ status ] ?? statusConfig.active;

	if ( status === 'active' && ! client.billing_plan && ! client.next_billing_date && ! isAgency ) {
		return null;
	}

	return (
		<div className="duo-billing-bar" style={ { marginBottom: '1rem', animation: 'duo-fade-in-up 200ms var(--ease-out) both' } }>
			<div style={ { display: 'flex', alignItems: 'center', gap: '0.75rem', flexWrap: 'wrap' } }>
				<span style={ { fontSize: '0.8125rem', fontWeight: 600, color: 'var(--text-muted)', textTransform: 'uppercase', letterSpacing: '0.05em' } }>Billing</span>
				<span className={ `duo-badge ${ cfg.cls }` }>{ cfg.label }</span>
				{ client.billing_plan && <span className="duo-meta">{ client.billing_plan }</span> }
				{ client.next_billing_date && (
					<span className="duo-meta">
						Next: { new Date( client.next_billing_date ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } ) }
					</span>
				) }
			</div>
			{ isAgency && (
				<button
					className={ `duo-btn duo-btn--sm ${ status === 'paused' ? 'duo-btn--primary' : 'duo-btn--outline' }` }
					onClick={ togglePause }
					disabled={ saving }
					style={ status === 'paused' ? {} : { color: 'var(--warning)', borderColor: 'var(--warning)' } }
				>
					{ saving ? '…' : status === 'paused' ? '▶ Reactivate' : '⏸ Pause service' }
				</button>
			) }
			{ isAgency && (
				<div style={ { marginTop: '0.5rem', display: 'flex', gap: '0.5rem', alignItems: 'center' } }>
					<span style={ { fontSize: '0.8125rem', fontWeight: 600, color: 'var(--text-muted)', whiteSpace: 'nowrap' } }>QuickBooks URL</span>
					<input
						className="duo-input"
						type="url"
						value={ qbUrl }
						onChange={ e => setQbUrl( e.target.value ) }
						placeholder="https://app.qbo.intuit.com/…"
						style={ { flex: 1, fontSize: '0.8125rem' } }
					/>
					<button className="duo-btn duo-btn--sm duo-btn--outline" onClick={ saveQbUrl } disabled={ savingQb }>
						{ savingQb ? '…' : 'Save' }
					</button>
				</div>
			) }
		</div>
	);
}

/* ── Notification Preferences ──────────────────────────── */

function NotificationPrefs( { client, toast, onReload } ) {
	const [ saving, setSaving ] = useState( false );
	const prefs = {
		notify_overdue: client.notify_overdue !== 0 && client.notify_overdue !== '0',
		notify_waiting: client.notify_waiting !== 0 && client.notify_waiting !== '0',
		notify_reports: client.notify_reports !== 0 && client.notify_reports !== '0',
	};

	async function toggle( key ) {
		setSaving( true );
		try {
			await apiPatch( `clients/${ client.id }/notifications`, { [ key ]: ! prefs[ key ] } );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	const rows = [
		{ key: 'notify_overdue', label: 'Overdue milestones',    desc: 'Daily alert when milestones pass their due date' },
		{ key: 'notify_waiting', label: 'Waiting on client',     desc: 'Every 3 days when a milestone is blocked by the client' },
		{ key: 'notify_reports', label: 'Reports due',           desc: '48-hour heads-up before a report is due' },
	];

	return (
		<div className="duo-card" style={ { marginBottom: '1.5rem' } }>
			<h3 className="duo-card-title" style={ { marginBottom: '0.875rem' } }>Email Notifications</h3>
			<div className="duo-notif-prefs">
				{ rows.map( ( { key, label, desc } ) => (
					<div key={ key } className="duo-notif-row">
						<div>
							<p className="duo-notif-label">{ label }</p>
							<p className="duo-notif-desc">{ desc }</p>
						</div>
						<label className="duo-toggle" title={ prefs[ key ] ? 'Enabled — click to disable' : 'Disabled — click to enable' }>
							<input
								type="checkbox"
								checked={ prefs[ key ] }
								onChange={ () => ! saving && toggle( key ) }
								disabled={ saving }
							/>
							<span className="duo-toggle-track" />
						</label>
					</div>
				) ) }
			</div>
		</div>
	);
}

/* ── Project Phases Timeline ────────────────────────────── */

const PHASE_STATUS_ORDER = ['pending', 'in_progress', 'completed', 'skipped'];

function phaseStatusLabel( s ) {
	return { pending: 'Pending', in_progress: 'In Progress', completed: 'Done', skipped: 'Skipped' }[ s ] || s;
}

function PhasesTimeline( { clientId, phases, isAgency, onReload, toast } ) {
	const [ editId, setEditId ]   = useState( null );
	const [ saving, setSaving ]   = useState( null );

	async function handleStatusChange( id, status ) {
		setSaving( id );
		try {
			await apiPatch( `phases/${ id }`, { status } );
			onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( null );
		}
	}

	if ( ! phases || phases.length === 0 ) return null;

	const activeIdx = phases.findLastIndex( p => p.status === 'in_progress' || p.status === 'completed' );

	return (
		<div className="duo-card duo-card--full duo-phases-card" style={ { marginBottom: '1.5rem' } }>
			<div className="duo-card-row" style={ { marginBottom: '1rem' } }>
				<h3 className="duo-card-title" style={ { margin: 0 } }>Project Phases</h3>
			</div>
			<div className="duo-phases-timeline">
				{ phases.map( ( phase, idx ) => {
					const isDone   = phase.status === 'completed';
					const isActive = phase.status === 'in_progress';
					const isSkip   = phase.status === 'skipped';
					return (
						<div
							key={ phase.id }
							className={ `duo-phase-step${ isDone ? ' duo-phase-step--done' : '' }${ isActive ? ' duo-phase-step--active' : '' }${ isSkip ? ' duo-phase-step--skipped' : '' }` }
						>
							<div className="duo-phase-connector" style={ { opacity: idx === 0 ? 0 : 1 } } />
							<div className="duo-phase-dot">
								{ isDone ? '✓' : isActive ? '●' : ( idx + 1 ) }
							</div>
							<div className="duo-phase-label">{ phase.title }</div>
							{ isAgency && (
								<select
									className="duo-input duo-input--select duo-input--xs duo-phase-select"
									value={ phase.status }
									disabled={ saving === phase.id }
									onChange={ e => handleStatusChange( phase.id, e.target.value ) }
								>
									{ PHASE_STATUS_ORDER.map( s => (
										<option key={ s } value={ s }>{ phaseStatusLabel( s ) }</option>
									) ) }
								</select>
							) }
						</div>
					);
				} ) }
			</div>
		</div>
	);
}

/* ── Contracts summary (inline on ClientDetail) ─────────── */

function ContractsSummary( { clientId, contracts, isAgency, base } ) {
	if ( ! contracts || ( contracts.length === 0 && ! isAgency ) ) return null;

	const statusCls = {
		draft:   'duo-badge--inactive',
		sent:    'duo-badge--warning',
		signed:  'duo-badge--active',
		expired: 'duo-badge--danger',
	};

	return (
		<div className="duo-card duo-card--full" style={ { marginBottom: '1.5rem' } }>
			<div className="duo-card-row" style={ { marginBottom: '0.75rem' } }>
				<h3 className="duo-card-title" style={ { margin: 0 } }>Contracts</h3>
				<Link to={ `${ base }/clients/${ clientId }/contracts` } className="duo-link-btn">
					Manage →
				</Link>
			</div>
			{ contracts.length === 0 ? (
				<p className="duo-meta">No contracts yet.</p>
			) : (
				<ul className="duo-list">
					{ contracts.slice( 0, 3 ).map( c => (
						<li key={ c.id } className="duo-list-item">
							<div className="duo-list-row">
								<span className="duo-item-title">{ c.title }</span>
								<span className={ `duo-badge ${ statusCls[ c.status ] || '' }` }>{ c.status }</span>
							</div>
							{ c.signed_date && (
								<p className="duo-meta">Signed { new Date( c.signed_date ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } ) }</p>
							) }
						</li>
					) ) }
					{ contracts.length > 3 && (
						<li className="duo-list-item">
							<Link to={ `${ base }/clients/${ clientId }/contracts` } className="duo-meta duo-link-btn">
								View all { contracts.length } contracts →
							</Link>
						</li>
					) }
				</ul>
			) }
		</div>
	);
}

/* ── Invite Panel ───────────────────────────────────────── */

export function InvitePanel( { clientId, client, toast, onReload } ) {
	const [ email, setEmail ]   = useState( client.wp_user_email || '' );
	const [ saving, setSaving ] = useState( false );
	const [ sent, setSent ]     = useState( false );

	async function handleInvite( e ) {
		e.preventDefault();
		if ( ! email.trim() ) return;
		setSaving( true );
		try {
			await apiPost( `clients/${ clientId }/invite`, { email: email.trim() } );
			setSent( true );
			toast( 'Invite sent!' );
			if ( onReload ) onReload();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	return (
		<form className="duo-invite-form" onSubmit={ handleInvite }>
			<label className="duo-label">Client login email</label>
			<div style={ { display: 'flex', gap: '0.5rem', marginTop: '0.375rem' } }>
				<input
					className="duo-input"
					type="email"
					placeholder="client@example.com"
					value={ email }
					onChange={ e => setEmail( e.target.value ) }
					style={ { flex: 1 } }
				/>
				<button className="duo-btn duo-btn--primary" type="submit" disabled={ saving || ! email.trim() }>
					{ saving ? 'Sending…' : sent ? '✓ Resend' : 'Send invite' }
				</button>
			</div>
			{ sent && <p className="duo-meta" style={ { marginTop: '0.375rem', color: 'var(--success)' } }>Login credentials emailed.</p> }
		</form>
	);
}

/* ── Staff Panel ────────────────────────────────────────── */

export function StaffPanel( { clientId, isAgency, toast, onReload } ) {
	const [ staff, setStaff ]           = useState( null );
	const [ allStaff, setAllStaff ]     = useState( [] );
	const [ selectedId, setSelectedId ] = useState( '' );
	const [ saving, setSaving ]         = useState( false );

	useEffect( () => {
		apiFetch( `clients/${ clientId }/staff` )
			.then( setStaff )
			.catch( () => setStaff( [] ) );
		if ( isAgency ) {
			apiFetch( 'staff-users' )
				.then( setAllStaff )
				.catch( () => {} );
		}
	}, [ clientId, isAgency ] );

	const unassigned = allStaff.filter( u => ! staff?.some( s => s.wp_user_id === u.wp_user_id ) );

	async function handleAdd( e ) {
		e.preventDefault();
		if ( ! selectedId ) return;
		setSaving( true );
		try {
			await apiPost( `clients/${ clientId }/staff`, { wp_user_id: +selectedId } );
			const updated = await apiFetch( `clients/${ clientId }/staff` );
			setStaff( updated );
			setSelectedId( '' );
			toast( 'Staff member assigned.' );
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	async function handleRemove( userId ) {
		try {
			await apiDelete( `clients/${ clientId }/staff/${ userId }` );
			setStaff( prev => prev.filter( s => s.wp_user_id !== userId ) );
			toast( 'Staff member removed.' );
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	if ( ! isAgency && ( ! staff || staff.length === 0 ) ) return null;

	return (
		<div style={ { marginTop: '1rem', borderTop: '1px solid var(--border)', paddingTop: '1rem' } }>
			<p className="duo-label" style={ { marginBottom: '0.5rem' } }>Assigned Staff</p>
			{ staff && staff.length > 0 ? (
				<ul className="duo-staff-list">
					{ staff.map( s => (
						<li key={ s.wp_user_id } className="duo-staff-item">
							<span className="duo-staff-avatar">{ s.display_name.charAt( 0 ).toUpperCase() }</span>
							<span className="duo-staff-name">{ s.display_name }</span>
							{ isAgency && (
								<button
									className="duo-btn duo-btn--xs duo-btn--danger"
									onClick={ () => handleRemove( s.wp_user_id ) }
									title="Remove"
								>
									×
								</button>
							) }
						</li>
					) ) }
				</ul>
			) : (
				<p className="duo-meta">No staff assigned yet.</p>
			) }
			{ isAgency && unassigned.length > 0 && (
				<form onSubmit={ handleAdd } style={ { display: 'flex', gap: '0.5rem', marginTop: '0.5rem' } }>
					<select
						className="duo-input duo-input--select"
						value={ selectedId }
						onChange={ e => setSelectedId( e.target.value ) }
						style={ { flex: 1 } }
					>
						<option value="">Add staff member…</option>
						{ unassigned.map( u => (
							<option key={ u.wp_user_id } value={ u.wp_user_id }>{ u.display_name }</option>
						) ) }
					</select>
					<button className="duo-btn duo-btn--sm duo-btn--primary" type="submit" disabled={ ! selectedId || saving }>
						{ saving ? '…' : 'Assign' }
					</button>
				</form>
			) }
			{ isAgency && allStaff.length === 0 && (
				<p className="duo-meta" style={ { marginTop: '0.25rem' } }>
					No staff users yet — create users with the <em>Duo Staff</em> role in WP Admin.
				</p>
			) }
		</div>
	);
}
