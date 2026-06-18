import { useState, useEffect, useRef } from 'react';

/**
 * Animates from 0 → target over `duration` ms using easeOut.
 * Returns the current animated value (rounded integer).
 */
export function useCountUp( target, duration = 800 ) {
	const [ value, setValue ] = useState( 0 );
	const frameRef = useRef( null );

	useEffect( () => {
		if ( ! target ) { setValue( 0 ); return; }

		let start = null;
		const from = 0;
		const to   = Number( target );

		function step( ts ) {
			if ( ! start ) start = ts;
			const progress = Math.min( ( ts - start ) / duration, 1 );
			// easeOutCubic
			const ease = 1 - Math.pow( 1 - progress, 3 );
			setValue( Math.round( from + ( to - from ) * ease ) );
			if ( progress < 1 ) {
				frameRef.current = requestAnimationFrame( step );
			}
		}

		frameRef.current = requestAnimationFrame( step );
		return () => cancelAnimationFrame( frameRef.current );
	}, [ target, duration ] );

	return value;
}
