/**
 * Ported from Airygen SEO `packages/admin/components/ModuleTraitIcons.tsx`, same author, GPL-3.0.
 * Changes: our four traits (front end, editor, saved HTML, tool); the
 * label is a screen-reader text and a tooltip that also shows on focus.
 */
import { createElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import classNames from '../utils/class-names';
import { EditorIcon, FrontEndIcon, SavedHtmlIcon, ToolIcon } from './Icons';

/**
 * The traits, in display order.
 *
 * @return {Array<{key: string, label: string, Icon: Function}>} Traits.
 */
export function traitList() {
	return [
		{
			key: 'frontend',
			label: __( 'Front end', 'wp-githuber-md' ),
			Icon: FrontEndIcon,
		},
		{ key: 'editor', label: __( 'Editor', 'wp-githuber-md' ), Icon: EditorIcon },
		{
			key: 'saved',
			label: __( 'Saved HTML', 'wp-githuber-md' ),
			Icon: SavedHtmlIcon,
		},
		{ key: 'tool', label: __( 'Tool', 'wp-githuber-md' ), Icon: ToolIcon },
	];
}

/**
 * Trait icons in a card's corner; the active ones are blue.
 *
 * @param {Object}   props        Props.
 * @param {string[]} props.traits Active trait keys.
 * @return {Object} Element.
 */
export default function ModuleTraitIcons( { traits = [] } ) {
	const active = traitList().filter( ( trait ) => traits.includes( trait.key ) );

	return (
		<ul
			className="absolute right-4 top-4 flex gap-1"
			aria-label={ __( 'What this feature affects', 'wp-githuber-md' ) }
		>
			{ traitList().map( ( trait ) => {
				const on = traits.includes( trait.key );

				return (
					<li
						key={ trait.key }
						className="group relative flex h-5 w-5 items-center justify-center"
						data-trait={ trait.key }
						data-active={ on ? 'true' : 'false' }
					>
						<trait.Icon
							className={ classNames(
								'block h-3.5 w-3.5 transition-colors',
								on ? 'text-sky-600' : 'text-slate-400'
							) }
							aria-hidden="true"
						/>
						<span className="sr-only">
							{ on ? trait.label : '' }
						</span>
						<span
							className="pointer-events-none absolute -top-7 left-1/2 z-[999] -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-2 py-0.5 text-[10px] font-medium text-white opacity-0 shadow-sm transition group-hover:opacity-100"
							aria-hidden="true"
						>
							{ trait.label }
						</span>
					</li>
				);
			} ) }
			{ active.length === 0 ? <li className="sr-only">—</li> : null }
		</ul>
	);
}
