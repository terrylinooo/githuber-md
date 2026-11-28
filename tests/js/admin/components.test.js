/**
 * The admin app's components, rendered with WordPress's React
 * (docs/architecture.md P6, item 5).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { flush, installWordPress, render } from './wordpress';

const { speak, React } = installWordPress();
const h = React.createElement;

const components = '../../../resources/js/admin/components';
const { default: Toggle } = await import( `${ components }/Toggle.jsx` );
const { default: Button } = await import( `${ components }/Button.jsx` );
const { default: Input } = await import( `${ components }/Input.jsx` );
const { default: Select } = await import( `${ components }/Select.jsx` );
const { default: Checkbox } = await import( `${ components }/Checkbox.jsx` );
const { default: Notice } = await import( `${ components }/Notice.jsx` );
const { default: Toast } = await import( `${ components }/Toast.jsx` );
const { default: Modal } = await import( `${ components }/Modal.jsx` );
const { default: ModuleCard } = await import(
	`${ components }/ModuleCard.jsx`
);
const { default: Description } = await import(
	`${ components }/Description.jsx`
);
const { default: AdminShell } = await import(
	`${ components }/AdminShell.jsx`
);
const { default: Field } = await import( `${ components }/Field.jsx` );

beforeEach( () => {
	speak.mockClear();
} );

describe( 'Toggle', () => {
	it( 'is a switch named by its label and reports changes', () => {
		const onChange = vi.fn();
		const { container } = render(
			h( Toggle, {
				label: 'Prism',
				checked: false,
				onChange,
				description: 'Desc',
			} )
		);
		const input = container.querySelector( 'input' );

		expect( input.getAttribute( 'role' ) ).toBe( 'switch' );
		expect( input.checked ).toBe( false );
		expect( container.querySelector( 'label' ).textContent ).toContain(
			'Prism'
		);
		expect( container.querySelector( 'label' ).getAttribute( 'for' ) ).toBe(
			input.id
		);
		expect( container.textContent ).toContain( 'Desc' );

		input.click();
		expect( onChange ).toHaveBeenCalledWith( true );
	} );

	it( 'keeps the name for screen readers when the text is hidden', () => {
		const { container } = render(
			h( Toggle, {
				label: 'Prism',
				checked: true,
				onChange: vi.fn(),
				hideLabelText: true,
			} )
		);

		expect(
			container.querySelector( 'input' ).getAttribute( 'aria-label' )
		).toBe( 'Prism' );
		expect( container.querySelector( 'input' ).checked ).toBe( true );
	} );

	it( 'gives every toggle its own id', () => {
		const { container } = render(
			h(
				'div',
				null,
				h( Toggle, { label: 'A', checked: false, onChange: vi.fn() } ),
				h( Toggle, { label: 'B', checked: false, onChange: vi.fn() } )
			)
		);
		const [ a, b ] = container.querySelectorAll( 'input' );

		expect( a.id ).not.toBe( b.id );
	} );
} );

describe( 'Button', () => {
	it( 'is disabled while loading', () => {
		const onClick = vi.fn();
		const { container } = render(
			h( Button, { loading: true, onClick }, 'Save' )
		);
		const button = container.querySelector( 'button' );

		expect( button.disabled ).toBe( true );
		expect( button.type ).toBe( 'button' );
		button.click();
		expect( onClick ).not.toHaveBeenCalled();
	} );
} );

describe( 'Input, Select, Checkbox', () => {
	it( 'label their controls and flag a bad URL', async () => {
		const onChange = vi.fn();
		const { container } = render(
			h( Input, {
				label: 'URL',
				value: 'javascript:alert(1)',
				onChange,
				isUrl: true,
				help: 'Help',
			} )
		);
		const input = container.querySelector( 'input' );

		expect( container.querySelector( 'label' ).getAttribute( 'for' ) ).toBe(
			input.id
		);
		expect( input.getAttribute( 'aria-invalid' ) ).toBe( 'true' );
		expect( input.getAttribute( 'aria-describedby' ) ).toBe(
			`${ input.id }-help`
		);
	} );

	it( 'select shows its options', () => {
		const onChange = vi.fn();
		const { container } = render(
			h( Select, {
				label: 'Theme',
				value: 'b',
				options: [
					{ value: 'a', label: 'A' },
					{ value: 'b', label: 'B' },
				],
				onChange,
			} )
		);
		const select = container.querySelector( 'select' );

		expect( select.value ).toBe( 'b' );
		expect(
			[ ...select.options ].map( ( option ) => option.textContent )
		).toEqual( [ 'A', 'B' ] );
		expect( container.querySelector( 'label' ).getAttribute( 'for' ) ).toBe(
			select.id
		);
	} );

	it( 'checkbox reports changes', () => {
		const onChange = vi.fn();
		const { container } = render(
			h( Checkbox, { label: 'Posts', checked: false, onChange } )
		);

		container.querySelector( 'input' ).click();
		expect( onChange ).toHaveBeenCalledWith( true );
	} );
} );

describe( 'Notice and Description', () => {
	it( 'notice shows its content', () => {
		const { container } = render(
			h( Notice, { status: 'warning' }, 'Careful' )
		);

		expect( container.textContent ).toBe( 'Careful' );
		expect( container.firstChild.className ).toContain( 'bg-amber-50' );
	} );

	it( 'description renders the server HTML', () => {
		const { container } = render(
			h( Description, { html: 'A <strong>b</strong>' } )
		);

		expect( container.querySelector( 'strong' ).textContent ).toBe( 'b' );
		expect(
			render( h( Description, { html: '' } ) ).container.innerHTML
		).toBe( '' );
	} );
} );

describe( 'Toast', () => {
	it( 'is announced and dismissible', async () => {
		const onDismiss = vi.fn();
		const { container } = render(
			h( Toast, {
				status: 'success',
				message: 'Saved.',
				onDismiss,
				autoHideAfter: 0,
			} )
		);

		await flush();
		expect( speak ).toHaveBeenCalledWith( 'Saved.', 'polite' );

		container.querySelector( 'button' ).click();
		await new Promise( ( done ) => setTimeout( done, 260 ) );
		expect( onDismiss ).toHaveBeenCalled();
	} );
} );

describe( 'Modal', () => {
	it( 'traps the focus, closes on Escape and gives the focus back', async () => {
		const opener = document.createElement( 'button' );
		const onClose = vi.fn();
		const { container, rerender } = render( h( 'div', null ) );

		document.body.append( opener );
		opener.focus();

		rerender(
			h(
				Modal,
				{
					isOpen: true,
					onClose,
					title: 'Sure?',
					footer: h( Button, null, 'OK' ),
				},
				'Body'
			)
		);
		await flush();

		const dialog = container.querySelector( '[role="dialog"]' );
		const buttons = dialog.querySelectorAll( 'button' );

		expect( dialog.getAttribute( 'aria-modal' ) ).toBe( 'true' );
		expect(
			document.getElementById( dialog.getAttribute( 'aria-labelledby' ) )
				.textContent
		).toBe( 'Sure?' );
		expect( document.activeElement ).toBe( buttons[ 0 ] );

		buttons[ buttons.length - 1 ].focus();
		document.dispatchEvent(
			new window.KeyboardEvent( 'keydown', { key: 'Tab', bubbles: true } )
		);
		expect( document.activeElement ).toBe( buttons[ 0 ] );

		document.dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'Escape',
				bubbles: true,
			} )
		);
		expect( onClose ).toHaveBeenCalled();

		rerender(
			h( Modal, { isOpen: false, onClose, title: 'Sure?' }, 'Body' )
		);
		await flush();
		expect( document.activeElement ).toBe( opener );
	} );
} );

describe( 'ModuleCard', () => {
	it( 'has a named switch, a settings button and its traits', () => {
		const onToggle = vi.fn();
		const onOpenSettings = vi.fn();
		const { container } = render(
			h( ModuleCard, {
				title: 'Prism',
				description: 'Highlight <strong>code</strong>.',
				icon: 'code',
				enabled: false,
				onToggle,
				onOpenSettings,
				traits: [ 'frontend', 'editor' ],
			} )
		);

		const toggle = container.querySelector( 'input[role="switch"]' );

		expect( toggle.getAttribute( 'aria-label' ) ).toBe( 'Prism' );
		toggle.click();
		expect( onToggle ).toHaveBeenCalledWith( true );

		container.querySelector( 'button' ).click();
		expect( onOpenSettings ).toHaveBeenCalled();
		expect( container.querySelector( 'strong' ).textContent ).toBe(
			'code'
		);
		expect(
			[
				...container.querySelectorAll(
					'[data-trait][data-active="true"]'
				),
			].map( ( item ) => item.dataset.trait )
		).toEqual( [ 'frontend', 'editor' ] );
	} );
} );

describe( 'AdminShell', () => {
	it( 'has a tab list that arrows move through', () => {
		const onSelectTab = vi.fn();
		const { container } = render(
			h(
				AdminShell,
				{
					title: 'Githuber MD',
					version: '2.0.0',
					pages: [
						{ name: 'dashboard', title: 'Dashboard', url: '#d' },
						{ name: 'settings', title: 'Settings', url: '#s' },
					],
					activePage: 'settings',
					onSelectPage: vi.fn(),
					tabs: [
						{ name: 'general', title: 'General' },
						{ name: 'code', title: 'Code' },
					],
					activeTab: 'general',
					onSelectTab,
					onSave: vi.fn(),
					isSaving: false,
					isDirty: false,
					notice: null,
					onDismissNotice: vi.fn(),
				},
				'Content'
			)
		);
		const tabs = container.querySelectorAll( '[role="tab"]' );

		expect( tabs[ 0 ].getAttribute( 'aria-selected' ) ).toBe( 'true' );
		expect( tabs[ 0 ].tabIndex ).toBe( 0 );
		expect( tabs[ 1 ].tabIndex ).toBe( -1 );
		expect(
			container
				.querySelector( '[role="tabpanel"]' )
				.getAttribute( 'aria-labelledby' )
		).toBe( tabs[ 0 ].id );
		expect(
			container.querySelector( '[aria-current="page"]' ).textContent
		).toBe( 'Settings' );
		expect(
			container.querySelector( '[data-githuber-md-e2e="save"]' ).disabled
		).toBe( true );

		tabs[ 0 ].dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'ArrowRight',
				bubbles: true,
			} )
		);
		expect( onSelectTab ).toHaveBeenCalledWith( 'code' );

		tabs[ 0 ].dispatchEvent(
			new window.KeyboardEvent( 'keydown', { key: 'End', bubbles: true } )
		);
		expect( onSelectTab ).toHaveBeenLastCalledWith( 'code' );
	} );
} );

describe( 'Field', () => {
	it( 'draws each schema type', () => {
		const onChange = vi.fn();
		const toggle = render(
			h( Field, {
				group: 'g',
				fieldKey: 'a',
				field: { type: 'toggle' },
				text: { label: 'A', desc: 'd' },
				value: 'yes',
				onChange,
			} )
		);

		toggle.container.querySelector( 'input' ).click();
		expect( onChange ).toHaveBeenCalledWith( 'no' );

		const radio = render(
			h( Field, {
				group: 'g',
				fieldKey: 'b',
				field: { type: 'radio', options: [ 'left', 'right' ] },
				text: { label: 'Float', desc: '', options: { left: 'Left' } },
				value: 'right',
				onChange,
				disabled: true,
			} )
		);

		expect( radio.container.querySelector( 'legend' ).textContent ).toBe(
			'Float'
		);
		expect(
			[ ...radio.container.querySelectorAll( 'label' ) ].map(
				( label ) => label.textContent
			)
		).toEqual( [ 'Left', 'right' ] );
		expect( radio.container.querySelector( 'fieldset' ).disabled ).toBe(
			true
		);

		const types = render(
			h( Field, {
				group: 'g',
				fieldKey: 'c',
				field: { type: 'post_types' },
				text: { label: 'Enable', desc: '' },
				value: { post: 'post', gone: 'gone' },
				onChange,
				choices: { post: 'Posts', page: 'Pages' },
			} )
		);

		expect(
			[ ...types.container.querySelectorAll( 'label' ) ].map(
				( label ) => label.textContent
			)
		).toEqual( [ 'Posts', 'Pages', 'gone' ] );
		types.container.querySelectorAll( 'input' )[ 1 ].click();
		expect( onChange ).toHaveBeenLastCalledWith( {
			post: 'post',
			page: 'page',
			gone: 'gone',
		} );
	} );
} );
