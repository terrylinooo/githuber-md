/**
 * Editor themes (P4a item 0, D2).
 */
import { describe, expect, it } from 'vitest';
import { EditorState } from '@codemirror/state';
import { defaultHighlightStyle, highlightingFor } from '@codemirror/language';
import { tags } from '@lezer/highlight';

import {
	lightHighlightStyle,
	themeExtensions,
} from '../../../resources/js/editor/theme.js';

describe( 'lightHighlightStyle', () => {
	const heading = ( style ) =>
		style.specs.find( ( spec ) => spec.tag === tags.heading );

	it( 'makes headings bold without an underline', () => {
		expect( heading( defaultHighlightStyle ).textDecoration ).toBe(
			'underline'
		);
		expect( heading( lightHighlightStyle ) ).toEqual( {
			tag: tags.heading,
			fontWeight: 'bold',
		} );
	} );

	it( 'keeps every other rule of the default style', () => {
		const others = ( style ) =>
			style.specs.filter( ( spec ) => spec.tag !== tags.heading );

		expect( others( lightHighlightStyle ) ).toEqual(
			others( defaultHighlightStyle )
		);
		expect( lightHighlightStyle.specs ).toHaveLength(
			defaultHighlightStyle.specs.length
		);
	} );

	it( 'is the style of the light theme; the dark theme is One Dark', () => {
		const state = EditorState.create( {
			extensions: themeExtensions( 'light' ),
		} );

		expect( highlightingFor( state, [ tags.heading ] ) ).toBe(
			lightHighlightStyle.style( [ tags.heading ] )
		);
		expect( highlightingFor( state, [ tags.heading ] ) ).not.toBe(
			defaultHighlightStyle.style( [ tags.heading ] )
		);
		expect( themeExtensions( 'dark' ) ).toHaveLength( 1 );
	} );
} );
