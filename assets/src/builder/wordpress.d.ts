/**
 * The few WordPress packages the block's editor, the builder's store and the admin kit (`assets/src/admin`) use, one
 * declaration of each for the plugin's TypeScript: the admin kit's members are marked where they are declared. WordPress
 * loads each on the page; the build names them as dependencies and bundles none
 * (`@wordpress/dependency-extraction-webpack-plugin`), so no package is installed for them and these declarations stand
 * in for their types. In Vitest, `@wordpress/interactivity` is the double in tests/js/support (F3-14, D-3943).
 */
declare module '@wordpress/interactivity' {
	/**
	 * Define a store, or add to one.
	 *
	 * @param namespace    The store's name.
	 * @param definition   Its state, actions and callbacks.
	 * @param options      How it is defined.
	 * @param options.lock True for a private store that no other code can read.
	 */
	export function store< T extends object >(
		namespace: string,
		definition: T,
		options?: { lock?: boolean | string }
	): T;
	/**
	 * Marks a store action that reads its event at once, as `event.preventDefault()` must be read, so WordPress hands it
	 * the browser's event: an action not so marked is handed one that warns, and from WordPress 7.0 stops working.
	 *
	 * @param callback The action.
	 */
	export function withSyncEvent< T extends ( ...args: never[] ) => unknown >(
		callback: T
	): T;
	/**
	 * What the server gave a store through `wp_interactivity_config()`.
	 *
	 * @param namespace The store's name.
	 */
	export function getConfig( namespace?: string ): Record< string, unknown >;
	/**
	 * The element whose directive is running.
	 */
	export function getElement(): {
		ref: HTMLElement | null;
		attributes: Record< string, unknown >;
	};
	/**
	 * The context the running directive is in, such as a `data-wp-each` item's.
	 */
	export function getContext< T extends object >(): T;
}
declare module '@wordpress/blocks' {
	/**
	 * Register a block type with its editor.
	 *
	 * @param name          The block's name.
	 * @param settings      What the editor needs of it.
	 * @param settings.edit The editor's view.
	 * @param settings.save What is saved: nothing, for a dynamic block.
	 */
	export function registerBlockType(
		name: string,
		settings: { edit: ( props: EditProps ) => unknown; save: () => null }
	): unknown;
	export interface EditProps {
		attributes: { kit: number; title?: boolean };
		setAttributes: ( next: { kit?: number; title?: boolean } ) => void;
	}
}
declare module '@wordpress/element' {
	export function createElement(
		type: unknown,
		props?: Record< string, unknown > | null,
		...children: unknown[]
	): unknown;
	export function useState< T >(
		initial: T | ( () => T )
	): [ T, ( next: T ) => void ];
	/**
	 * A ref, for the admin kit's list to move focus to its Add button (M15, assets/src/admin/form/list.ts).
	 *
	 * @param initial Its first value.
	 */
	export function useRef< T >( initial: T | null ): { current: T | null };
	/** A form's submit, as React gives it. */
	export type FormEvent< T > = Event & { currentTarget: T };
	export function useEffect(
		effect: () => void | ( () => void ),
		deps: unknown[]
	): void;
	export const Fragment: unknown;
	/**
	 * A React root in an element, for the admin kit's DataForm (M15, assets/src/admin/form/draw.ts).
	 *
	 * @param container The element.
	 */
	export function createRoot( container: Element ): {
		render: ( element: unknown ) => void;
		unmount: () => void;
	};
}
declare module '@wordpress/block-editor' {
	export const InspectorControls: unknown;
	export function useBlockProps(
		props?: Record< string, unknown >
	): Record< string, unknown >;
}
declare module '@wordpress/components' {
	export const PanelBody: unknown;
	export const ComboboxControl: unknown;
	export const ToggleControl: unknown;
	export const Placeholder: unknown;
	/* The admin kit's list (M15, assets/src/admin/form/list.ts). */
	export const Button: unknown;
	export const Modal: unknown;
	export const Snackbar: unknown;
	/* The admin kit's date (assets/src/admin/form/date.ts, D-793). */
	export const TextControl: unknown;
	/* The admin kit's select whose choices follow the form (assets/src/admin/form/offered.ts, D-2173). */
	export const SelectControl: unknown;
}
declare module '@wordpress/server-side-render' {
	const ServerSideRender: unknown;
	export default ServerSideRender;
}
declare module '@wordpress/api-fetch' {
	export default function apiFetch< T >( options: {
		path: string;
	} ): Promise< T >;
}
declare module '@wordpress/url' {
	export function addQueryArgs(
		url: string,
		args: Record< string, string | number >
	): string;
}
declare module '@wordpress/i18n' {
	export function __( text: string, domain: string ): string;
	export function sprintf( format: string, ...args: unknown[] ): string;
}

/**
 * A stylesheet imported for its side effect: the build extracts it to its own file (block.json's `style`).
 */
declare module '*.scss';

/**
 * What the server hands the block's editor script before it runs (`Admin\BlockLinks`, COH-T-9, D-3105): the IDs of
 * the controls the sidebar's links lead to, and the kits' product types the chooser searches for (ALL-H-2, D-3348).
 */
interface Window {
	cbuildBlockLinks?: {
		kit: string;
		shop: string;
		types: string[];
		edit: string;
		defaults: string;
	};
}
