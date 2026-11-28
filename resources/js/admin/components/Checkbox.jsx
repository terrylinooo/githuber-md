/**
 * Ported from Airygen SEO `packages/admin/components/Checkbox.tsx`, same author, GPL-3.0.
 * Changes: the id from useId().
 */
import { createElement, useId } from '@wordpress/element';

import classNames from '../utils/class-names';

/**
 * Checkbox.
 *
 * @param {Object}                     props             Props.
 * @param {string}                     props.label       Label.
 * @param {boolean}                    props.checked     Checked.
 * @param {(checked: boolean) => void} props.onChange    Change handler.
 * @param {string}                     props.description Description.
 * @param {boolean}                    props.disabled    Disabled.
 * @param {string}                     props.className   Extra classes.
 * @return {Object} Element.
 */
export default function Checkbox( {
	label,
	checked,
	onChange,
	description,
	disabled = false,
	className,
} ) {
	const inputId = `githuber-md-checkbox-${ useId() }`;

	return (
		<label
			htmlFor={ inputId }
			className={ classNames(
				'flex cursor-pointer items-center gap-3 rounded-lg border border-transparent transition-colors',
				disabled ? 'cursor-not-allowed opacity-60' : '',
				className
			) }
		>
			<input
				id={ inputId }
				type="checkbox"
				checked={ checked }
				onChange={ ( event ) => onChange( event.target.checked ) }
				disabled={ disabled }
			/>
			<span className="flex flex-col">
				<span className="text-sm font-medium text-gray-800">
					{ label }
				</span>
				{ description ? (
					<span className="text-xs text-slate-600">
						{ description }
					</span>
				) : null }
			</span>
		</label>
	);
}
