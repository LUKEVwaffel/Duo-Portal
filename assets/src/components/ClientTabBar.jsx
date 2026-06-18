import { NavLink, useLocation } from 'react-router-dom';
import { getBasePath } from '../api';

const TABS = [
	{
		id: 'overview',
		label: 'Overview',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<rect x="3" y="3" width="7" height="7" /><rect x="14" y="3" width="7" height="7" />
				<rect x="14" y="14" width="7" height="7" /><rect x="3" y="14" width="7" height="7" />
			</svg>
		),
		path: '',
		end: true,
	},
	{
		id: 'onboarding',
		label: 'Intake',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
				<polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" />
				<line x1="16" y1="17" x2="8" y2="17" /><polyline points="10 9 9 9 8 9" />
			</svg>
		),
		path: '/onboarding',
	},
	{
		id: 'checklist',
		label: 'Checklist',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<polyline points="9 11 12 14 22 4" /><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
			</svg>
		),
		path: '/checklist',
	},
	{
		id: 'contracts',
		label: 'Contracts',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<path d="M20 14.66V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5.34" />
				<polygon points="18 2 22 6 12 16 8 16 8 12 18 2" />
			</svg>
		),
		path: '/contracts',
	},
	{
		id: 'invoices',
		label: 'Invoices',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<line x1="12" y1="1" x2="12" y2="23" /><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
			</svg>
		),
		path: '/invoices',
	},
	{
		id: 'analytics',
		label: 'Analytics',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<line x1="18" y1="20" x2="18" y2="10" /><line x1="12" y1="20" x2="12" y2="4" />
				<line x1="6" y1="20" x2="6" y2="14" /><line x1="2" y1="20" x2="22" y2="20" />
			</svg>
		),
		path: '/analytics',
	},
	{
		id: 'reports',
		label: 'Reports',
		icon: (
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
				<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
				<polyline points="13 2 13 9 20 9" />
			</svg>
		),
		path: '/reports',
	},
];

export default function ClientTabBar( { clientId } ) {
	const base = getBasePath();
	const root = `${ base }/clients/${ clientId }`;

	return (
		<nav className="cdt-nav" aria-label="Client sections">
			{ TABS.map( ( tab ) => (
				<NavLink
					key={ tab.id }
					to={ `${ root }${ tab.path }` }
					end={ !! tab.end }
					className={ ( { isActive } ) => `cdt-tab${ isActive ? ' cdt-tab--active' : '' }` }
				>
					{ tab.icon }
					<span>{ tab.label }</span>
				</NavLink>
			) ) }
		</nav>
	);
}
