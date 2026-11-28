/**
 * The Settings page: one tab at a time (docs/architecture.md P6, D2).
 */
import { createElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import Description from '../components/Description';
import Field from '../components/Field';
import Notice from '../components/Notice';
import Toggle from '../components/Toggle';
import { settingsTabs } from '../data/tabs';
import {
	imageServiceIncomplete,
	isDisabled,
	serviceFields,
} from '../utils/settings-state';
import { fixedNotes } from '../utils/notes';

const SERVICE_KEYS = [
	'imgur_client_id',
	'smms_api_key',
	'chevereto_api_url',
	'chevereto_api_key',
];

/**
 * The About tab.
 *
 * @param {Object} props        Props.
 * @param {Object} props.config App configuration.
 * @return {Object} Element.
 */
function About( { config } ) {
	return (
		<section
			className="rounded-xl bg-white p-6 shadow-sm"
			aria-labelledby="githuber-md-about"
		>
			<h2 id="githuber-md-about" className="githuber-md_h2_title mb-4">
				{ __( 'About', 'wp-githuber-md' ) }
			</h2>
			<dl className="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-3 text-sm">
				<dt className="font-medium text-slate-800">
					{ __( 'Version', 'wp-githuber-md' ) }
				</dt>
				<dd>{ config.version }</dd>
				<dt className="font-medium text-slate-800">
					{ __( 'GitHub Repository', 'wp-githuber-md' ) }
				</dt>
				<dd>
					<a
						className="text-sky-700 underline"
						href={ config.urls.repository }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ config.urls.repository }
					</a>
				</dd>
				<dt className="font-medium text-slate-800">
					{ __( 'Report an issue', 'wp-githuber-md' ) }
				</dt>
				<dd>
					<a
						className="text-sky-700 underline"
						href={ config.urls.issues }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ config.urls.issues }
					</a>
				</dd>
			</dl>
			<p className="mt-4 text-sm text-slate-600">{ config.notes.bundled }</p>
		</section>
	);
}

/**
 * Settings.
 *
 * @param {Object}   props          Props.
 * @param {string}   props.tab      Tab shown.
 * @param {Object}   props.draft    Edited values.
 * @param {Object}   props.schema   Schema.
 * @param {Object}   props.texts    Field texts.
 * @param {Object}   props.choices  Post type choices.
 * @param {Object}   props.notes    Notes by key (relations).
 * @param {Function} props.onChange ( group, key, value ).
 * @param {Object}   props.config   App configuration.
 * @return {Object} Element.
 */
export default function Settings( {
	tab,
	draft,
	schema,
	texts,
	choices,
	notes,
	onChange,
	config,
} ) {
	const current = settingsTabs().find( ( item ) => item.name === tab ) || settingsTabs()[ 0 ];
	const fixed = fixedNotes();

	if ( 'about' === current.name ) {
		return <About config={ config } />;
	}

	const field = ( group, key ) => {
		if ( SERVICE_KEYS.includes( key ) && ! serviceFields( draft.githuber_modules.image_paste_src ).includes( key ) ) {
			return null;
		}

		let note = notes[ key ] || fixed[ key ] || null;

		if ( 'richeditor_by_default' === key && 'yes' !== draft.githuber_markdown.markdown_editor_switcher ) {
			note = (
				<Notice status="warning">
					{ __(
						'The per-post Markdown switch is off: without it, authors cannot move a post to the Markdown editor.',
						'wp-githuber-md'
					) }
				</Notice>
			);
		} else if ( note && 'string' === typeof note ) {
			note = <p className="text-xs text-sky-800">{ note }</p>;
		}

		if ( 'image_paste_src' === key && imageServiceIncomplete( draft.githuber_modules ) ) {
			note = (
				<Notice status="warning">
					{ __(
						'The selected service is not set up completely, so images are uploaded to the media library.',
						'wp-githuber-md'
					) }
				</Notice>
			);
		}

		return (
			<Field
				key={ key }
				group={ group }
				fieldKey={ key }
				field={ schema[ group ][ key ] }
				text={ texts[ group ]?.[ key ] }
				value={ draft[ group ][ key ] }
				onChange={ ( value ) => onChange( group, key, value ) }
				disabled={ isDisabled( schema, draft, group, key ) }
				choices={ choices.postTypes || {} }
				note={ note }
			/>
		);
	};

	return (
		<div className="flex flex-col gap-6">
			{ current.sections.map( ( section ) => {
				const [ toggleGroup, toggleKey ] = section.toggle || [];
				const toggleText = section.toggle ? texts[ toggleGroup ]?.[ toggleKey ] || {} : null;
				const title = section.title || toggleText?.label;
				const headingId = `githuber-md-section-${ section.name }`;
				const sectionNote = section.toggle ? notes[ toggleKey ] || fixed[ toggleKey ] : null;

				return (
					<section
						key={ section.name }
						id={ `githuber-md-${ section.name }` }
						className="rounded-xl bg-white p-6 shadow-sm"
						aria-labelledby={ headingId }
						data-githuber-md-e2e={ `section-${ section.name }` }
					>
						<div className="mb-4 flex flex-wrap items-start justify-between gap-4">
							<div>
								<h2
									id={ headingId }
									className="githuber-md_h2_title"
									tabIndex={ -1 }
								>
									{ title }
								</h2>
								{ toggleText ? (
									<Description
										html={ toggleText.desc }
										className="mt-1 block text-sm text-slate-600"
									/>
								) : null }
								{ sectionNote ? (
									<p className="mt-2 text-xs text-sky-800">
										{ sectionNote }
									</p>
								) : null }
							</div>
							{ section.toggle ? (
								<div id={ `githuber-md-field-${ toggleKey }` }>
									<Toggle
										label={ title }
										hideLabelText
										checked={ 'yes' === draft[ toggleGroup ][ toggleKey ] }
										onChange={ ( on ) =>
											onChange( toggleGroup, toggleKey, on ? 'yes' : 'no' )
										}
									/>
								</div>
							) : null }
						</div>
						{ section.fields.length > 0 ? (
							<div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
								{ section.fields.map( ( [ group, key ] ) => field( group, key ) ) }
							</div>
						) : null }
					</section>
				);
			} ) }
		</div>
	);
}
