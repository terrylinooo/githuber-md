/**
 * Saving through the real editor stores exactly what the PHPUnit golden
 * snapshots say, and opening and re-saving a post keeps it stable.
 *
 * The site runs the all-features profile (`make test.e2e` applies it). The
 * browser submits CRLF line endings, hence the all-features-crlf snapshots.
 */
import { test, expect } from './utils/test';

import { readFixture, readSaveSnapshot } from './utils/golden';
import { getRawContent } from './utils/rest';
import { editor, openNewPost, openPost, submitPost } from './utils/editor';

// Each test saves twice and opens the edit screen three times; it usually
// takes 5 to 15 s. In P4a round 2 one legacy run took 38 s: the server
// answered the save and the reloaded edit screen 6 to 8 s late (access
// log), while other projects' containers loaded the same machine. 60 s
// keeps such a slow moment from failing a test that is otherwise right;
// nothing is retried and every assertion stays.
test.describe.configure( { timeout: 60000 } );

const PROFILE = 'all-features-crlf';

const FIXTURES = [
	'01-basic',
	'02-code-blocks',
	'03-inline-code',
	'05-task-list',
	'07-katex',
	'10-shortcodes',
	'12-html-and-safety',
	'13-edge-cases',
	'15-kitchen-sink',
];

// The editor works with LF; compare the text the user sees.
const toLf = ( text ) => text.replace( /\r\n/g, '\n' );

for ( const fixture of FIXTURES ) {
	test( `saving ${ fixture } matches the golden snapshot`, async ( {
		page,
	} ) => {
		const markdown = readFixture( fixture );
		const expected = readSaveSnapshot( PROFILE, fixture );

		await openNewPost( page );
		await page.locator( '#title' ).fill( `E2E ${ fixture }` );
		await editor.setContent( page, markdown );
		const postId = await submitPost( page );

		expect( await getRawContent( page.request, postId ) ).toBe(
			expected.html
		);

		// The editor gets the Markdown back.
		await openPost( page, postId );
		const editMarkdown = await editor.getContent( page );
		expect( toLf( editMarkdown ) ).toBe(
			toLf( expected.edit ?? markdown )
		);

		// Updating without changes.
		await submitPost( page );
		expect( await getRawContent( page.request, postId ) ).toBe(
			expected.resave
		);
	} );
}
