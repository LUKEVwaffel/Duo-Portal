import React from 'react';

/**
 * SVG circular progress ring.
 * @param {number} pct     - 0–100
 * @param {number} size    - diameter in px (default 40)
 * @param {number} stroke  - ring thickness in px (default 4)
 * @param {string} color   - ring fill color (default var(--primary))
 * @param {boolean} label  - show pct text in the centre
 */
export default function ProgressRing( { pct = 0, size = 40, stroke = 4, color, label = true } ) {
	const r       = ( size - stroke ) / 2;
	const circ    = 2 * Math.PI * r;
	const clamped = Math.min( 100, Math.max( 0, pct ) );
	const dash    = ( clamped / 100 ) * circ;
	const gap     = circ - dash;
	const cx      = size / 2;
	const ringColor = color || 'var(--primary)';

	return (
		<svg
			width={ size }
			height={ size }
			viewBox={ `0 0 ${ size } ${ size }` }
			className="duo-progress-ring"
			aria-label={ `${ clamped }% complete` }
		>
			{/* Track */}
			<circle
				cx={ cx }
				cy={ cx }
				r={ r }
				fill="none"
				stroke="var(--border)"
				strokeWidth={ stroke }
			/>
			{/* Progress */}
			<circle
				cx={ cx }
				cy={ cx }
				r={ r }
				fill="none"
				stroke={ ringColor }
				strokeWidth={ stroke }
				strokeLinecap="round"
				strokeDasharray={ `${ dash } ${ gap }` }
				transform={ `rotate(-90 ${ cx } ${ cx })` }
				style={ { transition: 'stroke-dasharray 0.6s var(--ease-spring)' } }
			/>
			{ label && (
				<text
					x={ cx }
					y={ cx }
					textAnchor="middle"
					dominantBaseline="central"
					fontSize={ size * 0.26 }
					fontWeight="600"
					fill="var(--text-primary)"
					fontFamily="Montserrat, sans-serif"
				>
					{ clamped }%
				</text>
			) }
		</svg>
	);
}
