/**
 * The Mixed pack's wheels in order by keyboard: WooCommerce's search orders them by dragging its chips alone, so each
 * wheel has Move up and Move down, as the Build tab's rows do (WCAG 2.2, 2.5.7; the 1.8.0 release audit's UX-2,
 * D-2059). The form posts the select's options in their order, so a move reorders them and redraws the chips.
 */
import { filled } from './form/filled';
import { placed, type Speak } from './form/rows';
import { moveStep } from './move-step';

/**
 * As much of a jQuery collection as this script uses.
 */
export interface Collection {
	on: ( event: string, run: () => void ) => unknown;
}

/**
 * As much of jQuery as this script uses: a collection of one element.
 */
export type PackQuery = ( element: Element ) => Collection;

/** The list the template draws beside the search, empty, naming its select and its words. */
const LIST = '[data-cbuild-pack-order]';

/**
 * The wheels chosen, in the order the form posts them.
 *
 * @param select The search's select.
 */
function chosen( select: HTMLSelectElement ): HTMLOptionElement[] {
	return Array.from( select.options ).filter( ( option ) => option.selected );
}

/**
 * Draws the list again from the select: a wheel a row, named, with its two buttons, those with nowhere to go
 * switched off. Hidden with fewer than two wheels, as there is nothing to order.
 *
 * @param list   The list.
 * @param select The search's select.
 */
function draw( list: HTMLElement, select: HTMLSelectElement ): void {
	const wheels = chosen( select );
	const doc = list.ownerDocument;
	const words = { up: list.dataset.cbuildUp, down: list.dataset.cbuildDown };
	const named = {
		up: list.dataset.cbuildUpNamed,
		down: list.dataset.cbuildDownNamed,
	};
	list.replaceChildren(
		...( wheels.length < 2 ? [] : wheels ).map( ( option, at ) => {
			const row = doc.createElement( 'span' );
			row.className = 'cbuild-pack-order__wheel';
			row.setAttribute( 'role', 'listitem' );
			const name = doc.createElement( 'span' );
			name.className = 'cbuild-pack-order__name';
			name.textContent = option.text;
			// The two buttons in a group of their own, which wraps as one under the name on a phone (D-2065).
			const moves = doc.createElement( 'span' );
			moves.className = 'cbuild-pack-order__moves';
			row.append( name, moves );
			for ( const way of [ 'up', 'down' ] as const ) {
				const button = doc.createElement( 'button' );
				button.type = 'button';
				button.className = 'button button-small';
				button.dataset.cbuildMove = way;
				button.dataset.cbuildWheel = option.value;
				// Its words shown, hidden from a screen reader, which reads one translated pattern with the wheel's
				// name, starting with the words shown (2.5.3), as the Build tab's Remove (F4-2, D-3936).
				const shown = doc.createElement( 'span' );
				shown.setAttribute( 'aria-hidden', 'true' );
				shown.textContent = words[ way ] ?? '';
				const pattern = named[ way ];
				const spoken = doc.createElement( 'span' );
				spoken.className = 'screen-reader-text';
				spoken.textContent =
					undefined === pattern
						? option.text
						: filled( pattern, option.text );
				button.append(
					...( shown.textContent ? [ shown ] : [] ),
					spoken
				);
				button.disabled =
					way === 'up' ? at === 0 : at === wheels.length - 1;
				moves.append( ' ', button );
			}
			return row;
		} )
	);
	list.hidden = wheels.length < 2;
}

/**
 * Moves a wheel one place, tells the form and the chips, and keeps focus on the wheel moved: on the button pressed,
 * or on the other where the pressed one now has nowhere to go.
 *
 * @param list    The list.
 * @param select  The search's select.
 * @param pressed The button pressed.
 * @param speak   Says a sentence to a screen reader.
 */
function move(
	list: HTMLElement,
	select: HTMLSelectElement,
	pressed: HTMLButtonElement,
	speak?: Speak
): void {
	const wheels = chosen( select );
	const at = wheels.findIndex(
		( option ) => option.value === pressed.dataset.cbuildWheel
	);
	const up = pressed.dataset.cbuildMove === 'up';
	const wheel = wheels[ at ];
	// The select changed since the list was drawn, with no change told of it.
	if ( ! wheel || ! moveStep( select, wheels, at, up ) ) {
		return;
	}
	draw( list, select );
	// Its Move up, then its Move down, as drawn: the one pressed first.
	const buttons = Array.from(
		list.querySelectorAll< HTMLButtonElement >(
			`button[data-cbuild-wheel="${ CSS.escape( wheel.value ) }"]`
		)
	);
	for ( const button of up ? buttons : buttons.reverse() ) {
		if ( ! button.disabled ) {
			button.focus();
			break;
		}
	}
	const said = list.dataset.cbuildMoved;
	if ( said && speak ) {
		speak(
			placed(
				said,
				wheel.text,
				chosen( select ).indexOf( wheel ) + 1,
				wheels.length
			)
		);
	}
}

/**
 * Gives each Mixed pack's list its wheels and its buttons, and draws it again as the search adds or takes a wheel,
 * and once a chip is dragged.
 *
 * @param doc   The product screen, once WooCommerce has drawn its searches.
 * @param $     jQuery, where the page has it.
 * @param speak Says a sentence to a screen reader.
 */
export function order( doc: Document, $?: PackQuery, speak?: Speak ): void {
	doc.querySelectorAll< HTMLElement >( LIST ).forEach( ( list ) => {
		const select = doc.getElementById(
			String( list.dataset.cbuildPackOrder )
		);
		if ( ! ( select instanceof HTMLSelectElement ) ) {
			return;
		}
		draw( list, select );
		list.addEventListener( 'click', ( event ) => {
			const pressed = (
				event.target as Element
			 ).closest< HTMLButtonElement >( 'button[data-cbuild-move]' );
			if ( pressed ) {
				move( list, select, pressed, speak );
			}
		} );
		if ( ! $ ) {
			return;
		}
		// Select2 tells of a wheel added or taken by a change jQuery triggers, which the DOM never hears.
		$( select ).on( 'change', () => draw( list, select ) );
		// A dragged chip: WooCommerce reorders the options in its sortable's stop callback, after this event.
		const chips = select.nextElementSibling?.querySelector(
			'.select2-selection__rendered'
		);
		if ( chips ) {
			$( chips ).on( 'sortstop', () =>
				setTimeout( () => draw( list, select ) )
			);
		}
	} );
}
