/**
 * `@wordpress/i18n` for the admin app, from WordPress (`wp-i18n`). Calls keep
 * the text domain so `wp i18n make-pot` finds them.
 */
export const { __, _n, _x, sprintf } = window.wp.i18n;
