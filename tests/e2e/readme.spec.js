/**
 * README screenshots: `make readme.screenshots` writes them into
 * assets/images/readme/. Not part of `make test.e2e` (tag `@readme`).
 *
 * Every shot is the whole browser window on the running Docker site (the
 * all-features profile): admin screens as the admin user, the site as a
 * visitor. A two-step feature (paste, convert) becomes one "before → after"
 * image, laid out in the browser from its two frames.
 */
import { mkdirSync, readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { test, expect } from './utils/test';

import { editor, openNewPost, openPost, submitPost } from './utils/editor';
import { waitForLoader } from './utils/requests';
import { adminPath } from './utils/settings';

const OUT = resolve( import.meta.dirname, '../../assets/images/readme' );
const FRAMES = resolve( import.meta.dirname, '../../test-results/readme' );
const DOTORG = resolve( import.meta.dirname, '../../.wordpress-org' );

const VIEWPORT = { width: 1440, height: 900 };
const SHOT = { animations: 'disabled', caret: 'hide' };

/**
 * The post the editor and site shots show.
 *
 * @type {string}
 */
const SHOWCASE = `Write in **Markdown**, see the result as you type.

## Code

\`\`\`php
<?php
function greet( string $name ): string {
	return sprintf( 'Hello, %s!', $name );
}

echo greet( 'WordPress' );
\`\`\`

## Math

Inline math such as \`$$ E = mc^2 $$\`, and a block:

\`\`\`katex
\\int_{-\\infty}^{\\infty} e^{-x^2}\\,dx = \\sqrt{\\pi}
\`\`\`

## Mermaid

\`\`\`mermaid
graph LR
  A[Write Markdown] --> B{Preview}
  B -->|Looks good| C[Publish]
  B -->|Edit| A
\`\`\`

## Flowchart

\`\`\`flow
st=>start: Start
op=>operation: Write a post
cond=>condition: Ready?
e=>end: Publish
st->op->cond
cond(yes)->e
cond(no)->op
\`\`\`

## Sequence diagram

\`\`\`seq
Author->Editor: Write Markdown
Editor->Server: Render preview
Server-->Editor: HTML
Editor->Server: Save
\`\`\`

## Lists and tables

- [x] Task lists
- [x] Emoji :rocket: :tada:
- [ ] Your next post

| Feature | Library |
| --- | --- |
| Code | Prism |
| Math | KaTeX |
| Diagrams | Mermaid |
`;

/**
 * The whole window, with an element in the middle of it.
 *
 * @param {import('@playwright/test').Page}    page    Page.
 * @param {string}                             file    Path.
 * @param {import('@playwright/test').Locator} [focus] Element to show.
 */
async function screen( page, file, focus ) {
	if ( focus ) {
		await focus.evaluate( ( element ) =>
			element.scrollIntoView( { block: 'center' } )
		);
	} else {
		await page.evaluate( () => window.scrollTo( 0, 0 ) );
	}
	await page.mouse.move( 0, 0 );
	await page.screenshot( { ...SHOT, path: file } );
}

/**
 * Lay out two frames as "before → after" and save that as one image.
 *
 * @param {import('@playwright/test').Page} page   Page.
 * @param {string[]}                        frames Two PNG paths.
 * @param {string[]}                        labels Captions.
 * @param {string}                          file   Path.
 */
async function beforeAfter( page, frames, labels, file ) {
	const [ a, b ] = frames.map(
		( frame ) =>
			`data:image/png;base64,${ readFileSync( frame ).toString(
				'base64'
			) }`
	);

	await page.setViewportSize( { width: 2100, height: 1000 } );
	await page.setContent( `<!doctype html><style>
		body { margin: 0; font: 600 24px/1.3 system-ui, sans-serif; color: #0f172a; }
		.row { display: inline-flex; align-items: flex-start; gap: 24px; padding: 24px; background: #f8fafc; }
		figure { margin: 0; }
		figcaption { margin-bottom: 10px; }
		img { display: block; width: 960px; border: 1px solid #cbd5e1; border-radius: 6px; }
		.arrow { align-self: center; font-size: 56px; color: #0ea5e9; }
	</style><div class="row">
		<figure><figcaption>${ labels[ 0 ] }</figcaption><img src="${ a }"></figure>
		<div class="arrow">→</div>
		<figure><figcaption>${ labels[ 1 ] }</figcaption><img src="${ b }"></figure>
	</div>` );
	await page.locator( '.row' ).screenshot( { path: file } );
}

test.describe( 'README screenshots', { tag: '@readme' }, () => {
	test.use( { viewport: VIEWPORT } );

	test.beforeAll( () => {
		mkdirSync( OUT, { recursive: true } );
		mkdirSync( FRAMES, { recursive: true } );
	} );

	test( 'editor and site', async ( { page, browser } ) => {
		test.slow();

		await openNewPost( page );
		await page.locator( '#title' ).fill( 'Githuber MD showcase' );
		await editor.setContent( page, SHOWCASE );
		await screen( page, `${ OUT }/editor.png` );

		await submitPost( page );

		const permalink = await page
			.locator( '#sample-permalink a' )
			.getAttribute( 'href' );

		// The site as a visitor sees it: no admin bar.
		const context = await browser.newContext( {
			viewport: VIEWPORT,
			storageState: { cookies: [], origins: [] },
		} );
		const visitor = await context.newPage();

		await visitor.goto( permalink );
		await waitForLoader( visitor );
		await expect( visitor.locator( '.mermaid svg' ) ).toBeVisible();
		await expect( visitor.locator( '.flowchart svg' ) ).toBeVisible();
		await expect(
			visitor.locator( '.sequence-diagram svg' )
		).toBeVisible();
		await expect(
			visitor.locator( '.katex-container .katex' ).first()
		).toBeVisible();

		const shots = {
			code: 'div:has(> pre > code.language-php)',
			katex: '.katex-container:not(.katex-inline)',
			mermaid: 'pre:has(> .mermaid)',
			flowchart: 'pre:has(> .flowchart)',
			sequence: 'pre:has(> .sequence-diagram)',
			toc: '.post-toc-block',
			lists: 'ul:has(input[type="checkbox"])',
		};

		for ( const [ name, selector ] of Object.entries( shots ) ) {
			await screen(
				visitor,
				`${ OUT }/frontend-${ name }.png`,
				visitor.locator( selector ).first()
			);
		}

		await context.close();
	} );

	test( 'image paste', async ( { page } ) => {
		const svg = readFileSync(
			resolve( import.meta.dirname, '../../assets/images/icon.svg' ),
			'utf8'
		);

		await openNewPost( page );
		await page.locator( '#title' ).fill( 'Paste an image' );
		await editor.setContent(
			page,
			'## Paste an image\n\nCopy an image and paste it here:\n\n'
		);

		const content = page.locator( '.githuber-md-editor .cm-content' );

		await content.click();
		await page.keyboard.press( 'ControlOrMeta+End' );
		await screen( page, `${ FRAMES }/paste-1.png` );

		// A real PNG: the plugin mark drawn on a canvas.
		const bytes = await page.evaluate( async ( mark ) => {
			const image = new window.Image();

			image.src = URL.createObjectURL(
				new window.Blob( [ mark ], { type: 'image/svg+xml' } )
			);
			await image.decode();

			const canvas = document.createElement( 'canvas' );
			const context = canvas.getContext( '2d' );

			canvas.width = 480;
			canvas.height = 240;
			context.fillStyle = '#f0f9ff';
			context.fillRect( 0, 0, 480, 240 );
			context.drawImage( image, 40, 40, 160, 160 );
			context.fillStyle = '#0f172a';
			context.font = 'bold 40px sans-serif';
			context.fillText( 'Githuber MD', 220, 135 );

			const out = await new Promise( ( done ) =>
				canvas.toBlob( done, 'image/png' )
			);

			return [ ...new Uint8Array( await out.arrayBuffer() ) ];
		}, svg );

		await content.evaluate( ( element, data ) => {
			const transfer = new window.DataTransfer();

			transfer.items.add(
				new window.File( [ new Uint8Array( data ) ], 'pasted.png', {
					type: 'image/png',
				} )
			);
			element.dispatchEvent(
				new window.ClipboardEvent( 'paste', {
					clipboardData: transfer,
					bubbles: true,
					cancelable: true,
				} )
			);
		}, bytes );

		await expect( page.locator( '#content' ) ).toHaveValue(
			/!\[pasted\]\([^)]+pasted(-\d+)?\.png\)$/
		);
		await expect(
			page.locator( '.githuber-md-preview img[src*="pasted"]' )
		).toBeVisible();
		await page.waitForFunction( () =>
			Array.from(
				document.querySelectorAll( '.githuber-md-preview img' )
			).every( ( image ) => image.complete )
		);
		await screen( page, `${ FRAMES }/paste-2.png` );

		await beforeAfter(
			page,
			[ `${ FRAMES }/paste-1.png`, `${ FRAMES }/paste-2.png` ],
			[
				'1. Paste an image (Ctrl/Cmd+V)',
				'2. It is uploaded and inserted',
			],
			`${ OUT }/image-paste.png`
		);
	} );

	test( 'convert an HTML post to Markdown', async ( { page } ) => {
		const nonce = await (
			await page.request.get(
				'/wp-admin/admin-ajax.php?action=rest-nonce'
			)
		).text();
		const response = await page.request.post( '/?rest_route=/wp/v2/posts', {
			headers: { 'X-WP-Nonce': nonce },
			data: {
				title: 'An older post written in HTML',
				status: 'draft',
				content:
					'<h2>Getting started</h2><p>This post was written in the <strong>classic editor</strong>, with <a href="https://wordpress.org/">a link</a>.</p><ul><li>First item</li><li>Second item</li></ul><blockquote><p>A quote.</p></blockquote>',
			},
		} );

		expect( response.ok() ).toBe( true );

		await openPost( page, ( await response.json() ).id );

		const notice = page.locator( '.githuber-md-convert-notice' );

		await expect( notice ).toBeVisible();
		await screen( page, `${ FRAMES }/convert-1.png` );

		await notice
			.getByRole( 'button', { name: 'Convert to Markdown' } )
			.click();
		await expect( notice ).toHaveCount( 0 );
		await expect( page.locator( '#content' ) ).toHaveValue(
			/^## Getting started/
		);
		await expect(
			page.locator( '.githuber-md-preview[aria-busy="false"]' )
		).toBeVisible();
		await screen( page, `${ FRAMES }/convert-2.png` );

		await beforeAfter(
			page,
			[ `${ FRAMES }/convert-1.png`, `${ FRAMES }/convert-2.png` ],
			[
				'1. An HTML post: "Convert to Markdown"',
				'2. Now it is Markdown',
			],
			`${ OUT }/html-to-markdown.png`
		);
	} );

	test( 'dashboard and settings', async ( { page } ) => {
		await page.goto( adminPath() );
		await expect(
			page.getByRole( 'heading', { name: 'Code', exact: true } )
		).toBeVisible();
		await screen( page, `${ OUT }/dashboard.png` );

		await page.goto( adminPath( 'editor' ) );
		await expect( page ).toHaveURL( /tab=editor/ );
		await expect(
			page.getByRole( 'heading', { name: 'Markdown editor' } )
		).toBeVisible();
		await screen( page, `${ OUT }/settings-editor.png` );
	} );

	test( 'cover', async ( { page } ) => {
		const svg = readFileSync(
			resolve( import.meta.dirname, '../../assets/images/icon.svg' ),
			'utf8'
		);
		const shot = readFileSync( `${ OUT }/editor.png` ).toString( 'base64' );

		await page.setViewportSize( { width: 1544, height: 500 } );
		await page.setContent( `<!doctype html><style>
			body { margin: 0; }
			.cover { position: relative; width: 1544px; height: 500px; overflow: hidden;
				background: linear-gradient(120deg, #f0f9ff 0%, #ffffff 55%, #e0f2fe 100%);
				font-family: system-ui, sans-serif; color: #0f172a; }
			.text { position: absolute; left: 90px; top: 120px; }
			.brand { display: flex; align-items: center; gap: 28px; }
			.brand svg { width: 132px; height: 132px; }
			h1 { margin: 0; font-size: 84px; font-weight: 900; letter-spacing: -1px; }
			h1 span { color: #0ea5e9; }
			p { margin: 28px 0 0; font-size: 30px; color: #334155; }
			.shot { position: absolute; right: -60px; top: 50px; width: 820px;
				border-radius: 12px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
				border: 1px solid #cbd5e1; }
		</style><div class="cover">
			<div class="text">
				<div class="brand">${ svg }<h1>Githuber <span>MD</span></h1></div>
				<p>Markdown editor with live preview for WordPress</p>
			</div>
			<img class="shot" src="data:image/png;base64,${ shot }">
		</div>` );
		await page
			.locator( '.cover' )
			.screenshot( { path: `${ OUT }/cover.png` } );
		expect( readFileSync( `${ OUT }/cover.png` ).length ).toBeGreaterThan(
			0
		);

		// WordPress.org's plugin banner is the cover: this one at half size,
		// and cover.png itself, which the release workflow copies beside it
		// as banner-1544x500.png.
		await page.addStyleTag( { content: '.cover { zoom: 0.5; }' } );
		await page
			.locator( '.cover' )
			.screenshot( { path: `${ DOTORG }/banner-772x250.png` } );
	} );

	test( 'WordPress.org icon', async ( { page } ) => {
		const svg = readFileSync(
			resolve( import.meta.dirname, '../../assets/images/icon.svg' ),
			'utf8'
		);

		// The mark is a rounded square with the letter cut out of it. A white
		// square under it keeps the letter white on any background.
		for ( const size of [ 256, 128 ] ) {
			await page.setViewportSize( { width: size, height: size } );
			await page.setContent( `<!doctype html><style>
				body { margin: 0; }
				.icon { position: relative; width: ${ size }px; height: ${ size }px; }
				.icon::before { content: ""; position: absolute; inset: 6%;
					border-radius: 12%; background: #fff; }
				.icon svg { position: absolute; inset: 0; width: 100%; height: 100%; }
			</style><div class="icon">${ svg }</div>` );
			const file = `${ DOTORG }/icon-${ size }x${ size }.png`;
			await page
				.locator( '.icon' )
				.screenshot( { path: file, omitBackground: true } );
			expect( readFileSync( file ).length ).toBeGreaterThan( 0 );
		}
	} );
} );
