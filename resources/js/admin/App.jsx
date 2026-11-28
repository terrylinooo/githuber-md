/**
 * The admin app: Dashboard and Settings in one state (docs/architecture.md
 * P6). Values load with the page (inline configuration) and are saved
 * through `githuber-md/v1/settings`, sending only the changed keys.
 */
import {
	createElement,
	Fragment,
	useCallback,
	useEffect,
	useMemo,
	useState,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

import AdminShell from './components/AdminShell';
import Button from './components/Button';
import Modal from './components/Modal';
import Dashboard from './pages/Dashboard';
import Settings from './pages/Settings';
import { locate, settingsTabs } from './data/tabs';
import { highlighterNote } from './utils/notes';
import { changedValues, setValue } from './utils/settings-state';

const PAGES = [ 'dashboard', 'settings' ];

/**
 * Deep copy of the values.
 *
 * @param {Object} values Values by group.
 * @return {Object} Copy.
 */
const copy = ( values ) => JSON.parse( JSON.stringify( values ) );

/**
 * The address of a page and tab.
 *
 * @param {Object} config Configuration.
 * @param {string} page   Page.
 * @param {string} tab    Tab.
 * @return {string} URL.
 */
function addressOf( config, page, tab ) {
	const url = new window.URL( config.urls[ page ] );

	if ( 'settings' === page && tab ) {
		url.searchParams.set( 'tab', tab );
	}

	return url.toString();
}

/**
 * Mark the current submenu item in wp-admin's menu.
 *
 * @param {string} page Page.
 */
function markAdminMenu( page ) {
	const slug = 'settings' === page ? 'githuber-md-settings' : 'githuber-md';

	for ( const item of document.querySelectorAll(
		'#toplevel_page_githuber-md .wp-submenu li'
	) ) {
		const link = item.querySelector( 'a' );
		const current = !! link && new window.URL( link.href, window.location.href ).searchParams.get( 'page' ) === slug;

		item.classList.toggle( 'current', current );
		link?.classList.toggle( 'current', current );
		if ( link ) {
			if ( current ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		}
	}
}

/**
 * The app.
 *
 * @param {Object} props        Props.
 * @param {Object} props.config Inline configuration.
 * @return {Object} Element.
 */
export default function App( { config } ) {
	const tabNames = useMemo( () => settingsTabs().map( ( tab ) => tab.name ), [] );
	const [ server, setServer ] = useState( config.state );
	const [ draft, setDraft ] = useState( () => copy( config.state.values ) );
	const [ page, setPage ] = useState( PAGES.includes( config.page ) ? config.page : 'dashboard' );
	const [ tab, setTab ] = useState( tabNames.includes( config.tab ) ? config.tab : tabNames[ 0 ] );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const [ notes, setNotes ] = useState( {} );
	const [ confirmClear, setConfirmClear ] = useState( false );
	const [ focusTarget, setFocusTarget ] = useState( null );

	const changes = useMemo( () => changedValues( server.values, draft ), [ server, draft ] );
	const isDirty = Object.keys( changes ).length > 0;

	// Leaving the screen with unsaved changes asks first.
	useEffect( () => {
		if ( ! isDirty ) {
			return undefined;
		}

		const onLeave = ( event ) => {
			event.preventDefault();
			event.returnValue = '';
		};

		window.addEventListener( 'beforeunload', onLeave );
		return () => window.removeEventListener( 'beforeunload', onLeave );
	}, [ isDirty ] );

	// Back and forward between the two pages and the tabs.
	useEffect( () => {
		const onPop = () => {
			const params = new window.URLSearchParams( window.location.search );
			const next = 'githuber-md-settings' === params.get( 'page' ) ? 'settings' : 'dashboard';

			setPage( next );
			markAdminMenu( next );
			if ( tabNames.includes( params.get( 'tab' ) ) ) {
				setTab( params.get( 'tab' ) );
			}
		};

		window.addEventListener( 'popstate', onPop );
		return () => window.removeEventListener( 'popstate', onPop );
	}, [ tabNames ] );

	// After opening a feature's settings: scroll to it and move the focus.
	useEffect( () => {
		if ( ! focusTarget ) {
			return;
		}

		const element = document.getElementById( focusTarget );
		const heading = element?.querySelector( 'h2' ) || element;

		element?.scrollIntoView?.( {
			block: 'start',
			behavior: window.matchMedia?.( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth',
		} );
		heading?.focus?.();
		setFocusTarget( null );
	}, [ focusTarget, page, tab ] );

	const go = useCallback(
		( nextPage, nextTab = tab ) => {
			setPage( nextPage );
			setTab( nextTab );
			window.history.pushState( null, '', addressOf( config, nextPage, nextTab ) );
			markAdminMenu( nextPage );
		},
		[ config, tab ]
	);

	const onChange = useCallback(
		( group, key, value ) => {
			if ( 'clear_all_settings' === key && 'yes' === value ) {
				setConfirmClear( true );
				return;
			}

			setDraft( ( current ) => {
				const result = setValue( current, group, key, value );

				if ( result.switchedOff ) {
					const name = config.texts.githuber_modules[ result.switchedOff ]?.label || result.switchedOff;
					const note = highlighterNote( name );

					setNotes( { support_prism: note, support_highlight: note } );
				}

				return result.draft;
			} );
		},
		[ config ]
	);

	const save = useCallback( () => {
		setSaving( true );

		apiFetch( { path: config.restPath, method: 'POST', data: { values: changes } } )
			.then( ( response ) => {
				setServer( response );
				setDraft( copy( response.values ) );
				setNotes( {} );
				setNotice( { status: 'success', message: __( 'Settings saved.', 'wp-githuber-md' ) } );
			} )
			.catch( ( error ) => {
				setNotice( {
					status: 'error',
					message: error?.message || __( 'The settings could not be saved.', 'wp-githuber-md' ),
				} );
			} )
			.finally( () => setSaving( false ) );
	}, [ config, changes ] );

	const openSettings = useCallback(
		( key ) => {
			const place = locate( key );

			if ( place ) {
				go( 'settings', place.tab );
				setFocusTarget( `githuber-md-${ place.section }` );
			}
		},
		[ go ]
	);

	const pages = [
		{ name: 'dashboard', title: __( 'Dashboard', 'wp-githuber-md' ), url: addressOf( config, 'dashboard' ) },
		{ name: 'settings', title: __( 'Settings', 'wp-githuber-md' ), url: addressOf( config, 'settings', tab ) },
	];

	return (
		<AdminShell
			title={ __( 'Githuber MD', 'wp-githuber-md' ) }
			logoUrl={ config.logoUrl }
			version={ config.version }
			pages={ pages }
			activePage={ page }
			onSelectPage={ ( next ) => go( next ) }
			tabs={ 'settings' === page ? settingsTabs() : [] }
			activeTab={ tab }
			onSelectTab={ ( next ) => go( 'settings', next ) }
			onSave={ save }
			isSaving={ saving }
			isDirty={ isDirty }
			notice={ notice }
			onDismissNotice={ () => setNotice( null ) }
		>
			{ 'dashboard' === page ? (
				<Dashboard
					draft={ draft }
					texts={ config.texts }
					notes={ notes }
					onChange={ onChange }
					onOpenSettings={ openSettings }
					bundledNote={ config.notes.bundled }
				/>
			) : (
				<Settings
					tab={ tab }
					draft={ draft }
					schema={ server.schema }
					texts={ config.texts }
					choices={ server.choices }
					notes={ notes }
					onChange={ onChange }
					config={ config }
				/>
			) }
			<Modal
				isOpen={ confirmClear }
				onClose={ () => setConfirmClear( false ) }
				title={ __( 'Delete all settings on uninstall?', 'wp-githuber-md' ) }
				footer={
					<>
						<Button variant="secondary" onClick={ () => setConfirmClear( false ) }>
							{ __( 'Cancel', 'wp-githuber-md' ) }
						</Button>
						<Button
							variant="danger"
							data-githuber-md-e2e="confirm-clear"
							onClick={ () => {
								setConfirmClear( false );
								setDraft( ( current ) => setValue( current, 'githuber_preferences', 'clear_all_settings', 'yes' ).draft );
							} }
						>
							{ __( 'Turn on', 'wp-githuber-md' ) }
						</Button>
					</>
				}
			>
				{ __(
					'When the plugin is uninstalled, its options and post meta will be deleted. Post content, including the Markdown, is kept.',
					'wp-githuber-md'
				) }
			</Modal>
		</AdminShell>
	);
}
