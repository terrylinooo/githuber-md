/**
 * Ported from Airygen SEO `packages/admin/components/Spinner.tsx`, same author, GPL-3.0.
 */
import { createElement } from '@wordpress/element';

import classNames from '../utils/class-names';

/**
 * Spinner.
 *
 * @param {Object} props           Props.
 * @param {string} props.className Extra classes.
 * @param {string} props.size      sm, md or lg.
 * @return {Object} Element.
 */
export default function Spinner( { className, size = 'md' } ) {
	const dimension = { sm: 'h-4 w-4', md: 'h-6 w-6', lg: 'h-10 w-10' }[ size ];

	return (
		<span
			className={ classNames(
				'inline-block animate-spin rounded-full border-2 border-slate-300 border-t-sky-500 motion-reduce:animate-none',
				dimension,
				className
			) }
			aria-hidden="true"
		/>
	);
}
