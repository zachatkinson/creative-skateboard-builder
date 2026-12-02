/**
 * The presses the builder keeps from coming to nothing: a mouse press held while the regions hydrate or a step crosses
 * over (#80, #178), a panel scrolled before the builder is ready (#94), a press WebKit would focus an ancestor for, and
 * the control under a press, which a view on the same step keeps in place. The listeners on the document go on as the
 * script runs, before the store's.
 */
import { crossingOver, cut } from './motion';

/**
 * The control under a press, from the pointer going down to its coming up.
 */
export let held: HTMLElement | null = null;

/**
 * Notes the control a press lands on. WebKit focuses no button a pointer presses, so the answer that arrives under the
 * press would otherwise be kept in place by what was focused before, and the button would move under the finger.
 *
 * @param event The pointer going down.
 */
export function press( event: Event ): void {
	held =
		event.target instanceof Element
			? event.target.closest< HTMLElement >( 'button, a, summary, label' )
			: null;
}

/**
 * Forgets the press once the pointer comes up, or the browser takes it over.
 */
export function release(): void {
	held = null;
}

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
 * The builder's controls a press can land on.
 */
const CONTROLS =
	'.cbuild :is(button, a, summary, label, input[type="radio"], input[type="checkbox"], input[type="submit"])';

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

/**
 * Each panel the shopper scrolled before its builder was ready, and where they left it (#94). Hydrating a region takes
 * its `data-wp-each` items out and puts them back. WebKit lays the panel out in between, with its contents shorter, and
 * cuts its scroll back to the top; nothing puts it back. So, until the builder is ready, the panel is put back where
 * the shopper left it after each change inside it. A change ends its task before the next scroll event, so the note
 * is still the shopper's.
 */
const scrolled = new Map< Element, number >();

const keep = new MutationObserver( () => {
	scrolled.forEach( ( kept, panel ) => {
		panel.scrollTop = kept;
	} );
} );

/**
 * Notes where the shopper left a panel whose builder is not ready yet.
 *
 * @param event The scroll, listened for on the document, as a panel's own does not bubble.
 */
function scrollEarly( event: Event ): void {
	const panel = event.target;
	if (
		panel instanceof Element &&
		panel.matches( '.cbuild:not([data-ready]) .cbuild__body' )
	) {
		if ( ! scrolled.has( panel ) ) {
			keep.observe( panel, { childList: true, subtree: true } );
		}
		scrolled.set( panel, panel.scrollTop );
	}
}

/**
 * Lets a ready builder's panel scroll as the store moves it.
 *
 * @param builder The builder now ready.
 */
export function scrollReady( builder: Element ): void {
	builder.querySelectorAll( '.cbuild__body' ).forEach( ( panel ) => {
		scrolled.delete( panel );
	} );
	if ( 0 === scrolled.size ) {
		keep.disconnect();
	}
}

document.addEventListener( 'scroll', scrollEarly, true );

/**
 * Keeps a press on a button inside an element the page can focus, the picture's figure among them, from focusing
 * that element: WebKit focuses no button a pointer presses but hands focus to the nearest such ancestor, and scrolls it
 * into view, which moved the button from under the pointer before the click landed. The click still fires.
 *
 * @param event The mouse going down, on the builder it is listened for on.
 */
export function steadyPress( event: Event ): void {
	const builder = event.currentTarget as Element;
	const control = ( event.target as Element ).closest( 'button' );
	// A button cannot hold another, so the nearest such element that is no button is the button's own ancestor; it
	// counts only inside the builder, and a button the page focuses itself is left alone.
	const focusable = ':not(button)[tabindex="-1"]';
	const inside = builder.querySelectorAll< Element >(
		`${ focusable } button`
	);
	const within = [ ...inside ].some(
		( button ) =>
			button === control &&
			builder.contains( button.closest( focusable ) )
	);
	if ( within ) {
		event.preventDefault();
	}
}
