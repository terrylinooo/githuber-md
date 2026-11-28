/**
 * Ported from Airygen SEO `packages/admin/components/AdminShell.tsx`, same author, GPL-3.0.
 * Changes: no overflow tab menu, wizard, session check, debug or migration
 * hooks; the tab bar follows the ARIA tabs pattern; the Save bar is shown
 * on both pages; no header or main landmark (wp-admin has its own).
 */
import { createElement, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import classNames from '../utils/class-names';
import Button from './Button';
import Toast from './Toast';

/**
 * The page frame: header with the page navigation, the tab bar, content,
 * Save bar and toast.
 *
 * @param {Object}   props               Props.
 * @param {string}   props.title         Plugin name.
 * @param {string}   props.logoUrl       Logo.
 * @param {string}   props.version       Version.
 * @param {Array}    props.pages         {name, title}.
 * @param {string}   props.activePage    Page shown.
 * @param {Function} props.onSelectPage  Page handler.
 * @param {Array}    props.tabs          {name, title}; empty on the dashboard.
 * @param {string}   props.activeTab     Tab shown.
 * @param {Function} props.onSelectTab   Tab handler.
 * @param {Function} props.onSave        Save handler.
 * @param {boolean}  props.isSaving      Saving.
 * @param {boolean}  props.isDirty       Unsaved changes.
 * @param {Object}   props.notice        {status, message} of the toast.
 * @param {Function} props.onDismissNotice Toast close handler.
 * @param {unknown}        props.children      Page content.
 * @return {Object} Element.
 */
export default function AdminShell( {
	title,
	logoUrl,
	version,
	pages,
	activePage,
	onSelectPage,
	tabs,
	activeTab,
	onSelectTab,
	onSave,
	isSaving,
	isDirty,
	notice,
	onDismissNotice,
	children,
} ) {
	const tabRefs = useRef( {} );

	const onTabKey = ( event, index ) => {
		const moves = {
			ArrowRight: index + 1,
			ArrowLeft: index - 1,
			Home: 0,
			End: tabs.length - 1,
		};

		if ( ! ( event.key in moves ) ) {
			return;
		}

		event.preventDefault();
		const next = tabs[ ( moves[ event.key ] + tabs.length ) % tabs.length ];

		onSelectTab( next.name );
		tabRefs.current[ next.name ]?.focus();
	};

	const showSave = activePage !== 'settings' || activeTab !== 'about';

	return (
		<div className="githuber-md-shell min-h-screen bg-slate-100 text-slate-900">
			<div className="relative isolate overflow-hidden bg-white/90 shadow-sm">
				<div className="absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
					<div className="absolute left-1/2 top-1/2 h-72 w-72 -translate-x-1/2 -translate-y-1/2 rounded-full bg-gradient-to-br from-sky-100 via-white to-sky-50 opacity-60 blur-3xl" />
				</div>
				<div className="border-b border-slate-200 px-6 py-3">
					<div className="flex flex-wrap items-center justify-between gap-4">
						<div className="flex items-center gap-4">
							{ logoUrl ? (
								<img
									src={ logoUrl }
									alt=""
									width={ 360 }
									height={ 100 }
									className="h-12 w-auto object-contain"
								/>
							) : null }
							<div>
								<p className="text-2xl font-bold text-slate-900">
									{ title }
								</p>
								<p className="text-xs text-slate-600">
									{ __( 'Version', 'wp-githuber-md' ) }{ ' ' }
									{ version }
								</p>
							</div>
						</div>
						<nav
							aria-label={ __( 'Githuber MD pages', 'wp-githuber-md' ) }
							className="flex items-center gap-2"
							data-githuber-md-e2e="primary-menu"
						>
							{ pages.map( ( page ) => {
								const isActive = page.name === activePage;

								return (
									<a
										key={ page.name }
										href={ page.url }
										onClick={ ( event ) => {
											event.preventDefault();
											onSelectPage( page.name );
										} }
										data-githuber-md-e2e={ `page-${ page.name }` }
										className={ classNames(
											'rounded-full px-4 py-2 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-sky-500',
											isActive
												? 'bg-sky-600 text-white shadow-sm'
												: 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
										) }
										aria-current={ isActive ? 'page' : undefined }
									>
										{ page.title }
									</a>
								);
							} ) }
						</nav>
					</div>
				</div>
			</div>
			<div className="w-full px-6 pb-6 pt-0">
				{ tabs.length > 0 ? (
					<div className="-mx-6 border-b border-slate-200 bg-white px-6">
						<div
							role="tablist"
							aria-label={ __( 'Settings sections', 'wp-githuber-md' ) }
							className="flex flex-wrap items-center text-sm font-medium text-slate-600"
						>
							{ tabs.map( ( tab, index ) => {
								const isActive = tab.name === activeTab;

								return (
									<button
										key={ tab.name }
										ref={ ( node ) => {
											tabRefs.current[ tab.name ] = node;
										} }
										type="button"
										role="tab"
										id={ `githuber-md-tab-${ tab.name }` }
										aria-selected={ isActive }
										aria-controls="githuber-md-tabpanel"
										tabIndex={ isActive ? 0 : -1 }
										data-githuber-md-e2e={ `tab-${ tab.name }` }
										className={ classNames(
											'me-2 inline-flex items-center gap-2 rounded-t-lg border-b-2 px-4 py-3 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500',
											isActive
												? 'border-sky-600 bg-white text-sky-700 shadow-sm'
												: 'border-transparent bg-white text-slate-600 hover:border-sky-200 hover:text-slate-800'
										) }
										onClick={ () => onSelectTab( tab.name ) }
										onKeyDown={ ( event ) => onTabKey( event, index ) }
									>
										{ tab.title }
									</button>
								);
							} ) }
						</div>
					</div>
				) : null }
				<div
					className="mt-6"
					{ ...( tabs.length > 0
						? {
								id: 'githuber-md-tabpanel',
								role: 'tabpanel',
								'aria-labelledby': `githuber-md-tab-${ activeTab }`,
						  }
						: {} ) }
				>
					{ children }
				</div>
				{ showSave ? (
					<div className="mt-6 flex items-center justify-end gap-4">
						<p
							className="text-sm text-slate-600"
							data-githuber-md-e2e="save-state"
						>
							{ isDirty
								? __( 'You have unsaved changes.', 'wp-githuber-md' )
								: __( 'All changes saved', 'wp-githuber-md' ) }
						</p>
						<Button
							variant="primary"
							onClick={ onSave }
							loading={ isSaving }
							disabled={ ! isDirty || isSaving }
							data-githuber-md-e2e="save"
						>
							{ isSaving
								? __( 'Saving…', 'wp-githuber-md' )
								: __( 'Save Changes', 'wp-githuber-md' ) }
						</Button>
					</div>
				) : null }
			</div>
			{ notice ? (
				<div className="pointer-events-none fixed right-[15px] top-[80px] z-50 flex max-w-sm flex-col gap-3 md:right-[30px]">
					<Toast
						status={ notice.status }
						message={ notice.message }
						onDismiss={ onDismissNotice }
					/>
				</div>
			) : null }
		</div>
	);
}
