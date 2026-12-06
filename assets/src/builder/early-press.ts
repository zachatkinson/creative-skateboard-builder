/**
 * Gives a mouse press on the builder's controls the click the browser drops while the regions hydrate or a step crosses
 * over (#80, #178). Its listeners go on the document as the script runs, before the store's.
 */
import { PRESSABLE } from './held-control';
import { cut } from './cut';
import { crossingOver } from './motion';

/**
 * A mouse press on one of the builder's controls, noted from the moment the script runs, and whether a click reached
 * it (#80). Hydration takes a pressed control out of the page and puts it back, and a browser drops the click of a press
 * whose element left the page between down and up, so a press held while the regions hydrate would come to nothing.
 *
 * A press that goes down while a step crosses over lands on no control (#178): for the view transition's life the
 * browser hit-tests its pictures, so the press is on the page's root or the builder's box, and its click goes to the
 * ancestor the press and its release share. The press ends the crossing, its control is the one it comes up over, and
 * it is a finger's too, for a browser that hit-tests a tap where it began.
 */
let early: {
	control: HTMLElement | null;
	clicked: boolean;
	crossed: boolean;
} | null = null;

/**
 * Forget the press noted: for a test, which gives each its own page (TEST-3, D-2023).
 */
export function forgetEarly(): void {
	early = null;
}

/**
 * The builder's controls a press can land on: the ones a press is noted on, and the inputs a click reaches itself.
 */
const CONTROLS = `.cbuild :is(${ PRESSABLE }, input[type="radio"], input[type="checkbox"], input[type="submit"])`;

/**
 * Notes the control a mouse press goes down on, inside the builder.
 *
 * @param event The pointer going down.
 */
function pressEarly( event: PointerEvent ): void {
	const crossed = crossingOver();
	// No control waits on a moment: a press ends every one at once (spec: Milestone 11).
	cut();
	// A mouse's main button alone: the pointer's up says whether it was a mouse's.
	const main = 0 === event.button;
	const control =
		main && event.target instanceof Element
			? event.target.closest< HTMLElement >( CONTROLS )
			: null;
	early =
		control || ( main && crossed )
			? { control, clicked: false, crossed }
			: null;
}

/**
 * Notes that the click of the press reached its control.
 *
 * @param event The click.
 */
function clickEarly( event: MouseEvent ): void {
	if (
		early?.control &&
		event.target instanceof Node &&
		early.control.contains( event.target )
	) {
		early.clicked = true;
	}
}

/**
 * Once the press comes up over its control, gives it the click the browser dropped, if it did. The click comes after
 * the pointer's up in the same task, so this looks once it has had its turn. A label's click goes to its control.
 *
 * @param event The pointer coming up.
 */
function releaseEarly( event: PointerEvent ): void {
	const pressed = early;
	// A press taken up as the script started may have been a finger's, whose tap the browser never drops.
	if ( ! pressed || ( ! pressed.crossed && 'mouse' !== event.pointerType ) ) {
		early = null;
		return;
	}
	const over = document.elementFromPoint( event.clientX, event.clientY );
	// Over a crossing the press had no control: it is the one it comes up over, set before the click is looked for.
	pressed.control ??= over?.closest< HTMLElement >( CONTROLS ) ?? null;
	const control = pressed.control;
	window.setTimeout( () => {
		early = null;
		if (
			control &&
			! pressed.clicked &&
			control.isConnected &&
			// Over nothing, `contains()` is false.
			control.contains( over )
		) {
			control.click();
		}
	} );
}

document.addEventListener( 'pointerdown', pressEarly, true );

document.addEventListener( 'click', clickEarly, true );

document.addEventListener( 'pointerup', releaseEarly, true );

/**
 * A press that went down before this script ran, so before the listener above, is taken up as one that went down
 * after (#120, D-363): while the button is down, the control and the elements around it are `:active`.
 */
const already = document.querySelector< HTMLElement >( CONTROLS + ':active' );

early = already ? { control: already, clicked: false, crossed: false } : null;
