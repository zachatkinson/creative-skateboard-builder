/**
 * Registers the builder's store, `creative-skateboard-builder`, from the modules that do its work: private and locked,
 * so nothing can come to depend on it (spec: Upgrades and the public API). The server renders the page, and the same template re-renders from the view the
 * state route answers with (D-148). The store holds that view and whether a request is out; every word and address in
 * it is the server's, and the script carries none.
 *
 * - **A step's form** sends its fields to the route, the button pressed among them. Without the route, the form is
 *   sent as it would be without JavaScript.
 * - **A pick** is the shopper's own radio, painted by the browser at once; the route is asked for the same step with it
 *   once the shopper stops picking.
 * - **The step's Next** is dimmed until the server's view says the step has a pick, or the shopper picks (#100). It
 *   stays a button in the tab order: pressed dimmed, it sends nothing, the words beside it say what is missing, and the status region says it once,
 *   in the server's words. Without the script nothing is dimmed, and the server answers the form as it always has.
 * - **A link** on the builder (Back, a step done, Change, an error) asks the route for its address. A link opened in
 *   another tab or window is left to the browser.
 * - **Back and Forward** ask the route for the address the browser is now at.
 * - **After a step changes,** focus goes to what the shopper reads first: the error summary, the change panel's
 *   heading, or the step's heading; the page's title says the step (D-149). **After a pick,** the status region says
 *   the build and its total, once (spec: Keyboard and screen readers). **A move that stays on the step** (assembly,
 *   a filter) keeps focus on the control used and says the total; after Show more, focus goes to the first new card.
 * - **Add to cart** posts the build to the Store API, then tells the carts (`wc-blocks_added_to_cart`, on which the
 *   Mini-Cart refreshes) and says so; without the Store API, the form goes to WooCommerce's own handler (D-155).
 * - **Two events** on the builder's element, bubbling, for a shop's own analytics under its own consent (spec:
 *   Privacy): `cbuild:pick`, with the kit, the slot and the part, and `cbuild:added`, with the kit, its picks and
 *   assembly. They carry IDs alone. A third, `cbuild:rendered`, with the kit and the step, tells another plugin the
 *   builder has drawn a view: once hydrated, and after each answer (#143, D-376).
 * - **The phone bar** never covers the control in focus: one the bar overlaps is scrolled clear of it (D-160).
 * - **Copy link** writes the build's shared link to the clipboard and says so. It is offered only where the browser
 *   has a clipboard to write to; the address is in the page as a field either way, and a refused copy selects it.
 * - **The board turns over** (#46). Each view says which side its step opens on, the side its part is seen on (F27,
 *   #127); the two buttons by the board, Underside and Top, turn it (F28, #128), and the side the shopper chose is kept on every view of that step that
 *   can draw it, until the step changes. The picture and the phone bar show the same side, and the stylesheet turns
 *   the board only where motion is allowed.
 */
import { fetchBoard, pointedAt, resetBoards } from './board-image';
import {
	chosen,
	folding,
	foretell,
	onward,
	resetForetell,
	swap,
} from './foretell';
import { laid, lay, marked, opened, rowWatchers } from './chips';
import { measure, reveal } from './clearance';
import { narrowed, narrows, nav, picks, rendered, resetNav } from './nav';
import { steady } from './steady';
import { forgetSide, turnTo } from './turn';
import { NAME } from './name';
import { browser, fields, leaving, send } from './forms';
import { swapPress, told } from './say';
import {
	getConfig,
	getContext,
	getElement,
	store,
	withSyncEvent,
} from '@wordpress/interactivity';
import { fit, size } from './bar';
import { type Move } from './navigate';
import { calm, carted, cut } from './motion';
import { add, body } from './cart';
import { nudgeOf, placeOf, trickOf } from './picture';
import { board, root, rooted } from './root';
import { press, release, scrollReady, steadyPress } from './press';
import { scened, type Chipped, type Config, type State } from './shape';
import { coded, copied, offering, quick, realised, session } from './ar-view';
import {
	flatten,
	renderer,
	resetThree,
	rise,
	solid,
	soon,
	tricks,
} from './three-view';

/**
 * Whether an add is on its way: a second press while it is would put a second build in the cart.
 */
let adding = false;

/**
 * How long, in ms, a pointer rests on a deck's card before its board's image is fetched: one passing over the shelf
 * fetches nothing (D-308).
 */
export const INTENT = 80;

/** How long after a press on a card the pick it makes counts as pressed, and is asked at once. */
const PRESSED = 1000;

/** The pointer resting on a card, waiting out INTENT. */
let resting: number | undefined;

/** When a card was last pressed. */
let pressed = Number.NEGATIVE_INFINITY;

/**
 * Forget the navigator: for tests, which give each its own page.
 */
export function reset(): void {
	resetNav();
	rooted( null );
	release();
	forgetSide();
	resetBoards();
	resetThree();
	pressed = Number.NEGATIVE_INFINITY;
	resetForetell();
	window.clearTimeout( resting );
}

/**
 * How long search waits after the last key, in milliseconds.
 */
const SEARCH_WAIT = 150;

/**
 * The search waiting to be sent.
 */
let typing: number | undefined;

const { state } = store(
	NAME,
	{
		state: {
			pending: false,
			drawing: false,
			status: '',
			added: false,
			canCopy: false,
			canTurn: false,
			live: false,
			turning: false,
			limited: '',
			folded: false,
			three: {
				open: false,
				loading: false,
				failed: false,
				playing: false,
			},
			ar: {
				ready: false,
				plain: false,
				failed: false,
				desk: false,
				denied: false,
				copied: '',
				qr: '',
				link: '',
				said: '',
			},
			missing: '',
			get arShown(): boolean {
				return (
					( state.ar.ready || state.ar.desk ) &&
					! state.ar.failed &&
					true !== state.view.three?.veiled
				);
			},
			get arPointing(): boolean {
				return 'floor' === state.ar.said;
			},
			get arPlaced(): boolean {
				return 'placed' === state.ar.said;
			},
			get turns(): boolean {
				// Where the board opens in 3D the turn shows only once the view has fallen back to the board (D-690).
				return (
					state.canTurn &&
					! state.three.open &&
					( state.three.failed || ! solid( state ) )
				);
			},
			get dimmed(): boolean {
				return state.live && false === state.view.bar?.next.ready;
			},
			shut: [] as string[],
			opened: '',
			get past(): boolean {
				const { group, chip } = getContext< Chipped >();
				return (
					true === group?.more?.shown &&
					! opened( state ) &&
					state.shut.includes( chip?.value ?? '' )
				);
			},
			get rests(): boolean {
				return (
					state.live &&
					true === getContext< Chipped >().group?.more?.shown
				);
			},
			get idle(): boolean {
				return 0 === state.shut.length;
			},
			laid: '',
			get laying(): boolean {
				const { group } = getContext< Chipped >();
				return (
					true === group?.more?.shown &&
					! opened( state ) &&
					marked( group ) !== state.laid
				);
			},
			get open(): boolean {
				return opened( state );
			},
			get rest(): string {
				const more = getContext< Chipped >().group?.more;
				return opened( state )
					? ( more?.fewer ?? '' )
					: ( more?.texts?.[ Math.max( state.shut.length, 1 ) - 1 ] ??
							'' );
			},
		} as State,
		callbacks: {
			/**
			 * Lay out the brand chips in one row (#98), once hydrated, again when a view changes a chip, what it
			 * counts or what is chosen, and again when the row's size changes.
			 */
			row(): void {
				const { group } = getContext< Chipped >();
				const options = getElement().ref;
				if ( true !== group?.more?.shown || ! options ) {
					return;
				}
				// Read here, so a view that changes the chips runs this again.
				const marks = marked( group );
				if ( 'function' === typeof window.ResizeObserver ) {
					let watcher = rowWatchers.get( options );
					if ( ! watcher ) {
						watcher = new window.ResizeObserver( () =>
							lay( state, options )
						);
						rowWatchers.set( options, watcher );
						watcher.observe( options );
					}
					// Each chip as well, as when a web font arrives after the first measure; a view may bring new
					// chips, and observing one twice does nothing.
					for ( const chip of options.querySelectorAll(
						'.cbuild-chips__chip'
					) ) {
						watcher.observe( chip );
					}
				}
				if ( marks !== laid.get( options ) ) {
					laid.set( options, marks );
					lay( state, options );
				}
			},
			/**
			 * Draw each view's scene in the 3D view, once it is open, on its step's side (1.4.0, #139): a part changed
			 * swaps that part alone. The board's renderer has nothing to draw.
			 */
			scene(): void {
				// A view with no scene, a deck sold out or a step back to before one, closes the view: the board is
				// shown again, and View in 3D, hidden with the scene, is not left pressed (F6, D-482).
				// Closing a view already closed gives back nothing, as there is nothing to give.
				const shown = scened( state.view );
				if ( null === shown ) {
					flatten( state );
					return;
				}
				// Where the board opens in 3D, a view with a scene opens it once the page is idle (D-690).
				if ( solid( state ) ) {
					soon( state );
				}
				renderer.show( shown, true === state.view.picture?.turned );
				// A new view may bring a new total, a build now ready for the cart, or another link (D-1044).
				quick?.offer( offering( state ) );
			},
			/**
			 * Say on the builder whether an answer is awaited: its root is no region, so no directive binds it (D-296).
			 */
			busy(): void {
				const busy = String( state.pending );
				getElement()
					.ref?.closest( '.cbuild' )
					?.setAttribute( 'aria-busy', busy );
			},
			/**
			 * Mark the builder ready: run by the bar, its last region, so every piece has been hydrated before it
			 * (D-296). A press before then goes as the page would send it without the script.
			 */
			ready(): void {
				const builder = getElement().ref?.closest( '.cbuild' );
				if ( builder ) {
					builder.setAttribute( 'data-ready', '' );
					scrollReady( builder );
				}
				rendered( builder ?? null, state.view );
			},
			init(): void {
				// The builder's pieces are regions of their own, each hydrated in its own task (D-296), so the root
				// is the builder around the one this runs in.
				rooted(
					getElement().ref?.closest< HTMLElement >( '.cbuild' ) ??
						null
				);
				state.canCopy =
					'function' === typeof window.navigator.clipboard?.writeText;
				// The button turns the board in the page; without the script the step's own side is shown.
				state.canTurn = true;
				state.live = true;
				// On a phone the cards come first, and the filters wait behind their button (spec: Phone).
				state.folded = true;
				if ( root ) {
					fit( root );
					measure( root );
					root.addEventListener( 'focusin', reveal );
					root.addEventListener( 'pointerdown', press );
					root.addEventListener( 'mousedown', steadyPress );
					root.ownerDocument.addEventListener( 'pointerup', release );
					root.ownerDocument.addEventListener(
						'pointercancel',
						release
					);
				}
			},
		},
		actions: {
			submit: withSyncEvent( ( event: SubmitEvent ): void => {
				const form = getElement().ref;
				if ( leaving || ! ( form instanceof HTMLFormElement ) ) {
					return;
				}
				event.preventDefault();
				// The step's Next pressed before the step has a pick says what is missing beside it, and sends nothing:
				// the error summary the server would answer with is for a page with no script (#100).
				if (
					event.submitter?.hasAttribute( 'aria-disabled' ) &&
					state.dimmed
				) {
					// Dimmed, the view has its bar; a bar from before 1.1.0 says nothing of what is missing.
					const missing =
						(
							state.view.bar as NonNullable<
								typeof state.view.bar
							>
						 ).next.missing ?? '';
					state.missing = missing;
					// Heard once, in the builder's one status region; the words beside Next are its description. A second
					// press would set the words the region already holds, which a polite region does not say again: it is
					// emptied, and the words come back on the next frame unless something else has spoken.
					if ( state.status !== missing ) {
						state.status = missing;
						return;
					}
					state.status = '';
					window.requestAnimationFrame( () => {
						if ( '' === state.status ) {
							state.status = missing;
						}
					} );
					return;
				}
				// A search still waiting from the keys typed would go out after this and undo it, as Clear search was.
				// The form carries the box as it is, so nothing typed is lost.
				window.clearTimeout( typing );
				narrows( false );
				// The width pressed folds behind its line, which takes focus from it as an answer's fold does.
				const fold = folding( state.view, event.submitter );
				if ( fold ) {
					steady( fold );
				}
				// Next leaves the step, so nothing on it is held in place: the page's own scroll anchoring has the say.
				onward( state.view, event.submitter )?.();
				const move: Move = {
					fields: fields( form, event.submitter ),
					history: 'push',
					fallback: () => send( form, event.submitter ),
				};
				if ( form.classList.contains( 'cbuild-guide__form' ) ) {
					move.press = 'show';
				}
				nav( state ).go( move );
			} ),
			narrow( event: Event ): void {
				const control = event.target;
				if (
					! (
						control instanceof HTMLInputElement ||
						control instanceof HTMLSelectElement
					) ||
					null === control.form
				) {
					return;
				}
				narrowed( state, control.form );
			},
			search( event: Event ): void {
				const input = event.target;
				if (
					! ( input instanceof HTMLInputElement ) ||
					null === input.form
				) {
					return;
				}
				const form = input.form;
				window.clearTimeout( typing );
				nav( state ).drop();
				// 150 ms after the last key (SPEC-CONFIGURATOR, Search); the navigator drops an answer a later one overtakes.
				typing = window.setTimeout(
					() => narrowed( state, form ),
					SEARCH_WAIT
				);
			},
			/**
			 * A pointer on a deck's card: resting on it, its board's image is fetched after INTENT; pressing it, at
			 * once, and the pick it makes is asked at once (D-308).
			 *
			 * @param event The pointer's event.
			 */
			point( event: PointerEvent ): void {
				window.clearTimeout( resting );
				const preload = pointedAt( state );
				if ( 'pointerdown' === event.type ) {
					pressed = performance.now();
					fetchBoard( preload );
					return;
				}
				resting = window.setTimeout(
					() => fetchBoard( preload ),
					INTENT
				);
			},
			/**
			 * The pointer has left the card before INTENT: nothing is fetched.
			 */
			leave(): void {
				window.clearTimeout( resting );
			},
			pick( event: Event ): void {
				const input = event.target;
				if (
					! ( input instanceof HTMLInputElement ) ||
					'radio' !== input.type ||
					null === input.form
				) {
					return;
				}
				cut();
				narrows( false );
				chosen( state.view, input.value );
				foretell( state.view, input.value );
				// The stylesheet settles the card picked under this mark alone, never as a page or a step is drawn. The
				// phone's stage does not stick at this mark: it starts to stick at the answer (D-303, D-356).
				root?.setAttribute( 'data-picked', '' );
				swap( state.view, input.value );
				state.missing = '';
				root?.dispatchEvent(
					new CustomEvent( 'cbuild:pick', {
						bubbles: true,
						detail: {
							kit: state.view.kit,
							slot: state.view.step.slot,
							part: Number( input.value ),
						},
					} )
				);
				picks();
				// A press, a tap or a click is one pick, asked at once; the arrows wait for the last (D-308).
				const byPress = performance.now() - pressed < PRESSED;
				pressed = Number.NEGATIVE_INFINITY;
				nav( state ).pick(
					{
						fields: [
							...fields( input.form ),
							[ 'cbuild[step]', state.view.step.slot ],
						],
						history: 'replace',
						// The radio stays picked, and the form's Next sends it.
						fallback: () => undefined,
					},
					byPress
				);
			},
			add: withSyncEvent(
				async ( event: SubmitEvent ): Promise< void > => {
					const form = getElement().ref;
					if ( leaving || ! ( form instanceof HTMLFormElement ) ) {
						return;
					}
					event.preventDefault();
					if ( adding ) {
						return;
					}
					adding = true;
					state.status = '';
					const sent = fields( form, event.submitter );
					const config = getConfig( NAME ) as Partial< Config >;
					state.pending = true;
					const added = await add(
						{
							cart: String( config.cart ?? '' ),
							fetch: ( input, init ) =>
								window.fetch( input, init ),
						},
						sent
					);
					state.pending = false;
					adding = false;
					if ( ! added ) {
						send( form, event.submitter );
						return;
					}
					const item = body( sent );
					// The Mini-Cart listens on the document, as for any product added (D-155).
					form.ownerDocument.body.dispatchEvent(
						new CustomEvent( 'wc-blocks_added_to_cart', {
							bubbles: true,
							cancelable: true,
						} )
					);
					root?.dispatchEvent(
						new CustomEvent( 'cbuild:added', {
							bubbles: true,
							detail: {
								kit: item.id,
								picks: item.cbuild.picks,
								assembly: item.cbuild.assembly ?? false,
							},
						} )
					);
					state.added = true;
					told( state, form.ownerDocument );
					carted(
						board( true === state.view.picture?.turned ),
						calm( root )
					);
				}
			),
			/**
			 * Open or fold the phone's filters behind their button.
			 */
			filters(): void {
				state.folded = ! state.folded;
			},
			/**
			 * Open the brand chips past the row in place, with focus on the first of them, or fold them again (#98).
			 */
			more(): void {
				if ( opened( state ) ) {
					state.opened = '';
					return;
				}
				const shown = getElement()
					.ref?.closest( '.cbuild-chips__options' )
					?.querySelector< HTMLElement >(
						'.cbuild-chips__chip--past .cbuild-chips__control'
					);
				state.opened = state.view.step.slot;
				// The chip shows once the Interactivity API has rendered the open row, before the next frame.
				window.requestAnimationFrame( () => shown?.focus() );
			},
			/**
			 * Show the underside: its button by the board, pressed while it is shown (F28, #128).
			 */
			under(): void {
				turnTo( state, false );
			},
			/**
			 * Show the top: its button by the board, pressed while it is shown (F28, #128).
			 */
			over(): void {
				turnTo( state, true );
			},
			/**
			 * View in 3D (1.4.0, #139): open the 3D view, or close it and show the board again. A press while its
			 * script is on its way closes it as well. Focus stays on the button, which keeps its name and says it is
			 * pressed: a mouse press in Safari gives a button no focus, and the view drawn above moves it down the
			 * page (the walkthrough of M15, finding 17; D-774).
			 */
			async three(): Promise< void > {
				const button = getElement().ref as HTMLElement | null;
				if ( state.three.open || state.three.loading ) {
					flatten( state );
				} else {
					await rise( state );
				}
				button?.focus();
			},
			/**
			 * One of the 3D view's camera buttons: the button's value names where it sends the camera.
			 */
			look(): void {
				const where = placeOf(
					( getElement().ref as HTMLButtonElement | null )?.value
				);
				if ( where ) {
					renderer.look( where );
				}
			},
			/**
			 * One of the 3D view's turn and zoom buttons (F49, D-589): the button's value names the camera's step.
			 */
			nudge(): void {
				const which = nudgeOf(
					( getElement().ref as HTMLButtonElement | null )?.value
				);
				if ( which ) {
					renderer.nudge( which );
				}
			},
			/**
			 * One of the 3D view's trick buttons (1.4.0, #139): the button's value names the trick. While one plays
			 * the buttons say they are disabled, and a press does nothing; with reduced motion the view plays none.
			 */
			async trick(): Promise< void > {
				const name = trickOf(
					( getElement().ref as HTMLButtonElement | null )?.value
				);
				const played = name ? tricks[ name ] : undefined;
				if ( ! played || ! state.three.open || state.three.playing ) {
					return;
				}
				const playing = renderer;
				state.three.playing = true;
				await playing.play( played );
				// Closed meanwhile, the view has freed its buttons already.
				if ( playing === renderer ) {
					state.three.playing = false;
				}
			},
			/**
			 * See it at real size (1.6.0, M16): asks for WebXR's session, or opens what is ready in Quick Look, inside the
			 * press, so the browser counts it the shopper's own (D-902, D-906); on a desktop, opens the QR code (D-1046).
			 */
			async ar(): Promise< void > {
				// WebXR's session is asked for first, before anything is awaited (D-906).
				if ( session ) {
					state.ar.denied = false;
					session.press();
					return;
				}
				if ( state.ar.desk ) {
					await coded( state );
					return;
				}
				if ( quick?.press() ) {
					realised( state, 'opened' );
				}
			},
			/**
			 * WebXR's overlay: Turn left and Turn right turn the placed board by a step, and Exit ends the session
			 * (D-907).
			 */
			arTurnLeft(): void {
				session?.turn( 1 );
			},
			arTurnRight(): void {
				session?.turn( -1 );
			},
			arExit(): void {
				session?.exit();
			},
			/**
			 * The QR dialog's Copy link: the link it carries, or, where the browser refuses, the link selected in its
			 * field for the shopper to copy (D-1046).
			 */
			async arCopy(): Promise< void > {
				// Said in the dialog's own status: showModal() makes the builder's, outside it, inert (D-1073).
				if ( await copied( state.ar.link, '.cbuild-3d__qr-link' ) ) {
					state.ar.copied = state.view.review.copied;
				}
			},
			/**
			 * The screen changed: fit the phone bar into the theme again (D-163).
			 */
			fit(): void {
				if ( root ) {
					fit( root );
					size( root );
				}
			},
			reveal( event: FocusEvent ): void {
				reveal( event );
			},
			async copy(): Promise< void > {
				if (
					await copied(
						state.view.review.link,
						'.cbuild-share__link'
					)
				) {
					state.status = state.view.review.copied;
				}
			},
			follow: withSyncEvent( ( event: MouseEvent ): void => {
				const link = getElement().ref;
				if (
					! ( link instanceof HTMLAnchorElement ) ||
					0 !== event.button ||
					event.metaKey ||
					event.ctrlKey ||
					event.shiftKey ||
					event.altKey
				) {
					return;
				}
				const url = new URL( link.href );
				if ( url.origin !== window.location.origin ) {
					return;
				}
				event.preventDefault();
				narrows( false );
				// A smart swap or its Undo, for where focus goes after it (#135, D-397).
				swapPress.pressed =
					link.classList.contains( 'cbuild-swap' ) ||
					link.classList.contains( 'cbuild-swapped__undo' );
				swapPress.undo = link.classList.contains(
					'cbuild-swapped__undo'
				);
				if ( link.classList.contains( 'cbuild-swap' ) ) {
					swapPress.from = link.id;
				}
				nav( state ).go( {
					fields: [ ...url.searchParams ],
					history: 'push',
					fallback: () => browser.assign( url.href ),
					...( link.classList.contains( 'cbuild-guide__skip' )
						? { press: 'skip' as const }
						: {} ),
				} );
			} ),
			back(): void {
				narrows( false );
				nav( state ).go( {
					fields: [
						...new URLSearchParams( window.location.search ),
					],
					fallback: () => browser.reload(),
				} );
			},
		},
	},
	{ lock: true }
);
