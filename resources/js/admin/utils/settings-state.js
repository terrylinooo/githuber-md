/**
 * Pure state of the settings form (docs/architecture.md P6, D3 and D4).
 * `values` are the server's effective values by group and key; the draft
 * is a copy the user edits. Only the keys that differ are sent.
 */

/**
 * Whether two values are equal (post type lists compare as sets).
 *
 * @param {unknown} a Value.
 * @param {unknown} b Value.
 * @return {boolean} Equal.
 */
export function sameValue( a, b ) {
	if ( a && b && typeof a === 'object' && typeof b === 'object' ) {
		const left = Object.values( a ).map( String ).sort();
		const right = Object.values( b ).map( String ).sort();

		return (
			left.length === right.length &&
			left.every( ( item, index ) => item === right[ index ] )
		);
	}

	return a === b;
}

/**
 * The changed keys, by group: what the Save request sends.
 *
 * @param {Object} values Server values.
 * @param {Object} draft  Edited values.
 * @return {Object} Changes; an empty object when nothing changed.
 */
export function changedValues( values, draft ) {
	const changes = {};

	for ( const [ group, fields ] of Object.entries( draft ) ) {
		for ( const [ key, value ] of Object.entries( fields ) ) {
			if ( ! sameValue( value, values[ group ]?.[ key ] ) ) {
				changes[ group ] = changes[ group ] || {};
				changes[ group ][ key ] = value;
			}
		}
	}

	return changes;
}

/**
 * Set one value, with the relations the server enforces: only one
 * highlighter (Prism wins on the server; here the one just turned on wins
 * and the other is turned off).
 *
 * @param {Object}  draft Edited values.
 * @param {string}  group Option group.
 * @param {string}  key   Option key.
 * @param {unknown} value New value.
 * @return {{draft: Object, switchedOff: string|null}} New draft and the
 *                                                     key turned off by it.
 */
export function setValue( draft, group, key, value ) {
	const next = { ...draft, [ group ]: { ...draft[ group ], [ key ]: value } };
	const rivals = {
		support_prism: 'support_highlight',
		support_highlight: 'support_prism',
	};
	let switchedOff = null;

	if (
		'githuber_modules' === group &&
		rivals[ key ] &&
		'yes' === value &&
		'yes' === next.githuber_modules[ rivals[ key ] ]
	) {
		next.githuber_modules[ rivals[ key ] ] = 'no';
		switchedOff = rivals[ key ];
	}

	return { draft: next, switchedOff };
}

/**
 * Whether a field is disabled: its parent toggle is off. The value is
 * kept.
 *
 * @param {Object} schema Schema.
 * @param {Object} draft  Edited values.
 * @param {string} group  Option group.
 * @param {string} key    Option key.
 * @return {boolean} Disabled.
 */
export function isDisabled( schema, draft, group, key ) {
	const parent = schema[ group ]?.[ key ]?.parent;

	return Boolean( parent ) && 'yes' !== draft[ group ]?.[ parent ];
}

/**
 * Fields of the image paste section shown for the selected storage.
 *
 * @param {string} source `image_paste_src`.
 * @return {string[]} Keys of service fields to show.
 */
export function serviceFields( source ) {
	return (
		{
			imgur: [ 'imgur_client_id' ],
			smms: [ 'smms_api_key' ],
			chevereto: [ 'chevereto_api_url', 'chevereto_api_key' ],
		}[ source ] || []
	);
}

/**
 * Whether the selected image service lacks what it needs, so uploads go
 * to the media library (Uploader_Factory, 7.7).
 *
 * @param {Object} modules `githuber_modules` values.
 * @return {boolean} Incomplete.
 */
export function imageServiceIncomplete( modules ) {
	const source = modules.image_paste_src;

	if ( 'imgur' === source ) {
		return '' === String( modules.imgur_client_id || '' ).trim();
	}

	if ( 'chevereto' === source ) {
		return (
			'' === String( modules.chevereto_api_url || '' ).trim() ||
			'' === String( modules.chevereto_api_key || '' ).trim()
		);
	}

	return false;
}
