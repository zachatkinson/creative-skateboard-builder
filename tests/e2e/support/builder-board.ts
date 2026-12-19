import { Page } from './test';

export const picture = ( page: Page ) => page.locator( '#cbuild-picture' );

export const top = ( page: Page ) =>
	picture( page ).locator( '.cbuild-board--top' );

export const under = ( page: Page ) =>
	picture( page ).locator( '.cbuild-board:not(.cbuild-board--top)' );

export const description = ( page: Page ) =>
	picture( page ).locator( '.cbuild-picture__description' );

// The two buttons by the board, a side each (F28, #128).
export const topSide = ( page: Page ) =>
	picture( page ).getByRole( 'button', { name: 'Top', exact: true } );
