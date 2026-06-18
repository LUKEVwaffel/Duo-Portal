import { createContext, useContext, useState, useCallback, useRef } from 'react';

const ToastContext = createContext( null );

export function ToastProvider( { children } ) {
	const [ toasts, setToasts ] = useState( [] );
	const timers = useRef( {} );

	const dismiss = useCallback( ( id ) => {
		clearTimeout( timers.current[ id ] );
		delete timers.current[ id ];
		setToasts( ( prev ) => prev.map( ( t ) =>
			t.id === id ? { ...t, exiting: true } : t
		) );
		setTimeout( () => {
			setToasts( ( prev ) => prev.filter( ( t ) => t.id !== id ) );
		}, 230 );
	}, [] );

	const toast = useCallback( ( message, type = 'success' ) => {
		const id = Date.now() + Math.random();
		setToasts( ( prev ) => [ ...prev, { id, message, type, exiting: false } ] );
		timers.current[ id ] = setTimeout( () => dismiss( id ), 4000 );
	}, [ dismiss ] );

	return (
		<ToastContext.Provider value={ { toast } }>
			{ children }
			<ToastContainer toasts={ toasts } onDismiss={ dismiss } />
		</ToastContext.Provider>
	);
}

export function useToast() {
	return useContext( ToastContext )?.toast ?? ( () => {} );
}

const ICONS = { success: '✓', error: '✕', info: 'ℹ' };

function ToastContainer( { toasts, onDismiss } ) {
	if ( toasts.length === 0 ) return null;

	return (
		<div className="duo-toast-container" role="region" aria-label="Notifications">
			{ toasts.map( ( t ) => (
				<div
					key={ t.id }
					className={ `duo-toast duo-toast--${ t.type }${ t.exiting ? ' duo-toast--exiting' : '' }` }
					role="alert"
				>
					<span className="duo-toast-icon">{ ICONS[ t.type ] ?? ICONS.info }</span>
					<span className="duo-toast-body">{ t.message }</span>
					<button
						className="duo-toast-close"
						onClick={ () => onDismiss( t.id ) }
						aria-label="Dismiss"
					>
						&times;
					</button>
				</div>
			) ) }
		</div>
	);
}
