/**
 * The Dashboard page: feature cards in groups (docs/architecture.md P6, D2).
 */
import { createElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import ModuleCard from '../components/ModuleCard';
import { cardGroups } from '../data/cards';
import { fixedNotes } from '../utils/notes';

/**
 * Dashboard.
 *
 * @param {Object}   props                Props.
 * @param {Object}   props.draft          Edited values.
 * @param {Object}   props.texts          Field texts.
 * @param {Object}   props.notes          Notes by key (relations).
 * @param {Function} props.onChange       ( group, key, value ).
 * @param {Function} props.onOpenSettings ( key ) opens the key's settings.
 * @param {string}   props.bundledNote    "Everything is bundled" note.
 * @return {Object} Element.
 */
export default function Dashboard( {
	draft,
	texts,
	notes,
	onChange,
	onOpenSettings,
	bundledNote,
} ) {
	const fixed = fixedNotes();

	return (
		<div className="flex flex-col gap-6" data-githuber-md-e2e="dashboard">
			<div className="text-sm text-slate-600">
				<p>
					{ __(
						'Turn features on or off, then save. Each card shows what the feature affects: the front end, the editor, the saved HTML, or a tool.',
						'wp-githuber-md'
					) }
				</p>
				<p>{ bundledNote }</p>
			</div>
			{ cardGroups().map( ( group ) => (
				<section
					key={ group.name }
					className="rounded-xl bg-white p-6 shadow-sm"
					aria-labelledby={ `githuber-md-group-${ group.name }` }
				>
					<h2
						id={ `githuber-md-group-${ group.name }` }
						className="githuber-md_h2_title mb-4"
					>
						{ group.title }
					</h2>
					<div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
						{ group.cards.map( ( card ) => {
							const text = texts[ card.group ]?.[ card.key ] || {};

							return (
								<ModuleCard
									key={ card.key }
									id={ `githuber-md-card-${ card.key }` }
									title={ text.label || card.key }
									description={ text.desc || '' }
									icon={ card.icon }
									traits={ card.traits }
									enabled={ 'yes' === draft[ card.group ]?.[ card.key ] }
									onToggle={ ( on ) =>
										onChange( card.group, card.key, on ? 'yes' : 'no' )
									}
									onOpenSettings={
										card.tab ? () => onOpenSettings( card.key ) : undefined
									}
									note={ notes[ card.key ] || fixed[ card.key ] }
								/>
							);
						} ) }
					</div>
				</section>
			) ) }
		</div>
	);
}
