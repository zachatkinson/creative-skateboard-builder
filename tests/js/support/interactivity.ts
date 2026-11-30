/**
 * A double of `@wordpress/interactivity` for Vitest: WordPress's own module is loaded by the page, never bundled, so
 * a test gives the store its config and the element a directive runs on, and reads back what the store defined.
 */
interface Defined {
	definition: object;
	options: { lock?: boolean | string } | undefined;
}

export const stores = new Map< string, Defined >();
const configs = new Map< string, Record< string, unknown > >();
let element: HTMLElement | null = null;

export function store< T extends object >(
	namespace: string,
	definition: T,
	options?: { lock?: boolean | string }
): T {
	stores.set( namespace, { definition, options } );
	return definition;
}

/**
 * As WordPress's own: marks an action as one that reads its event at once, so the event it is given is the browser's,
 * not the proxy that warns when `preventDefault()` is called on it.
 *
 * @param callback The action.
 */
export function withSyncEvent< T extends ( ...args: never[] ) => unknown >(
	callback: T
): T & { sync: true } {
	return Object.assign( callback, { sync: true as const } );
}

export function getConfig( namespace = '' ): Record< string, unknown > {
	return configs.get( namespace ) ?? {};
}

export function getElement(): {
	ref: HTMLElement | null;
	attributes: Record< string, unknown >;
} {
	return { ref: element, attributes: {} };
}

/**
 * What the server would have said through `wp_interactivity_config()`.
 *
 * @param namespace The store's name.
 * @param config    The config.
 */
export function setConfig(
	namespace: string,
	config: Record< string, unknown >
): void {
	configs.set( namespace, config );
}

/**
 * The element the next directive runs on.
 *
 * @param ref The element.
 */
export function setElement( ref: HTMLElement | null ): void {
	element = ref;
}

let context: object = {};

export function getContext< T extends object >(): T {
	return context as T;
}

/**
 * The context the next directive runs in, as `data-wp-each` would give it.
 *
 * @param scope The context.
 */
export function setContext( scope: object ): void {
	context = scope;
}
