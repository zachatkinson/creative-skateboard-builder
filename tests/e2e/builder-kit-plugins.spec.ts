/**
 * The kit's own settings on the builder: what another plugin may rely on (#143).
 */
import { test, expect, Page, inLocale } from './support/test';
import {
	fixture,
	id,
	linkTo,
	ride,
	pickDeck,
	isRoute,
	mark,
	stayed,
} from './support/builder';

/**
 * Issue #143: what a companion plugin (Mature Content) may rely on. The builder sends `cbuild:rendered` once it is
 * hydrated and once after each answer it draws, and an element another plugin puts in the stage or the step's form
 * stays there through a pick, a step change and the change panel, as the Interactivity API redraws around it.
 */
test.describe( 'What another plugin may rely on (#143)', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			'The event and the redraws are the script’s.'
		);
	} );

	/**
	 * Each `cbuild:rendered` the page has heard, its detail and whether it bubbled from the builder.
	 *
	 * @param page The page.
	 */
	const rendered = ( page: Page ) =>
		page.evaluate(
			() =>
				( window as unknown as { cbuildRendered: unknown[] } )
					.cbuildRendered
		);

	/**
	 * Whether each element the test put in the builder is still where it was put: connected, in the same parent, and
	 * still its first or last element child. In the place above the cards it is the place's only child (#151).
	 *
	 * @param page The page.
	 */
	const kept = ( page: Page ) =>
		page.evaluate( () =>
			(
				window as unknown as {
					cbuildOwn: {
						element: Element;
						parent: Element;
						first: boolean;
					}[];
				}
			 ).cbuildOwn.map(
				( { element, parent, first } ) =>
					element.isConnected &&
					element.parentElement === parent &&
					element ===
						( first
							? parent.firstElementChild
							: parent.lastElementChild )
			)
		);

	test( 'sends cbuild:rendered once hydrated and once per answer, and keeps what another plugin adds to the stage and the step', async ( {
		page,
	}, info ) => {
		await page.addInitScript( () => {
			const heard: unknown[] = [];
			(
				window as unknown as { cbuildRendered: unknown[] }
			 ).cbuildRendered = heard;
			document.addEventListener( 'cbuild:rendered', ( event ) => {
				heard.push( {
					...( event as CustomEvent ).detail,
					bubbles: event.bubbles,
					fromBuilder:
						event.target instanceof Element &&
						event.target.matches( '.cbuild' ),
				} );
			} );
		} );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		await mark( page );
		const kit = fixture().kit;
		const seen = ( step: string ) => ( {
			kit,
			step,
			bubbles: true,
			fromBuilder: true,
		} );
		const steps: ReturnType< typeof seen >[] = [ seen( 'deck' ) ];
		await expect.poll( () => rendered( page ) ).toEqual( steps );

		// A script that loads after hydration finds `data-ready` already set, and hears no earlier event replayed: it
		// checks the attribute first, then listens for the redraws to come (D-376).
		const late = await page.evaluate( async () => {
			const heard: unknown[] = [];
			const ready =
				null !== document.querySelector( '.cbuild[data-ready]' );
			document.addEventListener( 'cbuild:rendered', ( event ) => {
				heard.push( ( event as CustomEvent ).detail );
			} );
			( window as unknown as { cbuildLate: unknown[] } ).cbuildLate =
				heard;
			await new Promise( ( done ) =>
				window.requestAnimationFrame( () =>
					// Fixed wait: 100 ms after a frame, to hear that no earlier event is replayed; nothing comes to wait on.
					window.setTimeout( done, 100 )
				)
			);
			return { ready, heard: [ ...heard ] };
		} );
		expect( late ).toEqual( { ready: true, heard: [] } );

		// Another plugin's own elements, put in once the builder is ready, where Mature Content 1.6.0 puts them: its
		// veil the last child of the stage, and its notice the first child of the step's form. From 1.3.0 a third in the
		// place just above the step's cards, where Mature Content asked to put its notice (#151, D-407).
		await page.evaluate( () => {
			const own = ( parent: Element, first: boolean ) => {
				const element = document.createElement( 'div' );
				element.className = 'another-plugin';
				element.textContent = 'Another plugin';
				if ( first ) {
					parent.prepend( element );
				} else {
					parent.append( element );
				}
				return { element, parent, first };
			};
			(
				window as unknown as {
					cbuildOwn: {
						element: Element;
						parent: Element;
						first: boolean;
					}[];
				}
			 ).cbuildOwn = [
				own( document.querySelector( '.cbuild__stage' )!, false ),
				own( document.querySelector( '.cbuild-step' )!, true ),
				own(
					document.querySelector( '.cbuild-step__above-cards' )!,
					true
				),
			];
		} );
		const all = [ true, true, true ];

		// A list narrowed by a width: an answer on the same step.
		await ride( page, inLocale( info.project.name, '8.5″' ) );
		steps.push( seen( 'deck' ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		expect(
			await page.evaluate(
				() =>
					( window as unknown as { cbuildLate: unknown[] } )
						.cbuildLate
			),
			'the late listener hears the redraws after it, each once'
		).toEqual( [ { kit, step: 'deck' } ] );

		// A pick that opens the change panel, which hides the step's form.
		await pickDeck( page, '8.5' );
		await expect( page.locator( '.cbuild-changes' ) ).toBeVisible();
		steps.push( seen( 'deck' ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// Use these: the panel gives way to the deck step it opened over, with the closest trucks.
		await page.locator( '.cbuild-changes__use button' ).click();
		await expect( page.locator( '.cbuild-step' ) ).toBeVisible();
		steps.push( seen( 'deck' ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// A fold opened, the widths behind their line: no answer, so no event.
		await page.locator( '.cbuild-width__chosen' ).click();
		await expect(
			page.locator( 'details.cbuild-width__pick' )
		).toHaveAttribute( 'open', '' );
		// Fixed wait: no event is the case; the fold asks the shop nothing, so a span with none fired is the answer.
		await page.waitForTimeout( 300 );
		expect( await rendered( page ), 'a fold opened' ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// Next twice: the trucks, with the closest picked, then the step after them, which has nothing picked.
		let after = 'deck';
		for ( let move = 0; move < 2; move++ ) {
			const from = after;
			await page.locator( '.cbuild-bar__next:visible' ).click();
			await expect
				.poll( () =>
					new URL( page.url() ).searchParams.get( 'cbuild[step]' )
				)
				.not.toBe( from );
			after = String(
				new URL( page.url() ).searchParams.get( 'cbuild[step]' )
			);
			steps.push( seen( after ) );
			await expect.poll( () => rendered( page ) ).toEqual( steps );
			expect( await kept( page ) ).toEqual( all );
		}

		// A pick on it: nothing is sent until its answer is drawn.
		let release: () => void = () => undefined;
		const held = new Promise< void >( ( done ) => {
			release = done;
		} );
		const state = ( url: URL ) => isRoute( url );
		await page.route( state, async ( route ) => {
			await held;
			// A request the store has given up on, as the one asked ahead for Next once a pick is made, is gone.
			await route.continue().catch( () => undefined );
		} );
		await page
			.locator(
				'.cbuild-step .cbuild-cards:not(.cbuild-cards--sold-out) .cbuild-card__control:not([disabled]):not(:checked)'
			)
			.first()
			.check();
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'true'
		);
		expect( await rendered( page ), 'not before the answer' ).toEqual(
			steps
		);
		release();
		await page.unroute( state );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		steps.push( seen( after ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// A turn of the board, Underside or Top, whichever is not shown: no answer, so no event.
		const sides = page.locator( '.cbuild-picture__turn .cbuild-button' );
		await expect( sides.first() ).toBeVisible();
		const turn =
			'true' === ( await sides.first().getAttribute( 'aria-pressed' ) )
				? sides.last()
				: sides.first();
		await turn.click();
		await expect( turn ).toHaveAttribute( 'aria-pressed', 'true' );
		// Fixed wait: no event is the case; the turn asks the shop nothing, so a span with none fired is the answer.
		await page.waitForTimeout( 600 );
		expect( await rendered( page ), 'a turn of the board' ).toEqual(
			steps
		);
		expect( await kept( page ) ).toEqual( all );
		await expect( page.locator( '.another-plugin' ) ).toHaveCount( 3 );
		// The place's own element alone, and nothing of the builder's in it, after every redraw.
		expect(
			await page
				.locator( '.cbuild-step__above-cards' )
				.evaluate( ( place ) =>
					[ ...place.childNodes ].map( ( child ) =>
						child instanceof Element
							? child.className
							: ( child.textContent ?? '' ).trim()
					)
				)
		).toEqual( [ 'another-plugin' ] );
		expect( await stayed( page ) ).toBe( true );
	} );
} );
