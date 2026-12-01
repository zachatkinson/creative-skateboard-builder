/**
 * A part of the server's form shown in its card as the server drew it (src/Admin/Form/Field.php's `drawn()`, D-609).
 * For what DataForm can't draw yet, such as a list WooCommerce's own search fields fill: the element the server drew is
 * moved into DataForm's card, with the controls, listeners and state its own scripts gave it, and put back where it was
 * when the kit gives the page back. Its controls post as they always did; the kit writes nothing for it.
 *
 * A change inside it counts as a change of the form, so the page warns before it is left (leaving.ts).
 */
import { createElement, useEffect } from '@wordpress/element';
import type { DrawnEdit } from './describe';

/**
 * Moves an element into a box, leaving a mark where it stood, and says when a control inside it changes.
 *
 * @param element The element the server drew.
 * @param into    The box.
 * @param changed Told of each change inside it.
 * @return What puts it back where it stood.
 */
export function adopt(
	element: HTMLElement,
	into: HTMLElement,
	changed: () => void
): () => void {
	const mark = element.ownerDocument.createComment( 'cbuild-drawn' );
	element.before( mark );
	into.append( element );
	element.addEventListener( 'change', changed );
	element.addEventListener( 'input', changed );
	return () => {
		element.removeEventListener( 'change', changed );
		element.removeEventListener( 'input', changed );
		mark.replaceWith( element );
	};
}

/**
 * The id of the box a part the server drew is shown in: its own id, then `-card`.
 *
 * @param drawn The id of the element the server drew.
 */
export function boxOf( drawn: string ): string {
	return `${ drawn }-card`;
}

/**
 * What shows each part the server drew: the control its field is given in DataForm. The box is found by its id once it
 * is on the page, and the part moved into it.
 *
 * @param server  The server form's part inside the kit, where each part is found.
 * @param changed Told of each change inside one.
 */
export function drawnEdit(
	server: HTMLElement,
	changed: () => void
): DrawnEdit {
	return ( field ) => {
		// A field shown as drawn always names what the server drew (Field::drawn()).
		const drawn = field.drawn as string;
		return function Drawn() {
			useEffect(
				() => {
					const element = server.querySelector< HTMLElement >(
						`#${ CSS.escape( drawn ) }`
					);
					const box = server.ownerDocument.getElementById(
						boxOf( drawn )
					);
					if ( null === element || null === box ) {
						return undefined;
					}
					return adopt( element, box, changed );
				},
				// Stryker disable next-line ArrayDeclaration: any list that never changes runs the effect once, as none does.
				[]
			);
			return createElement( 'div', {
				id: boxOf( drawn ),
				className: 'cbuild-form__drawn',
			} );
		};
	};
}
