/**
 * Accessibility (docs/architecture.md P5 item 5): axe on what the plugin
 * adds, and keyboard use of the editor.
 *
 * Gate: no axe violation of impact `serious` or `critical`. The other
 * violations are printed (and attached to the report) for the phase report.
 *
 * Rule exclusions, each for markup the plugin does not own:
 * - `.cm-content`, `.cm-gutters`, `.cm-scroller`: CodeMirror's own nodes
 *   (a contenteditable with role "textbox" and its gutters); the plugin
 *   only wraps them.
 * - `.githuber-md-preview pre code .token`: the syntax colours of the
 *   Prism theme the site chose (Prism's own "default" theme gives
 *   `.keyword` #07a on #f5f2f0, 4.38:1). The preview shows them exactly as
 *   the front end does; changing them would change the front-end
 *   screenshot baselines, which needs the orchestrator's decision (P5
 *   report).
 * Core's admin chrome is never in scope: every scan is limited to the
 * plugin's elements.
 */
import AxeBuilder from '@axe-core/playwright';

import { test, expect } from './utils/test';

import { editor, openNewPost, submitPost } from './utils/editor';
import { adminPath, changeSettings, flip } from './utils/settings';

/**
 * Elements of CodeMirror itself, excluded from the editor scans.
 *
 * @type {string[]}
 */
const CODEMIRROR = [
	'.cm-content',
	'.cm-gutters',
	'.cm-scroller',
	'.githuber-md-preview pre code .token',
];

/**
 * Run axe on one scope and fail on serious or critical violations.
 *
 * @param {import('@playwright/test').Page}     page     Page.
 * @param {import('@playwright/test').TestInfo} testInfo Test info.
 * @param {string}                              name     Scope name for the report.
 * @param {string}                              include  Selector of the scope.
 * @param {string[]}                            exclude  Selectors left out.
 */
async function scan( page, testInfo, name, include, exclude = [] ) {
	let builder = new AxeBuilder( { page } ).include( include );

	for ( const selector of exclude ) {
		builder = builder.exclude( selector );
	}

	const { violations } = await builder.analyze();
	const summary = violations.map(
		( violation ) =>
			`${ violation.impact } ${ violation.id } (${ violation.nodes.length }): ${ violation.help }`
	);

	await testInfo.attach( `axe ${ name }`, {
		body: JSON.stringify( summary, null, 2 ),
		contentType: 'application/json',
	} );

	// eslint-disable-next-line no-console
	console.log(
		`axe ${ name }: ${ summary.length ? summary.join( '; ' ) : 'none' }`
	);

	expect(
		violations
			.filter( ( violation ) =>
				[ 'serious', 'critical' ].includes( violation.impact )
			)
			.map(
				( violation ) =>
					`${ violation.id }: ${ violation.nodes
						.map( ( node ) => node.target.join( ' ' ) )
						.join( ', ' ) }`
			),
		name
	).toEqual( [] );
}

/**
 * Turn Markdown settings toggles on or off through the settings route.
 *
 * @param {import('@playwright/test').Page} page   Page.
 * @param {Object<string, boolean>}         fields Toggle name => on.
 * @return {Promise<Object<string, boolean>>} Previous values.
 */
async function setToggles( page, fields ) {
	const previous = await changeSettings( page.request, {
		githuber_markdown: Object.fromEntries(
			Object.entries( fields ).map( ( [ key, on ] ) => [
				key,
				on ? 'yes' : 'no',
			] )
		),
	} );

	return Object.fromEntries(
		Object.entries( previous.githuber_markdown ).map(
			( [ key, value ] ) => [ key, 'yes' === value ]
		)
	);
}

test.describe( 'axe', () => {
	test( 'the editor in split mode and in fullscreen', async ( {
		page,
	}, testInfo ) => {
		await openNewPost( page );
		await editor.setContent(
			page,
			'# Title\n\n```php\necho 1;\n```\n\n- item'
		);
		await expect( page.locator( '.githuber-md-editor' ) ).toHaveAttribute(
			'data-mode',
			'split'
		);

		await scan(
			page,
			testInfo,
			'editor split',
			'.githuber-md-editor',
			CODEMIRROR
		);

		await page.locator( '.githuber-md-button-fullscreen' ).click();
		await expect( page.locator( '.githuber-md-editor' ) ).toHaveClass(
			/is-fullscreen/
		);
		await scan(
			page,
			testInfo,
			'editor fullscreen',
			'.githuber-md-editor',
			CODEMIRROR
		);
	} );

	test( 'the three meta boxes', async ( { page }, testInfo ) => {
		// Two settings saves around one edit screen (P4a round 2 budget rule).
		test.slow();

		const previous = await setToggles( page, { fetch_remote_image: true } );

		try {
			// The per-post switch is offered on an existing post's screen.
			await openNewPost( page );
			await page.locator( '#title' ).fill( 'A11y meta boxes' );
			await editor.setContent( page, 'Text.' );
			await submitPost( page );

			for ( const id of [
				'markdown_this_post_meta_box',
				'html2markdown_meta_box',
				'remote_image_meta_box',
			] ) {
				await expect( page.locator( `#${ id }` ) ).toBeVisible();
				await scan( page, testInfo, id, `#${ id }` );
			}
		} finally {
			await setToggles( page, previous );
		}
	} );

	test( 'the dashboard and every tab of the settings page', async ( {
		page,
	}, testInfo ) => {
		await page.goto( adminPath() );
		await page.locator( '[data-githuber-md-e2e="dashboard"]' ).waitFor();
		await scan( page, testInfo, 'dashboard', '#githuber-md-admin' );

		await page.locator( '[data-githuber-md-e2e="page-settings"]' ).click();

		for ( const tab of await page.getByRole( 'tab' ).all() ) {
			await tab.click();
			await expect( tab ).toHaveAttribute( 'aria-selected', 'true' );
			await scan(
				page,
				testInfo,
				`settings ${ await tab.textContent() }`,
				'#githuber-md-admin'
			);
		}

		// The confirmation dialog.
		await page.getByRole( 'tab', { name: 'General' } ).click();
		await flip(
			page.locator(
				'#githuber-md-field-clear_all_settings input[role="switch"]'
			)
		);
		await expect( page.getByRole( 'dialog' ) ).toBeVisible();
		await scan( page, testInfo, 'confirmation', '[role="dialog"]' );
		await page.keyboard.press( 'Escape' );
	} );

	test( 'what the plugin adds to a post', async ( { page }, testInfo ) => {
		await page.goto( '/e2e-emoji/' );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );
		await expect(
			page.locator( '.githuber-md-emoji' ).first()
		).toBeVisible();
		await scan( page, testInfo, 'emoji', '.githuber-md-emoji' );

		await page.goto( '/e2e-toc-levels/' );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );
		await expect( page.locator( '.post-toc-block' ) ).toBeVisible();
		await scan( page, testInfo, 'toc', '.post-toc-block' );

		await page.goto( '/e2e-code-page/' );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );
		await expect( page.locator( '.copy-button' ).first() ).toBeVisible();
		await scan( page, testInfo, 'copy button', '.copy-button' );
	} );
} );

test.describe( 'keyboard', () => {
	test( 'admin pages: tabs follow the tabs pattern, card switches and Save work from the keyboard, saving is announced', async ( {
		page,
	} ) => {
		test.slow();

		await page.goto( adminPath( 'general' ) );
		const general = page.getByRole( 'tab', { name: 'General' } );

		await general.focus();
		await page.keyboard.press( 'ArrowRight' );
		await expect(
			page.getByRole( 'tab', { name: 'Editor' } )
		).toBeFocused();
		await expect(
			page.getByRole( 'tab', { name: 'Editor' } )
		).toHaveAttribute( 'aria-selected', 'true' );
		await page.keyboard.press( 'End' );
		await expect(
			page.getByRole( 'tab', { name: 'About' } )
		).toBeFocused();
		await page.keyboard.press( 'Home' );
		await expect( general ).toBeFocused();
		await expect( page.getByRole( 'tabpanel' ) ).toBeVisible();

		// Only the selected tab is in the tab order.
		await expect(
			page.locator( '[role="tab"][tabindex="0"]' )
		).toHaveCount( 1 );

		// A card switch, named after its feature, toggled with Space; Save
		// reached with Tab and pressed with Enter.
		await page.goto( adminPath() );
		const flow = page.getByRole( 'switch', { name: 'Flow Chart' } );
		const was = await flow.isChecked();

		await flow.focus();
		await page.keyboard.press( 'Space' );
		await expect( flow ).toBeChecked( { checked: ! was } );

		await page.locator( '[data-githuber-md-e2e="save"]' ).focus();
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#a11y-speak-polite' ) ).toContainText(
			'Settings saved.'
		);

		await flow.focus();
		await page.keyboard.press( 'Space' );
		await page.locator( '[data-githuber-md-e2e="save"]' ).focus();
		await page.keyboard.press( 'Enter' );
		await expect(
			page.locator( '[data-githuber-md-e2e="save-state"]' )
		).toHaveText( 'All changes saved' );
	} );

	test( 'the toolbar is one tab stop; arrows, Home and End move inside it; Enter and Space press', async ( {
		page,
	} ) => {
		await openNewPost( page );

		const buttons = page.locator(
			'.githuber-md-toolbar > .githuber-md-group > .githuber-md-button'
		);
		const count = await buttons.count();

		expect( count ).toBeGreaterThan( 10 );

		// One tab stop: exactly one button has tabindex 0.
		await expect(
			page.locator(
				'.githuber-md-toolbar .githuber-md-button[tabindex="0"]'
			)
		).toHaveCount( 1 );

		await buttons.first().focus();
		await expect( buttons.first() ).toBeFocused();

		for ( let index = 1; index < count; index++ ) {
			await page.keyboard.press( 'ArrowRight' );
			await expect( buttons.nth( index ) ).toBeFocused();
		}

		await page.keyboard.press( 'Home' );
		await expect( buttons.first() ).toBeFocused();
		await page.keyboard.press( 'End' );
		await expect( buttons.nth( count - 1 ) ).toBeFocused();

		// Visible focus: the focused button has an outline or a box shadow.
		const ring = await buttons.nth( count - 1 ).evaluate( ( element ) => {
			const style = window.getComputedStyle( element );

			return (
				( style.outlineStyle !== 'none' &&
					parseFloat( style.outlineWidth ) > 0 ) ||
				style.boxShadow !== 'none'
			);
		} );
		expect( ring ).toBe( true );

		// Tab leaves the toolbar; Shift+Tab comes back to the last button used.
		await page.keyboard.press( 'Shift+Tab' );
		await page.keyboard.press( 'Tab' );
		await expect( buttons.nth( count - 1 ) ).toBeFocused();

		// Enter and Space press a button: bold wraps the editor's selection.
		await page.locator( '.githuber-md-editor .cm-content' ).click();
		await page.keyboard.type( 'word' );
		await page.keyboard.press( 'ControlOrMeta+a' );

		const bold = page.locator( '.githuber-md-button-bold' );

		await bold.focus();
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#content' ) ).toHaveValue( '**word**' );

		await page.keyboard.press( 'ControlOrMeta+a' );
		await bold.focus();
		await page.keyboard.press( 'Space' );
		await expect( page.locator( '#content' ) ).toHaveValue( 'word' );
	} );

	test( 'Esc leaves fullscreen and gives the focus back to the button', async ( {
		page,
	} ) => {
		await openNewPost( page );

		const button = page.locator( '.githuber-md-button-fullscreen' );
		const root = page.locator( '.githuber-md-editor' );

		await button.focus();
		await page.keyboard.press( 'Enter' );
		await expect( root ).toHaveClass( /is-fullscreen/ );

		// From the text.
		await page.locator( '.githuber-md-editor .cm-content' ).click();
		await page.keyboard.press( 'Escape' );
		await expect( root ).not.toHaveClass( /is-fullscreen/ );
		await expect( button ).toBeFocused();

		// From the toolbar.
		await page.keyboard.press( 'Space' );
		await expect( root ).toHaveClass( /is-fullscreen/ );
		await page.keyboard.press( 'Escape' );
		await expect( root ).not.toHaveClass( /is-fullscreen/ );
		await expect( button ).toBeFocused();
	} );

	test( 'the preview is a polite live region and the copy button is announced', async ( {
		page,
	} ) => {
		await openNewPost( page );
		await expect( page.locator( '.githuber-md-preview' ) ).toHaveAttribute(
			'aria-live',
			'polite'
		);

		await page
			.context()
			.grantPermissions( [ 'clipboard-read', 'clipboard-write' ] );
		await editor.setContent( page, '```php\necho 1;\n```' );
		const copy = page.locator( '.githuber-md-preview .copy-button' );

		await copy.click();
		await expect( copy ).toHaveText( 'Copied' );
		// wp.a11y.speak() writes into core's live regions.
		await expect( page.locator( '#a11y-speak-polite' ) ).toContainText(
			'Copied'
		);
	} );

	test( 'the copy button on the front end changes its text when used with the keyboard', async ( {
		page,
	} ) => {
		await page
			.context()
			.grantPermissions( [ 'clipboard-read', 'clipboard-write' ] );
		await page.goto( '/e2e-code-page/' );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );

		const copy = page.locator( '.copy-button' ).first();

		await copy.focus();
		await page.keyboard.press( 'Enter' );
		await expect( copy ).toHaveText( 'Copied' );
	} );

	test( 'the table of contents scrolls without animation under reduced motion', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.goto( '/e2e-toc-levels/' );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );

		const behaviors = await page.evaluate( () => {
			const seen = [];
			const original = window.scrollTo;

			window.scrollTo = ( options, ...rest ) => {
				seen.push(
					typeof options === 'object' ? options.behavior : 'auto'
				);
				return original.call( window, options, ...rest );
			};

			document.querySelector( '#md-post-toc a' ).click();
			return seen;
		} );

		expect( behaviors.length ).toBeGreaterThan( 0 );
		expect( behaviors.every( ( behavior ) => behavior !== 'smooth' ) ).toBe(
			true
		);
	} );
} );
