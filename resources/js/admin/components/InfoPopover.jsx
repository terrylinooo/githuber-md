/**
 * Ported from Airygen SEO `packages/admin/components/InfoPopover.tsx`, same author, GPL-3.0.
 * Changes: the content is tied to the button with aria-describedby and
 * also opens on focus.
 */
import { createElement, useId, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * A "?" button with a short explanation.
 *
 * @param {Object} props         Props.
 * @param {string} props.content Text.
 * @return {Object} Element.
 */
export default function InfoPopover( { content } ) {
	const [ isOpen, setIsOpen ] = useState( false );
	const tipId = `githuber-md-tip-${ useId() }`;

	return (
		<span className="relative inline-flex">
			<button
				type="button"
				className="ml-2 flex h-5 w-5 items-center justify-center rounded-full border border-slate-400 text-[10px] text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500"
				onClick={ () => setIsOpen( ( value ) => ! value ) }
				onFocus={ () => setIsOpen( true ) }
				onBlur={ () => setIsOpen( false ) }
				aria-label={ __( 'More info', 'wp-githuber-md' ) }
				aria-describedby={ tipId }
			>
				?
			</button>
			<span
				id={ tipId }
				role="tooltip"
				className={ `absolute right-0 top-6 z-10 w-56 rounded-md bg-slate-900 p-3 text-xs text-white shadow-lg ${
					isOpen ? '' : 'hidden'
				}` }
			>
				{ content }
			</span>
		</span>
	);
}
