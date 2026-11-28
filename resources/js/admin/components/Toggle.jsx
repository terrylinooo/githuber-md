/**
 * Ported from Airygen SEO `packages/admin/components/Toggle.tsx`, same author, GPL-3.0.
 * Changes: `role="switch"`, the id from useId(), a plain-text description.
 */
import { createElement, useId } from '@wordpress/element';

import classNames from '../utils/class-names';

/**
 * Tailwind toggle switch.
 *
 * @param {Object}                     props               Props.
 * @param {string}                     props.label         Accessible name (and visible label).
 * @param {boolean}                    props.checked       On.
 * @param {(checked: boolean) => void} props.onChange      Change handler.
 * @param {unknown}                          props.description   Text under the label.
 * @param {boolean}                    props.disabled      Disabled.
 * @param {string}                     props.className     Extra classes.
 * @param {boolean}                    props.hideLabelText Keep the label for screen readers only.
 * @param {string}                     props.id            Control id.
 * @return {Object} Element.
 */
export default function Toggle( {
	label,
	checked,
	onChange,
	description,
	disabled = false,
	className,
	hideLabelText = false,
	id,
} ) {
	const generated = useId();
	const controlId = id || `githuber-md-toggle-${ generated }`;

	return (
		<label
			htmlFor={ controlId }
			className={ classNames(
				'inline-flex items-start gap-3 cursor-pointer',
				disabled ? 'cursor-not-allowed' : '',
				className
			) }
		>
			<input
				id={ controlId }
				type="checkbox"
				role="switch"
				className="peer sr-only githuber-md-switch-input"
				checked={ checked }
				onChange={ ( event ) => onChange( event.target.checked ) }
				disabled={ disabled }
				aria-label={ hideLabelText ? label : undefined }
			/>
			<span
				className="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 peer-disabled:opacity-50 transition motion-reduce:transition-none peer-focus-visible:outline-none peer-focus-visible:ring-4 peer-focus-visible:ring-sky-300 peer-checked:bg-sky-600 rtl:peer-checked:after:-translate-x-full peer-checked:after:translate-x-full peer-checked:after:border-white after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all motion-reduce:after:transition-none"
				aria-hidden="true"
			/>
			{ ! hideLabelText ? (
				<span className="flex flex-col text-sm text-gray-800">
					{ label }
					{ description ? (
						<span className="mt-1 text-xs text-gray-600">
							{ description }
						</span>
					) : null }
				</span>
			) : null }
		</label>
	);
}
