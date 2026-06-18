import { useState, useRef, useCallback } from 'react';
import { apiUpload, apiDelete } from '../api';

const ICON_MAP = {
	'image/':       '🖼️',
	'application/pdf': '📄',
	'video/':       '🎬',
	'audio/':       '🎵',
	'text/':        '📝',
};

function fileIcon( mime ) {
	if ( ! mime ) return '📎';
	for ( const [ prefix, icon ] of Object.entries( ICON_MAP ) ) {
		if ( mime.startsWith( prefix ) ) return icon;
	}
	return '📎';
}

function formatSize( bytes ) {
	if ( bytes < 1024 )        return bytes + ' B';
	if ( bytes < 1024 * 1024 ) return ( bytes / 1024 ).toFixed( 1 ) + ' KB';
	return ( bytes / ( 1024 * 1024 ) ).toFixed( 1 ) + ' MB';
}

/**
 * @param {string}   clientId
 * @param {string}   context         'onboarding' | 'deliverable' | 'general'
 * @param {number}   [deliverableId]
 * @param {object[]} files           Current file list (from parent state)
 * @param {Function} onFilesChange   Called with updated file list after upload/delete
 * @param {boolean}  [readOnly]      Clients can view but not upload/delete in some contexts
 * @param {Function} toast
 */
export default function FileUploader( {
	clientId,
	context = 'general',
	deliverableId,
	files = [],
	onFilesChange,
	readOnly = false,
	toast,
} ) {
	const [ uploading, setUploading ] = useState( false );
	const [ dragging, setDragging ]   = useState( false );
	const [ progress, setProgress ]   = useState( null );
	const inputRef                    = useRef( null );

	const endpoint = `clients/${ clientId }/files`;

	const uploadFile = useCallback( async ( file ) => {
		setUploading( true );
		setProgress( file.name );
		try {
			const extra = { context };
			if ( deliverableId ) extra.deliverable_id = deliverableId;
			const result = await apiUpload( endpoint, file, extra );
			onFilesChange( [ result, ...files ] );
			toast( `"${ file.name }" uploaded.` );
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setUploading( false );
			setProgress( null );
		}
	}, [ clientId, context, deliverableId, files, onFilesChange, toast ] );

	function handleFiles( fileList ) {
		const arr = Array.from( fileList );
		if ( ! arr.length ) return;
		// Upload sequentially
		arr.reduce( ( p, f ) => p.then( () => uploadFile( f ) ), Promise.resolve() );
	}

	function handleDrop( e ) {
		e.preventDefault();
		setDragging( false );
		handleFiles( e.dataTransfer.files );
	}

	async function handleDelete( fileId, fileName ) {
		try {
			await apiDelete( `files/${ fileId }` );
			onFilesChange( files.filter( f => f.id !== fileId ) );
			toast( `"${ fileName }" deleted.` );
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	return (
		<div className="duo-file-uploader">
			{ ! readOnly && (
				<div
					className={ `duo-drop-zone${ dragging ? ' duo-drop-zone--active' : '' }${ uploading ? ' duo-drop-zone--uploading' : '' }` }
					onClick={ () => ! uploading && inputRef.current?.click() }
					onDragOver={ ( e ) => { e.preventDefault(); setDragging( true ); } }
					onDragLeave={ () => setDragging( false ) }
					onDrop={ handleDrop }
				>
					<input
						ref={ inputRef }
						type="file"
						multiple
						style={ { display: 'none' } }
						onChange={ ( e ) => handleFiles( e.target.files ) }
					/>
					{ uploading ? (
						<>
							<span className="duo-spinner" style={ { width: 24, height: 24, margin: '0 auto 0.5rem' } } />
							<p className="duo-meta">Uploading { progress }…</p>
						</>
					) : (
						<>
							<span style={ { fontSize: '1.75rem', display: 'block', marginBottom: '0.5rem' } }>☁️</span>
							<p style={ { fontWeight: 500, fontSize: '0.875rem', marginBottom: '0.2rem' } }>
								{ dragging ? 'Drop to upload' : 'Drag files here or click to browse' }
							</p>
							<p className="duo-meta">Any file type accepted</p>
						</>
					) }
				</div>
			) }

			{ files.length > 0 && (
				<ul className="duo-file-list">
					{ files.map( ( f, i ) => (
						<li
							key={ f.id }
							className="duo-file-item"
							style={ { animation: `duo-fade-in-up 200ms var(--ease-out) ${ i * 30 }ms both` } }
						>
							<span className="duo-file-icon">{ fileIcon( f.mime_type ) }</span>
							<div className="duo-file-info">
								<a href={ f.url } target="_blank" rel="noopener noreferrer" className="duo-file-name">
									{ f.original_name }
								</a>
								<span className="duo-meta">
									{ formatSize( f.size ) } · { f.uploaded_by_name } · { new Date( f.created_at ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric' } ) }
								</span>
							</div>
							{ ! readOnly && (
								<button
									className="duo-btn duo-btn--sm duo-btn--outline"
									style={ { color: 'var(--danger)', borderColor: 'transparent', padding: '0.25rem 0.375rem' } }
									onClick={ () => handleDelete( f.id, f.original_name ) }
									title="Delete file"
								>
									✕
								</button>
							) }
						</li>
					) ) }
				</ul>
			) }

			{ files.length === 0 && readOnly && (
				<p className="duo-meta" style={ { padding: '0.5rem 0' } }>No files uploaded yet.</p>
			) }
		</div>
	);
}
