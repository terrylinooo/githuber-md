/**
 * Vitest configuration for JavaScript unit tests. It extends the Vite build
 * configuration, so feature modules resolve the same imports as in the build
 * (import.meta.glob, the generated highlight.js alias module).
 */
import { resolve } from 'node:path';

import { defineConfig, mergeConfig } from 'vitest/config';

import viteConfig from './vite.config.js';

export default mergeConfig(
	viteConfig,
	defineConfig( {
		// The admin app's WordPress packages resolve to its shims in every
		// test run, as in the `admin` build.
		resolve: {
			alias: {
				'@wordpress/element': resolve(
					'resources/js/admin/wp/element.js'
				),
				'@wordpress/i18n': resolve( 'resources/js/admin/wp/i18n.js' ),
				'@wordpress/api-fetch': resolve(
					'resources/js/admin/wp/api-fetch.js'
				),
				'@wordpress/a11y': resolve( 'resources/js/admin/wp/a11y.js' ),
			},
		},
		test: {
			include: [ 'tests/js/**/*.test.js' ],
			environment: 'jsdom',
		},
	} )
);
