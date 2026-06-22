import { createRoot } from 'react-dom/client';
import { RouterProvider } from 'react-router-dom';
import { buildRouter } from './router';
import { ToastProvider } from './components/Toast';
import { installFlare } from './flare';
import './design-system.css';
import './styles.css';

installFlare();

const root = document.getElementById( 'duo-portal-root' );

if ( root ) {
	createRoot( root ).render(
		<ToastProvider>
			<RouterProvider router={ buildRouter() } />
		</ToastProvider>
	);
}
