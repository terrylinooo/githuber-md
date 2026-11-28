/**
 * Admin app entry (docs/architecture.md P6): Dashboard and Settings of
 * Githuber MD, rendered into `#githuber-md-admin` with React from WordPress.
 */
import '../../css/admin.css';
import { createElement, createRoot } from '@wordpress/element';

import App from './App';

const root = document.getElementById( 'githuber-md-admin' );
const config = window.githuberMdAdminConfig;

if ( root && config ) {
	createRoot( root ).render( <App config={ config } /> );
}
