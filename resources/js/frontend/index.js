/**
 * Front-end loader: the only script the plugin puts on a page. It reads the
 * configuration PHP printed, then runs the enabled features that the page
 * needs (docs/architecture.md 6.2).
 *
 * `window.githuberMd.ready` settles when every feature has finished; then
 * `<html data-githuber-md="done">` is set (tests wait on it).
 */
import { run } from '../features/index.js';

/**
 * Configuration printed by WordPress for this script module.
 *
 * @return {Object|null} Configuration.
 */
function readConfig() {
	const element = document.getElementById(
		'wp-script-module-data-@githuber-md/frontend'
	);

	try {
		return element ? JSON.parse( element.textContent ) : null;
	} catch {
		return null;
	}
}

/**
 * Wait until the document is parsed.
 *
 * @return {Promise<void>} Settles on DOMContentLoaded.
 */
function domReady() {
	if ( document.readyState !== 'loading' ) {
		return Promise.resolve();
	}

	return new Promise( ( resolve ) =>
		document.addEventListener( 'DOMContentLoaded', () => resolve(), {
			once: true,
		} )
	);
}

const config = readConfig();

window.githuberMd = window.githuberMd || {};
window.githuberMd.ready = domReady()
	.then( () => ( config ? run( document, config ) : undefined ) )
	.finally( () => {
		document.documentElement.dataset.githuberMd = 'done';
	} );
