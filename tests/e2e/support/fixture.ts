/**
 * What the suite's fixture wrote for the browser tests to read (tests/e2e/fixtures/shop.php): the builder's kits,
 * pages and parts in tmp/e2e-builder.json, and the cart's kit and picks in tmp/e2e-cart.json. One typed reader for
 * each, where fourteen specs read the files themselves through eight interfaces of their own that each declared
 * the keys it used (the 1.11.0 audit's ALL-J-4, D-3437): a key renamed in shop.php now fails here, once, by type.
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';

/** A kit and its page. */
export interface KitPage {
	kit: number;
	page: string;
}

/** tmp/e2e-builder.json, as shop.php writes it. */
export interface BuilderFixture extends KitPage {
	/** The drawer kit's page. */
	drawer: string;
	/** Each part's ID by its SKU. */
	parts: Record< string, number >;
	/** The shelf kit (shelf-*.spec.ts): 46 decks at 8.25″ in stock over four brands. */
	shelf: KitPage & { decks: number[] };
	/** The kit of many widths. */
	widths: KitPage & { decks: number[] };
	/** The 3D kit, and the pages of its kinds. */
	three: KitPage & {
		quiet: string;
		graphic: string;
		first: string;
		solid: number;
	};
	/** The kit that offers the shopper's own graphic (graphic-editor-*.spec.ts): its 8.0 in deck takes one. */
	graphic: KitPage;
}

/** tmp/e2e-cart.json, as shop.php writes it. */
export interface CartFixture {
	kit: number;
	/** Each slot's part. */
	picks: Record< string, number >;
}

/**
 * A file the fixture wrote, read whole.
 *
 * @param name The file's name under tmp/.
 */
function read< T >( name: string ): T {
	return JSON.parse(
		readFileSync( path.join( process.cwd(), 'tmp', name ), 'utf8' )
	) as T;
}

/** The builder's fixture. */
export const builderFixture = (): BuilderFixture =>
	read< BuilderFixture >( 'e2e-builder.json' );

/** The cart's fixture. */
export const cartFixture = (): CartFixture =>
	read< CartFixture >( 'e2e-cart.json' );

/**
 * A part's ID by its SKU.
 *
 * @param sku The part's SKU, such as builder-test-deck-8-0.
 */
export function partId( sku: string ): number {
	const found = builderFixture().parts[ sku ];
	if ( undefined === found ) {
		throw new Error( `The fixture has no part ${ sku }.` );
	}
	return found;
}

/** The 3D kit's page on its wheels step, a deck, trucks and wheels picked: the board the 3D view draws whole. */
export function threeKitAtWheels(): string {
	const url = new URL( builderFixture().three.page );
	for ( const [ slot, sku ] of [
		[ 'deck', 'builder-test-deck-8-0' ],
		[ 'trucks', 'builder-test-trucks-139' ],
		[ 'wheels', 'builder-test-wheels-52' ],
	] as const ) {
		url.searchParams.set( `cbuild[${ slot }]`, String( partId( sku ) ) );
	}
	url.searchParams.set( 'cbuild[step]', 'wheels' );
	return url.toString();
}

/** The builder test kit's product page, under the site. */
export const BUILDER_KIT_PAGE = '/product/builder-test-kit/';

/** The cart test kit's product page, under the site. */
export const CART_KIT_PAGE = '/product/cart-test-kit/';
