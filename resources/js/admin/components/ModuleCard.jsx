/**
 * Ported from Airygen SEO `packages/admin/components/ModuleCard.tsx`, same author, GPL-3.0.
 * Changes: no drag and drop, no tier; our traits; the description is the
 * server's filtered HTML; an optional note under it.
 */
import { createElement, useId } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import Button from './Button';
import Description from './Description';
import { CardIcon } from './Icons';
import ModuleTraitIcons from './ModuleTraitIcons';
import Toggle from './Toggle';

/**
 * A feature card of the dashboard.
 *
 * @param {Object}                  props                Props.
 * @param {string}                  props.id             Element id.
 * @param {string}                  props.title          Title.
 * @param {string}                  props.description    Filtered HTML.
 * @param {string}                  props.icon           Icon name.
 * @param {boolean}                 props.enabled        On.
 * @param {(next: boolean) => void} props.onToggle       Toggle handler.
 * @param {() => void}              props.onOpenSettings Opens the feature's settings.
 * @param {string[]}                props.traits         Trait keys.
 * @param {unknown}                       props.note           Note under the description.
 * @return {Object} Element.
 */
export default function ModuleCard( {
	id,
	title,
	description,
	icon,
	enabled,
	onToggle,
	onOpenSettings,
	traits,
	note,
} ) {
	const titleId = `githuber-md-card-${ useId() }`;

	return (
		<section
			id={ id }
			aria-labelledby={ titleId }
			className="relative flex h-full flex-col rounded-xl border border-slate-200 bg-slate-50 p-5"
			data-githuber-md-e2e="card"
		>
			<ModuleTraitIcons traits={ traits } />
			<div className="flex flex-1 flex-col gap-3">
				<div className="flex items-start gap-3 pr-24">
					<span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-700">
						<CardIcon name={ icon } className="h-6 w-6" aria-hidden="true" />
					</span>
					<div>
						<h3 id={ titleId } className="githuber-md_h3_title">
							{ title }
						</h3>
						<Description
							html={ description }
							className="mt-1 block text-sm text-slate-600"
						/>
						{ note ? (
							<p className="mt-2 text-xs text-sky-800">{ note }</p>
						) : null }
					</div>
				</div>
			</div>
			<div className="mt-6 flex min-h-[30px] flex-wrap items-center justify-between gap-3">
				<Toggle
					label={ title }
					checked={ enabled }
					hideLabelText
					onChange={ onToggle }
				/>
				{ onOpenSettings ? (
					<Button
						variant="secondary"
						className="px-3 py-1.5 text-xs"
						onClick={ onOpenSettings }
						aria-label={ `${ __( 'Settings', 'wp-githuber-md' ) }: ${ title }` }
					>
						{ __( 'Settings', 'wp-githuber-md' ) }
					</Button>
				) : null }
			</div>
		</section>
	);
}
