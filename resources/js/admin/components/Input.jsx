/**
 * Ported from Airygen SEO `packages/admin/components/Input.tsx`, same author, GPL-3.0.
 * Changes: the id from useId(); help is passed as an element, not HTML; the
 * label tip (Popover) is not ported.
 */
import { createElement, useId, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import classNames from '../utils/class-names';

/**
 * Text input.
 *
 * @param {Object}                  props           Props.
 * @param {string}                  props.label     Label.
 * @param {unknown}                       props.help      Help under the field.
 * @param {string}                  props.value     Value.
 * @param {(value: string) => void} props.onChange  Change handler.
 * @param {string}                  props.type      Input type.
 * @param {string}                  props.id        Id.
 * @param {boolean}                 props.disabled  Disabled.
 * @param {boolean}                 props.isUrl     Validate as http(s) URL.
 * @param {string}                  props.className Extra classes.
 * @return {Object} Element.
 */
export default function Input( {
	label,
	help,
	value,
	onChange,
	type = 'text',
	id,
	disabled = false,
	isUrl = false,
	className,
} ) {
	const generated = useId();
	const inputId = id || `githuber-md-input-${ generated }`;
	const helpId = `${ inputId }-help`;
	const trimmed = String( value ?? '' ).trim();

	const urlInvalid = useMemo( () => {
		if ( ! isUrl || '' === trimmed ) {
			return false;
		}
		try {
			return ! [ 'http:', 'https:' ].includes(
				new window.URL( trimmed ).protocol
			);
		} catch {
			return true;
		}
	}, [ isUrl, trimmed ] );

	return (
		<div className={ classNames( 'flex flex-col gap-2', className ) }>
			{ label ? (
				<label
					className="block text-sm font-medium text-gray-800"
					htmlFor={ inputId }
				>
					{ label }
				</label>
			) : null }
			<input
				id={ inputId }
				type={ type }
				value={ value ?? '' }
				onChange={ ( event ) => onChange( event.target.value ) }
				disabled={ disabled }
				aria-describedby={ help ? helpId : undefined }
				aria-invalid={ urlInvalid || undefined }
				className={ classNames(
					'githuber-md-field',
					disabled ? 'cursor-not-allowed' : '',
					urlInvalid
						? 'border-red-500 focus:border-red-500 focus:ring-red-500'
						: ''
				) }
			/>
			{ help ? (
				<span id={ helpId } className="text-xs text-gray-600">
					{ help }
				</span>
			) : null }
			{ urlInvalid ? (
				<span className="text-xs text-red-700">
					{ __(
						'Enter a URL that starts with http:// or https://.',
						'wp-githuber-md'
					) }
				</span>
			) : null }
		</div>
	);
}
