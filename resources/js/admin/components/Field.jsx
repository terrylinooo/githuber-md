/**
 * One settings field, drawn by its schema type.
 */
import { createElement, useId } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import classNames from '../utils/class-names';
import Checkbox from './Checkbox';
import Description from './Description';
import Input from './Input';
import Select from './Select';
import Toggle from './Toggle';

/**
 * Radio buttons in a fieldset.
 *
 * @param {Object}   props          Props.
 * @param {string}   props.label    Legend.
 * @param {string}   props.desc     Filtered HTML.
 * @param {string}   props.value    Value.
 * @param {Array}    props.options  {value, label}.
 * @param {Function} props.onChange Change handler.
 * @param {boolean}  props.disabled Disabled.
 * @return {Object} Element.
 */
function RadioGroup( { label, desc, value, options, onChange, disabled } ) {
	const name = `githuber-md-radio-${ useId() }`;

	return (
		<fieldset className="flex flex-col gap-2" disabled={ disabled }>
			<legend className="mb-2 block text-sm font-medium text-gray-800">
				{ label }
			</legend>
			<div className="flex flex-wrap gap-x-5 gap-y-2">
				{ options.map( ( option ) => (
					<label
						key={ option.value }
						className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-800"
					>
						<input
							type="radio"
							name={ name }
							value={ option.value }
							checked={ value === option.value }
							onChange={ () => onChange( option.value ) }
						/>
						{ option.label }
					</label>
				) ) }
			</div>
			<Description html={ desc } />
		</fieldset>
	);
}

/**
 * Post type checkboxes.
 *
 * @param {Object}   props          Props.
 * @param {string}   props.label    Legend.
 * @param {string}   props.desc     Filtered HTML.
 * @param {Object}   props.value    Selected names (keyed list).
 * @param {Object}   props.choices  Name => label.
 * @param {Function} props.onChange Change handler.
 * @return {Object} Element.
 */
function PostTypes( { label, desc, value, choices, onChange } ) {
	const selected = Object.values( value || {} );
	const names = [ ...new Set( [ ...Object.keys( choices ), ...selected ] ) ];

	const toggle = ( name, on ) => {
		const next = {};

		for ( const item of names ) {
			if ( item === name ? on : selected.includes( item ) ) {
				next[ item ] = item;
			}
		}

		onChange( next );
	};

	return (
		<fieldset className="flex flex-col gap-2">
			<legend className="mb-2 block text-sm font-medium text-gray-800">
				{ label }
			</legend>
			<div className="flex flex-wrap gap-x-6 gap-y-2">
				{ names.map( ( name ) => (
					<Checkbox
						key={ name }
						label={ choices[ name ] || name }
						checked={ selected.includes( name ) }
						onChange={ ( on ) => toggle( name, on ) }
					/>
				) ) }
			</div>
			<Description html={ desc } />
		</fieldset>
	);
}

/**
 * A field.
 *
 * @param {Object}   props          Props.
 * @param {string}   props.group    Option group.
 * @param {string}   props.fieldKey Option key.
 * @param {Object}   props.field    Schema entry.
 * @param {Object}   props.text     Texts: label, desc, options.
 * @param {unknown}        props.value    Value.
 * @param {Function} props.onChange Change handler.
 * @param {boolean}  props.disabled Disabled (parent off).
 * @param {Object}   props.choices  Post type choices.
 * @param {unknown}        props.note     A note under the field.
 * @return {Object} Element.
 */
export default function Field( {
	group,
	fieldKey,
	field,
	text,
	value,
	onChange,
	disabled = false,
	choices = {},
	note,
} ) {
	const label = text?.label || fieldKey;
	const desc = text?.desc || '';
	const optionLabels = text?.options || {};
	const options = ( field.options || [] ).map( ( option ) => ( {
		value: option,
		label: optionLabels[ option ] || option,
	} ) );
	let control;

	switch ( field.type ) {
		case 'toggle':
			control = (
				<Toggle
					label={ label }
					checked={ 'yes' === value }
					onChange={ ( on ) => onChange( on ? 'yes' : 'no' ) }
					disabled={ disabled }
					description={ <Description html={ desc } /> }
				/>
			);
			break;

		case 'select':
			control = (
				<Select
					label={ label }
					value={ value }
					options={ options }
					onChange={ onChange }
					disabled={ disabled }
					help={ desc ? <Description html={ desc } /> : null }
				/>
			);
			break;

		case 'radio':
			control = (
				<RadioGroup
					label={ label }
					desc={ desc }
					value={ value }
					options={ options }
					onChange={ onChange }
					disabled={ disabled }
				/>
			);
			break;

		case 'post_types':
			control = (
				<PostTypes
					label={ label }
					desc={ desc }
					value={ value }
					choices={ choices }
					onChange={ onChange }
				/>
			);
			break;

		default:
			control = (
				<Input
					label={ label }
					value={ value }
					onChange={ onChange }
					disabled={ disabled }
					isUrl={ 'url' === field.type }
					type={ 'url' === field.type ? 'url' : 'text' }
					help={ desc ? <Description html={ desc } /> : null }
				/>
			);
	}

	return (
		<div
			id={ `githuber-md-field-${ fieldKey }` }
			className={ classNames(
				'rounded-lg border border-slate-200 p-4',
				disabled ? 'bg-slate-50' : 'bg-white'
			) }
			data-githuber-md-e2e={ `field-${ group }-${ fieldKey }` }
		>
			{ control }
			{ disabled ? (
				<p className="mt-2 text-xs text-slate-600">
					{ __( 'Turn the feature on to change this.', 'wp-githuber-md' ) }
				</p>
			) : null }
			{ note ? <div className="mt-3">{ note }</div> : null }
		</div>
	);
}
