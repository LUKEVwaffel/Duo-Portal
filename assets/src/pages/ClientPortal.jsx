/**
 * ClientPortal — the client-facing view of their project.
 *
 * Completely separate from ClientDetail (the agency view).
 * Designed to be simple, friendly, and action-oriented.
 */
import { useState, useEffect, useCallback, useRef } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPost, getBasePath } from '../api';
import { useAuth } from '../auth-context';
import { PageLoading } from '../components/Skeleton';
import { useToast } from '../components/Toast';

/* ── Status helpers ─────────────────────────────────────── */

const DELIVERABLE_STATUS = {
	draft:              { label: 'In progress',           icon: '⏳', cls: 'cp-status--muted'   },
	in_review:          { label: 'Ready for your review', icon: '👀', cls: 'cp-status--action'  },
	changes_requested:  { label: 'Revisions in progress', icon: '✏️',  cls: 'cp-status--muted'   },
	approved:           { label: 'Approved',              icon: '✅', cls: 'cp-status--done'    },
};

function deliverableStatus( s ) {
	return DELIVERABLE_STATUS[ s ] || DELIVERABLE_STATUS.draft;
}

/* ── Scope warning threshold ─────────────────────────────── */

function revisionWarning( d ) {
	if ( d.status !== 'in_review' ) return null;
	if ( d.revision_count >= d.revision_limit ) {
		return 'You\'ve used all included revisions. Additional changes may be billed separately.';
	}
	if ( d.revision_count >= d.revision_limit - 1 ) {
		return `You have 1 revision remaining for this item.`;
	}
	return null;
}

/* ── Phase stepper ───────────────────────────────────────── */

function PhaseStepper( { phases } ) {
	if ( ! phases?.length ) return null;

	const sorted      = [ ...phases ].sort( ( a, b ) => a.sort_order - b.sort_order );
	const activeIndex = sorted.findIndex( p => p.status === 'in_progress' );
	const doneCount   = sorted.filter( p => p.status === 'completed' ).length;
	const pct         = Math.round( ( doneCount / sorted.length ) * 100 );

	return (
		<div className="cp-phase-wrap">
			<div className="cp-phase-header">
				<span className="cp-phase-label">Project progress</span>
				<span className="cp-phase-pct">{ pct }% complete</span>
			</div>

			{/* Progress bar */}
			<div className="cp-phase-bar-track">
				<div className="cp-phase-bar-fill" style={ { width: `${ pct }%` } } />
			</div>

			{/* Step dots */}
			<div className="cp-phase-steps">
				{ sorted.map( ( phase, i ) => {
					const isDone    = phase.status === 'completed';
					const isActive  = phase.status === 'in_progress';
					const isSkipped = phase.status === 'skipped';
					return (
						<div
							key={ phase.id }
							className={ `cp-phase-step ${ isDone ? 'cp-phase-step--done' : '' } ${ isActive ? 'cp-phase-step--active' : '' } ${ isSkipped ? 'cp-phase-step--skipped' : '' }` }
						>
							<div className="cp-phase-dot">
								{ isDone ? '✓' : isActive ? String( i + 1 ) : String( i + 1 ) }
							</div>
							<span className="cp-phase-name">{ phase.title }</span>
						</div>
					);
				} ) }
			</div>

			{ activeIndex >= 0 && (
				<p className="cp-phase-current">
					Currently on: <strong>{ sorted[ activeIndex ].title }</strong>
					{ sorted[ activeIndex ].description && (
						<span className="cp-phase-desc"> — { sorted[ activeIndex ].description }</span>
					) }
				</p>
			) }
		</div>
	);
}

/* ── Attention card (deliverable needing review) ─────────── */

function AttentionCard( { deliverable, onAction } ) {
	const [ open, setOpen ]   = useState( false );
	const [ notes, setNotes ] = useState( '' );
	const [ busy, setBusy ]   = useState( false );
	const warning             = revisionWarning( deliverable );

	async function act( action ) {
		setBusy( true );
		await onAction( deliverable.id, action, action === 'request-changes' ? notes : null );
		setBusy( false );
		setOpen( false );
		setNotes( '' );
	}

	return (
		<div className="cp-attention-card">
			<div className="cp-attention-top">
				<div>
					<p className="cp-attention-title">{ deliverable.title }</p>
					<p className="cp-attention-sub">Sent to you for review — let us know what you think</p>
				</div>
				<span className="cp-status cp-status--action">👀 Needs review</span>
			</div>

			{ deliverable.notes && (
				<p className="cp-attention-note">{ deliverable.notes }</p>
			) }

			{ warning && (
				<div className="cp-warning-bar">⚠️ { warning }</div>
			) }

			{ open ? (
				<div className="cp-changes-form">
					<label className="cp-label">What would you like changed?</label>
					<textarea
						className="cp-textarea"
						rows={ 3 }
						placeholder="Describe the changes you'd like…"
						value={ notes }
						onChange={ e => setNotes( e.target.value ) }
						autoFocus
					/>
					<div className="cp-changes-actions">
						<button
							className="cp-btn cp-btn--danger"
							onClick={ () => act( 'request-changes' ) }
							disabled={ busy }
						>
							{ busy ? 'Sending…' : 'Send feedback' }
						</button>
						<button className="cp-btn cp-btn--ghost" onClick={ () => setOpen( false ) }>
							Cancel
						</button>
					</div>
				</div>
			) : (
				<div className="cp-attention-actions">
					<button
						className="cp-btn cp-btn--approve"
						onClick={ () => act( 'approve' ) }
						disabled={ busy }
					>
						{ busy ? '…' : '✓ Looks great — approve' }
					</button>
					<button
						className="cp-btn cp-btn--changes"
						onClick={ () => setOpen( true ) }
						disabled={ busy }
					>
						✏️ Request changes
					</button>
				</div>
			) }
		</div>
	);
}

/* ── Deliverable tile (all deliverables) ─────────────────── */

function DeliverableTile( { deliverable } ) {
	const s = deliverableStatus( deliverable.status );
	return (
		<div className={ `cp-tile ${ deliverable.status === 'approved' ? 'cp-tile--done' : '' }` }>
			<span className={ `cp-status ${ s.cls }` }>{ s.icon } { s.label }</span>
			<p className="cp-tile-title">{ deliverable.title }</p>
			{ deliverable.status === 'approved' && (
				<p className="cp-tile-meta">Approved ✓</p>
			) }
		</div>
	);
}

/* ── Messages panel ──────────────────────────────────────── */

function MessagesPanel( { clientId, messages: initialMessages } ) {
	const [ messages, setMessages ] = useState( initialMessages || [] );
	const [ draft, setDraft ]       = useState( '' );
	const [ sending, setSending ]   = useState( false );
	const endRef                    = useRef( null );
	const toast                     = useToast();
	const base                      = getBasePath();

	useEffect( () => {
		endRef.current?.scrollIntoView( { behavior: 'smooth' } );
	}, [ messages ] );

	async function send( e ) {
		e.preventDefault();
		if ( ! draft.trim() ) return;
		setSending( true );
		try {
			await apiPost( `clients/${ clientId }/messages`, { body: draft.trim() } );
			setDraft( '' );
			// Reload messages
			const data = await apiFetch( `clients/${ clientId }/overview` );
			setMessages( data.messages || [] );
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSending( false );
		}
	}

	const recent = messages.slice( -5 );

	return (
		<div className="cp-messages">
			<div className="cp-section-header">
				<h2 className="cp-section-title">Messages</h2>
				{ messages.length > 5 && (
					<Link to={ `${ base }/inbox` } className="cp-link">View all →</Link>
				) }
			</div>

			<div className="cp-message-list">
				{ recent.length === 0 ? (
					<p className="cp-empty">No messages yet — say hello!</p>
				) : (
					recent.map( ( msg ) => (
						<div
							key={ msg.id }
							className={ `cp-msg cp-msg--${ msg.author_type === 'client' ? 'client' : 'agency' }` }
						>
							<div className="cp-msg-meta">
								<strong>{ msg.author_type === 'client' ? 'You' : msg.author_name }</strong>
								<span>{ new Date( msg.created_at ).toLocaleString( 'en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' } ) }</span>
							</div>
							<p className="cp-msg-body">{ msg.body }</p>
						</div>
					) )
				) }
				<div ref={ endRef } />
			</div>

			<form className="cp-reply" onSubmit={ send }>
				<textarea
					className="cp-textarea cp-reply-input"
					rows={ 2 }
					placeholder="Type a message… (Enter to send)"
					value={ draft }
					onChange={ e => setDraft( e.target.value ) }
					onKeyDown={ e => { if ( e.key === 'Enter' && ! e.shiftKey ) { e.preventDefault(); send( e ); } } }
				/>
				<button className="cp-btn cp-btn--primary" type="submit" disabled={ sending || ! draft.trim() }>
					{ sending ? '…' : 'Send' }
				</button>
			</form>
		</div>
	);
}

/* ── Files section ───────────────────────────────────────── */

const MIME_ICON = {
	'image/':       '🖼',
	'video/':       '🎬',
	'audio/':       '🎵',
	'application/pdf': '📄',
	'application/zip': '📦',
	'text/':        '📝',
};

function fileIcon( mime = '' ) {
	for ( const [ prefix, icon ] of Object.entries( MIME_ICON ) ) {
		if ( mime.startsWith( prefix ) ) return icon;
	}
	return '📎';
}

function fmt( bytes ) {
	if ( bytes < 1024 ) return bytes + ' B';
	if ( bytes < 1048576 ) return ( bytes / 1024 ).toFixed( 0 ) + ' KB';
	return ( bytes / 1048576 ).toFixed( 1 ) + ' MB';
}

function FilesSection( { files } ) {
	if ( ! files?.length ) return null;

	// Only show general + deliverable files (not internal onboarding uploads)
	const visible = files.filter( f => f.context !== 'internal' );
	if ( ! visible.length ) return null;

	return (
		<div className="cp-section">
			<div className="cp-section-header">
				<h2 className="cp-section-title">📁 Files from your team</h2>
			</div>
			<div className="cp-file-list">
				{ visible.map( f => (
					<a
						key={ f.id }
						href={ f.url }
						target="_blank"
						rel="noreferrer"
						className="cp-file-row"
					>
						<span className="cp-file-icon">{ fileIcon( f.mime_type ) }</span>
						<span className="cp-file-name">{ f.original_name }</span>
						<span className="cp-file-meta">{ fmt( f.size ) }</span>
						<span className="cp-file-download">↓</span>
					</a>
				) ) }
			</div>
		</div>
	);
}

/* ── Checklist section ───────────────────────────────────── */

function ChecklistSection( { checklist, clientId } ) {
	const base = getBasePath();

	// Only show items the client needs to action
	const pending = checklist?.filter( i => i.status !== 'approved' && i.status !== 'not_required' );
	if ( ! pending?.length ) return null;

	const statusLabel = {
		pending:     { text: 'To do',      cls: 'cp-status--muted'  },
		in_progress: { text: 'In progress', cls: 'cp-status--action' },
		submitted:   { text: 'Submitted',   cls: 'cp-status--done'   },
	};

	return (
		<div className="cp-section cp-section--checklist">
			<div className="cp-section-header">
				<h2 className="cp-section-title">
					📋 Things we need from you
					<span className="cp-attention-count" style={ { background: 'var(--primary)' } }>
						{ pending.length }
					</span>
				</h2>
				<Link to={ `${ base }/clients/${ clientId }/checklist` } className="cp-link">
					View all →
				</Link>
			</div>
			<div className="cp-checklist-list">
				{ pending.slice( 0, 5 ).map( item => {
					const s = statusLabel[ item.status ] || statusLabel.pending;
					return (
						<div key={ item.id } className="cp-checklist-row">
							<div className="cp-checklist-dot" />
							<div className="cp-checklist-body">
								<p className="cp-checklist-title">{ item.title }</p>
								{ item.description && (
									<p className="cp-checklist-desc">{ item.description }</p>
								) }
							</div>
							<span className={ `cp-status ${ s.cls }` }>{ s.text }</span>
						</div>
					);
				} ) }
				{ pending.length > 5 && (
					<p className="cp-checklist-more">
						+{ pending.length - 5 } more —{' '}
						<Link to={ `${ base }/clients/${ clientId }/checklist` } className="cp-link">
							view all
						</Link>
					</p>
				) }
			</div>
		</div>
	);
}

/* ── Contracts section ───────────────────────────────────── */

function ContractsSection( { contracts } ) {
	const pending = contracts?.filter( c => c.status === 'sent' );
	if ( ! pending?.length ) return null;

	return (
		<div className="cp-section">
			<div className="cp-section-header">
				<h2 className="cp-section-title">📄 Contracts to review</h2>
			</div>
			{ pending.map( c => (
				<div key={ c.id } className="cp-contract-card">
					<div>
						<p className="cp-contract-title">{ c.title }</p>
						<p className="cp-contract-sub">Please review and sign at your earliest convenience</p>
					</div>
					{ c.file_url && (
						<a
							href={ c.file_url }
							target="_blank"
							rel="noreferrer"
							className="cp-btn cp-btn--outline"
						>
							Open document →
						</a>
					) }
				</div>
			) ) }
		</div>
	);
}

/* ── Design Preview + Feedback ───────────────────────────── */

const LAYOUT_LABELS = {
	sidebar:    '1 · Sidebar Classic',
	commandbar: '2 · Command Bar',
	focus:      '3 · Focus Mode',
	dock:       '4 · Studio Dock',
	split:      '5 · Split Workspace',
};

function DesignPreviewSection( { clientId } ) {
	const toast = useToast();
	const [ layout, setLayout ]   = useState( '' );
	const [ notes, setNotes ]     = useState( '' );
	const [ saved, setSaved ]     = useState( false );
	const [ existing, setExisting ] = useState( null );
	const [ submitting, setSubmitting ] = useState( false );

	useEffect( () => {
		apiFetch( `clients/${ clientId }/design-feedback` )
			.then( res => {
				if ( res?.feedback ) {
					setExisting( res.feedback );
					setLayout( res.feedback.layout );
					setNotes( res.feedback.notes || '' );
					setSaved( true );
				}
			} )
			.catch( () => {} );
	}, [ clientId ] );

	async function handleSubmit( e ) {
		e.preventDefault();
		if ( ! layout ) { toast( 'Please select a layout first.', 'warn' ); return; }
		setSubmitting( true );
		try {
			await apiPost( `clients/${ clientId }/design-feedback`, { layout, notes } );
			setSaved( true );
			setExisting( { layout, notes, submitted_at: 'just now' } );
			toast( 'Thanks! Your preference has been saved.' );
		} catch ( err ) {
			toast( err.message || 'Failed to save.', 'error' );
		} finally {
			setSubmitting( false );
		}
	}

	return (
		<div className="cp-section cp-section--design-preview">
			<div className="cp-section-header">
				<h2 className="cp-section-title">Portal Design Preview</h2>
				<p className="cp-section-sub">
					Explore the 5 layout directions we're considering for your portal. Use the bar at the bottom of the preview to switch between them, then tell us which one you prefer.
				</p>
			</div>

			<div style={ { borderRadius: 10, overflow: 'hidden', border: '1px solid var(--duo-border, rgba(0,0,0,0.1))', marginBottom: 24 } }>
				<iframe
					src="http://localhost:4444"
					title="Portal Design Preview"
					style={ { width: '100%', height: 640, border: 'none', display: 'block' } }
					loading="lazy"
				/>
			</div>

			<form onSubmit={ handleSubmit } className="cp-design-form">
				<h3 className="cp-design-form__title">
					{ saved ? '✓ Your preference (update anytime)' : 'Which layout do you prefer?' }
				</h3>

				<div className="cp-design-form__options">
					{ Object.entries( LAYOUT_LABELS ).map( ( [ key, label ] ) => (
						<label key={ key } className={ `cp-design-option${ layout === key ? ' cp-design-option--selected' : '' }` }>
							<input
								type="radio"
								name="layout"
								value={ key }
								checked={ layout === key }
								onChange={ () => { setLayout( key ); setSaved( false ); } }
							/>
							<span className="cp-design-option__label">{ label }</span>
						</label>
					) ) }
				</div>

				<textarea
					className="cp-design-form__notes"
					placeholder="Any notes or feedback? (optional)"
					value={ notes }
					rows={ 3 }
					onChange={ e => { setNotes( e.target.value ); setSaved( false ); } }
				/>

				<button type="submit" className="cp-design-form__submit" disabled={ submitting || ! layout }>
					{ submitting ? 'Saving…' : saved ? 'Update preference' : 'Submit preference' }
				</button>

				{ existing && (
					<p className="cp-design-form__saved-note">
						Last saved: <strong>{ LAYOUT_LABELS[ existing.layout ] }</strong>{ existing.submitted_at ? ` · ${ existing.submitted_at }` : '' }
					</p>
				) }
			</form>
		</div>
	);
}

/* ── Main page ───────────────────────────────────────────── */

export default function ClientPortal() {
	const { clientId } = useParams();
	const { user }     = useAuth();
	const toast        = useToast();

	const [ data, setData ]     = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ]   = useState( null );
	const [ files, setFiles ]   = useState( [] );

	const load = useCallback( () => {
		apiFetch( `clients/${ clientId }/overview` )
			.then( setData )
			.catch( err => setError( err.message ) )
			.finally( () => setLoading( false ) );
		apiFetch( `clients/${ clientId }/files` )
			.then( res => setFiles( res || [] ) )
			.catch( () => {} ); // non-fatal
	}, [ clientId ] );

	useEffect( () => { load(); }, [ load ] );

	async function handleAction( id, action, notes ) {
		try {
			const result = await apiPost( `deliverables/${ id }/${ action }`, notes ? { notes } : undefined );
			if ( result.overLimit ) {
				toast( 'Revision limit reached — additional revisions may be billed.', 'warn' );
			} else {
				toast( action === 'approve' ? '✓ Approved!' : 'Feedback sent — we\'re on it.' );
			}
			load();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	if ( loading ) return <PageLoading />;
	if ( error )   return <p className="duo-error duo-error--page">{ error }</p>;
	if ( ! data )  return <p className="duo-error duo-error--page">Not found.</p>;

	const { client, deliverables = [], messages = [], phases = [], contracts = [], checklist = [] } = data;

	const needsReview   = deliverables.filter( d => d.status === 'in_review' );
	const allOthers     = deliverables.filter( d => d.status !== 'in_review' );

	const agencyName    = window.duoPortal?.portalName || 'Your Agency';
	const firstName     = user?.display_name?.split( ' ' )[ 0 ] || 'there';

	return (
		<div className="cp-wrap">

			{/* ── Welcome ─────────────────────────────────── */}
			<div className="cp-welcome">
				<div className="cp-welcome-inner">
					<p className="cp-greeting">Welcome back, { firstName } 👋</p>
					<h1 className="cp-project-name">{ client.name }</h1>
					<p className="cp-agency-tag">Managed by { agencyName }</p>
				</div>
			</div>

			{/* ── Design Preview (shown for all clients with a preview available) */}
			<DesignPreviewSection clientId={ clientId } />

			{/* ── Contracts ───────────────────────────────── */}
			<ContractsSection contracts={ contracts } />

			{/* ── Action needed ───────────────────────────── */}
			{ needsReview.length > 0 && (
				<div className="cp-section cp-section--attention">
					<div className="cp-section-header">
						<h2 className="cp-section-title">
							🔔 Needs your attention
							<span className="cp-attention-count">{ needsReview.length }</span>
						</h2>
					</div>
					{ needsReview.map( d => (
						<AttentionCard key={ d.id } deliverable={ d } onAction={ handleAction } />
					) ) }
				</div>
			) }

			{/* ── Project progress ────────────────────────── */}
			{ phases.length > 0 && (
				<div className="cp-section">
					<PhaseStepper phases={ phases } />
				</div>
			) }

			{/* ── All deliverables ────────────────────────── */}
			{ allOthers.length > 0 && (
				<div className="cp-section">
					<div className="cp-section-header">
						<h2 className="cp-section-title">Your deliverables</h2>
					</div>
					<div className="cp-tile-grid">
						{ allOthers.map( d => (
							<DeliverableTile key={ d.id } deliverable={ d } />
						) ) }
					</div>
				</div>
			) }

			{/* ── Checklist ───────────────────────────────── */}
			<ChecklistSection checklist={ checklist } clientId={ clientId } />

			{/* ── Files ───────────────────────────────────── */}
			<FilesSection files={ files } />

			{/* ── Messages ────────────────────────────────── */}
			<div className="cp-section">
				<MessagesPanel clientId={ clientId } messages={ messages } />
			</div>

		</div>
	);
}
