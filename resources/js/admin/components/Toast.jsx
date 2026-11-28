/**
 * Ported from Airygen SEO `packages/admin/components/Toast.tsx`, same author, GPL-3.0.
 * Changes: the message is also announced with wp.a11y.speak().
 */
import {
	createElement,
	useCallback,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { speak } from '@wordpress/a11y';

const BASE =
	'pointer-events-auto relative flex min-w-[300px] items-center gap-4 rounded-xl border border-slate-200 bg-white px-7 py-5 shadow-xl ring-1 ring-black/5 transform transition-all duration-300 ease-out motion-reduce:transition-none overflow-hidden';

const ACCENTS = {
	success: [ 'bg-emerald-500', 'text-emerald-700' ],
	error: [ 'bg-rose-500', 'text-rose-700' ],
};

/**
 * Toast that hides itself.
 *
 * @param {Object}     props               Props.
 * @param {string}     props.status        success or error.
 * @param {string}     props.message       Message.
 * @param {() => void} props.onDismiss     Called when it is gone.
 * @param {number}     props.autoHideAfter Milliseconds, 0 to stay.
 * @return {Object} Element.
 */
export default function Toast( {
	status,
	message,
	onDismiss,
	autoHideAfter = 5000,
} ) {
	const [ isVisible, setIsVisible ] = useState( false );
	const timers = useRef( [] );

	const clear = useCallback( () => {
		timers.current.forEach( ( id ) => window.clearTimeout( id ) );
		timers.current = [];
	}, [] );

	const hide = useCallback( () => {
		clear();
		setIsVisible( false );
		timers.current.push( window.setTimeout( onDismiss, 220 ) );
	}, [ clear, onDismiss ] );

	useEffect( () => {
		speak( message, 'error' === status ? 'assertive' : 'polite' );
		timers.current.push(
			window.setTimeout( () => setIsVisible( true ), 20 )
		);
		if ( autoHideAfter > 0 ) {
			timers.current.push( window.setTimeout( hide, autoHideAfter ) );
		}
		return clear;
	}, [ message, status, autoHideAfter, hide, clear ] );

	const [ accent, iconColor ] = ACCENTS[ status ] || ACCENTS.success;

	return (
		<div
			className={ `${ BASE } ${
				isVisible
					? 'translate-x-0 opacity-100'
					: 'translate-x-12 opacity-0'
			} text-slate-900` }
			data-githuber-md-e2e={ `toast-${ status }` }
		>
			<span
				className={ `absolute inset-y-0 left-0 w-1 rounded-bl-xl rounded-tl-xl ${ accent }` }
				aria-hidden="true"
			/>
			<span
				className={ `flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 ${ iconColor }` }
				aria-hidden="true"
			>
				<svg viewBox="0 0 16 16" fill="none" className="h-5 w-5">
					{ 'success' === status ? (
						<path
							d="M6.714 11.286 4.143 8.714l1.143-1.143 1.428 1.428 4-4 1.143 1.143-5.143 5.143Z"
							fill="currentColor"
						/>
					) : (
						<path
							d="M8 6.586 4.757 3.343 3.343 4.757 6.586 8l-3.243 3.243 1.414 1.414L8 9.414l3.243 3.243 1.414-1.414L9.414 8l3.243-3.243-1.414-1.414L8 6.586Z"
							fill="currentColor"
						/>
					) }
				</svg>
			</span>
			<p className="flex-1 text-base leading-relaxed">{ message }</p>
			<button
				type="button"
				className="absolute top-2 right-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-slate-600 text-xs transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-400"
				onClick={ hide }
			>
				<span className="sr-only">
					{ __( 'Dismiss notification', 'wp-githuber-md' ) }
				</span>
				<span aria-hidden="true">×</span>
			</button>
		</div>
	);
}
