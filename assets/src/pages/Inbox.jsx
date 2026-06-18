import { useState, useEffect, useCallback, useRef } from 'react';
import { useSearchParams } from 'react-router-dom';
import { apiFetch, apiPost } from '../api';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';

// Mark all messages as read when Inbox is mounted.
function useMarkRead() {
	useEffect( () => {
		apiFetch( 'inbox/mark-read', { method: 'POST' } ).catch( () => {} );
	}, [] );
}

export default function Inbox() {
	useMarkRead();
	const [ searchParams ] = useSearchParams();
	const preselectedClient = searchParams.get( 'client' );

	const [ clients, setClients ] = useState( [] );
	const [ selectedClientId, setSelectedClientId ] = useState( preselectedClient || '' );
	const [ messages, setMessages ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ sending, setSending ] = useState( false );
	const [ draft, setDraft ] = useState( '' );
	const messagesEndRef = useRef( null );
	const toast = useToast();

	useEffect( () => {
		apiFetch( 'clients' )
			.then( ( cls ) => {
				setClients( cls );
				if ( ! selectedClientId && cls.length > 0 ) {
					setSelectedClientId( String( cls[ 0 ].id ) );
				}
			} )
			.catch( () => toast( 'Failed to load clients.', 'error' ) )
			.finally( () => setLoading( false ) );
	}, [] );

	const loadMessages = useCallback( () => {
		if ( ! selectedClientId ) return;
		apiFetch( `clients/${ selectedClientId }/overview` )
			.then( ( data ) => setMessages( data.messages || [] ) )
			.catch( () => {} );
	}, [ selectedClientId ] );

	useEffect( () => { loadMessages(); }, [ loadMessages ] );

	useEffect( () => {
		messagesEndRef.current?.scrollIntoView( { behavior: 'smooth' } );
	}, [ messages ] );

	const selectedClient = clients.find( ( c ) => String( c.id ) === String( selectedClientId ) );

	async function handleSend( e ) {
		e.preventDefault();
		if ( ! draft.trim() || ! selectedClientId ) return;

		setSending( true );
		try {
			await apiPost( `clients/${ selectedClientId }/messages`, { body: draft.trim() } );
			setDraft( '' );
			loadMessages();
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSending( false );
		}
	}

	if ( loading ) return <PageLoading />;

	return (
		<div>
			<div className="duo-section-header" style={ { marginBottom: '1.25rem' } }>
				<h1 style={ { fontSize: '1.5rem', fontWeight: 700, letterSpacing: '-0.02em' } }>Inbox</h1>
				{ clients.length > 0 && (
					<div style={ { display: 'flex', alignItems: 'center', gap: '0.5rem' } }>
						<label className="duo-label" style={ { margin: 0 } }>Client:</label>
						<select
							className="duo-input duo-input--select"
							value={ selectedClientId }
							onChange={ ( e ) => setSelectedClientId( e.target.value ) }
						>
							{ clients.map( ( c ) => (
								<option key={ c.id } value={ c.id }>{ c.name }</option>
							) ) }
						</select>
					</div>
				) }
			</div>

			{ clients.length === 0 ? (
				<div className="duo-card" style={ { padding: '3rem', textAlign: 'center' } }>
					<span style={ { fontSize: '2.5rem', display: 'block', marginBottom: '0.75rem' } }>💬</span>
					<p className="duo-placeholder">No clients found.</p>
				</div>
			) : (
				<div className="duo-card duo-inbox-card">
					{ selectedClient && (
						<div style={ {
							padding: '0.875rem 1.375rem',
							borderBottom: '1px solid var(--border)',
							background: 'var(--bg)',
							display: 'flex',
							alignItems: 'center',
							gap: '0.625rem',
						} }>
							<div style={ {
								width: 34,
								height: 34,
								borderRadius: '50%',
								background: 'linear-gradient(135deg, var(--primary) 0%, #7c3aed 100%)',
								display: 'flex',
								alignItems: 'center',
								justifyContent: 'center',
								color: '#fff',
								fontWeight: 700,
								fontSize: '0.875rem',
								flexShrink: 0,
							} }>
								{ selectedClient.name.charAt( 0 ).toUpperCase() }
							</div>
							<div>
								<p style={ { fontWeight: 600, fontSize: '0.9375rem', color: 'var(--text-primary)' } }>
									{ selectedClient.name }
								</p>
								<p className="duo-meta">{ messages.length } message{ messages.length !== 1 ? 's' : '' }</p>
							</div>
						</div>
					) }

					<div className="duo-inbox-messages">
						{ messages.length === 0 ? (
							<div className="duo-empty" style={ { margin: 'auto' } }>
								<span className="duo-empty-icon">✉️</span>
								<p>No messages yet. Say hello!</p>
							</div>
						) : (
							<>
								{ messages.map( ( msg, i ) => (
									<div
										key={ msg.id }
										className={ `duo-message duo-message--${ msg.author_type }` }
										style={ { animationDelay: `${ Math.min( i * 30, 300 ) }ms` } }
									>
										<div className="duo-message-header">
											<strong>{ msg.author_name }</strong>
											<span>{ new Date( msg.created_at ).toLocaleString() }</span>
										</div>
										<p>{ msg.body }</p>
									</div>
								) ) }
								<div ref={ messagesEndRef } />
							</>
						) }
					</div>

					<form className="duo-compose" onSubmit={ handleSend }>
						<textarea
							className="duo-input duo-compose-input"
							placeholder="Type a message… (Enter to send)"
							rows="2"
							value={ draft }
							onChange={ ( e ) => setDraft( e.target.value ) }
							onKeyDown={ ( e ) => {
								if ( e.key === 'Enter' && ! e.shiftKey ) {
									e.preventDefault();
									handleSend( e );
								}
							} }
						/>
						<button
							className="duo-btn duo-btn--primary"
							type="submit"
							disabled={ sending || ! draft.trim() }
						>
							{ sending ? (
								<span className="duo-spinner duo-spinner--sm" style={ { borderTopColor: '#fff', borderColor: 'rgba(255,255,255,0.3)' } } />
							) : 'Send' }
						</button>
					</form>
				</div>
			) }
		</div>
	);
}
