/**
 * Thin wrapper around fetch for the Duo REST API.
 * Reads config injected by wp_localize_script.
 */

function getConfig() {
	return window.duoPortal || {
		restUrl: '/wp-json/duo/v1/',
		nonce: '',
		basePath: '/portal',
	};
}

export async function apiFetch( endpoint, options = {} ) {
	const { restUrl, nonce } = getConfig();
	const { method = 'GET', body } = options;

	const headers = { 'X-WP-Nonce': nonce };

	if ( body ) {
		headers['Content-Type'] = 'application/json';
	}

	const res = await fetch( restUrl + endpoint, {
		method,
		credentials: 'same-origin',
		headers,
		body: body ? JSON.stringify( body ) : undefined,
	} );

	if ( ! res.ok ) {
		const err = await res.json().catch( () => ( {} ) );
		throw new Error( err.message || `API error ${ res.status }` );
	}

	return res.json();
}

export function apiPost( endpoint, body ) {
	return apiFetch( endpoint, { method: 'POST', body } );
}

export function apiPatch( endpoint, body ) {
	return apiFetch( endpoint, { method: 'PATCH', body } );
}

export function apiPut( endpoint, body ) {
	return apiFetch( endpoint, { method: 'PUT', body } );
}

export function apiDelete( endpoint ) {
	return apiFetch( endpoint, { method: 'DELETE' } );
}

/**
 * Upload a file via multipart/form-data.
 * @param {string} endpoint
 * @param {File} file
 * @param {Object} fields  Extra POST fields (context, deliverable_id…)
 */
export async function apiUpload( endpoint, file, fields = {} ) {
	const { restUrl, nonce } = getConfig();

	const formData = new FormData();
	formData.append( 'file', file );
	Object.entries( fields ).forEach( ( [ k, v ] ) => formData.append( k, v ) );

	const res = await fetch( restUrl + endpoint, {
		method:      'POST',
		credentials: 'same-origin',
		headers:     { 'X-WP-Nonce': nonce },
		body:        formData,
	} );

	if ( ! res.ok ) {
		const err = await res.json().catch( () => ( {} ) );
		throw new Error( err.message || `Upload error ${ res.status }` );
	}

	return res.json();
}

export function getBasePath() {
	return getConfig().basePath;
}
