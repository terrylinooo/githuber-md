/**
 * The CodeMirror 6 editor with real keyboard and mouse events
 * (docs/architecture.md 7, P3b acceptance). `make test.e2e` turns image
 * paste on for the run.
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { test, expect } from './utils/test';

import { editor, openNewPost, openPost, submitPost } from './utils/editor';
import { logIn } from './utils/login';
import { recordRequests } from './utils/requests';
import { getRawContent } from './utils/rest';

const PNG = readFileSync(
	resolve( import.meta.dirname, '../php/fixtures/images/image.png' )
);

const content = ( page ) => page.locator( '.githuber-md-editor .cm-content' );
const preview = ( page ) => page.locator( '.githuber-md-preview' );

/**
 * REST nonce of the logged-in session.
 *
 * @param {import('@playwright/test').APIRequestContext} request Request context.
 * @return {Promise<string>} Nonce.
 */
async function restNonce( request ) {
	return (
		await request.get( '/wp-admin/admin-ajax.php?action=rest-nonce' )
	).text();
}

/**
 * Create a draft through the REST API.
 *
 * @param {import('@playwright/test').APIRequestContext} request Request context.
 * @param {string}                                       body    Content.
 * @return {Promise<number>} Post ID.
 */
async function createDraft( request, body ) {
	const response = await request.post( '/?rest_route=/wp/v2/posts', {
		headers: { 'X-WP-Nonce': await restNonce( request ) },
		data: { title: 'E2E cm6', content: body, status: 'draft' },
	} );

	expect( response.ok() ).toBe( true );
	return ( await response.json() ).id;
}

/**
 * Change fields of the "Markdown" settings section through the settings
 * page, as an administrator would.
 *
 * @param {import('@playwright/test').Page} page   Page.
 * @param {Object<string, boolean>}         fields Toggle name => on.
 * @return {Promise<Object<string, boolean>>} Previous values.
 */
async function setMarkdownToggles( page, fields ) {
	await page.goto( '/wp-admin/options-general.php?page=githuber-md' );

	const previous = await page.evaluate( ( values ) => {
		const before = {};
		let form = null;

		for ( const [ name, on ] of Object.entries( values ) ) {
			const box = document.getElementById(
				`wpuf-githuber_markdown-${ name }`
			);

			before[ name ] = box.checked;
			box.checked = on;
			form = box.form;
		}

		window.githuberE2eForm = form;
		return before;
	}, fields );

	await Promise.all( [
		page.waitForURL( /settings-updated=true/ ),
		page.evaluate( () => window.githuberE2eForm.requestSubmit() ),
	] );

	return previous;
}

test.describe( 'CodeMirror 6 editor', () => {
	test( 'typing with the keyboard reaches #content', async ( { page } ) => {
		await openNewPost( page );
		await content( page ).click();
		await page.keyboard.type( '# Hello\n\nSome text.' );

		await expect( page.locator( '#content' ) ).toHaveValue(
			'# Hello\n\nSome text.'
		);
	} );

	test( 'headings are bold and not underlined', async ( { page } ) => {
		await openNewPost( page );
		await content( page ).click();
		await page.keyboard.type( '# Title' );

		const style = await content( page )
			.locator( '.cm-line span', { hasText: 'Title' } )
			.first()
			.evaluate( ( span ) => {
				const computed = window.getComputedStyle( span );

				return {
					weight: computed.fontWeight,
					decoration: computed.textDecorationLine,
				};
			} );

		expect( style ).toEqual( { weight: '700', decoration: 'none' } );
	} );

	test( 'toolbar bold and Mod-b wrap and unwrap the selection', async ( {
		page,
	} ) => {
		await openNewPost( page );
		await content( page ).click();
		await page.keyboard.type( 'word' );
		await page.keyboard.press( 'ControlOrMeta+a' );

		await page.locator( '.githuber-md-button-bold' ).click();
		await expect( page.locator( '#content' ) ).toHaveValue( '**word**' );

		await page.keyboard.press( 'ControlOrMeta+b' );
		await expect( page.locator( '#content' ) ).toHaveValue( 'word' );

		await page.keyboard.press( 'ControlOrMeta+b' );
		await expect( page.locator( '#content' ) ).toHaveValue( '**word**' );
	} );

	test( 'split preview shows the server HTML with drawn diagrams, a broken one marked', async ( {
		page,
	} ) => {
		await openNewPost( page );
		await editor.setContent(
			page,
			[
				'Some **bold** text.',
				'',
				'```mermaid',
				'this is not a diagram',
				'```',
				'',
				'```mermaid',
				'graph LR; A-->B;',
				'```',
			].join( '\n' )
		);

		await expect( preview( page ).locator( 'strong' ) ).toHaveText(
			'bold'
		);

		const blocks = preview( page ).locator( 'pre > code' );

		await expect( blocks ).toHaveCount( 2 );
		await expect( blocks.nth( 0 ) ).toHaveClass( /githuber-md-error/ );
		// The broken block keeps its source, not Mermaid's error picture.
		await expect( blocks.nth( 0 ) ).toHaveText( 'this is not a diagram' );
		await expect( blocks.nth( 0 ).locator( 'svg' ) ).toHaveCount( 0 );
		await expect( blocks.nth( 1 ) ).not.toHaveClass( /githuber-md-error/ );
		await expect( blocks.nth( 1 ).locator( 'svg' ) ).toHaveCount( 1 );

		const marking = await blocks.nth( 0 ).evaluate( ( element ) => {
			const style = window.getComputedStyle( element );
			const before = window.getComputedStyle( element, '::before' );

			return {
				outline: style.outlineStyle,
				outlineWidth: parseFloat( style.outlineWidth ),
				label: before.content,
				title: element.title,
				align: style.textAlign,
				whiteSpace: style.whiteSpace,
				labelTop: before.top,
			};
		} );

		expect( marking.outline ).toBe( 'solid' );
		// Source left-aligned with its line breaks; label in the padding.
		expect( marking.align ).toBe( 'left' );
		expect( marking.whiteSpace ).toBe( 'pre-wrap' );
		expect( parseFloat( marking.labelTop ) ).toBeLessThan( 10 );
		expect( marking.outlineWidth ).toBeGreaterThan( 0 );
		expect(
			[ 'none', 'normal', '""', '' ].includes( marking.label ) &&
				! marking.title
		).toBe( false );
	} );

	test( 'pasting a PNG uploads it and inserts the image', async ( {
		page,
	} ) => {
		await openNewPost( page );
		await content( page ).click();

		await content( page ).evaluate(
			( element, bytes ) => {
				const data = new window.DataTransfer();

				data.items.add(
					new window.File(
						[ new Uint8Array( bytes ) ],
						'pasted-shot.png',
						{
							type: 'image/png',
						}
					)
				);
				element.dispatchEvent(
					new window.ClipboardEvent( 'paste', {
						clipboardData: data,
						bubbles: true,
						cancelable: true,
					} )
				);
			},
			[ ...PNG ]
		);

		await expect( page.locator( '#content' ) ).toHaveValue(
			/^!\[pasted-shot\]\(http[^)]+\/pasted-shot(-\d+)?\.png\)$/
		);
	} );

	test( 'the media modal inserts Markdown, or HTML when chosen', async ( {
		page,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		const upload = await page.request.post( '/?rest_route=/wp/v2/media', {
			headers: {
				'X-WP-Nonce': await restNonce( page.request ),
				'Content-Disposition': 'attachment; filename="modal-image.png"',
				'Content-Type': 'image/png',
			},
			data: PNG,
		} );
		expect( upload.ok() ).toBe( true );
		const media = await upload.json();

		const insert = async ( mode ) => {
			await page.locator( '.githuber-md-button-image' ).click();
			const modal = page.locator( '.media-modal:visible' );

			await modal.getByRole( 'tab', { name: 'Media Library' } ).click();
			await modal
				.locator( `.attachment[data-id="${ media.id }"]` )
				.click();
			const select = modal.locator( 'select.githuber_image_insert' );

			await select.selectOption( mode );
			await modal.locator( '.media-button-insert' ).click();
			await expect( modal ).toBeHidden();
		};

		await openNewPost( page );
		await content( page ).click();

		await insert( 'markdown' );
		await expect( page.locator( '#content' ) ).toHaveValue(
			new RegExp(
				`^!\\[[^\\]]*\\]\\(${ media.source_url.replace( /[.?]/g, '\\$&' ) }\\)$`
			)
		);

		await page.evaluate( () => window.githuberMd.editor.setValue( '' ) );

		await insert( 'html' );
		await expect( page.locator( '#content' ) ).toHaveValue(
			/^<img [^>]*src="[^"]+modal-image[^"]*\.png"/
		);
	} );

	test( 'the per-post switch turns Markdown off and on', async ( {
		page,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		const postId = await createDraft( page.request, '' );
		const toggle = page.locator( '#markdown-switch' );

		await openPost( page, postId );
		await expect( toggle ).toBeChecked();

		await Promise.all( [
			page.waitForEvent( 'load' ),
			page.locator( 'label[for="markdown-switch"]' ).click(),
		] );
		await expect( page.locator( '.githuber-md-editor' ) ).toHaveCount( 0 );
		await expect( toggle ).not.toBeChecked();

		// The post now opens in the block editor; turn its welcome guide off
		// so the dialog does not cover the meta box.
		await page.waitForFunction(
			() => !! window.wp?.data?.select( 'core/preferences' )
		);
		await page.evaluate( () =>
			window.wp.data
				.dispatch( 'core/preferences' )
				.set( 'core/edit-post', 'welcomeGuide', false )
		);
		await expect(
			page.getByRole( 'dialog', { name: 'Welcome to the editor' } )
		).toHaveCount( 0 );

		await Promise.all( [
			page.waitForEvent( 'load' ),
			page.locator( 'label[for="markdown-switch"]' ).click(),
		] );
		await editor.waitUntilReady( page );
		await expect( toggle ).toBeChecked();
	} );

	test( 'HTML to Markdown converts the editor text with the chosen options', async ( {
		page,
	} ) => {
		const sent = [];

		page.on( 'request', ( request ) => {
			if ( request.url().includes( 'html-to-markdown' ) ) {
				sent.push( request.postDataJSON() );
			}
		} );

		await openNewPost( page );
		await editor.setContent(
			page,
			'<h2>Title</h2><p>a<br>b <span>c</span></p>'
		);

		await page
			.locator( 'input[name="h2m_strip_tags"][value="yes"]' )
			.check();
		await page
			.locator( 'input[name="h2m_line_break"][value="yes"]' )
			.check();
		await page.locator( '#btn-html2markdown' ).click();
		await expect( page.locator( '#content' ) ).toHaveValue(
			'## Title\n\na\nb c'
		);

		await editor.setContent(
			page,
			'<h2>Title</h2><p>a<br>b <span>c</span></p>'
		);
		await page
			.locator( 'input[name="h2m_strip_tags"][value="no"]' )
			.check();
		await page
			.locator( 'input[name="h2m_line_break"][value="no"]' )
			.check();
		await page.locator( '#btn-html2markdown' ).click();
		await expect( page.locator( '#content' ) ).toHaveValue(
			'## Title\n\na  \nb <span>c</span>'
		);

		expect(
			sent.map( ( data ) => [ data.strip_tags, data.hard_break ] )
		).toEqual( [
			[ true, true ],
			[ false, false ],
		] );
	} );

	test( 'an HTML post offers "Convert to Markdown", which converts it', async ( {
		page,
	} ) => {
		const postId = await createDraft(
			page.request,
			'<h2>Title</h2><p>Some <strong>bold</strong> text.</p>'
		);
		const notice = page.locator( '.githuber-md-convert-notice' );

		await openPost( page, postId );
		await expect( notice ).toBeVisible();

		await notice
			.getByRole( 'button', { name: 'Convert to Markdown' } )
			.click();
		await expect( page.locator( '#content' ) ).toHaveValue(
			'## Title\n\nSome **bold** text.'
		);
		await expect( notice ).toHaveCount( 0 );
	} );

	test( 'no "Convert to Markdown" notice for a Markdown or an empty post', async ( {
		page,
	} ) => {
		// Several page loads and a save (P4a round 2 budget rule).
		test.slow();

		const notice = page.locator( '.githuber-md-convert-notice' );

		await openNewPost( page );
		await expect( notice ).toHaveCount( 0 );

		const emptyId = await createDraft( page.request, '' );
		await openPost( page, emptyId );
		await expect( notice ).toHaveCount( 0 );

		// A Markdown post whose HTML starts with a tag: the flag decides.
		await openNewPost( page );
		await page.locator( '#title' ).fill( 'E2E Markdown' );
		await editor.setContent( page, '# Markdown\n\nText.' );
		const markdownId = await submitPost( page );

		expect( await getRawContent( page.request, markdownId ) ).toMatch(
			/^<h1/
		);
		await expect( notice ).toHaveCount( 0 );
	} );

	test( 'typing an incomplete flow block raises no page error (F13)', async ( {
		page,
	} ) => {
		const errors = [];

		page.on( 'pageerror', ( error ) => errors.push( error.message ) );

		await openNewPost( page );
		await content( page ).click();

		// Each keystroke leaves the block incomplete for a while: the
		// preview renders it half-written several times.
		await page.keyboard.type( '```flow\nst=>start: Start\ne=>end\nst->', {
			delay: 40,
		} );
		await editor.setContent(
			page,
			'```flow\nst=>start: Start\ne=>end\nst->e\n```'
		);
		await expect(
			preview( page ).locator( '.flowchart svg' )
		).toBeVisible();

		expect( errors ).toEqual( [] );
	} );

	test( 'fullscreen turns on and off', async ( { page } ) => {
		await openNewPost( page );

		const root = page.locator( '.githuber-md-editor' );

		await page.locator( '.githuber-md-button-fullscreen' ).click();
		await expect( root ).toHaveClass( /is-fullscreen/ );
		await expect( page.locator( 'body' ) ).toHaveClass(
			/githuber-md-fullscreen/
		);
		await expect( root ).toHaveCSS( 'position', 'fixed' );

		await page.locator( '.githuber-md-button-fullscreen' ).click();
		await expect( root ).not.toHaveClass( /is-fullscreen/ );

		await page.locator( '.githuber-md-button-fullscreen' ).click();
		await content( page ).click();
		await page.keyboard.press( 'Escape' );
		await expect( root ).not.toHaveClass( /is-fullscreen/ );
		await expect( page.locator( 'body' ) ).not.toHaveClass(
			/githuber-md-fullscreen/
		);
	} );

	test( 'a REST call without the nonce header is refused', async ( {
		page,
	} ) => {
		const postId = await createDraft( page.request, '' );
		const route = '/?rest_route=/githuber-md/v1/preview';
		const data = { post_id: postId, markdown: '**x**' };

		const without = await page.request.post( route, { data } );
		expect( without.status() ).toBe( 401 );
		expect( ( await without.json() ).code ).toBe( 'rest_forbidden' );

		const withNonce = await page.request.post( route, {
			data,
			headers: { 'X-WP-Nonce': await restNonce( page.request ) },
		} );
		expect( withNonce.status() ).toBe( 200 );
	} );

	test( 'with the default profile the autosave script is absent', async ( {
		page,
	} ) => {
		const scripts = [];

		page.on( 'request', ( request ) => {
			if ( request.resourceType() === 'script' ) {
				scripts.push( request.url() );
			}
		} );

		await openNewPost( page );

		expect(
			scripts.filter( ( url ) => /\/autosave(\.min)?\.js/.test( url ) )
		).toEqual( [] );
		expect( await page.evaluate( () => typeof window.wp.autosave ) ).toBe(
			'undefined'
		);
	} );

	test( 'with autosave on, the heartbeat autosave stores Markdown and HTML', async ( {
		page,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		const previous = await setMarkdownToggles( page, {
			disable_autosave: false,
			html_to_markdown: false,
		} );

		try {
			await openNewPost( page );
			expect(
				await page.evaluate( () => typeof window.wp.autosave )
			).toBe( 'object' );

			await page.locator( '#title' ).fill( 'E2E autosave' );
			await content( page ).click();
			await page.keyboard.type( '## Saved\n\nBy **autosave**.' );
			// CodeMirror applies typed keys on its next update; save
			// only once the textarea holds all of them.
			await expect( page.locator( '#content' ) ).toHaveValue(
				'## Saved\n\nBy **autosave**.'
			);

			const postId = await page.locator( '#post_ID' ).inputValue();

			// Wait for the autosave that carries the whole text: the
			// heartbeat may already have sent one while the text was
			// being typed, and its response must not count.
			const typed = '## Saved\n\nBy **autosave**.';

			await Promise.all( [
				page.waitForResponse( ( response ) => {
					if ( ! response.url().includes( 'admin-ajax.php' ) ) {
						return false;
					}

					const body = new URLSearchParams(
						response.request().postData() || ''
					);

					return body.get( 'data[wp_autosave][content]' ) === typed;
				} ),
				page.evaluate( () => window.wp.autosave.server.triggerSave() ),
			] );

			expect(
				await getRawContent( page.request, Number( postId ) )
			).toBe( '<h2>Saved</h2>\n<p>By <strong>autosave</strong>.</p>' );

			await openPost( page, Number( postId ) );
			expect( await editor.getContent( page ) ).toBe(
				'## Saved\n\nBy **autosave**.'
			);
		} finally {
			await setMarkdownToggles( page, previous );
		}
	} );

	test( 'no request leaves the site while editing', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await openNewPost( page );
		await editor.setContent(
			page,
			[
				'# Title',
				'',
				'```php',
				'echo 1;',
				'```',
				'',
				'```mermaid',
				'graph LR; A-->B;',
				'```',
				'',
				'```katex',
				'c = \\pm\\sqrt{a^2 + b^2}',
				'```',
				'',
				'```mathjax',
				'x^2',
				'```',
				'',
				':smile:',
			].join( '\n' )
		);
		await expect( preview( page ).locator( '.mermaid svg' ) ).toHaveCount(
			1
		);

		// Core's own avatar in the admin bar is the only exception.
		expect(
			record.external.filter(
				( url ) =>
					! /^https:\/\/secure\.gravatar\.com\/avatar\//.test( url )
			)
		).toEqual( [] );
		expect( record.pluginErrors ).toEqual( [] );
	} );
} );

test.describe( 'preview safety for an author', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'script in the Markdown does not run in the preview', async ( {
		page,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		await logIn( page, 'e2e-author', 'e2e-author' );

		await openNewPost( page );
		await content( page ).click();
		await page.keyboard.insertText(
			[
				'# Payloads',
				'',
				'<img src="x" onerror="window.__pwn = 1">',
				'',
				'<script>window.__pwn = 2;</script>',
				'',
				'<a href="javascript:window.__pwn = 3">javascript link</a>',
				'',
				'[markdown link](javascript:window.__pwn=4)',
				'',
				'<iframe srcdoc="<script>parent.__pwn = 5</script>"></iframe>',
				'',
				'<p onmouseover="window.__pwn = 6" onclick="window.__pwn = 7">hover me</p>',
				'',
				'<svg onload="window.__pwn = 8"></svg>',
			].join( '\n' )
		);
		await expect( preview( page ).locator( 'h1' ) ).toHaveText(
			'Payloads'
		);
		await expect( preview( page ) ).toHaveAttribute( 'aria-busy', 'false' );

		// Hover and click everything that is left, links included.
		for ( const element of await preview( page )
			.locator( 'p, a, img' )
			.all() ) {
			await element.dispatchEvent( 'mouseover' );
			await element.dispatchEvent( 'click' );
		}

		expect( await page.evaluate( () => window.__pwn ) ).toBeUndefined();

		const leftovers = await preview( page ).evaluate( ( pane ) => ( {
			scripts: pane.querySelectorAll( 'script, iframe, svg' ).length,
			handlers: Array.from( pane.querySelectorAll( '*' ) ).flatMap(
				( element ) =>
					element
						.getAttributeNames()
						.filter( ( name ) => name.startsWith( 'on' ) )
			),
			javascriptLinks: Array.from(
				pane.querySelectorAll( '[href]' ),
				( element ) => element.getAttribute( 'href' )
			).filter( ( href ) => /^\s*javascript:/i.test( href ) ),
		} ) );

		expect( leftovers ).toEqual( {
			scripts: 0,
			handlers: [],
			javascriptLinks: [],
		} );
		expect( page.url() ).toContain( '/wp-admin/post' );
	} );
} );
