/**
 * Ported from Airygen SEO `packages/admin/components/Modal.tsx`, same author, GPL-3.0.
 * Changes: rendered into the app root (its styles are scoped there), focus
 * moves into the dialog, stays there with Tab, and returns on close.
 */
import {
	createElement,
	createPortal,
	useEffect,
	useId,
	useRef,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';

const FOCUSABLE =
	'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Modal dialog.
 *
 * @param {Object}     props          Props.
 * @param {boolean}    props.isOpen   Open.
 * @param {() => void} props.onClose  Close handler (Esc, backdrop, close button).
 * @param {string}     props.title    Title.
 * @param {unknown}          props.children Body.
 * @param {unknown}          props.footer   Footer.
 * @return {Object|null} Element.
 */
export default function Modal( { isOpen, onClose, title, children, footer } ) {
	const dialog = useRef( null );
	const titleId = `githuber-md-modal-${ useId() }`;

	useEffect( () => {
		if ( ! isOpen ) {
			return undefined;
		}

		const opener = dialog.current?.ownerDocument.activeElement;
		const focusables = () => [
			...( dialog.current?.querySelectorAll( FOCUSABLE ) || [] ),
		];

		focusables()[ 0 ]?.focus();

		const onKey = ( event ) => {
			if ( event.key === 'Escape' ) {
				event.preventDefault();
				onClose();
				return;
			}

			if ( event.key !== 'Tab' ) {
				return;
			}

			const items = focusables();
			const first = items[ 0 ];
			const last = items[ items.length - 1 ];
			const active = dialog.current.ownerDocument.activeElement;

			if ( event.shiftKey && active === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && active === last ) {
				event.preventDefault();
				first.focus();
			}
		};

		document.addEventListener( 'keydown', onKey );

		return () => {
			document.removeEventListener( 'keydown', onKey );
			opener?.focus?.();
		};
	}, [ isOpen, onClose ] );

	if ( ! isOpen ) {
		return null;
	}

	const host = document.getElementById( 'githuber-md-admin' ) || document.body;

	return createPortal(
		<div className="fixed inset-0 z-[99999] flex items-center justify-center p-4 sm:p-6">
			<div
				className="fixed inset-0 bg-slate-900/50 backdrop-blur-sm"
				onClick={ onClose }
				aria-hidden="true"
			/>
			<div
				ref={ dialog }
				className="relative flex max-h-[90vh] w-full max-w-lg flex-col rounded-xl bg-white shadow-2xl ring-1 ring-slate-900/5"
				role="dialog"
				aria-modal="true"
				aria-labelledby={ titleId }
				data-githuber-md-e2e="modal"
			>
				<div className="flex items-center justify-between border-b border-slate-100 px-6 py-4">
					<h2
						id={ titleId }
						className="text-lg font-semibold text-slate-900"
					>
						{ title }
					</h2>
					<button
						type="button"
						onClick={ onClose }
						className="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500"
						aria-label={ __( 'Close', 'wp-githuber-md' ) }
					>
						<svg
							className="h-6 w-6"
							fill="none"
							viewBox="0 0 24 24"
							strokeWidth="1.5"
							stroke="currentColor"
							aria-hidden="true"
						>
							<path
								strokeLinecap="round"
								strokeLinejoin="round"
								d="M6 18L18 6M6 6l12 12"
							/>
						</svg>
					</button>
				</div>
				<div className="flex-1 overflow-y-auto px-6 py-6 text-sm text-slate-700">
					{ children }
				</div>
				{ footer ? (
					<div className="flex justify-end gap-3 rounded-b-xl border-t border-slate-100 bg-slate-50 px-6 py-4">
						{ footer }
					</div>
				) : null }
			</div>
		</div>,
		host
	);
}
