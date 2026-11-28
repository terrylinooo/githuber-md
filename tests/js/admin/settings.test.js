/**
 * Settings page behaviour (P4a).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock( '../../../resources/css/settings.css', () => ( {} ) );

const { initSettings, showTab, updateChildren } =
	await import( '../../../resources/js/admin/settings.js' );

const toggle = ( key, checked ) =>
	`<span class="wpmd setting-toggle" data-setting="${ key }"><input type="checkbox" id="wpuf-githuber_modules-${ key }" ${ checked ? 'checked' : '' }><label for="wpuf-githuber_modules-${ key }"></label></span>`;

beforeEach( () => {
	window.localStorage.clear();
	window.history.replaceState( null, '', '#' );
	document.body.innerHTML = `
		<div class="githuber-md-settings">
			<nav class="githuber-md-tabs">
				<a href="#githuber_markdown" class="nav-tab" data-tab="githuber_markdown">Markdown</a>
				<a href="#githuber_modules" class="nav-tab" data-tab="githuber_modules">Modules</a>
			</nav>
			<section id="githuber_markdown" class="githuber-md-tab"></section>
			<section id="githuber_modules" class="githuber-md-tab">
				${ toggle( 'support_prism', true ) }
				${ toggle( 'support_highlight', false ) }
				${ toggle( 'support_toc', false ) }
				<table>
					<tr class="githuber-md-row" data-parent="support_prism"><td>theme</td></tr>
					<tr class="githuber-md-row" data-parent="support_highlight"><td>theme</td></tr>
					<tr class="githuber-md-row" data-parent="support_toc"><td>a</td></tr>
					<tr class="githuber-md-row" data-parent="support_toc"><td>b</td></tr>
					<tr class="githuber-md-row"><td>always</td></tr>
				</table>
			</section>
		</div>`;
} );

const box = ( key ) =>
	document.getElementById( `wpuf-githuber_modules-${ key }` );
const rows = ( key ) =>
	Array.from(
		document.querySelectorAll( `.githuber-md-row[data-parent="${ key }"]` )
	);
const change = ( key, checked ) => {
	box( key ).checked = checked;
	box( key ).dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
};

describe( 'tabs', () => {
	it( 'shows the first tab by default and one tab at a time', () => {
		initSettings( document );

		expect( document.getElementById( 'githuber_markdown' ).hidden ).toBe(
			false
		);
		expect( document.getElementById( 'githuber_modules' ).hidden ).toBe(
			true
		);
		expect(
			document
				.querySelector( '[data-tab="githuber_markdown"]' )
				.classList.contains( 'nav-tab-active' )
		).toBe( true );
	} );

	it( 'switches on click and remembers the tab', () => {
		initSettings( document );
		document.querySelector( '[data-tab="githuber_modules"]' ).click();

		expect( document.getElementById( 'githuber_modules' ).hidden ).toBe(
			false
		);
		expect( document.getElementById( 'githuber_markdown' ).hidden ).toBe(
			true
		);
		expect(
			window.localStorage.getItem( 'githuber-md-settings-tab' )
		).toBe( 'githuber_modules' );
	} );

	it( 'opens the remembered tab, and the hash wins over it', () => {
		window.localStorage.setItem(
			'githuber-md-settings-tab',
			'githuber_modules'
		);
		initSettings( document );
		expect( document.getElementById( 'githuber_modules' ).hidden ).toBe(
			false
		);

		window.location.hash = '#githuber_markdown';
		initSettings( document );
		expect( document.getElementById( 'githuber_markdown' ).hidden ).toBe(
			false
		);
	} );

	it( 'follows a change of the hash', () => {
		const listen = vi.spyOn( window, 'addEventListener' );

		initSettings( document );

		const [ , onHashChange ] = listen.mock.calls.find(
			( [ type ] ) => type === 'hashchange'
		);

		listen.mockRestore();
		window.history.replaceState( null, '', '#githuber_modules' );
		onHashChange();

		expect( document.getElementById( 'githuber_modules' ).hidden ).toBe(
			false
		);
		expect( document.getElementById( 'githuber_markdown' ).hidden ).toBe(
			true
		);
	} );

	it( 'falls back to the first tab for an unknown id', () => {
		showTab( document, 'nope' );
		expect( document.getElementById( 'githuber_markdown' ).hidden ).toBe(
			false
		);
	} );
} );

describe( 'child rows', () => {
	it( 'start shown or hidden by their switch', () => {
		initSettings( document );

		expect( rows( 'support_prism' ).map( ( row ) => row.hidden ) ).toEqual(
			[ false ]
		);
		expect( rows( 'support_toc' ).map( ( row ) => row.hidden ) ).toEqual( [
			true,
			true,
		] );
		expect(
			document.querySelector( '.githuber-md-row:not([data-parent])' )
				.hidden
		).toBe( false );
	} );

	it( 'follow their switch', () => {
		initSettings( document );

		change( 'support_toc', true );
		expect( rows( 'support_toc' ).map( ( row ) => row.hidden ) ).toEqual( [
			false,
			false,
		] );

		change( 'support_toc', false );
		expect( rows( 'support_toc' ).map( ( row ) => row.hidden ) ).toEqual( [
			true,
			true,
		] );
	} );

	it( 'ignore a missing switch', () => {
		expect( () => updateChildren( document, 'nothing' ) ).not.toThrow();
	} );
} );

describe( 'highlighters', () => {
	it( 'switching one on switches the other off and hides its rows', () => {
		initSettings( document );

		change( 'support_highlight', true );
		expect( box( 'support_prism' ).checked ).toBe( false );
		expect( rows( 'support_prism' )[ 0 ].hidden ).toBe( true );
		expect( rows( 'support_highlight' )[ 0 ].hidden ).toBe( false );

		change( 'support_prism', true );
		expect( box( 'support_highlight' ).checked ).toBe( false );
	} );

	it( 'switching one off leaves the other alone', () => {
		initSettings( document );

		change( 'support_prism', false );
		expect( box( 'support_highlight' ).checked ).toBe( false );
		change( 'support_highlight', true );
		change( 'support_toc', true );
		expect( box( 'support_highlight' ).checked ).toBe( true );
	} );
} );
