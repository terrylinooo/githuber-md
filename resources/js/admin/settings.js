/**
 * Settings page behaviour (docs/architecture.md P4a): tabs, rows that
 * depend on a module's switch, and the two highlighters that exclude each
 * other. No jQuery.
 */
import '../../css/settings.css';

const STORAGE_KEY = 'githuber-md-settings-tab';

/**
 * Read the remembered tab; storage may be unavailable.
 *
 * @param {Window} win Window.
 * @return {string} Tab id or ''.
 */
function rememberedTab( win ) {
	try {
		return win.localStorage.getItem( STORAGE_KEY ) || '';
	} catch {
		return '';
	}
}

/**
 * Show one tab and remember it.
 *
 * @param {Document} document Document.
 * @param {string}   id       Tab id.
 */
export function showTab( document, id ) {
	const tabs = Array.from( document.querySelectorAll( '.githuber-md-tab' ) );
	const target = tabs.find( ( tab ) => tab.id === id ) || tabs[ 0 ];

	if ( ! target ) {
		return;
	}

	for ( const tab of tabs ) {
		tab.hidden = tab !== target;
	}

	for ( const link of document.querySelectorAll(
		'.githuber-md-tabs .nav-tab'
	) ) {
		const active = link.dataset.tab === target.id;

		link.classList.toggle( 'nav-tab-active', active );
		link.setAttribute( 'aria-current', active ? 'page' : 'false' );
	}

	try {
		document.defaultView.localStorage.setItem( STORAGE_KEY, target.id );
	} catch {
		// The choice is only not remembered.
	}
}

/**
 * Show the rows of a module only while its switch is on.
 *
 * @param {Document} document Document.
 * @param {string}   key      Switch field, such as support_prism.
 */
export function updateChildren( document, key ) {
	const box = document.querySelector(
		`.setting-toggle[data-setting="${ key }"] input[type="checkbox"]`
	);

	if ( ! box ) {
		return;
	}

	for ( const row of document.querySelectorAll(
		`.githuber-md-row[data-parent="${ key }"]`
	) ) {
		row.hidden = ! box.checked;
	}
}

/**
 * The two highlighters exclude each other: switching one on switches the
 * other off.
 *
 * @type {Record<string, string>}
 */
const EXCLUSIVE = {
	support_prism: 'support_highlight',
	support_highlight: 'support_prism',
};

/**
 * Wire the page.
 *
 * @param {Document} document Document.
 */
export function initSettings( document ) {
	const win = document.defaultView;
	const hash = win.location.hash.replace( /^#/, '' );

	showTab( document, hash || rememberedTab( win ) );

	win.addEventListener( 'hashchange', () =>
		showTab( document, win.location.hash.replace( /^#/, '' ) )
	);

	for ( const link of document.querySelectorAll(
		'.githuber-md-tabs .nav-tab'
	) ) {
		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			showTab( document, link.dataset.tab );
		} );
	}

	const keys = new Set(
		Array.from(
			document.querySelectorAll( '.githuber-md-row[data-parent]' ),
			( row ) => row.dataset.parent
		)
	);

	for ( const key of keys ) {
		updateChildren( document, key );
	}

	document.addEventListener( 'change', ( event ) => {
		const toggle = event.target.closest?.( '.setting-toggle' );

		if ( ! toggle ) {
			return;
		}

		const key = toggle.dataset.setting;

		if ( event.target.checked && Object.hasOwn( EXCLUSIVE, key ) ) {
			const other = document.querySelector(
				`.setting-toggle[data-setting="${ EXCLUSIVE[ key ] }"] input[type="checkbox"]`
			);

			if ( other?.checked ) {
				other.checked = false;
				updateChildren( document, EXCLUSIVE[ key ] );
			}
		}

		updateChildren( document, key );
	} );
}

if ( document.querySelector( '.githuber-md-settings' ) ) {
	initSettings( document );
}
