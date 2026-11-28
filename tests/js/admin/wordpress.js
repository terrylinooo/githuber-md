/**
 * WordPress's own React (the `wp-element` build's vendor files) loaded into
 * jsdom, and stand-ins for wp.i18n, wp.a11y and wp.apiFetch, so the admin
 * app's components run as they do in wp-admin (docs/architecture.md P6,
 * item 5). Call installWordPress() before importing an admin module: the
 * shims read window.wp when they load.
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { vi } from 'vitest';

const VENDOR = resolve(
	import.meta.dirname,
	'../../../vendor/roots/wordpress-no-content/wp-includes/js/dist/vendor'
);

/**
 * Run a UMD build through its CommonJS branch.
 *
 * @param {string}                   file    File in the vendor folder.
 * @param {(name: string) => Object} require Require for its dependencies.
 * @return {Object} Exports.
 */
function loadUmd( file, require ) {
	const module = { exports: {} };

	new Function(
		'exports',
		'module',
		'require',
		readFileSync( resolve( VENDOR, file ), 'utf8' )
	)( module.exports, module, require );

	return module.exports;
}

/**
 * Install window.wp.
 *
 * @return {Object} The stand-ins: speak and apiFetch mocks, React, ReactDOM.
 */
export function installWordPress() {
	if ( window.wp?.element ) {
		return window.wp.testing;
	}

	const React = loadUmd( 'react.js', () => ( {} ) );
	const ReactDOM = loadUmd( 'react-dom.js', ( name ) =>
		'react' === name ? React : {}
	);
	const speak = vi.fn();
	const apiFetch = vi.fn();

	const format = ( pattern, ...args ) => {
		let index = 0;

		return pattern.replace( /%(\d+\$)?s/g, ( match, position ) =>
			String(
				position
					? args[ parseInt( position, 10 ) - 1 ]
					: args[ index++ ]
			)
		);
	};

	window.IS_REACT_ACT_ENVIRONMENT = false;
	window.wp = {
		element: {
			...React,
			createRoot: ReactDOM.createRoot,
			createPortal: ReactDOM.createPortal,
		},
		i18n: {
			__: ( text ) => text,
			_n: ( single, plural, count ) => ( 1 === count ? single : plural ),
			_x: ( text ) => text,
			sprintf: format,
		},
		a11y: { speak },
		apiFetch,
		testing: { React, ReactDOM, speak, apiFetch },
	};

	return window.wp.testing;
}

/**
 * Render an element into a fresh container, synchronously.
 *
 * @param {Object} element React element.
 * @return {{container: HTMLElement, rerender: (next: Object) => void, unmount: () => void}} Handles.
 */
export function render( element ) {
	const { ReactDOM } = window.wp.testing;
	const container = document.createElement( 'div' );

	container.id = 'githuber-md-admin';
	document.body.replaceChildren( container );

	const root = ReactDOM.createRoot( container );

	ReactDOM.flushSync( () => root.render( element ) );

	return {
		container,
		rerender: ( next ) => ReactDOM.flushSync( () => root.render( next ) ),
		unmount: () => root.unmount(),
	};
}

/**
 * Let React apply scheduled updates.
 *
 * @return {Promise<void>} Settles after the next macrotask.
 */
export function flush() {
	return new Promise( ( done ) => setTimeout( done, 0 ) );
}
