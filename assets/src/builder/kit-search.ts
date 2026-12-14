/**
 * Searches the shop's published kits for the Builder block's kit chooser, through WooCommerce's Store API, which can
 * ask for a product type: only a kit renders a builder (S5-12). The types are the server's, `Options::productTypes()`,
 * handed with the sidebar's links (`Admin\BlockLinks`; ALL-H-2, D-3348), not written here again: each is asked for, as
 * the Store API takes one type a request, and with none handed nothing is asked, rather than every product.
 */
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

/** A kit the search found: its ID, and its name as the Store API gives it, entities written out. */
export interface Found {
	id: number;
	name: string;
}

/**
 * The kits the owner's search finds: the first 20 published ones whose words match, none where the search fails,
 * and never an answer to a search the owner has typed past, or left.
 *
 * @param search What the owner typed.
 */
export function useKits( search: string ): Found[] {
	const [ found, setFound ] = useState< Found[] >( [] );
	useEffect( () => {
		// With none handed, there is nothing to ask for, and the list stays empty.
		const types = window.cbuildBlockLinks?.types ?? [];
		let current = true;
		Promise.all(
			types.map( ( type ) =>
				apiFetch< Found[] >( {
					path: addQueryArgs( '/wc/store/v1/products', {
						search,
						per_page: 20,
						type,
					} ),
				} )
			)
		)
			.then( ( lists ) => {
				if ( current ) {
					setFound( lists.flat() );
				}
			} )
			.catch( () => {
				if ( current ) {
					setFound( [] );
				}
			} );
		return () => {
			current = false;
		};
	}, [ search ] );
	return found;
}

/**
 * The chosen kit's name, as the Store API gives it, for the sidebar to name the kit it links to (D-2492): empty while
 * none is chosen, it is asked, or the asking fails, and never an answer for a kit the owner has since left.
 *
 * @param kit The chosen kit's ID, or 0 for none.
 */
export function useKitName( kit: number ): string {
	const [ name, setName ] = useState( '' );
	useEffect( () => {
		let current = true;
		setName( '' );
		if ( kit > 0 ) {
			apiFetch< Found >( { path: `/wc/store/v1/products/${ kit }` } )
				.then( ( product ) => {
					if ( current ) {
						setName( product.name );
					}
				} )
				.catch( () => undefined );
		}
		return () => {
			current = false;
		};
	}, [ kit ] );
	return name;
}
