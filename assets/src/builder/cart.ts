/**
 * The builder's add with JavaScript (spec: How a build travels; D-155): the review's form, posted as JSON to the
 * Store API's `cart/add-item`, the same build WooCommerce's own handler takes without JavaScript. The server judges
 * the whole build again, as it does for any add.
 *
 * - **The nonce is asked for when the shopper adds,** from the cart's own answer, so that no page a cache keeps can
 *   hold a stale one.
 * - **Anything but a line added is a failure,** which the store answers by sending the form as it would be sent
 *   without JavaScript, where WooCommerce says why as a notice.
 * - **An add has LIMIT ms,** as the state route's answer (D-364); past it the add is given up, and nothing is sent,
 *   since it may have reached the cart (D-4130).
 */
import { inTime } from './navigate';

/**
 * What the add works with, given by the store or a test.
 */
interface CartDeps {
	/** The Store API's cart, as WordPress writes its address, or empty where the page names none. */
	cart: string;
	fetch: ( input: string, init?: RequestInit ) => Promise< Response >;
}

/**
 * The add-item request's body, as the plugin's cart takes it (docs/HOOKS.md, The cart).
 */
export interface AddItem {
	id: number;
	quantity: number;
	cbuild: {
		picks: Record< string, number >;
		assembly?: boolean;
		replace?: string;
		proof?: boolean;
		rights?: boolean;
		soft?: boolean;
	};
}

/**
 * A pick's field: `cbuild[picks][<key>]`. The key is carried as named; whether it is a slot's is the server's to judge
 * (`Domain\Kit\KeyPattern`), so the script holds no copy of the rule (JS-2, D-2023).
 */
const PICK = /^cbuild\[picks\]\[([^\]]+)\]$/;

/**
 * A confirmation of the shopper's own graphic: from 1.10.0 the proof and the rights (A3, D-2204), from 1.11.0 that one
 * that may print a little soft is wanted as it is (#323, D-3171). The names are the server's `GraphicLineKeys::PROOF` and
 * `RIGHTS` and `GraphicSoftKey::SOFT` under `CartHooks::REQUEST`, which `ConfirmationNamesTest` holds this to (D-3543).
 */
const SAID = /^cbuild\[(proof|rights|soft)\]$/;

/**
 * The review form's fields as the Store API takes them: the kit, and under `cbuild` the picks, assembly where the
 * form says, the build it replaces where Edit build sent one, and the confirmations of the shopper's own graphic. A
 * field the script does not name is left out: from 1.14.0 that is `cbuild[for]` too (#420, D-4124).
 *
 * @param fields The form's fields.
 */
export function body( fields: Iterable< [ string, string ] > ): AddItem {
	const item: AddItem = { id: 0, quantity: 1, cbuild: { picks: {} } };
	for ( const [ name, value ] of fields ) {
		const pick = PICK.exec( name );
		if ( null !== pick ) {
			item.cbuild.picks[ pick[ 1 ]! ] = Number( value );
		} else if ( 'add-to-cart' === name ) {
			item.id = Number( value );
		} else if ( 'cbuild[assembly]' === name ) {
			item.cbuild.assembly = '1' === value;
		} else if ( 'cbuild[replace]' === name ) {
			item.cbuild.replace = value;
		} else {
			// The confirmations, ticked or not sent at all.
			const said = SAID.exec( name )?.[ 1 ] as
				'proof' | 'rights' | 'soft' | undefined;
			if ( said ) {
				item.cbuild[ said ] = '1' === value;
			}
		}
	}
	return item;
}

/**
 * The address of a route under the cart's.
 *
 * @param cart The cart's address.
 * @param path The route's path under it.
 */
function under( cart: string, path: string ): string {
	const url = new URL( cart );
	const route = url.searchParams.get( 'rest_route' );
	if ( null !== route ) {
		// Plain permalinks: the route is a query parameter.
		url.searchParams.set( 'rest_route', route + path );
		return url.toString();
	}
	// On the parsed path, so a query on the cart's address, as a language plugin's `?lang=fr`, stays a query (F3-12).
	url.pathname += path;
	return url.toString();
}

/**
 * Adds a build to the cart, and says whether it was added: null where the cart has not answered within LIMIT ms, when
 * the add is given up and may or may not have reached the cart (the 1.14.0 rotation's ROT-F-502, D-4130).
 *
 * @param deps The cart and fetch.
 * @param item The build, as body() makes it from the review form's fields: made once, for the add and what tells the
 *             page of it (FRT-605).
 */
export async function add(
	deps: CartDeps,
	item: AddItem
): Promise< boolean | null > {
	if ( '' === deps.cart ) {
		return false;
	}
	try {
		return await inTime( async ( signal ) => {
			const cart = await deps.fetch( deps.cart, {
				credentials: 'same-origin',
				headers: { Accept: 'application/json' },
				signal,
			} );
			const nonce = cart.headers.get( 'Nonce' );
			if ( ! cart.ok || null === nonce ) {
				return false;
			}
			const added = await deps.fetch( under( deps.cart, '/add-item' ), {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					Accept: 'application/json',
					'Content-Type': 'application/json',
					Nonce: nonce,
				},
				body: JSON.stringify( item ),
				signal,
			} );
			return added.ok;
		} );
	} catch {
		return false;
	}
}
