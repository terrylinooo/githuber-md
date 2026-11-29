/**
 * Tailwind for the admin app only: no
 * preflight (no global reset), every utility scoped to #githuber-md-admin,
 * and only the admin sources scanned. Loaded by vite.config.js for the
 * `admin` build; the other builds do not run PostCSS plugins.
 *
 * @type {import('tailwindcss').Config}
 */
module.exports = {
	content: [ './resources/js/admin/**/*.{js,jsx}' ],
	important: '#githuber-md-admin',
	corePlugins: {
		preflight: false,
	},
	theme: {
		extend: {},
	},
	plugins: [],
};
