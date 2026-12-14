/**
 * Doubles of the WordPress packages the Builder block's editor uses (`@wordpress/blocks`, `element`, `block-editor`,
 * `components`, `url` and `i18n`): the page loads WordPress's own, never bundled. Elements are plain objects, and
 * `mount()` runs a function component with just enough of the hooks for the block's `Edit` and the admin kit's list.
 */

export interface Element {
	type: unknown;
	props: Record< string, unknown >;
	children: unknown[];
}

export const registered = new Map< string, Record< string, unknown > >();

export function registerBlockType(
	name: string,
	settings: Record< string, unknown >
): unknown {
	registered.set( name, settings );
	return settings;
}

export const Fragment = 'Fragment';
export const InspectorControls = 'InspectorControls';
export const PanelBody = 'PanelBody';
export const ComboboxControl = 'ComboboxControl';
export const ToggleControl = 'ToggleControl';
export const Placeholder = 'Placeholder';
// The admin kit's list and table (assets/src/admin/form/list.ts, table-view.ts) draw these.
export const Button = 'Button';
export const Modal = 'Modal';
export const Snackbar = 'Snackbar';
export const TextControl = 'TextControl';
export const SelectControl = 'SelectControl';

/** A root as `createRoot()` makes it: what it was drawn with, each time, and whether it was taken away. */
export interface Root {
	where: unknown;
	rendered: unknown[];
	unmounted: boolean;
	render: ( element: unknown ) => void;
	unmount: () => void;
}

export const roots: Root[] = [];

export function createRoot( where: unknown ): Root {
	const root: Root = {
		where,
		rendered: [],
		unmounted: false,
		render: ( element ) => {
			root.rendered.push( element );
		},
		unmount: () => {
			root.unmounted = true;
		},
	};
	roots.push( root );
	return root;
}

export function createElement(
	type: unknown,
	props?: Record< string, unknown > | null,
	...children: unknown[]
): Element {
	return { type, props: props ?? {}, children };
}

export function useBlockProps(
	props: Record< string, unknown > = {}
): Record< string, unknown > {
	return {
		className: 'wp-block-creative-skateboard-builder-builder',
		...props,
	};
}

export function addQueryArgs(
	url: string,
	args: Record< string, string | number >
): string {
	const query = new URLSearchParams();
	for ( const [ key, value ] of Object.entries( args ) ) {
		query.append( key, String( value ) );
	}
	return url + '?' + query.toString();
}

export function __( text: string, domain: string ): string {
	return domain === 'creative-skateboard-builder' ? text : 'wrong domain';
}

export function sprintf( format: string, ...args: unknown[] ): string {
	let next = 0;
	return format.replace( /%s/g, () => String( args[ next++ ] ) );
}

interface Effect {
	deps: unknown[];
	cleanup: void | ( () => void );
}

let slots: unknown[] = [];
let at = 0;
let waiting: Array< () => void > = [];

export function useState< T >(
	initial: T | ( () => T )
): [ T, ( next: T ) => void ] {
	const i = at++;
	if ( ! ( i in slots ) ) {
		// A function is React's lazy start: called once, for the value.
		slots[ i ] =
			'function' === typeof initial ? ( initial as () => T )() : initial;
	}
	return [
		slots[ i ] as T,
		( next: T ) => {
			slots[ i ] = next;
		},
	];
}

export function useRef< T >( initial: T ): { current: T } {
	const i = at++;
	if ( ! ( i in slots ) ) {
		slots[ i ] = { current: initial };
	}
	return slots[ i ] as { current: T };
}

export function useEffect(
	effect: () => void | ( () => void ),
	deps: unknown[]
): void {
	const i = at++;
	const before = slots[ i ] as Effect | undefined;
	if (
		undefined === before ||
		deps.some( ( dep, k ) => ! Object.is( dep, before.deps[ k ] ) )
	) {
		waiting.push( () => {
			if ( typeof before?.cleanup === 'function' ) {
				before.cleanup();
			}
			slots[ i ] = { deps, cleanup: effect() };
		} );
	}
}

/**
 * Runs a function component, its effects after it, as React would; `render()` runs it again with what the hooks now
 * hold, and `unmount()` runs each effect's cleanup.
 *
 * @param component The component.
 * @param props     Its props.
 */
export function mount< P >( component: ( props: P ) => unknown, props: P ) {
	slots = [];
	const render = (): Element => {
		at = 0;
		waiting = [];
		const tree = component( props ) as Element;
		for ( const run of waiting ) {
			run();
		}
		return tree;
	};
	return {
		render,
		unmount: () => {
			for ( const slot of slots ) {
				const cleanup = ( slot as Partial< Effect > | undefined )
					?.cleanup;
				if ( typeof cleanup === 'function' ) {
					cleanup();
				}
			}
		},
	};
}
