/**
 * ESLint configuration: WordPress coding standards for JavaScript.
 *
 * resources/js is the source of the front end, the editor and the admin
 * app (browser globals); build/ is their output and not linted.
 */
import wordpress from '@wordpress/eslint-plugin';
import globals from 'globals';

const scope = ( configs, files ) =>
	configs.map( ( config ) => ( { ...config, files } ) );

export default [
	{
		ignores: [
			'build/**',
			// A copy of the 1.x jQuery-TOC file, kept byte for byte as a test fixture.
			'tests/js/fixtures/*.min.js',
			'vendor/**',
			'tests/compat/*/vendor/**',
			// The release zip's staging copy (make dist).
			'dist/**',
			'node_modules/**',
			'playwright-report/**',
			'test-results/**',
			'tests/golden/expected/**',
		],
	},
	...wordpress.configs.recommended,
	{
		files: [ '*.config.{js,mjs,ts}', 'tests/e2e/global-setup.js' ],
		languageOptions: { globals: globals.node },
	},
	{
		files: [ 'resources/js/**' ],
		languageOptions: { globals: globals.browser },
	},
	{
		// The admin app imports these packages; vite.config.js resolves them
		// to the shims in resources/js/admin/wp/ (WordPress's own scripts).
		files: [ 'resources/js/admin/**', 'tests/js/admin/**' ],
		settings: {
			'import/core-modules': [
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/api-fetch',
				'@wordpress/a11y',
			],
		},
	},
	...scope( wordpress.configs[ 'test-unit' ], [ 'tests/js/**' ] ),
	...scope( wordpress.configs[ 'test-playwright' ], [ 'tests/e2e/**' ] ),
	{
		files: [ 'tests/e2e/**' ],
		languageOptions: { globals: globals.node },
	},
];
