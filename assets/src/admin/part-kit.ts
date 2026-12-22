/**
 * Loads the admin kit's entry for the Part specs panel (part-specs-form.ts) the first time the tab or a variation is
 * opened, so a product screen that never opens them loads none of DataForm (D-621).
 */
import { afterFrames } from './form/frames';

/** The Part specs panel, which carries the kit's addresses. */
export const PANEL = 'cbuild_part_specs';

/** The Variations tab's panel. */
export const VARIATIONS = 'variable_product_options';

/** What opens the panel: its tab, a variation's heading, or the variations' Expand. */
const OPENS = `a[href="#${ PANEL }"], #${ VARIATIONS } .wc-metabox > h3, #${ VARIATIONS } .expand_all`;

/** Each window's load of the kit: one, however often it is asked for. */
const loads = new WeakMap< Window, Promise< boolean > >();

/**
 * Loads the admin kit's entry for the panel, once, and says whether it loaded. The panel names its scripts' addresses
 * in order, separated by spaces: the script every screen on the kit shares, then the panel's own (D-681). Each is
 * fetched at once and run in that order, and the kit has loaded once all of them have. A page whose server gave no
 * address, as a checkout never built, has none, and the server's controls are the panel.
 *
 * @param win The window.
 */
export function kit( win: Window ): Promise< boolean > {
	const addresses = (
		win.document.getElementById( PANEL )?.dataset.cbuildKit ?? ''
	)
		.split( ' ' )
		.filter( ( address ) => '' !== address );
	if ( 0 === addresses.length ) {
		return Promise.resolve( false );
	}
	let loading = loads.get( win );
	if ( undefined === loading ) {
		loading = Promise.all(
			addresses.map(
				( address ) =>
					new Promise< boolean >( ( done ) => {
						const script = win.document.createElement( 'script' );
						script.src = address;
						// A script added by a script runs as soon as it arrives; these run in the order named.
						script.async = false;
						script.addEventListener( 'load', () => done( true ) );
						script.addEventListener( 'error', () => done( false ) );
						win.document.head.append( script );
					} )
			)
		).then( ( loaded ) => loaded.every( Boolean ) );
		loads.set( win, loading );
	}
	return loading;
}

/**
 * Loads the kit the first time something that opens the panel is pressed, on its way down, before WooCommerce opens it.
 *
 * @param win The window.
 */
export function opens( win: Window ): void {
	win.document.addEventListener(
		'click',
		( event ) => {
			if (
				event.target instanceof Element &&
				event.target.closest( OPENS )
			) {
				void kit( win );
			}
		},
		true
	);
}

/**
 * Waits for the kit, and then for two frames, as React draws DataForm after the
 * mount: what is shown is then the kit's.
 *
 * @param win  The window.
 * @param load What loads the kit.
 */
export function drawn(
	win: Window | null,
	load: () => Promise< boolean >
): Promise< boolean > {
	return load().then(
		( loaded ) =>
			new Promise< boolean >( ( done ) => {
				const frame = win?.requestAnimationFrame.bind( win );
				if ( ! loaded || ! frame ) {
					done( loaded );
					return;
				}
				afterFrames( 2, () => done( true ), frame );
			} )
	);
}
