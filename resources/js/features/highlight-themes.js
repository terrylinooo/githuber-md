/**
 * highlight.js theme option values and their stylesheets in highlight.js 11
 * (docs/architecture.md 8.3).
 */

const STYLESHEETS = import.meta.glob(
	'/node_modules/highlight.js/styles/**/*.min.css',
	{ query: '?url', import: 'default', eager: true }
);

const PREFIX = '/node_modules/highlight.js/styles/';

/**
 * Theme files available in highlight.js, without `.min.css`, such as
 * `github` and `base16/zenburn`.
 *
 * @type {Set<string>}
 */
export const AVAILABLE_THEMES = new Set(
	Object.keys( STYLESHEETS ).map( ( path ) =>
		path.slice( PREFIX.length, -'.min.css'.length )
	)
);

/**
 * Legacy (highlight.js 9) values whose file was renamed or moved.
 *
 * @type {Readonly<Record<string, string>>}
 */
export const RENAMED_THEMES = Object.freeze( {
	'atelier-cave-dark': 'base16/atelier-cave',
	'atelier-dune-dark': 'base16/atelier-dune',
	'atelier-estuary-dark': 'base16/atelier-estuary',
	'atelier-forest-dark': 'base16/atelier-forest',
	'atelier-heath-dark': 'base16/atelier-heath',
	'atelier-lakeside-dark': 'base16/atelier-lakeside',
	'atelier-plateau-dark': 'base16/atelier-plateau',
	'atelier-savanna-dark': 'base16/atelier-savanna',
	'atelier-seaside-dark': 'base16/atelier-seaside',
	'atelier-sulphurpool-dark': 'base16/atelier-sulphurpool',
	darkula: 'base16/darcula',
	'github-gist': 'github',
	'gruvbox-dark': 'base16/gruvbox-dark-medium',
	'gruvbox-light': 'base16/gruvbox-light-medium',
	'kimbie.dark': 'kimbie-dark',
	'kimbie.light': 'kimbie-light',
	qtcreator_dark: 'qtcreator-dark',
	qtcreator_light: 'qtcreator-light',
	'tomorrow-night-eighties': 'base16/eighties',
} );

/**
 * Theme file for a highlight_theme value: the file of that name, else the
 * base16 file of that name, else the rename table, else `default`.
 *
 * @param {string}      value     Option value.
 * @param {Set<string>} available Available theme files.
 * @return {string} Theme file without `.min.css`.
 */
export function resolveHighlightTheme( value, available = AVAILABLE_THEMES ) {
	if ( value && available.has( value ) ) {
		return value;
	}

	if ( value && available.has( `base16/${ value }` ) ) {
		return `base16/${ value }`;
	}

	// hasOwn is defence in depth: an inherited key would also fail the
	// available.has() check below.
	if (
		value &&
		Object.hasOwn( RENAMED_THEMES, value ) &&
		available.has( RENAMED_THEMES[ value ] )
	) {
		return RENAMED_THEMES[ value ];
	}

	return 'default';
}

/**
 * URL of the built stylesheet for a highlight_theme value.
 *
 * @param {string} value Option value.
 * @return {string} URL.
 */
export function highlightThemeUrl( value ) {
	return STYLESHEETS[
		`${ PREFIX }${ resolveHighlightTheme( value ) }.min.css`
	];
}
