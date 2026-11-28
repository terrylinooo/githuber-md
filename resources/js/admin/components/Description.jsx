/**
 * A field description from the server.
 */
import { createElement } from '@wordpress/element';

/**
 * The one place the app inserts HTML: field descriptions come from
 * Admin\Settings_Texts on the server, where they are translated strings of
 * the plugin passed through wp_kses() with Settings_Texts::allowed_html()
 * (strong, u, code, br, a). No user input reaches them.
 *
 * @param {Object} props           Props.
 * @param {string} props.html      Filtered HTML.
 * @param {string} props.id        Id, for aria-describedby.
 * @param {string} props.className Classes.
 * @return {Object|null} Element.
 */
export default function Description( { html, id, className = 'text-xs text-slate-600' } ) {
	if ( ! html ) {
		return null;
	}

	return (
		<span
			id={ id }
			className={ className }
			// eslint-disable-next-line react/no-danger -- See the comment above.
			dangerouslySetInnerHTML={ { __html: html } }
		/>
	);
}
