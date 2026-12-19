import { builderFixture } from './fixture';
import { Page } from './test';

export interface Shelf {
	kit: number;
	page: string;
	decks: number[];
}

export const shelf = (): Shelf =>
	( builderFixture() as { shelf: Shelf } ).shelf;

/**
 * The shelf kit's page at a build link.
 *
 * @param build The link's fields, without `cbuild[`.
 */
export const at = ( build: Record< string, string > = {} ): string => {
	const url = new URL( shelf().page );
	for ( const [ key, value ] of Object.entries( {
		_width: '8.25in',
		...build,
	} ) ) {
		url.searchParams.set( `cbuild[${ key }]`, value );
	}
	return url.toString();
};

export const cards = ( page: Page ) =>
	page.locator( '.cbuild-cards:not(.cbuild-cards--sold-out) > li' );
