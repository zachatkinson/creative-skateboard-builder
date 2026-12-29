/**
 * Registers the builder's store, `creative-skateboard-builder`, from the modules that do its work: private and locked,
 * so nothing can come to depend on it (spec: Upgrades and the public API). The server renders the page, and the same
 * template re-renders from the view the state route answers with (D-148). The store holds that view and whether a
 * request is out; every word and address in it is the server's, and the script carries none.
 *
 * What the store does, and the module that does it:
 *
 * - **A step's form** sends its fields to the route, the button pressed among them; without the route, the form is
 *   sent as it would be without JavaScript. The step's Next is dimmed until the step has a pick (#100), and pressed
 *   dimmed says what is missing: `form-actions`.
 * - **A pick** is the shopper's own radio, painted by the browser at once; the route is asked for the same step with it
 *   once the shopper stops picking, and `cbuild:pick` tells the page: `card-actions`.
 * - **A link** on the builder, and **Back and Forward**, ask the route for their address: `link-actions`.
 * - **Each answer** is shown, said and told to the page (`cbuild:rendered`, #143, D-376): `show` and `say`.
 * - **Add to cart** posts the build to the Store API, tells the carts and says so, and `cbuild:added` tells the page
 *   (D-155): `cart-actions`.
 * - **The phone bar** never covers the control in focus (D-160): clearance.ts's `reveal`, which the builder's root
 *   listens with (D-2357); `phone-actions` folds the filters and fits the bar to the theme.
 * - **Copy link**, the review's and the QR dialog's: `copy-actions`.
 * - **The board turns over** (#46, F27, F28): `turn-actions`.
 * - **The brand chips** (#98): `chip-actions`.
 * - **The 3D view** (#139) and **See it at real size** (M16): `three-actions` and `ar-actions`.
 * - **The editor of the shopper's own graphic** (1.9.0, A2), whose chunk loads at its first use: `graphic-actions`.
 * - **The builder's own element**, hydrated and ready: `builder-callbacks`.
 *
 * The events carry IDs alone, for a shop's own analytics under its own consent (spec: Privacy).
 */
import { store } from '@wordpress/interactivity';
// Its listeners go on the document as the script runs, before the store's.
import './early-press';
import { arActions, arState } from './ar-actions';
import { arAtRest } from './ar-view';
import { builderCallbacks } from './builder-callbacks';
import { cardActions } from './card-actions';
import { cartActions } from './cart-actions';
import { copyActions } from './copy-actions';
import { chipActions, chipCallbacks, chipState } from './chip-actions';
import { formActions, formState } from './form-actions';
import { graphicActions, graphicState } from './graphic-actions';
import { linkActions } from './link-actions';
import { NAME } from './name';
import { phoneActions } from './phone-actions';
import type { State } from './shape';
import { sizingActions, sizingCallbacks, sizingState } from './sizing';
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
				ar: arAtRest(),
				missing: '',
				shut: [] as string[],
				opened: '',
				laid: '',
				graphicSaid: '',
				graphicSending: false,
				graphicPreview: false,
			},
			graphicState,
			arState,
			turnState,
			formState,
			chipState,
			sizingState
		) as State,
		callbacks: {
			...chipCallbacks,
			...sizingCallbacks,
			...threeCallbacks,
			...builderCallbacks,
		},
		actions: {
			...formActions,
			...cardActions,
			...cartActions,
			...phoneActions,
			...chipActions,
			...sizingActions,
			...turnActions,
			...threeActions,
			...arActions,
			...copyActions,
			...linkActions,
			...graphicActions,
		},
	},
	{ lock: true }
);
hold( state );
