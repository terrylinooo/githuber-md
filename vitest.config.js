/**
 * Vitest configuration for JavaScript unit tests. It extends the Vite build
 * configuration, so feature modules resolve the same imports as in the build
 * (import.meta.glob, the generated highlight.js alias module).
 */
import { defineConfig, mergeConfig } from 'vitest/config';

import viteConfig from './vite.config.js';

export default mergeConfig(
	viteConfig,
	defineConfig( {
		test: {
			include: [ 'tests/js/**/*.test.js' ],
			environment: 'jsdom',
		},
	} )
);
