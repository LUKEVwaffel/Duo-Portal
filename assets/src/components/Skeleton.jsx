export function Skeleton( { height = '0.875rem', width = '100%', style = {} } ) {
	return (
		<span
			className="duo-skeleton"
			style={ { height, width, display: 'block', ...style } }
		/>
	);
}

export function SkeletonCard( { lines = 3 } ) {
	const widths = [ '55%', '80%', '65%', '72%', '48%' ];
	return (
		<div className="duo-card">
			<Skeleton height="1rem" width="45%" style={ { marginBottom: '1rem' } } />
			{ Array.from( { length: lines } ).map( ( _, i ) => (
				<Skeleton
					key={ i }
					height="0.75rem"
					width={ widths[ i % widths.length ] }
					style={ { marginBottom: i < lines - 1 ? '0.625rem' : 0 } }
				/>
			) ) }
		</div>
	);
}

/**
 * Full-page loading state with animated Duo logo.
 * Three stacked paths animate in with staggered delays, then pulse.
 */
export function PageLoading( { label } ) {
	return (
		<div className="duo-page-loading">
			<div className="duo-logo-loader">
				<svg className="duo-logo-loader__svg" viewBox="0 0 24 24" aria-hidden="true">
					<path
						className="duo-logo-loader__layer"
						style={ { animationDelay: '0ms' } }
						d="M12 2L2 7l10 5 10-5-10-5z"
					/>
					<path
						className="duo-logo-loader__layer"
						style={ { animationDelay: '140ms' } }
						d="M2 12l10 5 10-5"
					/>
					<path
						className="duo-logo-loader__layer"
						style={ { animationDelay: '280ms' } }
						d="M2 17l10 5 10-5"
					/>
				</svg>
			</div>
			{ label && <p className="duo-page-loading__label">{ label }</p> }
		</div>
	);
}

/**
 * Three bouncing dots for inline or section-level loading.
 * size: 'sm' | 'md' (default)
 */
export function PulseLoader( { size = 'md' } ) {
	return (
		<span className={ `duo-pulse-loader duo-pulse-loader--${ size }` } aria-label="Loading">
			<span style={ { animationDelay: '0ms' } } />
			<span style={ { animationDelay: '160ms' } } />
			<span style={ { animationDelay: '320ms' } } />
		</span>
	);
}

/**
 * Indeterminate horizontal progress bar.
 * Use at the top of a card/section while async data loads.
 */
export function BarLoader() {
	return (
		<div className="duo-bar-loader" role="progressbar" aria-label="Loading">
			<div className="duo-bar-loader__fill" />
		</div>
	);
}
