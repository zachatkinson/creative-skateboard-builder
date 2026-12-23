/**
 * The builder's layout: the targets of its controls, the width question on a phone and the rail of steps.
 */
import { fullBuild } from './support/builds';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, Page } from './support/test';
import { fixture, id, linkTo, heading } from './support/builder';
import { smallTargets } from './support/targets';
import { overflows, threeSteps } from './support/builder-layout';

/**
 * Each build at a phone's three widths, 320, 390 and 430 px, its page open: what each is, said for a message.
 *
 * @param page   The page.
 * @param builds The builds, each with its step.
 */
async function* phoneSteps(
	page: Page,
	builds: Array< Parameters< typeof linkTo >[ 0 ] & { step: string } >
) {
	for ( const width of [ 320, 390, 430 ] ) {
		await page.setViewportSize( { width, height: 844 } );
		for ( const picks of builds ) {
			await page.goto( linkTo( picks ) );
			await expect( heading( page ) ).toBeVisible();
			yield `${ width } px, step ${ picks.step }`;
		}
	}
}

test.describe( "The builder's styles", () => {
	// Audit 21, milestone 6. The spec's A step: filters above long lists, "and in a drawer on phones".
	test( 'asks the width open on a phone, each width a full-size target, and the same wider (D-241)', async ( {
		page,
	} ) => {
		const widths = page.locator( '.cbuild-width__option' );
		for ( const size of [
			{ width: 390, height: 844 },
			{ width: 1280, height: 900 },
		] ) {
			await page.setViewportSize( size );
			await page.goto( linkTo( { step: 'deck' } ) );
			await expect( heading( page ) ).toHaveText(
				'Step 1 of 7: Choose your deck'
			);
			await expect( widths ).toHaveCount( 4 );
			for ( const width of await widths.all() ) {
				await expect( width ).toBeVisible();
				expect(
					( await width.boundingBox() )?.height ?? 0
				).toBeGreaterThanOrEqual( 44 );
			}
			expect( await overflows( page ) ).toEqual( [] );
		}
	} );

	// Zach, 20 Nov (#101, F16, D-330, which replaces D-270): on a phone every step is in one row that never scrolls,
	// the step shown with its name and the others as numbered pills, each with its name as its tooltip; on a desktop,
	// every step with its name.
	test( 'shows every step in one row on a phone, the one shown named, and every step named on a desktop', async ( {
		page,
	} ) => {
		/**
		 * The rail as drawn: each step's name, whether that name shows, its tooltip, its pill's box, and the list's.
		 */
		const rail = () =>
			page.locator( '.cbuild-progress__list' ).evaluate( ( list ) => {
				const edge = list.getBoundingClientRect();
				return {
					left: edge.left,
					right: edge.right,
					scrolls: list.scrollWidth > list.clientWidth + 1,
					steps: [
						...list.querySelectorAll< HTMLElement >(
							'.cbuild-progress__step'
						),
					].map( ( step ) => {
						const pill = step.querySelector< HTMLElement >(
							':scope > :not([hidden])'
						);
						const name = pill?.querySelector< HTMLElement >(
							':scope > [aria-hidden="true"]'
						);
						const box = pill?.getBoundingClientRect();
						const said = name?.getBoundingClientRect();
						return {
							name: name?.textContent ?? '',
							named:
								!! name?.checkVisibility( {
									visibilityProperty: true,
								} ) &&
								( said?.width ?? 0 ) > 0 &&
								( said?.left ?? 0 ) >= edge.left - 1 &&
								( said?.right ?? 0 ) <= edge.right + 1,
							tip: step.getAttribute( 'title' ),
							current: step.matches(
								'.cbuild-progress__step--current'
							),
							link: 'A' === pill?.tagName,
							visible: !! pill?.checkVisibility( {
								visibilityProperty: true,
							} ),
							top: Math.round( box?.top ?? 0 ),
							left: box?.left ?? 0,
							right: box?.right ?? 0,
							width: box?.width ?? 0,
							height: box?.height ?? 0,
						};
					} ),
				};
			} );
		const names = [
			'Deck',
			'Trucks',
			'Wheels',
			'Bearings',
			'Hardware',
			'Grip tape',
			'Review',
		];
		const builds = [
			{ step: 'deck' },
			{
				deck: id( 'builder-test-deck-8-25' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			},
			// The widest name, with the step after it a link.
			{
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-52' ),
				bearings: id( 'builder-test-bearings' ),
				hardware: id( 'builder-test-bolts-1' ),
				step: 'hardware',
			},
			// Six links and the review.
			{
				...fullBuild( {
					wheels: 'builder-test-wheels-52',
					hardware: 'builder-test-bolts-1',
				} ),
				step: 'review',
			},
		];
		for await ( const at of phoneSteps( page, builds ) ) {
			const drawn = await rail();
			expect( drawn.scrolls, `${ at }: the rail scrolls` ).toBe( false );
			expect(
				drawn.steps.map( ( step ) => step.tip ),
				`${ at }: each step's name is its tooltip`
			).toEqual( names );
			expect(
				drawn.steps.filter( ( step ) => step.visible ),
				`${ at }: every step is shown`
			).toHaveLength( 7 );
			expect(
				new Set( drawn.steps.map( ( step ) => step.top ) ).size,
				`${ at }: the steps are in one row`
			).toBe( 1 );
			for ( const step of drawn.steps ) {
				expect(
					step.left >= drawn.left - 1 &&
						step.right <= drawn.right + 1,
					`${ at }: ${ step.name } is inside the rail`
				).toBe( true );
				expect(
					step.named,
					`${ at }: ${ step.name } shows its name`
				).toBe( step.current );
				if ( step.link ) {
					expect(
						Math.min( step.width, step.height ),
						`${ at }: ${ step.name } is a 44 px target`
					).toBeGreaterThanOrEqual( 44 );
				}
			}
		}
		// The kit's own page gives the builder a desktop's width; the test page's column is a phone's.
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( BUILDER_KIT_PAGE );
		const desktop = await rail();
		expect(
			desktop.steps
				.filter( ( step ) => step.named )
				.map( ( step ) => step.name )
		).toEqual( names );
	} );

	// Cowork's 1.1.0 review, F25 (#123): at 320, 390 and 430 px the pills ran from the screen's left edge to its right,
	// and on Kadence the step shown had its name under its pill, below the rail's border, so it read as the panel's.
	// The rail keeps the page's 16 px gutter where the row has room, and its border is drawn under the name.
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `keeps the phone rail inside the gutter, and the step's name above its border, on ${ theme }`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme } );
			const builds = [
				{ step: 'deck' },
				// The widest name, which from 26rem sits in its pill.
				{
					deck: id( 'builder-test-deck-8-0' ),
					trucks: id( 'builder-test-trucks-139' ),
					wheels: id( 'builder-test-wheels-52' ),
					bearings: id( 'builder-test-bearings' ),
					hardware: id( 'builder-test-bolts-1' ),
					step: 'hardware',
				},
			];
			for await ( const at of phoneSteps( page, builds ) ) {
				const drawn = await page
					.locator( '.cbuild-progress' )
					.evaluate( ( nav ) => {
						const edge = nav.getBoundingClientRect();
						const pills = [
							...nav.querySelectorAll< HTMLElement >(
								'.cbuild-progress__step > :not([hidden])'
							),
						].map( ( pill ) => pill.getBoundingClientRect() );
						const name = nav
							.querySelector(
								'.cbuild-progress__step--current .cbuild-progress__label > [aria-hidden="true"]'
							)
							?.getBoundingClientRect();
						const current = nav.querySelector(
							'.cbuild-progress__step--current'
						);
						const pill = current
							?.querySelector( '.cbuild-progress__label' )
							?.getBoundingClientRect();
						return {
							left: edge.left,
							right: edge.right,
							// The border's top edge: the rail's foot.
							foot:
								edge.bottom -
								parseFloat(
									getComputedStyle( nav ).borderBottomWidth
								),
							rows: new Set(
								pills.map( ( box ) => Math.round( box.top ) )
							).size,
							first: Math.min(
								...pills.map( ( box ) => box.left )
							),
							last: Math.max(
								...pills.map( ( box ) => box.right )
							),
							// The row's own width: the pills and the least space between them.
							row:
								pills.reduce(
									( sum, box ) => sum + box.width,
									0
								) +
								( pills.length - 1 ) * 2,
							name: name
								? {
										bottom: name.bottom,
										left: name.left,
										right: name.right,
									}
								: null,
							// The step shown, where its name sits under its pill and not at either end of the row: a step before
							// it and after it, not the list's template, which the server's markup has before the first step
							// (#403).
							under:
								name &&
								pill &&
								name.top >= pill.bottom - 1 &&
								current?.previousElementSibling?.matches(
									'li'
								) &&
								current.nextElementSibling
									? {
											name:
												( name.left + name.right ) / 2,
											pill:
												( pill.left + pill.right ) / 2,
										}
									: null,
						};
					} );
				// The gutter the row leaves room for: 16 px a side at most, none where the pills fill the rail.
				const room = drawn.right - drawn.left - drawn.row;
				const gutter = Math.max( 0, Math.min( 16, room / 2 ) );
				if ( room >= 0 ) {
					expect( drawn.rows, `${ at }: one row` ).toBe( 1 );
				}
				expect(
					Math.round( drawn.first - drawn.left ),
					`${ at }: the rail's start inside the gutter`
				).toBeGreaterThanOrEqual( Math.floor( gutter ) - 1 );
				expect(
					Math.round( drawn.right - drawn.last ),
					`${ at }: the rail's end inside the gutter`
				).toBeGreaterThanOrEqual( Math.floor( gutter ) - 1 );
				expect( drawn.name, `${ at }: the name shows` ).not.toBeNull();
				expect(
					Math.round( drawn.name!.bottom - drawn.foot ),
					`${ at }: the name above the rail's border`
				).toBeLessThanOrEqual( 0 );
				expect(
					drawn.name!.left >= drawn.left - 0.5 &&
						drawn.name!.right <= drawn.right + 0.5,
					`${ at }: the name inside the rail`
				).toBe( true );
				// A name under its pill is centred on it, right to left as left to right: right to left, the centring
				// moved it its whole width toward the row's end, and past the rail's edge where the name was wide
				// (CI run 50538672884, rtl, D-3773).
				if ( drawn.under ) {
					expect(
						Math.abs( drawn.under.name - drawn.under.pill ),
						`${ at }: the name centred under its pill`
					).toBeLessThanOrEqual( 1 );
				}
			}
		} );
	}

	test( 'gives every control a target of at least 24 by 24 CSS pixels', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		const small = await page.locator( '.cbuild' ).evaluate( ( root ) => {
			const found: string[] = [];
			for ( const node of root.querySelectorAll< HTMLElement >(
				'button, input:not([type="hidden"]), summary, .cbuild-progress__link, .cbuild-card__page'
			) ) {
				const box = node.getBoundingClientRect();
				if ( box.width > 0 && ( box.width < 24 || box.height < 24 ) ) {
					found.push(
						`${ node.className || node.tagName } ${ box.width }x${ box.height }`
					);
				}
			}
			return found;
		} );
		expect( small ).toEqual( [] );
	} );

	// Spec (configurator): "Targets: 44 px on a phone" (the spec reviewer's M10 minor M7): the widths, the cards'
	// controls, the chips, Sort and Show more, on the steps that have them and the review.
	test( 'gives every control a target of at least 44 CSS pixels on a phone', async ( {
		page,
	} ) => {
		test.skip(
			( page.viewportSize()?.width ?? 1280 ) >= 640,
			"A phone's targets; a desktop's are 24 px."
		);
		// "Back to the shop" and "Sign in to save this build" too (#86), and every link the builder draws on its
		// own line: a part that does not fit, See why, Back, the error summary's (the 1.7.0 audit's UX-12).
		const small = () =>
			smallTargets(
				page.locator( '.cbuild' ),
				'button, select, input[type="search"], summary, .cbuild-chip, .cbuild-progress__link, .cbuild-card__page, .cbuild__back, .cbuild-save__sign-in a, .cbuild-hidden__name, .cbuild-found__why, .cbuild-step__back, .cbuild-errors a, .cbuild-swap, .cbuild-guide__skip'
			);
		for ( const link of threeSteps() ) {
			await page.goto( link );
			await expect( heading( page ) ).toBeVisible();
			expect( await small(), link ).toEqual( [] );
		}
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		expect( await small(), 'the review' ).toEqual( [] );
		// The error summary, asked past an empty step by a link.
		await page.goto( linkTo( { step: 'trucks' } ) );
		await expect(
			page.locator( '.cbuild-errors a' ).first()
		).toBeVisible();
		expect( await small(), 'the error summary' ).toEqual( [] );
		// The parts that do not fit, open.
		await page.goto( linkTo( { deck: id( 'builder-test-deck-8-5' ) } ) );
		const hidden = page.locator( '.cbuild-hidden' );
		await hidden.locator( 'summary' ).click();
		const part = hidden.locator( '.cbuild-hidden__name' ).first();
		await expect( part ).toBeVisible();
		expect( await small(), 'the parts that do not fit' ).toEqual( [] );
		// A search that finds only a part that does not fit, with See why.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-5' ),
				step: 'trucks',
				_q: ( ( await part.textContent() ) ?? '' ).trim(),
			} )
		);
		await expect( page.locator( '.cbuild-found__why' ) ).toBeVisible();
		expect( await small(), 'a search with See why' ).toEqual( [] );
	} );
} );

// A late state answer drew a done step's tick where its number had been, and the tick is wider than a figure: the
// pills after it moved by 3 px (CI run 50580899464, builder-motion-slowed). Each step's mark keeps one width whichever it
// shows, so a step's pill is the same box open and done (D-3787).
test.describe( "The rail's pills, a step open and then done (D-3787)", () => {
	for ( const [ size, screen ] of [
		[ 'at 320 px', { width: 320, height: 640 } ],
		[ 'on a desktop', { width: 1440, height: 900 } ],
	] as const ) {
		for ( const french of [ false, true ] ) {
			test( `keep each pill's place and width ${ size }, in ${
				french ? 'French' : 'English'
			}`, async ( { page, javaScriptEnabled } ) => {
				if ( french ) {
					await page.setExtraHTTPHeaders( {
						'x-cbuild-e2e-locale': 'fr_CA',
						'x-cbuild-e2e-translated': '1',
					} );
				}
				await page.setViewportSize( screen );
				const deck = id( 'builder-test-deck-8-0' );
				const pills = async ( link: string ) => {
					await page.goto( link );
					// The server draws the rail, so the pills are the same case with no script: there the builder
					// is whole once its end marker is read (D-3786), and nothing marks it ready.
					await expect(
						page.locator(
							false === javaScriptEnabled
								? '.cbuild:has(.cbuild__end)'
								: '.cbuild[data-ready]'
						)
					).toHaveCount( 1 );
					await page.evaluate( () => document.fonts.ready );
					return page
						.locator( '.cbuild-progress__step' )
						.evaluateAll( ( steps ) =>
							steps.map( ( step ) => {
								const box = step.getBoundingClientRect();
								return `${ step.className.includes( 'done' ) ? '✓' : '·' } ${
									Math.round( box.left * 10 ) / 10
								} ${ Math.round( box.width * 10 ) / 10 }`;
							} )
						);
				};
				// The trucks step shown both times: the deck open, as a link without one has it, then done.
				const open = await pills( linkTo( { step: 'trucks' } ) );
				const done = await pills( linkTo( { deck, step: 'trucks' } ) );
				expect( done[ 0 ], 'the deck is done' ).toMatch( /^✓/ );
				expect( open[ 0 ], 'the deck is open' ).toMatch( /^·/ );
				expect(
					done.map( ( one ) => one.slice( 2 ) ),
					'each pill where it was, as wide'
				).toEqual( open.map( ( one ) => one.slice( 2 ) ) );
			} );
		}
	}
} );
