/**
 * The builder's moments: the grip laid on the top, a part swapped, Add to cart, and the board turned over.
 */
import { test, expect } from './support/test';
import {
	fixture,
	id,
	linkTo,
	choose,
	pickDeck,
	settled,
} from './support/builder';
import {
	faded,
	moment,
	noScriptSkip,
	onlyTransformAndOpacity,
	seen,
	watch,
} from './support/builder-motion';

test.describe( 'Motion', () => {
	noScriptSkip();

	test( 'the grip lays down on the top in 300 ms, a part swapped settles in 200 ms, and Add to cart sends the board off in 400 ms', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		const parts = {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			wheels: id( 'builder-test-wheels-54' ),
			bearings: id( 'builder-test-bearings' ),
			hardware: id( 'builder-test-bolts-1' ),
		};
		const ready = () =>
			expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'data-ready',
				''
			);

		await page.goto( linkTo( { ...parts, step: 'grip' } ) );
		await ready();
		await watch( page );
		await choose( page, 'Builder test grip' );
		let { animations } = await seen( page );
		const grip = moment( animations, 'cbuild-grip' );
		expect( grip ).toHaveLength( 1 );
		expect( grip[ 0 ]!.duration ).toBe( 300 );
		expect( grip[ 0 ]!.properties ).toEqual( [ 'transform' ] );

		await page.goto( linkTo( { ...parts, step: 'wheels' } ) );
		await ready();
		await watch( page );
		await choose( page, 'Builder test wheels 52' );
		( { animations } = await seen( page ) );
		const swapped = moment( animations, 'cbuild-swapped' );
		expect( swapped.length ).toBeGreaterThan( 0 );
		expect(
			new Set( swapped.map( ( animation ) => animation.duration ) )
		).toEqual( new Set( [ 200 ] ) );
		expect(
			moment( animations, 'cbuild-wheels' ),
			'a swap, not new wheels'
		).toEqual( [] );
		onlyTransformAndOpacity( animations );

		await page.goto(
			linkTo( {
				...parts,
				grip: id( 'builder-test-grip' ),
				step: 'review',
			} )
		);
		await ready();
		await watch( page );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		( { animations } = await seen( page ) );
		const cart = moment( animations, 'cbuild-cart' );
		expect( cart ).toHaveLength( 1 );
		expect( cart[ 0 ]!.duration ).toBe( 400 );
		onlyTransformAndOpacity( animations );

		// A part removed: the risers left off, the stage's other photos close the gap in 180 ms (M11 audit, finding 2).
		await page.goto(
			linkTo( {
				...parts,
				risers: id( 'builder-test-risers-1-4' ),
				step: 'risers',
			} )
		);
		await ready();
		await watch( page );
		await page
			.locator( '.cbuild' )
			.getByRole( 'radio', { name: 'No risers' } )
			.check();
		( { animations } = await seen( page ) );
		const removed = moment( animations, 'cbuild-removed' );
		expect( removed.length ).toBeGreaterThan( 0 );
		expect(
			new Set( removed.map( ( animation ) => animation.duration ) )
		).toEqual( new Set( [ 180 ] ) );
		onlyTransformAndOpacity( animations );

		// The price changes: the estimate under the total fades in over 300 ms as the first deck brings it.
		await page.goto( fixture().page );
		await ready();
		await watch( page );
		await pickDeck( page, '8.0' );
		await settled( page );
		( { animations } = await seen( page ) );
		const total = moment( animations, 'cbuild-total' );
		expect( total ).toHaveLength( 1 );
		expect( total[ 0 ]!.duration ).toBe( 300 );
		expect( total[ 0 ]!.properties ).toEqual( [ 'opacity' ] );
	} );

	// Issue #46: the board turns over as a card does; under reduced motion it crosses over with a fade.
	for ( const motion of [ 'no-preference', 'reduce' ] as const ) {
		test( `turns the board over ${
			'reduce' === motion
				? 'with a fade under reduced motion'
				: 'in 400 ms by its transform alone'
		}`, async ( { page } ) => {
			await page.emulateMedia( { reducedMotion: motion } );
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			const turn = page
				.locator( '#cbuild-picture' )
				.getByRole( 'button', { name: 'Top', exact: true } );
			await expect( turn ).toBeVisible();
			await watch( page );
			await turn.click();
			await expect( turn ).toHaveAttribute( 'aria-pressed', 'true' );
			const turned = moment(
				( await seen( page ) ).animations,
				'cbuild-turn'
			);
			expect( turned ).toHaveLength( 1 );
			if ( 'reduce' === motion ) {
				faded( turned );
				return;
			}
			expect( turned[ 0 ]!.duration ).toBe( 400 );
			expect( turned[ 0 ]!.properties ).toEqual( [ 'transform' ] );
		} );
	}
} );
