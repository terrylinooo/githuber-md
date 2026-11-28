/**
 * Translation functions of WordPress (`wp-i18n`), with stand-ins that
 * return the text as it is when the script is missing (unit tests).
 *
 * Calls keep the text domain, `__( 'Text', 'wp-githuber-md' )`, so
 * `wp i18n make-pot` finds them (docs/architecture.md 7.8).
 */

/**
 * Stand-in for wp.i18n.sprintf: `%s` and `%1$s` placeholders.
 *
 * @param {string}    pattern Format.
 * @param {...string} args    Values.
 * @return {string} Formatted text.
 */
function format( pattern, ...args ) {
	let index = 0;

	return pattern.replace( /%(\d+\$)?s/g, ( match, position ) =>
		String(
			position ? args[ parseInt( position, 10 ) - 1 ] : args[ index++ ]
		)
	);
}

const fallback = {
	__: ( text ) => text,
	_x: ( text ) => text,
	sprintf: format,
};

const i18n = window.wp?.i18n || fallback;

export const __ = i18n.__;
export const _x = i18n._x;
export const sprintf = i18n.sprintf;
