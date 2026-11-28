/**
 * Editing commands (docs/architecture.md 7.4).
 */
import { describe, expect, it } from 'vitest';
import { EditorSelection } from '@codemirror/state';

import {
	insertCodeBlock,
	insertLink,
	insertMore,
	insertPageBreak,
	insertRule,
	insertTable,
	setHeading,
	toggleBold,
	toggleBulletList,
	toggleInlineCode,
	toggleItalic,
	toggleNumberedList,
	toggleQuote,
	toggleStrike,
} from '../../../resources/js/editor/commands.js';
import { stubView } from './view-stub.js';

const apply = ( command, marked ) => {
	const view = stubView( marked );

	expect( command( view ) ).toBe( true );
	return view.marked();
};

describe( 'wrap commands', () => {
	it.each( [
		[ 'bold', toggleBold, 'a [word] b', 'a **[word]** b' ],
		[ 'italic', toggleItalic, 'a [word] b', 'a *[word]* b' ],
		[ 'strike', toggleStrike, 'a [word] b', 'a ~~[word]~~ b' ],
		[ 'inline code', toggleInlineCode, 'a [word] b', 'a `[word]` b' ],
	] )( '%s wraps a selection', ( name, command, before, after ) => {
		expect( apply( command, before ) ).toBe( after );
	} );

	it.each( [
		[ 'bold outside', toggleBold, 'a **[word]** b', 'a [word] b' ],
		[ 'bold inside', toggleBold, 'a [**word**] b', 'a [word] b' ],
		[ 'italic outside', toggleItalic, 'a *[word]* b', 'a [word] b' ],
		[ 'strike inside', toggleStrike, '[~~word~~]', '[word]' ],
		[ 'code outside', toggleInlineCode, '`[x]`', '[x]' ],
	] )( 'unwraps: %s', ( name, command, before, after ) => {
		expect( apply( command, before ) ).toBe( after );
	} );

	it( 'toggles on and off with the same command', () => {
		const view = stubView( '[word]' );

		toggleBold( view );
		expect( view.marked() ).toBe( '**[word]**' );
		toggleBold( view );
		expect( view.marked() ).toBe( '[word]' );
	} );

	it( 'an empty selection gets an empty pair with the cursor inside', () => {
		expect( apply( toggleBold, 'a |b' ) ).toBe( 'a **|**b' );
		expect( apply( toggleItalic, '|' ) ).toBe( '*|*' );
	} );

	it( 'an empty pair around the cursor is removed again', () => {
		expect( apply( toggleBold, 'a **|**b' ) ).toBe( 'a |b' );
	} );

	it( 'italic does not take bold markers for its own', () => {
		expect( apply( toggleItalic, '**[word]**' ) ).toBe( '***[word]***' );
		expect( apply( toggleItalic, '***[word]***' ) ).toBe( '**[word]**' );
	} );

	it( 'bold inside a bold-italic run removes only the bold markers', () => {
		expect( apply( toggleBold, '***[word]***' ) ).toBe( '*[word]*' );
	} );

	it( 'wraps every selection range', () => {
		const view = stubView( 'one two' );

		view.dispatch( {
			selection: EditorSelection.create(
				[
					EditorSelection.range( 0, 3 ),
					EditorSelection.range( 4, 7 ),
				],
				0
			),
		} );
		toggleBold( view );
		expect( view.text() ).toBe( '**one** **two**' );
	} );
} );

describe( 'line prefixes', () => {
	it( 'quote toggles on every selected line', () => {
		expect( apply( toggleQuote, '[one\ntwo]' ) ).toBe( '> [one\n> two]' );
		expect( apply( toggleQuote, '[> one\n> two]' ) ).toBe( '[one\ntwo]' );
	} );

	it( 'adds the prefix only where it is missing when lines differ', () => {
		const view = stubView( '[> one\ntwo]' );

		toggleQuote( view );
		expect( view.text() ).toBe( '> one\n> two' );
	} );

	it( 'a selection ending at the start of a line leaves that line alone', () => {
		const view = stubView( '[one\n]two' );

		toggleQuote( view );
		expect( view.text() ).toBe( '> one\ntwo' );
	} );

	it( 'bulleted list toggles', () => {
		const view = stubView( '[a\nb]' );

		toggleBulletList( view );
		expect( view.text() ).toBe( '- a\n- b' );
		toggleBulletList( view );
		expect( view.text() ).toBe( 'a\nb' );
	} );

	it( 'numbered list numbers the lines and removes any numbers', () => {
		const view = stubView( '[a\nb\nc]' );

		toggleNumberedList( view );
		expect( view.text() ).toBe( '1. a\n2. b\n3. c' );
		toggleNumberedList( view );
		expect( view.text() ).toBe( 'a\nb\nc' );
	} );

	it( 'works on the cursor line with an empty selection', () => {
		expect( apply( toggleQuote, 'x\nwo|rd' ) ).toBe( 'x\n> wo|rd' );
	} );
} );

describe( 'headings', () => {
	it( 'sets, replaces and removes the level', () => {
		const view = stubView( 'Title|' );

		setHeading( 2 )( view );
		expect( view.text() ).toBe( '## Title' );
		setHeading( 3 )( view );
		expect( view.text() ).toBe( '### Title' );
		setHeading( 3 )( view );
		expect( view.text() ).toBe( 'Title' );
	} );

	it( 'applies to every selected line', () => {
		const view = stubView( '[a\n# b]' );

		setHeading( 1 )( view );
		expect( view.text() ).toBe( '# a\nb' );
	} );
} );

describe( 'inserts', () => {
	it( 'link puts the cursor in the URL', () => {
		expect( apply( insertLink, 'see [docs] now' ) ).toBe(
			'see [docs](|) now'
		);
		expect( apply( insertLink, '|' ) ).toBe( '[](|)' );
	} );

	it( 'code block wraps the selection, cursor after the opening fence', () => {
		expect( apply( insertCodeBlock, '[echo 1;]' ) ).toBe(
			'```|\necho 1;\n```'
		);
	} );

	it( 'rule, read more and table replace the selection', () => {
		expect( apply( insertRule, 'a[x]b' ) ).toBe( 'a\n---\n|b' );
		expect( apply( insertMore, 'a|' ) ).toBe( 'a\n<!--more-->\n|' );
		expect( apply( insertPageBreak, 'a|' ) ).toBe(
			'a\n<!--nextpage-->\n|'
		);
		expect( stubView( '' ) ).toBeDefined();

		const view = stubView( '|' );

		insertTable( view );
		expect( view.text() ).toBe(
			'\n| Column | Column |\n| ------ | ------ |\n|        |        |\n|        |        |\n'
		);
	} );
} );
