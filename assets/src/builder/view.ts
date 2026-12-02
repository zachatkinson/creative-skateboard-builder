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
import { store } from '@wordpress/interactivity';
// Its listeners go on the document as the script runs, before the store's.
import './early-press';
import { arActions, arState } from './ar-actions';
import { builderCallbacks } from './builder-callbacks';
import { cardActions } from './card-actions';
import { cartActions } from './cart-actions';
import { chipActions, chipCallbacks, chipState } from './chip-actions';
import { formActions, formState } from './form-actions';
import { linkActions } from './link-actions';
import { NAME } from './name';
import { phoneActions } from './phone-actions';
import type { State } from './shape';
import { shareActions } from './share-actions';
import { hold } from './store-state';
import { threeActions, threeCallbacks } from './three-actions';
import { turnActions, turnState } from './turn-actions';

/**
 * One object from several, their getters kept as getters, which a spread would read once and copy as values.
 *
 * @param parts The objects.
 */
function joined( ...parts: object[] ): object {
	return Object.defineProperties(
		{},
		Object.assign(
			{},
			...parts.map( ( part ) => Object.getOwnPropertyDescriptors( part ) )
		)
	);
}

const { state } = store(
	NAME,
	{
		state: joined(
			{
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
				shut: [] as string[],
				opened: '',
				laid: '',
			},
			arState,
			turnState,
			formState,
			chipState
		) as State,
		callbacks: {
			...chipCallbacks,
			...threeCallbacks,
			...builderCallbacks,
		},
		actions: {
			...formActions,
			...cardActions,
			...cartActions,
			...phoneActions,
			...chipActions,
			...turnActions,
			...threeActions,
			...arActions,
			...shareActions,
			...linkActions,
		},
	},
	{ lock: true }
);
hold( state );
