/**
 * Searches the shop's published kits for the Builder block's kit chooser, through WooCommerce's Store API, which can
 * ask for a product type: only a kit renders a builder (S5-12).
 */
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

/** The kit's product type, as the plugin registers it (Options::PRODUCT_TYPE_KIT). */
const KIT = 'cbuild_kit';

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
		let current = true;
		apiFetch< Found[] >( {
			path: addQueryArgs( '/wc/store/v1/products', {
				search,
				per_page: 20,
				type: KIT,
			} ),
		} )
			.then( ( products ) => {
				if ( current ) {
					setFound( products );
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
