/**
 * The classic checkout, filled and placed as a shopper would, and the orders it made deleted after. Three specs each
 * filled the form themselves (the 1.11.0 audit's ALL-J-4, D-3437), and none deleted the order it placed, so each run
 * left orders, their lines and their stock changes on the site for the next (ALL-J-5).
 */
import type { Page } from '@playwright/test';
import { php } from './php';

/**
 * The billing fields of a test shopper, by each field's ID.
 *
 * @param shopper The shopper's number, in `shopper+N@example.com`.
 */
export const billing = ( shopper = 1 ): Record< string, string > => ( {
	billing_first_name: 'Sam',
	billing_last_name: 'Shopper',
	billing_address_1: '1 Test Street',
	billing_city: 'Testville',
	billing_postcode: '90210',
	billing_phone: '5550100',
	billing_email: `shopper+${ shopper }@example.com`,
} );

/** The orders this worker placed, to delete. */
const placed: number[] = [];

/**
 * Wait for the order-received page, and note its order to delete.
 *
 * @param page The page.
 * @return The order's ID.
 */
export async function orderReceived( page: Page ): Promise< number > {
	await page.waitForURL( /order-received/ );
	const order = Number(
		/order-received(?:\/|=)(\d+)/.exec( page.url() )?.[ 1 ] ?? 0
	);
	if ( order > 0 ) {
		placed.push( order );
	}
	return order;
}

/**
 * Fill the classic checkout's billing, pay by cheque, place the order and wait for its page.
 *
 * @param page The page, on the classic checkout.
 * @return The order's ID.
 */
export async function placeClassic( page: Page ): Promise< number > {
	for ( const [ field, value ] of Object.entries( billing() ) ) {
		await page.locator( `#${ field }` ).fill( value );
	}
	await page.locator( '#payment_method_cheque' ).check( { force: true } );
	await page.locator( '#place_order' ).click();
	return orderReceived( page );
}

/** Delete the orders this worker placed, whatever the test that placed them did after. */
export function deleteOrdersPlaced(): void {
	if ( 0 === placed.length ) {
		return;
	}
	const orders = placed.splice( 0 );
	php(
		`foreach ( array( ${ orders.join(
			', '
		) } ) as $id ) { $order = wc_get_order( $id ); if ( $order ) { $order->delete( true ); } }`
	);
}
