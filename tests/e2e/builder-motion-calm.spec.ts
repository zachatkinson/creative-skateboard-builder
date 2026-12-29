/**
 * The builder's moments: each moment a fade of 150 ms or less under reduced motion or a subtle kit.
 */
import { test, expect } from './support/test';
import { fixture, linkTo } from './support/builder';
import {
	atStart,
	faded,
	moment,
	momentsOf,
	noScriptSkip,
	pickAndStep,
	seen,
	watch,
} from './support/builder-motion';

test.describe( 'Motion', () => {
	noScriptSkip();

	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } every moment is a fade of 150 ms or less, opacity alone`, async ( {
			page,
		} ) => {
			await atStart( page );
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			if ( 'subtle' === calm ) {
				// The kit's Motion on subtle puts the class on the builder's root, as the unit tests show the server
				// does; the store reads it at each moment.
				await page
					.locator( '.cbuild' )
					.evaluate( ( root ) =>
						root.classList.add( 'cbuild--subtle' )
					);
			}
			await watch( page );
			await pickAndStep( page );
			const { animations, transitions, amounts } = await seen( page );
			expect( moment( animations, 'cbuild-deck' ) ).toHaveLength( 1 );
			faded( animations );
			if (
				await page.evaluate(
					() => 'function' === typeof document.startViewTransition
				)
			) {
				expect( transitions, 'the step faded over' ).toBeGreaterThan(
					0
				);
			}
			// The total changes at once: no amount between.
			expect( amounts.length, amounts.join( ' | ' ) ).toBeLessThanOrEqual(
				2
			);
			expect(
				animations.filter(
					( animation ) => 'cbuild-settle' === animation.name
				),
				'the card does not settle'
			).toEqual( [] );
		} );
	}

	/** The moments that play under calm: each of these fades (motion.ts's `play`). */
	const PLAYS = [ 'deck', 'trucks', 'wheels', 'swapped', 'grip', 'turn' ];

	// Every moment in the spec's table, not the deck and the step alone, is a fade under both calm modes, and Add to
	// cart plays no move of its own: the Mini-Cart's count changing is the moment (M11 audit, finding 2).
	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } each moment in the table is a fade of 150 ms or less, and Add to cart sends nothing off`, async ( {
			page,
		} ) => {
			test.setTimeout( 120_000 );
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			const builder = page.locator( '.cbuild' );
			for ( const [ name, link, act ] of momentsOf( page ) ) {
				await page.goto(
					null === link ? fixture().page : linkTo( link )
				);
				await expect( builder ).toHaveAttribute( 'data-ready', '' );
				if ( 'subtle' === calm ) {
					// As the server marks a kit whose Motion is subtle (see the test above).
					await builder.evaluate( ( root ) =>
						root.classList.add( 'cbuild--subtle' )
					);
				}
				await watch( page );
				await act();
				await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
				const { animations } = await seen( page );
				// A moment that plays is seen to play, as a fade, so a calm one dropped is not passed as faded: the
				// loop below reads nothing where nothing played (TJS-3). The step is a view transition, the removed
				// part's photos are put in place at once (boxes.ts), and Add to cart plays nothing.
				if ( PLAYS.includes( name ) ) {
					expect(
						moment( animations, `cbuild-${ name }` ).length,
						`${ name } fades`
					).toBeGreaterThanOrEqual( 1 );
				}
				await test.step( name, () => faded( animations ) );
				if ( 'cart' === name ) {
					expect(
						moment( animations, 'cbuild-cart' ),
						'the board is not sent off'
					).toEqual( [] );
				}
			}
		} );
	}
} );
