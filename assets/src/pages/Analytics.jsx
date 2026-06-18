import { useState, useEffect, useCallback } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiFetch, apiPatch, getBasePath } from '../api';
import { useIsAgency } from '../auth-context';
import { useToast } from '../components/Toast';
import { PageLoading } from '../components/Skeleton';
import ClientTabBar from '../components/ClientTabBar';

const PLATFORMS = [
	{
		key:     'ga4',
		icon:    '📊',
		name:    'Google Analytics 4',
		desc:    'Website traffic, conversions, and audience insights.',
		color:   '#e37400',
		fields:  [
			{ key: 'ga4_property_id',    label: 'Property ID',      hint: 'e.g. 123456789' },
			{ key: 'ga4_measurement_id', label: 'Measurement ID',   hint: 'e.g. G-XXXXXXXXXX' },
		],
		primaryKey: 'ga4_property_id',
		link:    ( data ) => data.ga4_property_id
			? `https://analytics.google.com/analytics/web/#/p${ data.ga4_property_id }/reports/intelligenthome`
			: 'https://analytics.google.com',
	},
	{
		key:     'gsc',
		icon:    '🔍',
		name:    'Google Search Console',
		desc:    'Organic search performance, impressions, and clicks.',
		color:   '#4285F4',
		fields:  [
			{ key: 'gsc_site_url', label: 'Site URL', hint: 'e.g. https://example.com' },
		],
		primaryKey: 'gsc_site_url',
		link:    ( data ) => data.gsc_site_url
			? `https://search.google.com/search-console/performance/search-analytics?resource_id=${ encodeURIComponent( data.gsc_site_url ) }`
			: 'https://search.google.com/search-console',
	},
	{
		key:     'gbp',
		icon:    '📍',
		name:    'Google Business Profile',
		desc:    'Local search visibility, reviews, and map performance.',
		color:   '#34A853',
		fields:  [
			{ key: 'gbp_location_id', label: 'Business Name or Location ID', hint: 'e.g. My Business or ChIJxxx' },
		],
		primaryKey: 'gbp_location_id',
		link:    () => 'https://business.google.com/dashboard',
	},
	{
		key:     'meta',
		icon:    '📘',
		name:    'Meta Ads',
		desc:    'Facebook & Instagram ad campaigns, reach, and ROAS.',
		color:   '#1877F2',
		fields:  [
			{ key: 'meta_pixel_id',      label: 'Pixel ID',       hint: 'e.g. 1234567890123' },
			{ key: 'meta_ad_account_id', label: 'Ad Account ID',  hint: 'e.g. act_1234567890' },
		],
		primaryKey: 'meta_pixel_id',
		link:    ( data ) => data.meta_ad_account_id
			? `https://www.facebook.com/adsmanager/manage/campaigns?act=${ data.meta_ad_account_id.replace( 'act_', '' ) }`
			: 'https://www.facebook.com/adsmanager',
	},
	{
		key:     'gads',
		icon:    '🎯',
		name:    'Google Ads',
		desc:    'Search, display, and shopping campaign performance.',
		color:   '#FBBC04',
		fields:  [
			{ key: 'google_ads_customer_id', label: 'Customer ID', hint: 'e.g. 123-456-7890' },
		],
		primaryKey: 'google_ads_customer_id',
		link:    ( data ) => data.google_ads_customer_id
			? `https://ads.google.com/aw/overview?authuser=0`
			: 'https://ads.google.com',
	},
	{
		key:     'lsa',
		icon:    '🏠',
		name:    'Local Service Ads',
		desc:    'Google Guaranteed leads, calls, and cost-per-lead data.',
		color:   '#0F9D58',
		fields:  [
			{ key: 'lsa_customer_id', label: 'Customer ID', hint: 'e.g. 987654321' },
		],
		primaryKey: 'lsa_customer_id',
		link:    () => 'https://ads.google.com/localservices/dashboard',
	},
];

export default function Analytics() {
	const { clientId } = useParams();
	const base          = getBasePath();
	const isAgency      = useIsAgency();
	const toast         = useToast();

	const [ form, setForm ]       = useState( {} );
	const [ loading, setLoading ] = useState( true );
	const [ saving, setSaving ]   = useState( false );

	const load = useCallback( () => {
		apiFetch( `clients/${ clientId }/analytics` )
			.then( setForm )
			.catch( () => toast( 'Failed to load analytics config.', 'error' ) )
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
			await apiPatch( `clients/${ clientId }/analytics`, form );
			toast( 'Analytics config saved.' );
		} catch ( err ) {
			toast( err.message, 'error' );
		} finally {
			setSaving( false );
		}
	}

	if ( loading ) return <PageLoading />;

	const connectedCount = PLATFORMS.filter( ( p ) => !! form[ p.primaryKey ] ).length;

	return (
		<div>
			<div className="duo-page-header">
				<Link to={ `${ base }/clients` } className="duo-back">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
					All Clients
				</Link>
				<h1>Analytics</h1>
			</div>
			<ClientTabBar clientId={ clientId } />

			{/* Summary bar */}
			<div className="duo-card duo-analytics-summary" style={ { marginBottom: '1.5rem', padding: '1.125rem 1.375rem' } }>
				<div style={ { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.75rem' } }>
					<span style={ { fontWeight: 600, fontSize: '0.9375rem' } }>
						{ connectedCount === PLATFORMS.length
							? '🎉 All platforms connected!'
							: `${ connectedCount } of ${ PLATFORMS.length } platforms connected` }
					</span>
					<span className="duo-meta">Connect platforms to track performance</span>
				</div>
				<div className="duo-progress-row">
					<div className="duo-progress-bar">
						<div className="duo-progress-fill" style={ { width: `${ Math.round( ( connectedCount / PLATFORMS.length ) * 100 ) }%` } } />
					</div>
				</div>
			</div>

			<form onSubmit={ handleSave }>
				<div className="duo-analytics-grid">
					{ PLATFORMS.map( ( platform, i ) => {
						const isConnected = !! form[ platform.primaryKey ];
						return (
							<div
								key={ platform.key }
								className={ `duo-card duo-analytics-card${ isConnected ? ' duo-analytics-card--connected' : '' }` }
								style={ { animation: `duo-fade-in-up 240ms var(--ease-out) ${ i * 60 }ms both` } }
							>
								<div className="duo-analytics-card-header">
									<div className="duo-analytics-platform-icon" style={ { background: platform.color + '18', borderColor: platform.color + '40' } }>
										<span style={ { fontSize: '1.375rem' } }>{ platform.icon }</span>
									</div>
									<div style={ { flex: 1, minWidth: 0 } }>
										<div style={ { display: 'flex', alignItems: 'center', gap: '0.5rem', flexWrap: 'wrap' } }>
											<h3 className="duo-card-title" style={ { margin: 0, fontSize: '0.9375rem' } }>{ platform.name }</h3>
											<span className={ `duo-badge ${ isConnected ? 'duo-badge--active' : 'duo-badge--inactive' }` }>
												{ isConnected ? '● Connected' : '○ Not configured' }
											</span>
										</div>
										<p className="duo-meta" style={ { marginTop: '0.2rem' } }>{ platform.desc }</p>
									</div>
									<a
										href={ platform.link( form ) }
										target="_blank"
										rel="noopener noreferrer"
										className="duo-btn duo-btn--sm duo-btn--outline"
										style={ { flexShrink: 0 } }
									>
										Open ↗
									</a>
								</div>

								<div className="duo-analytics-card-fields">
									{ platform.fields.map( ( field ) => (
										<div key={ field.key } className="duo-field duo-field--inline">
											<label className="duo-label" htmlFor={ field.key }>{ field.label }</label>
											{ isAgency ? (
												<input
													id={ field.key }
													type="text"
													className="duo-input duo-input--full"
													value={ form[ field.key ] || '' }
													placeholder={ field.hint }
													onChange={ ( e ) => set( field.key, e.target.value ) }
												/>
											) : (
												<div className="duo-analytics-readonly">
													{ form[ field.key ]
														? <span className="duo-analytics-value">{ form[ field.key ] }</span>
														: <span className="duo-meta">Not set</span>
													}
												</div>
											) }
										</div>
									) ) }
								</div>
							</div>
						);
					} ) }
				</div>

				{ isAgency && (
					<div className="duo-onboarding-footer" style={ { marginTop: '1.5rem' } }>
						<button type="submit" className="duo-btn duo-btn--primary" disabled={ saving }>
							{ saving ? (
								<>
									<span className="duo-spinner duo-spinner--sm" style={ { borderTopColor: '#fff', borderColor: 'rgba(255,255,255,0.3)' } } />
									Saving…
								</>
							) : 'Save configuration' }
						</button>
					</div>
				) }
			</form>
		</div>
	);
}
