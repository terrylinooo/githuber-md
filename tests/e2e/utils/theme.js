/**
 * The theme the front-end specs run on. `make test.e2e` runs them once on
 * the block theme and once on the classic fixture theme (E2E_THEME=classic).
 */
export const THEME = process.env.E2E_THEME === 'classic' ? 'classic' : 'block';

/**
 * Selector of the element that holds the post content on the theme.
 *
 * @type {string}
 */
export const CONTENT =
	THEME === 'classic' ? '.entry-content' : '.wp-block-post-content';

/**
 * Plugin URL path, to tell plugin files from WordPress and theme files.
 *
 * @type {string}
 */
export const PLUGIN_PATH = '/wp-content/plugins/wp-githuber-md/';
