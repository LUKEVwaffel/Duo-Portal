/**
 * Flare — client-side error reporting for Duo Portal.
 *
 * Automatically catches:
 *   - Uncaught JS exceptions  (window.onerror)
 *   - Unhandled promise rejections  (window.onunhandledrejection)
 *
 * Manual reporting:
 *   import { flareReport } from './flare';
 *   flareReport( 'Something broke on my end', 'user_report' );
 */

import { apiFetch } from './api';

/** Dedupe: don't send the same message twice per page load. */
const _seen = new Set();

/**
 * Send an event to the Flare REST endpoint.
 *
 * @param {string} message
 * @param {'js_error'|'js_promise'|'user_report'} type
 * @param {string} [stack]
 */
export async function flareReport( message, type = 'js_error', stack = '' ) {
	if ( ! message ) return;

	const key = type + ':' + message.slice( 0, 120 );
	if ( _seen.has( key ) ) return;
	_seen.add( key );

	try {
		await apiFetch( 'flare', {
			method: 'POST',
			body: {
				type,
				message: String( message ).slice( 0, 1000 ),
				url:     window.location.href,
				stack:   String( stack || '' ).slice( 0, 5000 ),
			},
		} );
	} catch {
		// Never throw from the error reporter itself.
	}
}

/**
 * Install global handlers. Called once from main.jsx.
 */
export function installFlare() {
	window.addEventListener( 'error', ( event ) => {
		// Ignore cross-origin script errors (no useful info anyway).
		if ( ! event.message || event.message === 'Script error.' ) return;

		flareReport(
			event.message,
			'js_error',
			event.error?.stack || `${event.filename}:${event.lineno}:${event.colno}`
		);
	} );

	window.addEventListener( 'unhandledrejection', ( event ) => {
		const reason = event.reason;
		const message = reason instanceof Error
			? reason.message
			: String( reason ?? 'Unhandled promise rejection' );
		const stack   = reason instanceof Error ? reason.stack : '';

		flareReport( message, 'js_promise', stack );
	} );
}
