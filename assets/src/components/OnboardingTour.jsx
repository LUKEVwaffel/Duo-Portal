import { useState, useEffect } from 'react';

const STORAGE_KEY = 'duo_portal_tour_done';

const STEPS = [
	{
		title:   'Welcome to your Client Portal',
		message: 'This is your dedicated space to track your project from start to finish. Let\'s take a quick tour.',
		icon:    '👋',
	},
	{
		title:   'Track Milestones',
		message: 'See exactly where your project stands with real-time milestone updates and due dates.',
		icon:    '🏁',
	},
	{
		title:   'Review Deliverables',
		message: 'Preview, approve, or request changes on any deliverable directly from here — no email chains.',
		icon:    '✅',
	},
	{
		title:   'Manage Documents',
		message: 'Access all shared files and contracts in one place. Sign contracts digitally without printing anything.',
		icon:    '📄',
	},
	{
		title:   'Stay in Touch',
		message: 'Use the Inbox to message your agency team directly. You\'ll get email notifications for important updates.',
		icon:    '💬',
	},
];

/**
 * One-time welcome tour shown to new client users on first portal visit.
 * Controlled by localStorage so it only shows once per browser.
 * Pass `force={true}` to always show (for testing).
 */
export default function OnboardingTour( { force = false } ) {
	const [ visible, setVisible ] = useState( false );
	const [ step, setStep ]       = useState( 0 );

	useEffect( () => {
		const done = localStorage.getItem( STORAGE_KEY );
		if ( force || ! done ) {
			// Small delay so it doesn't flash on initial load
			const t = setTimeout( () => setVisible( true ), 600 );
			return () => clearTimeout( t );
		}
	}, [ force ] );

	function dismiss() {
		localStorage.setItem( STORAGE_KEY, '1' );
		setVisible( false );
	}

	function next() {
		if ( step < STEPS.length - 1 ) {
			setStep( s => s + 1 );
		} else {
			dismiss();
		}
	}

	if ( ! visible ) return null;

	const current = STEPS[ step ];

	return (
		<div className="duo-tour-overlay" role="dialog" aria-modal="true" aria-label="Welcome tour">
			<div className="duo-tour-modal">
				<div className="duo-tour-icon">{ current.icon }</div>
				<h2 className="duo-tour-title">{ current.title }</h2>
				<p className="duo-tour-message">{ current.message }</p>

				<div className="duo-tour-dots">
					{ STEPS.map( ( _, i ) => (
						<button
							key={ i }
							className={ `duo-tour-dot${ i === step ? ' active' : '' }` }
							onClick={ () => setStep( i ) }
							aria-label={ `Go to step ${ i + 1 }` }
						/>
					) ) }
				</div>

				<div className="duo-tour-actions">
					<button className="duo-btn duo-btn--ghost duo-btn--sm" onClick={ dismiss }>
						Skip tour
					</button>
					<button className="duo-btn duo-btn--primary" onClick={ next }>
						{ step < STEPS.length - 1 ? 'Next →' : 'Get started' }
					</button>
				</div>
			</div>
		</div>
	);
}
