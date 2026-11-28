/**
 * `@wordpress/element` for the admin app: React from WordPress
 * (`wp-element`), nothing bundled (docs/architecture.md P6, D1).
 */
export const {
	createElement,
	Fragment,
	createPortal,
	createRoot,
	useCallback,
	useEffect,
	useId,
	useLayoutEffect,
	useMemo,
	useRef,
	useState,
} = window.wp.element;
