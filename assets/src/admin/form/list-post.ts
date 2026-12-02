/**
 * Posts an admin kit list's rows through the server's form. The server's own controls for a list are its form with no
 * script. While the kit is mounted they are turned off, since a list's rows can't be written into a fixed set of
 * controls once one is added or removed, and the kit posts hidden inputs for the rows as they stand: the list's name,
 * the row's place, the column's name, as `cbuild[guide][0][size]`. The server reads the same names either way.
 */
import type { ListDescription, Row } from './describe';

/** What marks the inputs the kit posts, and the server's controls it turned off. */
const POSTED = 'cbuildPosted';

const OFF = 'cbuildOff';

/**
 * The server's own controls for a list, and the inputs the kit posted for it.
 *
 * @param server The server form's part inside the kit.
 * @param list   The list.
 */
function controlsOf(
	server: HTMLElement,
	list: ListDescription
): HTMLInputElement[] {
	const prefix = `${ list.name }[`;
	return Array.from(
		server.querySelectorAll< HTMLInputElement >( 'input, select, textarea' )
	).filter( ( control ) => control.name.startsWith( prefix ) );
}

/**
 * Posts a list's rows as they stand, in place of the server's own controls and of the rows last posted, and fires a
 * bubbling `change`, which WooCommerce's Settings and variations listen for (inputs.ts), except as the kit mounts, so
 * a page loaded is not a page changed. A boolean column posts 1 when
 * on and nothing when off, as an unticked box does.
 *
 * @param server   The server form's part inside the kit.
 * @param list     The list.
 * @param rows     The rows.
 * @param announce Whether to fire the change: not as the kit mounts.
 */
export function post(
	server: HTMLElement,
	list: ListDescription,
	rows: readonly Row[],
	announce = true
): void {
	for ( const control of controlsOf( server, list ) ) {
		if ( undefined !== control.dataset[ POSTED ] ) {
			control.remove();
		} else if ( ! control.disabled ) {
			control.disabled = true;
			control.dataset[ OFF ] = '';
		}
	}
	const inputs = rows.flatMap( ( row, at ) =>
		list.columns.flatMap( ( column ) => {
			const value = row[ column.id ];
			if ( 'boolean' === column.type && true !== value ) {
				return [];
			}
			// A carried column posts only what it holds, so a long list sends no more inputs than it must (D-640).
			if (
				true === list.carried?.includes( column.id ) &&
				'' === String( value ?? '' )
			) {
				return [];
			}
			const input = server.ownerDocument.createElement( 'input' );
			input.type = 'hidden';
			input.name = `${ list.name }[${ at }]${ column.name }`;
			input.value = true === value ? '1' : String( value ?? '' );
			input.dataset[ POSTED ] = '';
			return [ input ];
		} )
	);
	server.append( ...inputs );
	if ( ! announce ) {
		return;
	}
	// From the server's own control, which still dispatches while turned off: WooCommerce's settings bind their
	// listener to each input the page loaded with, not to the form, so an input the kit adds is never heard (D-608).
	// WooCommerce's variations hear a change only from an input (`:input`), which it is too. A list the server drew no
	// control for says so from the last input the kit posted.
	const own = controlsOf( server, list ).find(
		( control ) => ! ( POSTED in control.dataset )
	);
	const from = own ?? inputs[ inputs.length - 1 ];
	( from ?? server ).dispatchEvent(
		new Event( 'change', { bubbles: true } )
	);
}

/**
 * Gives a list's server controls back as they were, and takes the posted rows away.
 *
 * @param server The server form's part inside the kit.
 * @param list   The list.
 */
export function release( server: HTMLElement, list: ListDescription ): void {
	for ( const control of controlsOf( server, list ) ) {
		if ( undefined !== control.dataset[ POSTED ] ) {
			control.remove();
		} else if ( undefined !== control.dataset[ OFF ] ) {
			control.disabled = false;
			delete control.dataset[ OFF ];
		}
	}
}
