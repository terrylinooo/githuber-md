/**
 * Ported from Airygen SEO `packages/admin/utils/classNames.ts`, same author, GPL-3.0.
 *
 * @param {...(string|false|null|undefined)} names Class names.
 * @return {string} The truthy names, space-separated.
 */
export default function classNames( ...names ) {
	return names.filter( Boolean ).join( ' ' );
}
