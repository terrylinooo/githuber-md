/**
 * Ported from Airygen SEO `packages/admin/components/Button.tsx`, same author, GPL-3.0.
 */
import { createElement } from '@wordpress/element';

import classNames from '../utils/class-names';

const BASE =
	'inline-flex items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-medium shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-white whitespace-nowrap align-middle';

const VARIANTS = {
	primary:
		'border-transparent bg-sky-600 text-white hover:bg-sky-500 focus:ring-sky-500',
	secondary:
		'border-slate-400 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-500 focus:ring-sky-500',
	outline:
		'border-sky-600 bg-transparent text-sky-700 hover:bg-sky-50 focus:ring-sky-500',
	danger: 'border-red-200 bg-white text-red-700 hover:bg-red-50 hover:border-red-300 focus:ring-red-500',
	ghost: 'border-transparent bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus:ring-sky-500',
};

/**
 * Tailwind-styled button, independent from wp-admin's button styles.
 *
 * @param {Object}  props           Props; others go to the button.
 * @param {string}  props.variant   primary, secondary, outline, danger or ghost.
 * @param {boolean} props.loading   Shows a spinner and disables the button.
 * @param {boolean} props.disabled  Disabled.
 * @param {string}  props.className Extra classes.
 * @param {unknown}       props.children  Content.
 * @param {string}  props.type      Button type.
 * @return {Object} Element.
 */
export default function Button( {
	variant = 'primary',
	loading = false,
	disabled,
	className,
	children,
	type = 'button',
	...rest
} ) {
	const isDisabled = disabled || loading;

	return (
		<button
			type={ type }
			{ ...rest }
			disabled={ isDisabled }
			className={ classNames(
				BASE,
				VARIANTS[ variant ] || VARIANTS.ghost,
				isDisabled ? 'cursor-not-allowed opacity-60' : '',
				className
			) }
		>
			{ loading ? (
				<span
					className="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent motion-reduce:animate-none"
					aria-hidden="true"
				/>
			) : null }
			{ children }
		</button>
	);
}
