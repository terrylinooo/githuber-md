/**
 * The admin app's data and state rules (docs/architecture.md P6, D2–D4).
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { describe, expect, it } from 'vitest';

import { installWordPress } from './wordpress';

installWordPress();

const { settingsTabs, locate } =
	await import( '../../../resources/js/admin/data/tabs.js' );
const { cardGroups } =
	await import( '../../../resources/js/admin/data/cards.js' );
const state =
	await import( '../../../resources/js/admin/utils/settings-state.js' );

/**
 * Schema keys by group, read from Settings::schema() in PHP.
 *
 * @return {Record<string, string[]>} Keys.
 */
function schemaKeys() {
	const php = readFileSync(
		resolve( import.meta.dirname, '../../../src/class-settings.php' ),
		'utf8'
	);
	const body = php.slice(
		php.indexOf( 'public static function schema()' ),
		php.indexOf( 'public static function editor_themes()' )
	);
	const keys = {};
	let group = null;

	for ( const line of body.split( '\n' ) ) {
		const groupMatch = line.match(
			/^\t{3}'(githuber_[a-z]+)'\s+=> array\(/
		);
		const keyMatch = line.match( /^\t{4}'([a-z_]+)'\s+=> / );

		if ( groupMatch ) {
			group = groupMatch[ 1 ];
			keys[ group ] = [];
		} else if ( keyMatch && group ) {
			keys[ group ].push( keyMatch[ 1 ] );
		}
	}

	return keys;
}

describe( 'settings tabs', () => {
	it( 'show every schema key exactly once', () => {
		const shown = settingsTabs().flatMap( ( tab ) =>
			tab.sections.flatMap( ( section ) =>
				[
					...( section.toggle ? [ section.toggle ] : [] ),
					...section.fields,
				].map( ( [ group, key ] ) => `${ group }.${ key }` )
			)
		);
		const schema = Object.entries( schemaKeys() ).flatMap(
			( [ group, keys ] ) => keys.map( ( key ) => `${ group }.${ key }` )
		);

		expect( schema ).toHaveLength( 49 );
		expect( new Set( shown ).size ).toBe( shown.length );
		expect( [ ...shown ].sort() ).toEqual( [ ...schema ].sort() );
	} );

	it( 'are the six tabs of D2', () => {
		expect( settingsTabs().map( ( tab ) => tab.name ) ).toEqual( [
			'general',
			'editor',
			'code',
			'math',
			'content',
			'about',
		] );
	} );

	it( 'locate a key', () => {
		expect( locate( 'prism_theme' ) ).toEqual( {
			tab: 'code',
			section: 'prism',
		} );
		expect( locate( 'support_toc' ) ).toEqual( {
			tab: 'content',
			section: 'toc',
		} );
		expect( locate( 'nope' ) ).toBeNull();
	} );
} );

describe( 'dashboard cards', () => {
	it( 'are the eighteen cards of D2', () => {
		const cards = cardGroups().flatMap( ( group ) =>
			group.cards.map( ( card ) => [
				group.name,
				card.key,
				card.group,
				card.traits.join( '+' ),
				card.tab || '',
			] )
		);

		expect( cards ).toEqual( [
			[
				'code',
				'support_prism',
				'githuber_modules',
				'frontend+editor',
				'code',
			],
			[
				'code',
				'support_highlight',
				'githuber_modules',
				'frontend+editor',
				'code',
			],
			[ 'code', 'support_clipboard', 'githuber_modules', 'frontend', '' ],
			[
				'math',
				'support_katex',
				'githuber_modules',
				'frontend+editor+saved',
				'',
			],
			[
				'math',
				'support_mathjax',
				'githuber_modules',
				'frontend+editor+saved',
				'',
			],
			[
				'diagrams',
				'support_mermaid',
				'githuber_modules',
				'frontend+editor',
				'',
			],
			[
				'diagrams',
				'support_flowchart',
				'githuber_modules',
				'frontend+editor',
				'',
			],
			[
				'diagrams',
				'support_sequence_diagram',
				'githuber_modules',
				'frontend+editor',
				'',
			],
			[
				'content',
				'support_toc',
				'githuber_modules',
				'frontend',
				'content',
			],
			[
				'content',
				'support_emojify',
				'githuber_modules',
				'frontend',
				'content',
			],
			[
				'markdown',
				'support_mardown_extra',
				'githuber_extensions',
				'saved',
				'',
			],
			[
				'markdown',
				'support_task_list',
				'githuber_extensions',
				'saved+frontend',
				'',
			],
			[
				'markdown',
				'support_html_figure',
				'githuber_extensions',
				'saved',
				'',
			],
			[
				'markdown',
				'support_inline_code_keyboard_style',
				'githuber_extensions',
				'saved+frontend',
				'',
			],
			[
				'tools',
				'support_image_paste',
				'githuber_modules',
				'editor+tool',
				'editor',
			],
			[ 'tools', 'html_to_markdown', 'githuber_markdown', 'tool', '' ],
			[
				'tools',
				'markdown_editor_switcher',
				'githuber_markdown',
				'tool',
				'',
			],
			[
				'tools',
				'fetch_remote_image',
				'githuber_markdown',
				'tool+saved',
				'',
			],
		] );
	} );

	it( 'each card is a toggle of the schema, and its settings tab holds it', () => {
		const keys = schemaKeys();

		const cards = cardGroups().flatMap( ( group ) => group.cards );

		for ( const card of cards ) {
			expect( keys[ card.group ] ).toContain( card.key );
		}

		for ( const card of cards.filter( ( item ) => item.tab ) ) {
			expect( locate( card.key ).tab ).toBe( card.tab );
		}
	} );
} );

describe( 'state', () => {
	const values = {
		githuber_modules: {
			support_prism: 'yes',
			support_highlight: 'no',
			image_paste_src: 'default',
		},
		githuber_markdown: {
			enable_markdown_for_post_types: { post: 'post', page: 'page' },
		},
	};

	it( 'sends only the changed keys', () => {
		expect( state.changedValues( values, values ) ).toEqual( {} );

		const { draft } = state.setValue(
			values,
			'githuber_modules',
			'image_paste_src',
			'imgur'
		);

		expect( state.changedValues( values, draft ) ).toEqual( {
			githuber_modules: { image_paste_src: 'imgur' },
		} );
	} );

	it( 'compares post types as sets', () => {
		const reordered = {
			...values,
			githuber_markdown: {
				enable_markdown_for_post_types: { page: 'page', post: 'post' },
			},
		};

		expect( state.changedValues( values, reordered ) ).toEqual( {} );

		const fewer = {
			...values,
			githuber_markdown: {
				enable_markdown_for_post_types: { post: 'post' },
			},
		};

		expect( state.changedValues( values, fewer ) ).toEqual( {
			githuber_markdown: {
				enable_markdown_for_post_types: { post: 'post' },
			},
		} );
	} );

	it( 'turns the other highlighter off', () => {
		const on = state.setValue(
			values,
			'githuber_modules',
			'support_highlight',
			'yes'
		);

		expect( on.draft.githuber_modules.support_prism ).toBe( 'no' );
		expect( on.switchedOff ).toBe( 'support_prism' );

		const back = state.setValue(
			on.draft,
			'githuber_modules',
			'support_prism',
			'yes'
		);

		expect( back.draft.githuber_modules.support_highlight ).toBe( 'no' );
		expect( back.switchedOff ).toBe( 'support_highlight' );

		const off = state.setValue(
			values,
			'githuber_modules',
			'support_prism',
			'no'
		);

		expect( off.switchedOff ).toBeNull();
		expect( values.githuber_modules.support_prism ).toBe( 'yes' );
	} );

	it( 'disables children of a feature that is off, keeping their values', () => {
		const schema = {
			githuber_modules: {
				support_toc: { type: 'toggle', parent: '' },
				post_toc_float: { type: 'radio', parent: 'support_toc' },
			},
		};

		expect(
			state.isDisabled(
				schema,
				{
					githuber_modules: {
						support_toc: 'no',
						post_toc_float: 'left',
					},
				},
				'githuber_modules',
				'post_toc_float'
			)
		).toBe( true );
		expect(
			state.isDisabled(
				schema,
				{ githuber_modules: { support_toc: 'yes' } },
				'githuber_modules',
				'post_toc_float'
			)
		).toBe( false );
		expect(
			state.isDisabled(
				schema,
				{ githuber_modules: { support_toc: 'no' } },
				'githuber_modules',
				'support_toc'
			)
		).toBe( false );
	} );

	it( 'shows the selected service fields and warns when one is incomplete', () => {
		expect( state.serviceFields( 'default' ) ).toEqual( [] );
		expect( state.serviceFields( 'chevereto' ) ).toEqual( [
			'chevereto_api_url',
			'chevereto_api_key',
		] );

		expect(
			state.imageServiceIncomplete( {
				image_paste_src: 'imgur',
				imgur_client_id: ' ',
			} )
		).toBe( true );
		expect(
			state.imageServiceIncomplete( {
				image_paste_src: 'imgur',
				imgur_client_id: 'id',
			} )
		).toBe( false );
		expect(
			state.imageServiceIncomplete( {
				image_paste_src: 'chevereto',
				chevereto_api_url: 'https://x',
				chevereto_api_key: '',
			} )
		).toBe( true );
		expect(
			state.imageServiceIncomplete( {
				image_paste_src: 'smms',
				smms_api_key: '',
			} )
		).toBe( false );
	} );
} );
