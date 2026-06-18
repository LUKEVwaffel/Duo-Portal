import { createContext, useContext, useState, useEffect } from 'react';
import { apiFetch } from './api';

const AuthContext = createContext( null );

/**
 * isAgency is injected server-side via wp_localize_script so we never have to
 * guess role names on the client. Falls back to role check for dev environments.
 */
function resolveIsAgency( user ) {
	if ( window.duoPortal?.isAgency !== undefined ) {
		return !! window.duoPortal.isAgency;
	}
	if ( ! user ) return false;
	return user.roles.includes( 'administrator' );
}

function resolveIsStaff( user ) {
	if ( window.duoPortal?.isStaff !== undefined ) {
		return !! window.duoPortal.isStaff;
	}
	if ( ! user ) return false;
	return user.roles.includes( 'duo_staff' );
}

export function AuthProvider( { children } ) {
	const [ user, setUser ] = useState( null );
	const [ loading, setLoading ] = useState( true );

	useEffect( () => {
		apiFetch( 'me' )
			.then( setUser )
			.catch( () => setUser( null ) )
			.finally( () => setLoading( false ) );
	}, [] );

	const isAgency = resolveIsAgency( user );
	const isStaff  = resolveIsStaff( user );

	return (
		<AuthContext.Provider value={ { user, loading, isAgency, isStaff } }>
			{ children }
		</AuthContext.Provider>
	);
}

export function useAuth() {
	return useContext( AuthContext );
}

export function useIsAgency() {
	return useContext( AuthContext )?.isAgency ?? false;
}

export function useIsStaff() {
	return useContext( AuthContext )?.isStaff ?? false;
}
