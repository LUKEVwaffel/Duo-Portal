import { createBrowserRouter, Navigate } from 'react-router-dom';
import App from './App';
import Dashboard from './pages/Dashboard';
import Clients from './pages/Clients';
import ClientDetail from './pages/ClientDetail';
import ClientPortal from './pages/ClientPortal';
import Checklist from './pages/Checklist';
import Onboarding from './pages/Onboarding';
import Analytics from './pages/Analytics';
import Reports from './pages/Reports';
import Contracts from './pages/Contracts';
import Invoices from './pages/Invoices';
import Inbox from './pages/Inbox';
import { getBasePath } from './api';

// Clients get the clean ClientPortal view; agency/staff get ClientDetail.
const isClientUser = !! window.duoPortal?.clientId;
const ClientView = isClientUser ? ClientPortal : ClientDetail;

/**
 * For client users, redirect the root + dashboard to their own client page.
 * client_id is set on window.duoPortal by PHP (Duo_Assets::enqueue) when the
 * logged-in user has the duo_client role.
 */
function ClientHomeRedirect() {
	const base      = getBasePath();
	const clientId  = window.duoPortal?.clientId;
	if ( clientId ) {
		return <Navigate to={ `${ base }/clients/${ clientId }` } replace />;
	}
	return <Navigate to={ `${ base }/dashboard` } replace />;
}

export function buildRouter() {
	const base = getBasePath();

	return createBrowserRouter( [
		{
			path: base,
			element: <App />,
			children: [
				{ index: true, element: <ClientHomeRedirect /> },
				{ path: `${ base }/dashboard`, element: <Dashboard /> },
				{ path: `${ base }/clients`, element: <Clients /> },
				{ path: `${ base }/clients/:clientId`, element: <ClientView /> },
				{ path: `${ base }/clients/:clientId/checklist`, element: <Checklist /> },
			{ path: `${ base }/clients/:clientId/onboarding`, element: <Onboarding /> },
			{ path: `${ base }/clients/:clientId/analytics`, element: <Analytics /> },
			{ path: `${ base }/clients/:clientId/reports`, element: <Reports /> },
			{ path: `${ base }/clients/:clientId/contracts`, element: <Contracts /> },
				{ path: `${ base }/clients/:clientId/invoices`, element: <Invoices /> },
				{ path: `${ base }/inbox`, element: <Inbox /> },
				{ path: '*', element: <Navigate to={ `${ base }/dashboard` } replace /> },
			],
		},
	] );
}
