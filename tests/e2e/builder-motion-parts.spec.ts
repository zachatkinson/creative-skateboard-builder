/**
 * The builder's moments: the parts' arrivals and the outline of a part picked.
 */
import {
	now as pageNow,
	holdAnswers,
	painted,
	shiftsSince,
	watchShifts,
} from './support/held';
import { test, expect, Page } from './support/test';
import { id, linkTo, choose } from './support/builder';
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

	test( 'the trucks slide in 60 ms apart, the wheels 40 ms apart and turning, each for its time', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await watch( page );
		await choose( page, 'Builder test trucks 139' );
		let { animations } = await seen( page );
		const trucks = moment( animations, 'cbuild-trucks' );
		expect( trucks.map( ( animation ) => animation.delay ) ).toEqual( [
			0, 60,
		] );
		expect( trucks.map( ( animation ) => animation.duration ) ).toEqual( [
			240, 240,
		] );
		onlyTransformAndOpacity( animations );

		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await watch( page );
		await choose( page, 'Builder test wheels 54' );
		( { animations } = await seen( page ) );
		const wheels = moment( animations, 'cbuild-wheels' );
		expect( wheels.map( ( animation ) => animation.delay ) ).toEqual( [
			0, 40, 80, 120,
		] );
		expect(
			new Set( wheels.map( ( animation ) => animation.duration ) )
		).toEqual( new Set( [ 220 ] ) );
		onlyTransformAndOpacity( animations );
	} );

	/**
	 * The trucks' step, ready, with the deck on the board.
	 *
	 * @param page The page.
	 */
	const atTrucks = async ( page: Page ) => {
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
	};

	// The changed area's highlight (#138, D-413): after a pick, the part's area of the board is outlined.
	test( 'a part picked is outlined on the board for 600 ms, on each of its layers, by transform and opacity alone', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await atTrucks( page );
		await watch( page );
		await choose( page, 'Builder test trucks 139' );
		const { animations } = await seen( page );
		const outlines = moment( animations, 'cbuild-outline' );
		expect( outlines, 'one outline a truck' ).toHaveLength( 2 );
		for ( const outlined of outlines ) {
			expect( outlined.duration ).toBe( 600 );
			expect( outlined.delay ).toBe( 0 );
			expect( outlined.iterations ).toBe( 1 );
			expect( outlined.pseudo ).toBe( '::after' );
			expect( [ ...outlined.properties ].sort() ).toEqual( [
				'opacity',
				'transform',
			] );
		}
		onlyTransformAndOpacity( animations );
		// The build sentence still says what changed: the outline is for the eye alone.
		await expect(
			page.locator( '#cbuild-picture .cbuild-picture__description' )
		).toContainText( 'Builder test trucks 139' );
		await expect(
			page.locator(
				'#cbuild-picture .cbuild-board__layer[data-outlined]'
			)
		).toHaveCount( 0 );
	} );

	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } the outline shows at once and fades in 150 ms or less, opacity alone`, async ( {
			page,
		} ) => {
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			await atTrucks( page );
			if ( 'subtle' === calm ) {
				await page
					.locator( '.cbuild' )
					.evaluate( ( root ) =>
						root.classList.add( 'cbuild--subtle' )
					);
			}
			// The outline is noted as it is set, not polled for: it is marked 450 ms, and on CI's oldest leg (run
			// 47152979296) it fell between two polls of an expectation, as its screencast shows it drawn.
			await page.evaluate( () => {
				const record = window as unknown as {
					outlines: { count: number; opacity: string }[];
				};
				record.outlines = [];
				// Noted as each outline is set: the most marked at once, and the outline's opacity then.
				new MutationObserver( ( changes ) => {
					const layers = document.querySelectorAll(
						'#cbuild-picture .cbuild-board__layer[data-outlined]'
					);
					const set = changes.some( ( change ) =>
						( change.target as Element ).hasAttribute(
							'data-outlined'
						)
					);
					const first = layers[ 0 ];
					if ( set && first ) {
						record.outlines.push( {
							count: layers.length,
							opacity: getComputedStyle( first, '::after' )
								.opacity,
						} );
					}
				} ).observe( document.body, {
					subtree: true,
					attributes: true,
					attributeFilter: [ 'data-outlined' ],
				} );
			} );
			await watch( page );
			await choose( page, 'Builder test trucks 139' );
			const outlined = page.locator(
				'#cbuild-picture .cbuild-board__layer[data-outlined]'
			);
			// Shown without a move: each truck's layer marked, its outline drawn whole.
			await expect
				.poll( () =>
					page.evaluate(
						() =>
							(
								window as unknown as {
									outlines: { count: number }[];
								}
							 ).outlines.at( -1 )?.count ?? 0
					)
				)
				.toBe( 2 );
			expect(
				await page.evaluate(
					() =>
						(
							window as unknown as {
								outlines: { opacity: string }[];
							}
						 ).outlines.at( -1 )?.opacity
				)
			).toBe( '1' );
			const { animations } = await seen( page );
			const outlines = moment( animations, 'cbuild-outline' );
			expect( outlines, 'one fade a truck' ).toHaveLength( 2 );
			for ( const fade of outlines ) {
				expect( fade.properties ).toEqual( [ 'opacity' ] );
				expect( fade.pseudo ).toBe( '::after' );
			}
			faded( animations );
			await expect( outlined ).toHaveCount( 0 );
		} );
	}

	for ( const motion of [ 'no-preference', 'reduce' ] as const ) {
		test( `the outline moves nothing on the page${
			'reduce' === motion ? ' under reduced motion' : ''
		}: no layer of the board changes its place or size, and no layout shift`, async ( {
			page,
		}, info ) => {
			await page.emulateMedia( { reducedMotion: motion } );
			await atTrucks( page );
			// The pick's answer held a second, as the demo's host takes it (D-406).
			await holdAnswers( page );
			const chromium = info.project.name.startsWith( 'chromium' );
			if ( chromium ) {
				await watchShifts( page );
			}
			const from = await pageNow( page );
			await page.evaluate( () => {
				const record = window as unknown as {
					boxes: Set< string >;
					outlined: number;
				};
				record.boxes = new Set();
				record.outlined = 0;
				// At each frame an outline is shown or playing: where each of the board's layers and images is laid out,
				// its offsets, which a transform does not move. Every such frame must be the same.
				const began = performance.now();
				const frame = () => {
					const board = document.querySelector(
						'#cbuild-picture > .cbuild-board:not(.cbuild-board--top)'
					);
					const playing = document
						.getAnimations()
						.some(
							( animation ) => 'cbuild-outline' === animation.id
						);
					if (
						board &&
						( playing || board.querySelector( '[data-outlined]' ) )
					) {
						record.outlined++;
						record.boxes.add(
							[
								board,
								...board.querySelectorAll< HTMLElement >(
									'.cbuild-board__layer, .cbuild-board__image'
								),
							]
								.map( ( element ) => {
									const box = element as HTMLElement;
									return `${ box.offsetLeft },${ box.offsetTop },${ box.offsetWidth }x${ box.offsetHeight }`;
								} )
								.join( ' ' )
						);
					}
					if ( performance.now() < began + 4000 ) {
						window.requestAnimationFrame( frame );
					}
				};
				window.requestAnimationFrame( frame );
			} );
			await choose( page, 'Builder test trucks 139' );
			await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false',
				{ timeout: 10_000 }
			);
			// The outline seen, then gone, then every move of the builder's over (ALL-K-8, D-3007): a fixed second and a
			// half stood for the three.
			await expect
				.poll( () =>
					page.evaluate(
						() =>
							( window as unknown as { outlined: number } )
								.outlined
					)
				)
				.toBeGreaterThan( 0 );
			await expect(
				page.locator(
					'#cbuild-picture .cbuild-board__layer[data-outlined]'
				)
			).toHaveCount( 0 );
			await painted( page );
			const { boxes, outlined } = await page.evaluate( () => {
				const record = window as unknown as {
					boxes: Set< string >;
					outlined: number;
				};
				return {
					boxes: [ ...record.boxes ],
					outlined: record.outlined,
				};
			} );
			expect( outlined, 'the outline was seen' ).toBeGreaterThan( 0 );
			expect(
				boxes,
				'the board laid out the same at each frame'
			).toHaveLength( 1 );
			if ( chromium ) {
				const { counted, said } = await shiftsSince( page, from );
				expect( counted, `layout shift: ${ said }` ).toBe( 0 );
			}
		} );
	}
} );
