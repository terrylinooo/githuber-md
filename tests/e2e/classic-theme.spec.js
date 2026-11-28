/**
 * On a classic theme that does not load jQuery the loader highlights code,
 * adds working copy buttons and builds the TOC without jQuery, with the same
 * heading ids as jQuery-TOC.
 */
import { test, expect } from './utils/test';

import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { recordRequests, waitForLoader } from './utils/requests';

/**
 * Headings and TOC links of the kitchen-sink post on this theme, recorded at
 * checkpoint p2a-done while the jQuery-TOC module still ran.
 */
const RECORDED = JSON.parse(
	readFileSync(
		resolve( import.meta.dirname, 'fixtures/toc-p2a-done-classic.json' ),
		'utf8'
	)
);

/**
 * The same for the post e2e-toc-levels (h2/h3/h2 levels, an existing ASCII
 * id, an existing id with a space), with the TOC widget shown.
 */
const RECORDED_LEVELS = JSON.parse(
	readFileSync(
		resolve(
			import.meta.dirname,
			'fixtures/toc-p2a-done-classic-levels.json'
		),
		'utf8'
	)
);

const isJquery = ( url ) => /\/jquery(\.min)?\.js|jquery-migrate/.test( url );

test.describe( 'classic theme without jQuery', { tag: '@classic' }, () => {
	// A visitor: the admin bar of a logged-in user loads its own scripts.
	test.use( {
		storageState: { cookies: [], origins: [] },
		permissions: [ 'clipboard-read', 'clipboard-write' ],
	} );

	test( 'highlights code and copies it without jQuery', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( '/e2e-code-page/' );
		await waitForLoader( page );

		await expect(
			page.locator( 'pre code.language-php .token' ).first()
		).toBeVisible();

		const button = page.locator(
			'pre:has(code.language-php) + .copy-button'
		);
		await button.click();
		await expect( button ).toHaveText( 'Copied' );
		expect(
			await page.evaluate( () => navigator.clipboard.readText() )
		).toBe( "<?php\necho 'Hello';" );
		await expect( button ).toHaveText( 'Copy', { timeout: 5000 } );

		expect( record.scripts.filter( isJquery ) ).toEqual( [] );
		expect( await page.evaluate( () => typeof window.jQuery ) ).toBe(
			'undefined'
		);
	} );

	test( 'loads no jQuery on a single post with every feature on', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( '/e2e-old-post/' );
		await waitForLoader( page );
		await expect( page.locator( '#md-post-toc a' ).first() ).toBeVisible();

		expect( record.scripts.filter( isJquery ) ).toEqual( [] );
		expect( await page.evaluate( () => typeof window.jQuery ) ).toBe(
			'undefined'
		);
	} );

	test( 'gives the headings the ids and links jQuery-TOC gave them', async ( {
		page,
	} ) => {
		await page.goto( '/e2e-old-post/' );
		await waitForLoader( page );

		const actual = await page.evaluate( () => ( {
			headings: Array.from(
				document.querySelectorAll(
					'.post h2, .post h3, .post h4, .post h5, .post h6'
				),
				( heading ) => ( {
					tag: heading.tagName.toLowerCase(),
					text: heading.textContent.trim(),
					id: heading.id,
				} )
			),
			postTocLinks: Array.from(
				document.querySelectorAll( '#md-post-toc a' ),
				( link ) => ( {
					href: link.getAttribute( 'href' ),
					text: link.textContent,
				} )
			),
		} ) );

		expect( actual ).toEqual( {
			headings: RECORDED.headings
				.filter( ( heading ) => heading.inPost )
				.map( ( { tag, text, id } ) => ( { tag, text, id } ) ),
			postTocLinks: RECORDED.postTocLinks,
		} );
	} );

	test( 'fills the TOC widget on a single post', async ( { page } ) => {
		await page.goto( '/e2e-old-post/' );
		await waitForLoader( page );

		await expect( page.locator( '#md-widget-toc a' ) ).toHaveText( [
			'Second section',
		] );
	} );

	test( 'keeps jQuery-TOC ids and lists for levels and existing ids', async ( {
		page,
	} ) => {
		await page.goto( '/e2e-toc-levels/' );
		await waitForLoader( page );

		const actual = await page.evaluate( () => ( {
			headings: Array.from(
				document.querySelectorAll(
					'.post h2, .post h3, .post h4, .post h5, .post h6'
				),
				( heading ) => ( {
					tag: heading.tagName.toLowerCase(),
					text: heading.textContent.trim(),
					id: heading.id,
				} )
			),
			postToc: document.getElementById( 'md-post-toc' ).innerHTML,
			widgetTocLinks: Array.from(
				document.querySelectorAll( '#md-widget-toc a' ),
				( link ) => ( {
					href: link.getAttribute( 'href' ),
					text: link.textContent,
				} )
			),
		} ) );

		// Heading ids and the widget TOC are jQuery-TOC's exactly. The post
		// TOC differs in one link only: the heading "Two" (existing id "with
		// space") was encoded again by the widget run, and the post TOC now
		// points at that final id instead of the dead "#with%20space"
		// (decisions round 10).
		expect( actual ).toEqual( {
			headings: RECORDED_LEVELS.headings,
			postToc: RECORDED_LEVELS.postToc.replace(
				'href="#with%20space"',
				'href="#with%2520space"'
			),
			widgetTocLinks: RECORDED_LEVELS.widgetTocLinks,
		} );
	} );
} );
