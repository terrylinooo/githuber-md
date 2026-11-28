/**
 * What visitors see: the loader turns the saved HTML into highlighted code,
 * math, diagrams, emoji and the table of contents.
 *
 * Runs on the block theme and on the classic fixture theme (E2E_THEME).
 */
import { resolve } from 'node:path';

import { test, expect } from './utils/test';

import { readFixture } from './utils/golden';
import { editor, openNewPost, submitPost } from './utils/editor';
import {
	contentEmbeds,
	externalRequests,
	recordRequests,
	waitForLoader,
} from './utils/requests';
import { CONTENT, PLUGIN_PATH, THEME } from './utils/theme';

/**
 * Screenshot options: no animations, no admin bar.
 */
const SCREENSHOT = {
	animations: 'disabled',
	stylePath: resolve( import.meta.dirname, 'utils/screenshot.css' ),
};

let permalink;

test.beforeAll( async ( { browser } ) => {
	const page = await browser.newPage( {
		storageState: 'test-results/.auth/admin.json',
	} );

	await openNewPost( page );
	await page.locator( '#title' ).fill( `E2E kitchen sink (${ THEME })` );
	await editor.setContent( page, readFixture( '15-kitchen-sink' ) );
	await submitPost( page );

	permalink = await page
		.locator( '#sample-permalink a' )
		.getAttribute( 'href' );
	await page.close();
} );

/**
 * Wait for every renderer of the kitchen-sink post. The loader marks the
 * page done when all features have finished.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function waitForRenderers( page ) {
	await waitForLoader( page );
	await expect( page.locator( '.mermaid svg' ) ).toBeVisible();
	await expect( page.locator( '.flowchart svg' ) ).toBeVisible();
	await expect( page.locator( '.sequence-diagram svg' ) ).toBeVisible();
	await expect( page.locator( '.katex-container .katex' ) ).toBeVisible();
	await expect( page.locator( MATHJAX_BLOCK ) ).toBeVisible();
	await expect( page.locator( '#md-post-toc a' ).first() ).toBeVisible();
}

/**
 * Selector of the rendered MathJax block (MathJax 3, SVG output).
 *
 * @type {string}
 */
const MATHJAX_BLOCK = 'pre > code.language-mathjax > mjx-container svg';

test.describe( 'kitchen sink post', { tag: '@frontend' }, () => {
	let record;

	test.beforeEach( async ( { page, baseURL } ) => {
		record = await recordRequests( page, baseURL );
		await page.goto( permalink );
	} );

	test( 'renders KaTeX blocks', async ( { page } ) => {
		await waitForLoader( page );
		await expect( page.locator( '.katex-container .katex' ) ).toHaveCount(
			1
		);
	} );

	test( 'renders inline KaTeX', async ( { page } ) => {
		await waitForLoader( page );
		await expect( page.locator( 'code.katex-inline .katex' ) ).toHaveCount(
			1
		);
	} );

	test( 'renders MathJax blocks and inline math from the build', async ( {
		page,
	} ) => {
		await waitForLoader( page );
		await expect( page.locator( MATHJAX_BLOCK ) ).toHaveCount( 1 );
		await expect(
			page.locator( 'code.mathjax-inline mjx-container svg' )
		).toHaveCount( 1 );
		expect(
			record.scripts.filter( ( url ) => /mathjax/i.test( url ) )
		).toEqual( [
			expect.stringContaining( `${ PLUGIN_PATH }build/js/chunks/` ),
		] );
		expect( await page.evaluate( () => typeof window.MathJax ) ).toBe(
			'undefined'
		);
	} );

	test( 'renders Mermaid, flowchart and sequence diagrams', async ( {
		page,
	} ) => {
		await waitForLoader( page );
		await expect( page.locator( '.mermaid svg' ) ).toHaveCount( 1 );
		await expect( page.locator( '.flowchart svg' ) ).toHaveCount( 1 );
		await expect( page.locator( '.sequence-diagram svg' ) ).toHaveCount(
			1
		);
	} );

	test( 'renders Mermaid without a syntax error', async ( { page } ) => {
		await waitForLoader( page );
		await expect( page.locator( '.mermaid svg' ).first() ).toBeVisible();
		await expect(
			page.locator( '.mermaid svg[aria-roledescription="error"]' )
		).toHaveCount( 0 );
		// The highlighter never touched the diagram block.
		await expect( page.locator( 'pre.language-mermaid' ) ).toHaveCount( 0 );
		await expect( page.locator( '.mermaid .token' ) ).toHaveCount( 0 );
	} );

	test( 'highlights code and adds copy buttons', async ( { page } ) => {
		await waitForLoader( page );

		const php = page.locator( 'pre code.language-php' );

		await expect(
			php.locator( '.token, .hljs-string' ).first()
		).toBeVisible();
		await expect(
			page.locator( 'pre:has(code.language-php) + .copy-button' )
		).toHaveCount( 1 );
		await expect(
			page.locator( 'pre:has(.mermaid) + .copy-button' )
		).toHaveCount( 0 );
		await expect(
			page.locator( 'pre:has(code.language-mathjax) + .copy-button' )
		).toHaveCount( 0 );
	} );

	test( 'renders task lists and the table of contents', async ( {
		page,
	} ) => {
		await waitForLoader( page );
		await expect(
			page.locator( 'li.gfm-task-list input[type=checkbox]' )
		).toHaveCount( 2 );
		await expect( page.locator( '#md-post-toc a' ) ).toHaveText( [
			'Second section',
		] );
	} );

	test( 'leaves the [toc] paragraph as it is', async ( { page } ) => {
		await waitForLoader( page );

		const paragraph = page
			.locator( `${ CONTENT } p` )
			.filter( { hasText: /^\[toc\]$/ } );

		await expect( paragraph ).toHaveCount( 1 );
		expect( await paragraph.evaluate( ( p ) => p.children.length ) ).toBe(
			0
		);
		await expect( page.locator( '#md-post-toc > ol > li' ) ).toHaveCount(
			1
		);
	} );

	test( 'gives TOC ids only to the article headings', async ( { page } ) => {
		await waitForLoader( page );

		const ids = await page.evaluate( () =>
			Array.from(
				document.querySelectorAll( 'h1, h2, h3, h4, h5, h6' ),
				( heading ) => ( {
					text: heading.textContent.trim(),
					id: heading.id,
					inContent: !! heading.closest( '.githuber-md-content' ),
				} )
			).filter( ( heading ) => /^toc-\d+$/.test( heading.id ) )
		);

		expect( ids ).toEqual( [
			{ text: 'Second section', id: 'toc-0', inContent: true },
		] );
		await expect( page.locator( '#md-post-toc' ) ).not.toContainText(
			'E2E'
		);
	} );

	test( 'opens external links in a new tab', async ( { page } ) => {
		const link = page.locator( 'a[href^="https://example.com/?a=1"]' );

		await waitForLoader( page );
		await expect( link ).toHaveAttribute( 'target', '_blank' );
		await expect( link ).toHaveAttribute( 'rel', /noopener/ );
	} );

	test( 'marks the content roots', async ( { page } ) => {
		await waitForLoader( page );
		await expect(
			page.locator( '.githuber-md-content #md-post-toc' )
		).toHaveCount( 1 );
	} );

	test( 'looks the same', async ( { page } ) => {
		await waitForRenderers( page );

		const shots = {
			code: page.locator( 'div:has(> pre > code.language-php)' ),
			katex: page.locator( '.katex-container' ),
			mathjax: page.locator( 'pre:has(> code.language-mathjax)' ),
			mermaid: page.locator( 'pre:has(> .mermaid)' ),
			flowchart: page.locator( 'pre:has(> .flowchart)' ),
			sequence: page.locator( 'pre:has(> .sequence-diagram)' ),
			toc: page.locator( '.post-toc-block' ),
		};

		for ( const [ name, locator ] of Object.entries( shots ) ) {
			await expect( locator, name ).toHaveScreenshot(
				`${ THEME }-${ name }.png`,
				SCREENSHOT
			);
		}

		await expect( page.locator( CONTENT ) ).toHaveScreenshot(
			THEME === 'block' ? 'kitchen-sink.png' : 'kitchen-sink-classic.png',
			SCREENSHOT
		);
	} );
} );

test.describe( 'requests', { tag: '@frontend' }, () => {
	// A visitor: the admin bar of a logged-in user shows a Gravatar.
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'no request leaves the site and no plugin file is missing', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( permalink );
		await waitForRenderers( page );
		const images = await contentEmbeds( page );

		await page.goto( '/?post_type=post' );
		await waitForLoader( page );
		images.push( ...( await contentEmbeds( page ) ) );

		expect( record.requests.length ).toBeGreaterThan( 0 );
		expect( externalRequests( record, images ) ).toEqual( [] );
		expect( record.pluginErrors ).toEqual( [] );
	} );
} );

test.describe( 'old post', { tag: '@frontend' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'code saved without plugin meta is highlighted and copyable', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( '/e2e-old-post/' );
		await waitForLoader( page );

		for ( const language of [ 'php', 'python' ] ) {
			const code = page.locator( `pre code.language-${ language }` );

			await expect( code.locator( '.token' ).first() ).toBeVisible();
			await expect(
				page.locator(
					`pre:has(code.language-${ language }) + .copy-button`
				)
			).toHaveCount( 1 );
		}

		// Math and diagrams render without plugin meta too.
		await expect( page.locator( '.katex-container .katex' ) ).toHaveCount(
			1
		);
		await expect( page.locator( 'code.katex-inline .katex' ) ).toHaveCount(
			1
		);
		await expect( page.locator( MATHJAX_BLOCK ) ).toHaveCount( 1 );
		await expect(
			page.locator( 'code.mathjax-inline mjx-container svg' )
		).toHaveCount( 1 );
		await expect( page.locator( '.mermaid svg' ) ).toHaveCount( 1 );
		await expect( page.locator( '.flowchart svg' ) ).toHaveCount( 1 );
		await expect( page.locator( '.sequence-diagram svg' ) ).toHaveCount(
			1
		);

		expect(
			externalRequests( record, await contentEmbeds( page ) )
		).toEqual( [] );
	} );
} );

test.describe( 'rendered languages', { tag: '@frontend' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'a block with a rendered-language class is never highlighted', async ( {
		page,
	} ) => {
		await page.goto( '/e2e-code-page/' );
		await waitForLoader( page );

		// The Mermaid feature takes the block: its language-mermaid class
		// gives way to `mermaid`, the language-php class stays.
		const diagram = page.locator( 'pre > code.language-php.mermaid' );

		await expect(
			page.locator( 'pre code.language-php:not(.mermaid) .token' ).first()
		).toBeVisible();
		await expect( diagram.locator( 'svg' ) ).toHaveCount( 1 );
		await expect( diagram.locator( '.token' ) ).toHaveCount( 0 );
		await expect( diagram ).toHaveAttribute( 'data-githuber-md', 'done' );
		await expect(
			page.locator( 'pre:has(> code.mermaid) + .copy-button' )
		).toHaveCount( 0 );
	} );
} );

test.describe( 'table of contents', { tag: '@frontend' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'keeps an existing id, percent-encoded, and scrolls to a deep link', async ( {
		page,
	} ) => {
		await page.goto( '/e2e-toc-deep-link/#toc-1' );
		await waitForLoader( page );

		// Each TOC run encodes an existing id, as jQuery-TOC did: once for
		// the post TOC, again for the widget TOC when the theme shows it.
		// Every link points at the final id (decisions round 10).
		const runs = await page.locator( '#md-widget-toc' ).count();
		const expected = { 0: '%C3%A9%20x', 1: '%25C3%25A9%2520x' }[ runs ];

		const headings = page.locator( `${ CONTENT } h2, ${ CONTENT } h3` );
		await expect( headings ).toHaveCount( 3 );
		expect(
			await headings.evaluateAll( ( list ) =>
				list.map( ( heading ) => heading.id )
			)
		).toEqual( [ expected, 'toc-1', 'toc-2' ] );
		await expect(
			page.locator( '#md-post-toc a' ).first()
		).toHaveAttribute( 'href', `#${ expected }` );
		await expect( page.locator( '#md-widget-toc a' ) ).toHaveCount(
			runs * 3
		);

		const dead = await page.evaluate( () =>
			Array.from(
				document.querySelectorAll( '#md-post-toc a, #md-widget-toc a' ),
				( link ) => link.getAttribute( 'href' )
			).filter( ( href ) => ! document.getElementById( href.slice( 1 ) ) )
		);
		expect( dead ).toEqual( [] );

		await expect( page.locator( '#toc-1' ) ).toBeInViewport();
		expect( await page.evaluate( () => window.scrollY ) ).toBeGreaterThan(
			0
		);
	} );

	test( 'a click on the entry with a non-ASCII id scrolls to its heading', async ( {
		page,
	} ) => {
		await page.goto( '/e2e-toc-deep-link/' );
		await waitForLoader( page );

		const accent = page.locator( `${ CONTENT } h2`, { hasText: 'Accent' } );

		// Start further down, so the click has to scroll up.
		await page.evaluate( () =>
			window.scrollTo( 0, document.body.scrollHeight )
		);
		await expect( accent ).not.toBeInViewport();

		// One entry in the post TOC, one more in the widget TOC if shown.
		const entries = page
			.locator( '#md-post-toc a, #md-widget-toc a' )
			.filter( { hasText: 'Accent' } );
		const count = entries;

		await expect( count ).toHaveCount(
			1 + ( await page.locator( '#md-widget-toc' ).count() )
		);

		for ( let index = 0; index < count; index++ ) {
			await page.evaluate( () =>
				window.scrollTo( 0, document.body.scrollHeight )
			);
			await expect( accent ).not.toBeInViewport();
			await entries.nth( index ).click();
			await expect( accent ).toBeInViewport();
		}
	} );

	test( 'a click scrolls to the heading without changing the URL', async ( {
		page,
	} ) => {
		await page.goto( '/e2e-toc-deep-link/' );
		await waitForLoader( page );

		await page.locator( '#md-post-toc a', { hasText: 'Third' } ).click();

		await expect( page.locator( '#toc-2' ) ).toBeInViewport();
		expect( new URL( page.url() ).hash ).toBe( '' );
	} );

	test( 'is not filled on pages and archives', async ( { page } ) => {
		for ( const path of [ '/e2e-code-page/', '/?post_type=post' ] ) {
			await page.goto( path );
			await waitForLoader( page );

			const config = await page
				.locator(
					'script[id="wp-script-module-data-@githuber-md/frontend"]'
				)
				.textContent();

			expect( JSON.parse( config ).features.toc ).toBeUndefined();
			await expect( page.locator( '#md-post-toc' ) ).toHaveCount( 0 );
			await expect( page.locator( '#md-widget-toc li' ) ).toHaveCount(
				0
			);
		}
	} );
} );

test.describe( 'emoji', { tag: '@frontend' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'converts shortcodes in post content only', async ( { page } ) => {
		await page.goto( '/e2e-emoji/' );
		await waitForLoader( page );

		const emoji = page.locator( `${ CONTENT } .githuber-md-emoji` );

		await expect( emoji ).toHaveCount( 1 );
		await expect( emoji ).toHaveText( '🚀' );
		await expect( emoji ).toHaveAttribute( 'aria-label', 'rocket' );
		await expect( page.locator( `${ CONTENT } code` ) ).toHaveText(
			':rocket:'
		);
		await expect(
			page.locator( '.comment-list, .wp-block-comment-content' )
		).toContainText( ':rocket:' );
		await expect( page.locator( '.githuber-md-emoji' ) ).toHaveCount( 1 );
	} );
} );

test.describe( 'broken diagrams', { tag: '@frontend' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'a broken block is marked and the other blocks still render', async ( {
		page,
	} ) => {
		const errors = [];
		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' ) {
				errors.push( message.text() );
			}
		} );

		await page.goto( '/e2e-broken-diagrams/' );
		await waitForLoader( page );

		for ( const name of [ 'mermaid', 'flowchart', 'sequence-diagram' ] ) {
			const blocks = page.locator( `pre > code.${ name }` );

			await expect( blocks ).toHaveCount( 2 );
			await expect( blocks.nth( 0 ) ).toHaveClass( /githuber-md-error/ );
			// It keeps its source (6.3), not a drawing or an error picture.
			await expect( blocks.nth( 0 ).locator( 'svg' ) ).toHaveCount( 0 );
			await expect( blocks.nth( 0 ) ).not.toHaveText( '' );
			await expect( blocks.nth( 1 ) ).not.toHaveClass(
				/githuber-md-error/
			);
			await expect( blocks.nth( 1 ).locator( 'svg' ) ).toHaveCount( 1 );
		}

		expect(
			errors.filter( ( text ) => text.startsWith( 'WP Githuber MD:' ) )
		).toHaveLength( 3 );
	} );
} );

test.describe( 'inline math', { tag: '@frontend' }, () => {
	test( 'inline MathJax has no code background or border, as in 1.x', async ( {
		page,
	} ) => {
		await page.goto( permalink );
		await waitForLoader( page );

		const style = await page
			.locator( 'code.mathjax-inline' )
			.evaluate( ( code ) => {
				const computed = window.getComputedStyle( code );
				return {
					background: computed.backgroundColor,
					border: computed.borderTopWidth,
				};
			} );

		expect( style ).toEqual( {
			background: 'rgba(0, 0, 0, 0)',
			border: '0px',
		} );
	} );
} );
