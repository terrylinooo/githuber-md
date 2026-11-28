/**
 * Ported from Airygen SEO `packages/admin/components/Notice.tsx`, same author, GPL-3.0.
 * Changes: no close button (the notices here are not dismissible).
 */
import { createElement } from '@wordpress/element';

import classNames from '../utils/class-names';

const COLORS = {
	success: 'border-green-200 bg-green-50 text-green-800',
	error: 'border-red-200 bg-red-50 text-red-800',
	warning: 'border-amber-200 bg-amber-50 text-amber-900',
	info: 'border-sky-200 bg-sky-50 text-sky-900',
};

/**
 * Inline notice.
 *
 * @param {Object} props           Props.
 * @param {string} props.status    success, error, warning or info.
 * @param {unknown}      props.children  Content.
 * @param {string} props.className Extra classes.
 * @return {Object} Element.
 */
export default function Notice( { status = 'info', children, className } ) {
	return (
		<div
			className={ classNames(
				'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
				COLORS[ status ] || COLORS.info,
				className
			) }
			data-githuber-md-e2e={ `notice-${ status }` }
		>
			<div className="flex-1">{ children }</div>
		</div>
	);
}
