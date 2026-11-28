/**
 * Prism theme option values and their stylesheets.
 */

const STYLESHEETS = import.meta.glob(
	'/node_modules/prismjs/themes/prism*.min.css',
	{ query: '?url', import: 'default', eager: true }
);

/**
 * prism_theme option value => theme file name (without `.min.css`). Every
 * value the settings page offers exists in prismjs 1.30.
 *
 * @type {Readonly<Record<string, string>>}
 */
export const PRISM_THEMES = Object.freeze( {
	default: 'prism',
	coy: 'prism-coy',
	dark: 'prism-dark',
	funky: 'prism-funky',
	okaidia: 'prism-okaidia',
	solarizedlight: 'prism-solarizedlight',
	tomorrow: 'prism-tomorrow',
	twilight: 'prism-twilight',
} );

/**
 * Theme file for an option value; unknown or empty values use the default
 * theme, as 1.x did for an empty value.
 *
 * @param {string} value prism_theme option value.
 * @return {string} File name in prismjs/themes.
 */
export function prismThemeFile( value ) {
	// The value is an option; only the map's own keys count.
	const theme = Object.hasOwn( PRISM_THEMES, value )
		? PRISM_THEMES[ value ]
		: PRISM_THEMES.default;

	return theme + '.min.css';
}

/**
 * URL of the built stylesheet for an option value.
 *
 * @param {string} value prism_theme option value.
 * @return {string} URL.
 */
export function prismThemeUrl( value ) {
	return STYLESHEETS[
		'/node_modules/prismjs/themes/' + prismThemeFile( value )
	];
}
