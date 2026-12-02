/**
 * Searches the shop's published products for the Builder block's kit chooser.
 */
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

/** A product the search found. */
export interface Found {
	id: number;
	title: { rendered: string };
}

/**
 * The products the owner's search finds: the first 20 published ones whose words match, none where the search fails,
 * and never an answer to a search the owner has typed past, or left.
 *
 * @param search What the owner typed.
 */
export function useKits( search: string ): Found[] {
	const [ found, setFound ] = useState< Found[] >( [] );
	useEffect( () => {
		let current = true;
		apiFetch< Found[] >( {
			path: addQueryArgs( '/wp/v2/product', {
				search,
				per_page: 20,
				_fields: 'id,title',
				status: 'publish',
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
