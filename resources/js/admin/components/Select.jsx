/**
 * Ported from Airygen SEO `packages/admin/components/Select.tsx`, same author, GPL-3.0.
 * Changes: the id from useId(); help as an element; no label tip.
 */
import { createElement, useId } from '@wordpress/element';

import classNames from '../utils/class-names';

/**
 * Select.
 *
 * @param {Object}                                 props           Props.
 * @param {string}                                 props.label     Label.
 * @param {string}                                 props.value     Value.
 * @param {Array<{value: string, label: string}>}  props.options   Options.
 * @param {(value: string) => void}                props.onChange  Change handler.
 * @param {unknown}                                      props.help      Help.
 * @param {boolean}                                props.disabled  Disabled.
 * @param {string}                                 props.id        Id.
 * @param {string}                                 props.className Extra classes.
 * @return {Object} Element.
 */
export default function Select( {
	label,
	value,
	options,
	onChange,
	help,
	disabled = false,
	id,
	className,
} ) {
	const generated = useId();
	const selectId = id || `githuber-md-select-${ generated }`;
	const helpId = `${ selectId }-help`;

	return (
		<div className={ classNames( 'flex flex-col gap-2', className ) }>
			{ label ? (
				<label
					htmlFor={ selectId }
					className="block text-sm font-medium text-gray-800"
				>
					{ label }
				</label>
			) : null }
			<select
				id={ selectId }
				value={ value }
				onChange={ ( event ) => onChange( event.target.value ) }
				disabled={ disabled }
				aria-describedby={ help ? helpId : undefined }
				className={ classNames(
					'githuber-md-field-select',
					disabled ? 'cursor-not-allowed' : ''
				) }
			>
				{ options.map( ( option ) => (
					<option key={ option.value } value={ option.value }>
						{ option.label }
					</option>
				) ) }
			</select>
			{ help ? (
				<span id={ helpId } className="text-xs text-gray-600">
					{ help }
				</span>
			) : null }
		</div>
	);
}
