import { useState, useEffect, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPatch, getBasePath } from '../api';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ClientTabBar from '../components/ClientTabBar';

const SECTIONS = [
	{
		key: 'business',
		icon: '🏢',
		title: 'Business Info',
		fields: [
			{ key: 'business_name',     label: 'Business Name',              type: 'text' },
			{ key: 'phone',             label: 'Phone Number',               type: 'text' },
			{ key: 'website',           label: 'Website URL',                type: 'text' },
			{ key: 'address',           label: 'Business Address',           type: 'textarea' },
			{ key: 'service_areas',     label: 'Service Areas',              type: 'textarea', hint: 'Cities or regions you serve.' },
			{ key: 'services_offered',  label: 'Services Offered',           type: 'textarea', hint: 'All services you provide.' },
			{ key: 'offers_promotions', label: 'Current Offers / Promos',    type: 'textarea', hint: 'Active deals or seasonal promotions.' },
		],
	},
	{
		key: 'brand',
		icon: '🎨',
		title: 'Brand Assets',
		fields: [
			{ key: 'brand_colors',      label: 'Brand Colors',               type: 'text',     hint: 'Hex codes or names, e.g. #2563EB, Navy' },
			{ key: 'brand_fonts',       label: 'Brand Fonts',                type: 'text',     hint: 'Font names used in your brand' },
			{ key: 'logo_url',          label: 'Logo URL or Drive Link',     type: 'text',     hint: 'Link to your logo file(s)' },
			{ key: 'brand_description', label: 'Brand Personality',          type: 'textarea', hint: 'Describe your brand tone and style.' },
			{ key: 'target_audience',   label: 'Target Audience',            type: 'textarea', hint: 'Who are your ideal customers?' },
		],
	},
	{
		key: 'access',
		icon: '🔑',
		title: 'Account Access',
		hint: 'Check each box once you\'ve granted agency access to that platform.',
		fields: [
			{ key: 'gbp_access', label: 'Google Business Profile (GBP)', type: 'checkbox' },
			{ key: 'ga4_access', label: 'Google Analytics 4 (GA4)',       type: 'checkbox' },
			{ key: 'gsc_access', label: 'Google Search Console (GSC)',    type: 'checkbox' },
			{ key: 'ads_access', label: 'Google Ads / Meta Ads',          type: 'checkbox' },
		],
	},
	{
		key: 'billing',
		icon: '💳',
		title: 'Billing',
		fields: [
			{ key: 'billing_contact_name',  label: 'Billing Contact Name',     type: 'text' },
			{ key: 'billing_contact_email', label: 'Billing Contact Email',    type: 'text' },
			{ key: 'billing_method',        label: 'Preferred Payment Method', type: 'text', hint: 'e.g. Credit card, ACH, check' },
		],
	},
	{
		key: 'notes',
		icon: '📝',
		title: 'Notes',
		fields: [
			{ key: 'notes', label: 'Additional Notes', type: 'textarea', hint: 'Anything else we should know before starting.' },
		],
	},
];

const COMPLETION_KEYS = [
	'business_name', 'phone', 'service_areas', 'services_offered',
	'brand_colors', 'logo_url', 'target_audience',
	'gbp_access', 'ga4_access', 'billing_contact_email',
];

export default function Onboarding() {
	const { clientId } = useParams();
	const base = getBasePath();
	const toast = useToast();

	const [ form, setForm ] = useState( {} );
	const [ loading, setLoading ] = useState( true );
	const [ saving, setSaving ] = useState( false );
	const [ activeSection, setActiveSection ] = useState( 'business' );

	const load = useCallback( () => {
		apiFetch( `clients/${ clientId }/onboarding` )
			.then( setForm )
			.catch( () => toast( 'Failed to load onboarding form.', 'error' ) )
			.finally( () => setLoading( false ) );
	}, [ clientId, toast ] );

	useEffect( () => { load(); }, [ load ] );

	function set( key, value ) {
		setForm( ( prev ) => ( { ...prev, [ key ]: value } ) );
	}

	async function handleSave( e ) {
		e.preventDefault();
		setSaving( true );
		try {
			await apiPatch( `clients/${ clientId }/onboarding`, form );
			toast( 'Changes saved.' );
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	if ( loading ) return <PageLoading />;

	const filled = COMPLETION_KEYS.filter( ( k ) => {
		const v = form[ k ];
		return v !== null && v !== undefined && v !== '' && +v !== 0;
	} );
	const pct = Math.round( ( filled.length / COMPLETION_KEYS.length ) * 100 );

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<h1>Intake Form</h1>
			</div>
			<ClientTabBar clientId={ clientId } />

			{/* Progress header */}
			<div className="duo-card" style={ { marginBottom: '1.5rem', padding: '1.125rem 1.375rem' } }>
				<div style={ { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.75rem' } }>
					<span style={ { fontWeight: 600, fontSize: '0.9375rem' } }>
						{ pct === 100 ? '🎉 Intake complete!' : `${ pct }% complete` }
					</span>
					<span className="duo-meta">{ filled.length } of { COMPLETION_KEYS.length } key fields</span>
				</div>
				<div className="duo-progress-row">
					<div className="duo-progress-bar">
						<div className="duo-progress-fill" style={ { width: `${ pct }%` } } />
					</div>
				</div>
			</div>

			{/* Section tabs */}
			<div style={ { display: 'flex', gap: '0.375rem', flexWrap: 'wrap', marginBottom: '1.25rem' } }>
				{ SECTIONS.map( ( s ) => (
					<button
						key={ s.key }
						type="button"
						onClick={ () => setActiveSection( s.key ) }
						className={ `duo-btn duo-btn--sm ${ activeSection === s.key ? 'duo-btn--primary' : 'duo-btn--outline' }` }
						style={ { gap: '0.375rem' } }
					>
						{ s.icon } { s.title }
					</button>
				) ) }
			</div>

			<form onSubmit={ handleSave }>
				{ SECTIONS.map( ( section ) => (
					<div
						key={ section.key }
						style={ { display: activeSection === section.key ? 'block' : 'none' } }
					>
						<div className="duo-card duo-onboarding-section">
							<div style={ { display: 'flex', alignItems: 'center', gap: '0.5rem', marginBottom: '1.25rem' } }>
								<span style={ { fontSize: '1.375rem' } }>{ section.icon }</span>
								<h3 className="duo-card-title" style={ { margin: 0 } }>{ section.title }</h3>
							</div>
							{ section.hint && (
								<p className="duo-meta" style={ { marginBottom: '1.125rem', marginTop: '-0.5rem' } }>{ section.hint }</p>
							) }

							{ section.fields.map( ( field ) => (
								<div key={ field.key } className="duo-field">
									{ field.type !== 'checkbox' && (
										<label className="duo-label" htmlFor={ field.key }>{ field.label }</label>
									) }

									{ field.type === 'textarea' && (
										<textarea
											id={ field.key }
											className="duo-input duo-input--full"
											rows="3"
											value={ form[ field.key ] || '' }
											placeholder={ field.hint || '' }
											onChange={ ( e ) => set( field.key, e.target.value ) }
										/>
									) }

									{ field.type === 'text' && (
										<input
											id={ field.key }
											type="text"
											className="duo-input duo-input--full"
											value={ form[ field.key ] || '' }
											placeholder={ field.hint || '' }
											onChange={ ( e ) => set( field.key, e.target.value ) }
										/>
									) }

									{ field.type === 'checkbox' && (
										<label className="duo-checkbox-label" htmlFor={ field.key }>
											<input
												id={ field.key }
												type="checkbox"
												className="duo-checkbox"
												checked={ !! +( form[ field.key ] ) }
												onChange={ ( e ) => set( field.key, e.target.checked ? 1 : 0 ) }
											/>
											<span>{ field.label }</span>
											{ !! +( form[ field.key ] ) && (
												<span className="duo-meta duo-meta--success" style={ { marginLeft: '0.25rem' } }>✓ Granted</span>
											) }
										</label>
									) }
								</div>
							) ) }
						</div>
					</div>
				) ) }

				<div className="duo-onboarding-footer">
					<button type="submit" className="duo-btn duo-btn--primary" disabled={ saving }>
						{ saving ? (
							<>
								<span className="duo-spinner duo-spinner--sm" style={ { borderTopColor: '#fff', borderColor: 'rgba(255,255,255,0.3)' } } />
								Saving…
							</>
						) : 'Save changes' }
					</button>
					{ SECTIONS.findIndex( s => s.key === activeSection ) < SECTIONS.length - 1 && (
						<button
							type="button"
							className="duo-btn duo-btn--outline"
							onClick={ () => {
								const idx = SECTIONS.findIndex( s => s.key === activeSection );
								setActiveSection( SECTIONS[ idx + 1 ].key );
							} }
						>
							Next section →
						</button>
					) }
				</div>
			</form>
		</div>
	);
}
