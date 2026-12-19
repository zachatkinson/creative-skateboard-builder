import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { wp } from './support/cli';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, Page, type Locator, inLocale } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	isRoute,
	runPhp,
} from './support/builder';
import { smallTargets } from './support/targets';

// Three of the builder's pages: the deck step, the deck step at a width, and the wheels step with a deck and trucks.
const threeSteps = () => [
	linkTo( { step: 'deck' } ),
	linkTo( { step: 'deck', _width: '8in' } ),
	linkTo( {
		deck: id( 'builder-test-deck-8-0' ),
		trucks: id( 'builder-test-trucks-139' ),
		step: 'wheels',
	} ),
];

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

/**
 * A filter as the step's template draws it, pressed, added to the builder unless one is there.
 *
 * @param page The page.
 */
async function addPressedFilter( page: Page ) {
	await page.evaluate( () => {
		if (
			document.querySelector(
				'.cbuild-filters__option[aria-pressed="true"]'
			)
		) {
			return;
		}
		const option = document.createElement( 'button' );
		option.className = 'cbuild-filters__option';
		option.setAttribute( 'aria-pressed', 'true' );
		option.textContent = 'Pressed';
		document.querySelector( '.cbuild' )?.append( option );
	} );
}

/**
 * The builder's layout and styles: its stylesheet's states at each width and zoom, and the board's size on a desktop.
 * Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

// Cowork's 1.0.0 review, F12 (#97): Board size's labels are "Large, 60 % of the width" and "Balanced, 50 % of the
// width", but the panel stopped growing at 520 or 640 px, so past about 1,300 px the board took more. The board's
// share holds at every desktop width, with the stage on either side.
test.describe( 'Board size on a desktop (#97)', () => {
	for ( const width of [ 1280, 1440, 1920 ] ) {
		test( `keeps the board at 60 % on large and 50 % on balanced at ${ width } px`, async ( {
			page,
		} ) => {
			await page.setViewportSize( { width, height: 900 } );
			// The kit's own page gives the builder the screen's width (D-283).
			await page.goto( BUILDER_KIT_PAGE );
			await expect( page.locator( '.cbuild__layout' ) ).toHaveCSS(
				'display',
				'grid'
			);
			// The builder's own classes for the kit's Layout (templates/builder/builder.php), set here so one kit
			// serves every case; the setting that sets them is the integration suite's.
			const share = ( classes: string[] ) =>
				page.locator( '.cbuild' ).evaluate( ( root, set ) => {
					root.classList.remove(
						'cbuild--balanced',
						'cbuild--stage-right'
					);
					root.classList.add( ...set );
					const layout = root
						.querySelector( '.cbuild__layout' )
						?.getBoundingClientRect();
					const stage = root
						.querySelector( '.cbuild__stage' )
						?.getBoundingClientRect();
					return layout && stage ? stage.width / layout.width : 0;
				}, classes );
			for ( const [ classes, expected ] of [
				[ [], 0.6 ],
				[ [ 'cbuild--balanced' ], 0.5 ],
				[ [ 'cbuild--stage-right' ], 0.6 ],
				[ [ 'cbuild--stage-right', 'cbuild--balanced' ], 0.5 ],
			] as const ) {
				expect(
					await share( [ ...classes ] ),
					`the board's share with ${
						classes.join( ' and ' ) || 'the defaults'
					}`
				).toBeCloseTo( expected, 2 );
			}
		} );
	}
} );

test.describe( "The builder's styles", () => {
	// Spec (configurator): Accessibility, zoom and reflow. Below 320 px the stage stops being sticky, so the panel is
	// never squeezed out.
	test( 'the stage is sticky at 320 px and not below it', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		// With a part to show: until there is one, the stage scrolls with the page at any width (#82).
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		const stage = page.locator( '.cbuild__stage' );
		await expect( stage ).toHaveCSS( 'position', 'sticky' );
		await page.setViewportSize( { width: 300, height: 640 } );
		await expect( stage ).toHaveCSS( 'position', 'static' );
	} );

	// ALL-G-1 (D-2410): at 400 % zoom on a laptop's 1280 by 720 the screen is 320 by 180 CSS pixels. The stage stuck
	// at 34svh on top and the bar at 4.25rem at the foot left the panel under 51 pixels, less than a card, so no card in
	// focus was ever wholly seen (WCAG 1.4.10, 2.4.11). Both scroll with the page there.
	test( 'at 320 by 180 CSS pixels the stage and the bar scroll with the page, and what Tab reaches in the cards is in view', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 180 } );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( page.locator( '.cbuild__stage' ) ).toHaveCSS(
			'position',
			'static'
		);
		await expect(
			page.locator( '.cbuild-bar' ).filter( { visible: true } )
		).toHaveCSS( 'position', 'static' );
		// The first card's radio, reached by Tab from the control before it, as a shopper comes to the cards.
		const radio = page.locator( '.cbuild-card__control' ).first();
		await radio.focus();
		await page.keyboard.press( 'Shift+Tab' );
		const hidden: string[] = [];
		for ( let stop = 0; stop < 6; stop++ ) {
			await page.keyboard.press( 'Tab' );
			// The card that has focus, seen between whatever is stuck over the page: wholly where it fits, and over half
			// the screen where it is taller (its radio covers it whole, so the radio is no smaller). With the stage and
			// the bar stuck, under 51 pixels were left, so neither could be.
			const place = await page.evaluate( () => {
				const control = document.querySelector( ':focus' );
				const card = control?.closest( '.cbuild-card' );
				if ( ! control || ! card ) {
					return null;
				}
				const stuck = ( selector: string ) =>
					[ ...document.querySelectorAll( selector ) ]
						.filter( ( one ) =>
							[ 'sticky', 'fixed' ].includes(
								getComputedStyle( one ).position
							)
						)
						.map( ( one ) => one.getBoundingClientRect() );
				const upper = Math.max(
					0,
					...stuck( '.cbuild__stage' ).map( ( one ) => one.bottom )
				);
				const lower = Math.min(
					innerHeight,
					...stuck( '.cbuild-bar' )
						.filter( ( one ) => one.height > 0 )
						.map( ( one ) => one.top )
				);
				const box = card.getBoundingClientRect();
				const seen =
					Math.min( box.bottom, lower ) - Math.max( box.top, upper );
				return seen >= Math.min( box.height, innerHeight / 2 )
					? ''
					: `${ control.className } ${ box.top } to ${ box.bottom }, ${ seen } seen between ${ upper } and ${ lower }`;
			} );
			if ( place ) {
				hidden.push( place );
			}
		}
		expect( hidden, 'in a card, in focus, out of the screen' ).toEqual(
			[]
		);
	} );

	/**
	 * Whether anything in the builder is wider than the builder, or than the page.
	 *
	 * @param page The page.
	 */
	const overflows = ( page: Page ) =>
		page.locator( '.cbuild' ).evaluate( ( root ) => {
			const wide: string[] = [];
			const edge = root.getBoundingClientRect().right + 1;
			// Inside a box that hides its overflow within the edge, nothing shows past it. Firefox gives the text of
			// a visually hidden caption its full width, though the caption clips it to a pixel.
			const clipped = ( node: Element ): boolean => {
				for (
					let up = node.parentElement;
					up && up !== root;
					up = up.parentElement
				) {
					if (
						'visible' !== getComputedStyle( up ).overflowX &&
						up.getBoundingClientRect().right <= edge
					) {
						return true;
					}
				}
				return false;
			};
			for ( const node of root.querySelectorAll< HTMLElement >( '*' ) ) {
				const box = node.getBoundingClientRect();
				if ( box.width > 0 && box.right > edge && ! clipped( node ) ) {
					wide.push( node.className || node.tagName );
				}
			}
			if ( root.scrollWidth > root.clientWidth + 1 ) {
				wide.push( 'the builder scrolls sideways' );
			}
			return wide;
		} );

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
			await expect( widths ).toHaveCount( 3 );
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
			}
		} );
	}

	test( 'reflows at 320 CSS pixels with nothing scrolling sideways', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		await page.goto( fixture().page );
		expect( await overflows( page ) ).toEqual( [] );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		expect( await overflows( page ) ).toEqual( [] );
	} );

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

	// ROADMAP, milestone 10: "200 % zoom" (the spec reviewer's M10 minor M8). A 1,280 px screen at 200 % is 640 CSS
	// pixels across: the builder lays out as a tablet's, every step and the review in view, nothing scrolling sideways.
	test( 'takes 200 % zoom with nothing scrolling sideways', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 640, height: 450 } );
		for ( const link of threeSteps() ) {
			await page.goto( link );
			await expect( heading( page ) ).toBeVisible();
			expect( await overflows( page ), link ).toEqual( [] );
		}
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		expect( await overflows( page ) ).toEqual( [] );
		await expect(
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
		).toBeVisible();
	} );

	test( 'keeps every word in view with the text spacing WCAG 1.4.12 asks a page to take', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'The spacing is put in by a script; the styles are the same without one.'
		);
		await page.goto( fixture().page );
		await page.addStyleTag( {
			content:
				'.cbuild * { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; } .cbuild p { margin-block-end: 2em !important; }',
		} );
		expect( await overflows( page ) ).toEqual( [] );
		const clipped = await page.locator( '.cbuild' ).evaluate( ( root ) => {
			const found: string[] = [];
			for ( const node of root.querySelectorAll< HTMLElement >(
				'button, label, legend, .cbuild-card__name'
			) ) {
				if (
					node.getBoundingClientRect().width > 0 &&
					( node.scrollHeight > node.clientHeight + 1 ||
						node.scrollWidth > node.clientWidth + 1 )
				) {
					found.push( node.className || node.tagName );
				}
			}
			return found;
		} );
		expect( clipped ).toEqual( [] );
	} );

	// The M9 audit's minor: a pressed filter keeps its inset line in the accent under the focus ring, as a chosen card
	// does, so being pressed still shows while it has focus.
	test( "keeps a pressed filter's inset line under the focus ring", async ( {
		page,
	} ) => {
		await page.goto( linkTo( { step: 'deck' } ) );
		const pressed = page.locator(
			'.cbuild-filters__option[aria-pressed="true"]'
		);
		// A filter as the step's template draws it, pressed. The store hydrates the builder after the page's load, in
		// pieces, and on a slow runner took a button added before it away (CI run 44737515082, webkit-phone): added
		// again until it stays and holds focus.
		await expect( async () => {
			await addPressedFilter( page );
			await page.keyboard.press( 'Shift' );
			await pressed.focus( { timeout: 1000 } );
			await expect( pressed ).toBeFocused( { timeout: 1000 } );
		} ).toPass();
		const shadows = await pressed.evaluate( ( option ) => ( {
			ring: option.matches( ':focus-visible' ),
			shadow: getComputedStyle( option ).boxShadow,
		} ) );
		expect( shadows.ring ).toBe( true );
		expect( shadows.shadow ).toContain( 'inset' );
	} );

	// COH-D-6 (the 1.9.0 release audit; D-2352): a chosen card in focus keeps the 2px inset line it has without focus,
	// and the ring's light band is --cbuild-focus-ring wide, as a theme sets it, not a 6px of its own.
	// D-2453: WebKit gives a radio no :focus-visible, from a script's focus() or from Tab, which moves past radios
	// unless the system says otherwise; Firefox gives it none from focus() after a key. So Chromium and Firefox reach
	// the radio by the keyboard, and in WebKit the focus rules' own declarations are set on the card and read back,
	// which holds that its engine computes the ring's shadow as the others do.
	test( "keeps a chosen card's own line under the focus ring, and the ring's band at the theme's width", async ( {
		page,
		browserName,
	} ) => {
		await page.goto( linkTo( { step: 'deck', _width: '8in' } ) );
		// Added by hand: addStyleTag waits for a load event that a page without JavaScript never sends.
		await page.evaluate( () => {
			const style = document.createElement( 'style' );
			style.textContent = '.cbuild { --cbuild-focus-ring: 9px; }';
			document.head.append( style );
		} );
		const radio = page.locator( '.cbuild-card__control' ).first();
		await radio.check();
		// The browser writes each shadow's colour first and its inset last.
		const both =
			/0px 0px 0px 2px inset, .*0px 0px 0px 9px$|0px 0px 0px 9px, .*0px 0px 0px 2px inset$/;
		if ( 'webkit' === browserName ) {
			const shadow = await radio.evaluate( ( control ) => {
				const card = control.closest( '.cbuild-card' ) as HTMLElement;
				const rules: CSSStyleRule[] = [];
				const walk = ( list: CSSRuleList ) => {
					for ( const rule of Array.from( list ) ) {
						if ( 'cssRules' in rule && rule.cssRules ) {
							walk( rule.cssRules as CSSRuleList );
						}
						if (
							rule instanceof CSSStyleRule &&
							rule.selectorText.includes(
								'.cbuild-card--chosen:has(> .cbuild-card__control:focus-visible)'
							)
						) {
							rules.push( rule );
						}
					}
				};
				for ( const sheet of Array.from( document.styleSheets ) ) {
					try {
						walk( sheet.cssRules );
					} catch {
						// A sheet from another origin is not ours.
					}
				}
				card.style.cssText = rules
					.map( ( rule ) => rule.style.cssText )
					.join( ';' );
				return rules.length > 0
					? getComputedStyle( card ).boxShadow
					: 'no focus rule for a chosen card';
			} );
			expect( shadow ).toMatch( both );
			return;
		}
		// Tab past the radio's group and back: the keyboard's focus, so :focus-visible, on the checked radio.
		await radio.focus();
		await page.keyboard.press( 'Tab' );
		await page.keyboard.press( 'Shift+Tab' );
		await expect( radio ).toBeFocused();
		await expect
			.poll( () =>
				radio.evaluate( ( control ) => {
					const card = control.closest( '.cbuild-card' )!;
					return {
						ring: control.matches( ':focus-visible' ),
						shadow: getComputedStyle( card ).boxShadow,
					};
				} )
			)
			.toEqual( {
				ring: true,
				shadow: expect.stringMatching( both ),
			} );
	} );

	// COH-D-5 (the 1.9.0 release audit; D-2355): in forced colours a pressed filter's border is 3px in the system's
	// Highlight, over the 1px its own rule sets at three classes' weight, hovered or not.
	test( "draws a pressed filter's thick border in forced colours", async ( {
		page,
		browserName,
	} ) => {
		test.skip(
			'chromium' !== browserName,
			'Only Chromium lets a test turn forced colours on.'
		);
		await page.emulateMedia( { forcedColors: 'active' } );
		await page.goto( linkTo( { step: 'deck' } ) );
		const pressed = page.locator(
			'.cbuild-filters__option[aria-pressed="true"]'
		);
		// A filter as the step's template draws it, pressed, added again until the store's hydration leaves it.
		await expect( async () => {
			await addPressedFilter( page );
			await expect( pressed ).toBeAttached( { timeout: 1000 } );
		} ).toPass();
		const border = () =>
			pressed.evaluate( ( option ) =>
				parseFloat( getComputedStyle( option ).borderTopWidth )
			);
		expect( await border() ).toBeGreaterThanOrEqual( 3 );
		await pressed.hover();
		expect( await border() ).toBeGreaterThanOrEqual( 3 );
	} );

	test( 'says the chosen card and the focus by a border and an outline in forced colours', async ( {
		page,
		browserName,
		javaScriptEnabled,
	} ) => {
		test.skip(
			'chromium' !== browserName,
			'Only Chromium lets a test turn forced colours on.'
		);
		await page.emulateMedia( { forcedColors: 'active' } );
		// A pressed width is a border, not a colour.
		await page.goto( linkTo( { step: 'deck', _width: '8in' } ) );
		expect(
			await page
				.locator( '.cbuild-width__option[aria-pressed="true"]' )
				.evaluate( ( chip ) =>
					parseFloat( getComputedStyle( chip ).borderTopWidth )
				)
		).toBeGreaterThanOrEqual( 3 );
		// Two cards in one list: the wheels on an 8″ deck and its trucks.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		const cards = page.locator( '.cbuild-card' );
		// ALL-G-6 (D-2417): the 54 mm wheels' card is rated, and its star, a fill cut to its shape, took the system's
		// ground and was gone. It keeps the system's text colour.
		const star = page.locator( '.cbuild-card__star' ).first();
		await expect( star ).toBeVisible();
		expect(
			await star.evaluate( ( drawn ) => {
				const probe = document.createElement( 'span' );
				probe.style.color = 'CanvasText';
				document.body.append( probe );
				const text = getComputedStyle( probe ).color;
				probe.remove();
				return getComputedStyle( drawn ).backgroundColor === text;
			} ),
			"the star in the system's text colour"
		).toBe( true );
		// The click's answer drawn before the arrow, so the arrow's choice is never drawn over by it. Waited for by the
		// answer itself: the pick asks 150 ms after the click (D-308), so aria-busy can still be false before it asks,
		// and under load the answer came after the arrow (three lanes, 23 November).
		// Without the script a click only checks the radio: nothing is asked.
		const picked =
			false === javaScriptEnabled
				? Promise.resolve()
				: page.waitForResponse(
						( response ) =>
							isRoute( response.url() ) &&
							response.url().includes( 'wheels' )
					);
		await cards.first().click();
		await picked;
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		const width = ( index: number ) =>
			cards
				.nth( index )
				.evaluate( ( card ) =>
					parseFloat( getComputedStyle( card ).borderTopWidth )
				);
		// Polled: under load the answer is drawn a task after it comes, and aria-busy can read false before it is (three
		// lanes, the M11 audit's /verify: "Expected: >= 3 / Received: 1").
		await expect.poll( () => width( 0 ) ).toBeGreaterThanOrEqual( 3 );
		expect( await width( 1 ) ).toBeLessThan( 3 );
		// Next in either direction of text; ArrowRight is the previous radio right to left.
		await page.keyboard.press( 'ArrowDown' );
		const ring = await cards
			.nth( 1 )
			.evaluate( ( card ) => getComputedStyle( card ).outlineStyle );
		expect( ring ).toBe( 'solid' );
		// And in the system's Highlight colour, as its border is: the arrow chose it as it moved the focus (the M9
		// audit's minor).
		// Polled: the arrow's pick asks the route 150 ms later (D-308), and its answer is drawn after that.
		await expect
			.poll( () =>
				cards.nth( 1 ).evaluate( ( card ) => {
					const probe = document.createElement( 'span' );
					probe.style.color = 'Highlight';
					document.body.append( probe );
					const highlight = getComputedStyle( probe ).color;
					probe.remove();
					return {
						border:
							getComputedStyle( card ).borderTopColor ===
							highlight,
						outline:
							getComputedStyle( card ).outlineColor === highlight,
					};
				} )
			)
			.toEqual( { border: true, outline: true } );
		// The board's top is a picture: its deck keeps its maple where the system would paint it the page's ground
		// (D-1301). Read with forced colours, then without, so a theme's maple is the one expected.
		const maple = async () => {
			await page.goto(
				linkTo( {
					...fullBuild(),
					step: 'grip',
				} )
			);
			const deck = page.locator(
				'.cbuild__stage .cbuild-board--top .cbuild-board__layer--deck'
			);
			await expect( deck ).toBeVisible();
			return deck.evaluate(
				( layer ) => getComputedStyle( layer ).backgroundColor
			);
		};
		const forced = await maple();
		await page.emulateMedia( { forcedColors: 'none' } );
		expect( forced, "the top's deck in forced colours" ).toBe(
			await maple()
		);
	} );

	// The measured CSS coverage's unused rules (D-1301): the total's and the chosen width's summaries draw no marker in
	// any engine, by list-style alone. WebKit from Safari 18.4 draws the marker as a list item's, and no longer reads
	// ::-webkit-details-marker, so the rules for it went.
	test( 'draws no marker beside the total or the chosen width', async ( {
		page,
	} ) => {
		await page.goto( linkTo( { step: 'deck', _width: '8in' } ) );
		for ( const summary of [
			'.cbuild-bar__total',
			'.cbuild-width__chosen',
		] ) {
			await expect( page.locator( summary ) ).toBeVisible();
			expect(
				await page.locator( summary ).evaluate( ( shown ) => {
					const own = getComputedStyle( shown );
					const box = shown.getBoundingClientRect();
					const first =
						shown.firstElementChild!.getBoundingClientRect();
					// From the summary's inline start, whichever way its text runs.
					return Math.round(
						'rtl' === own.direction
							? box.right -
									first.right -
									parseFloat( own.paddingRight ) -
									parseFloat( own.borderRightWidth )
							: first.left -
									box.left -
									parseFloat( own.paddingLeft ) -
									parseFloat( own.borderLeftWidth )
					);
				} ),
				`${ summary }'s words at its start`
			).toBe( 0 );
		}
	} );

	// The measured CSS coverage's unused rules (D-1301): a width with no deck in stock is dimmed, and so is a sold-out
	// size beside the picked wheels. The sold-out size is a switched-off control, dimmed at the builder's --cbuild-dim.
	// The width is a live button, so its words are the builder's muted colour, which keeps 4.5:1 on every theme: at
	// --cbuild-dim it was 2.19:1 on Storefront (the 1.8.0 release audit's UX-3, D-2059).
	test( 'dims a width with no deck in stock and a sold-out size of the wheels picked', async ( {
		page,
		context,
	}, info ) => {
		// The width as the language writes it: fr-ca's decimal comma, its words in English.
		const width = ( name: string ) =>
			page.getByRole( 'button', {
				name: inLocale( info.project.name, name ),
			} );
		const dim = ( shown: Locator ) =>
			shown.evaluate( ( chip ) => getComputedStyle( chip ).opacity );
		const stock = ( status: string ) =>
			runPhp(
				`$p = wc_get_product( ${ id(
					'builder-test-deck-8-25'
				) } ); $p->set_stock_status( '${ status }' ); $cbuild_index( $p );`
			);
		const wheels: Record< string, number > = {};
		try {
			stock( 'outofstock' );
			await page.goto( linkTo( { step: 'deck' } ) );
			await expect( width( '8.25″, 0 in stock' ) ).toHaveClass(
				/cbuild-chip--dimmed/
			);
			const colour = ( shown: Locator ) =>
				shown.evaluate( ( chip ) => getComputedStyle( chip ).color );
			expect(
				await dim( width( '8.25″, 0 in stock' ) ),
				'the width with none in stock is a live button, not faded'
			).toBe( '1' );
			expect(
				await colour( width( '8.25″, 0 in stock' ) ),
				'its words in the muted colour'
			).not.toBe( await colour( width( '8″, 1 in stock' ) ) );
			expect( await dim( width( '8″, 1 in stock' ) ) ).toBe( '1' );
			// On Storefront, whose text is the lightest of the themes the builder is tried on (D-380). axe runs as a
			// script in the page; with no script the colours are the stylesheet's, the same.
			if ( info.project.name !== 'no-js' ) {
				await withLook( context, { theme: 'storefront' } );
				await page.goto( linkTo( { step: 'deck' } ) );
				await expect( width( '8.25″, 0 in stock' ) ).toBeVisible();
				// Stacked, the bar sticks at the window's foot, and axe counts a target it covers in part as too small
				// wherever the page happens to stand: on webkit-tablet, Storefront's first screen ends on the widths under
				// the bar's top. They are brought into view as a shopper scrolls to them, clear of the bar by the page's
				// scroll padding, as the builder's own axe pass does (D-288, D-388, D-2072).
				await page
					.locator( '.cbuild-width__options' )
					.evaluate( ( options ) =>
						options.scrollIntoView( { block: 'nearest' } )
					);
				await axe(
					page,
					'the widths, one with no deck in stock, on Storefront',
					'.cbuild-width__options'
				);
				await context.clearCookies( { name: 'cbuild_e2e_theme' } );
			}
			stock( 'instock' );
			// One look of wheels in 52 and 54 mm, the 54 sold out.
			runPhp(
				`$a = new WC_Product_Attribute(); $a->set_name( 'diameter' ); $a->set_options( array( '52', '54' ) ); $a->set_variation( true ); $p = new WC_Product_Variable( wc_get_product_id_by_sku( 'builder-test-wheels-look' ) ); $p->set_name( 'Builder test look wheels' ); $p->set_sku( 'builder-test-wheels-look' ); $p->set_status( 'publish' ); $p->set_attributes( array( $a ) ); $p->set_category_ids( array( get_term_by( 'slug', 'builder-test-wheels', 'product_cat' )->term_id ) ); $p->save(); foreach ( array( '52' => 'instock', '54' => 'outofstock' ) as $o => $s ) { $v = new WC_Product_Variation( wc_get_product_id_by_sku( 'builder-test-wheels-look-' . $o ) ); $v->set_parent_id( $p->get_id() ); $v->set_sku( 'builder-test-wheels-look-' . $o ); $v->set_attributes( array( 'diameter' => $o ) ); $v->set_regular_price( '31' ); $v->set_stock_status( $s ); $v->update_meta_data( '_cbuild_specs', array( 'wheel_diameter' => $o . '.0000', 'set_size' => '4' ) ); $cbuild_index( $v ); } WC_Product_Variable::sync( $p->get_id() ); $cbuild_index( wc_get_product( $p->get_id() ) );`
			);
			for ( const size of [ '52', '54' ] ) {
				wheels[ size ] = Number(
					wp(
						`post list --post_type=product_variation --meta_key=_sku --meta_value=builder-test-wheels-look-${ size } --format=ids`
					)
				);
			}
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					trucks: id( 'builder-test-trucks-139' ),
					wheels: wheels[ '52' ] ?? 0,
					step: 'wheels',
				} )
			);
			const sizes = page.getByRole( 'group', {
				name: 'Size for Builder test look wheels',
			} );
			await expect(
				sizes.getByRole( 'radio', { name: '54 mm, sold out' } )
			).toBeDisabled();
			const chip = ( size: string ) =>
				sizes.locator(
					`input[value="${ wheels[ size ] }"] + .cbuild-chip`
				);
			// The stylesheet's own dimming, read from the page, not a second copy of its number (ALL-J2-18).
			const dimmed = await page.evaluate( () =>
				getComputedStyle(
					document.querySelector( '.cbuild' ) ?? document.body
				)
					.getPropertyValue( '--cbuild-dim' )
					.trim()
			);
			expect( Number( dimmed ), '--cbuild-dim' ).toBeLessThan( 1 );
			expect(
				Number( await dim( chip( '54' ) ) ),
				'the sold-out size'
			).toBeCloseTo( Number( dimmed ), 5 );
			expect( await dim( chip( '52' ) ), 'the size picked' ).toBe( '1' );
			// Where the pointer meets a size: the sold-out one says it can't be picked, the other that it can.
			const pointer = ( shown: Locator ) =>
				shown.evaluate( ( label ) => {
					label.scrollIntoView( { block: 'center' } );
					const box = label.getBoundingClientRect();
					const under = document.elementFromPoint(
						box.left + box.width / 2,
						box.top + box.height / 2
					);
					return under ? getComputedStyle( under ).cursor : '';
				} );
			expect( await pointer( chip( '54' ) ), 'the sold-out size' ).toBe(
				'not-allowed'
			);
			expect( await pointer( chip( '52' ) ), 'the size picked' ).toBe(
				'pointer'
			);
		} finally {
			stock( 'instock' );
			runPhp(
				`foreach ( array( 'builder-test-wheels-look-52', 'builder-test-wheels-look-54', 'builder-test-wheels-look' ) as $s ) { $i = wc_get_product_id_by_sku( $s ); if ( $i ) { wc_get_product( $i )->delete( true ); } }`
			);
		}
	} );
} );

// The 1.12.0 walkthrough, defect 1: at 320 px the review's middle column was 15 px wide, as the price and Change took the
// rest of the row, so "Deck" read one letter a line. Below a width the row gives the price and Change a line of their
// own under the part, and the name keeps the row.
test.describe( "The review's rows at 320 px (walkthrough 1)", () => {
	test( 'keep each part’s name readable', async ( { page } ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		await page.goto( linkTo( { ...fullBuild(), step: 'review' } ) );
		const rows = page.locator( '.cbuild-review__item' );
		await expect( rows.first() ).toBeVisible();
		const narrow = await rows.evaluateAll( ( items ) =>
			items.map( ( row ) => {
				const name = row.querySelector( '.cbuild-review__name' )!;
				const box = name.getBoundingClientRect();
				const text = document.createRange();
				text.selectNodeContents( name );
				return {
					name: name.textContent,
					width: Math.round( box.width ),
					lines: new Set(
						[ ...text.getClientRects() ].map( ( rect ) =>
							Math.round( rect.top )
						)
					).size,
				};
			} )
		);
		expect( narrow.length ).toBeGreaterThan( 5 );
		// At least 6rem, and a name of a few words on at most two lines, never a letter a line.
		expect(
			narrow.filter( ( one ) => one.width < 96 || one.lines > 2 ),
			'rows whose name is squeezed'
		).toEqual( [] );
	} );

	test( 'keep the price and Change in the row, whole, at 320 px', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		await page.goto( linkTo( { ...fullBuild(), step: 'review' } ) );
		await expect(
			page.locator( '.cbuild-review__item' ).first()
		).toBeVisible();
		const outside = await page
			.locator( '.cbuild-review__item' )
			.evaluateAll( ( items ) =>
				items.flatMap( ( row ) => {
					const own = row.getBoundingClientRect();
					return [
						'.cbuild-review__amount',
						'.cbuild-review__change',
					]
						.map( ( part ) => row.querySelector( part ) )
						.filter( ( part ) => {
							const box = part!.getBoundingClientRect();
							return (
								box.left < own.left - 0.5 ||
								box.right > own.right + 0.5
							);
						} )
						.map( ( part ) => part!.className );
				} )
			);
		expect( outside ).toEqual( [] );
	} );
} );

// The 1.12.0 walkthrough, defect 3: in French at 320 px the Next button's words broke onto two lines on the hardware and
// review steps, so the bar was 172 px on some steps and 157 on the others. One height on every step that has a pick (the
// review has no "Show the parts" line, as it lists them, and is shorter by design).
test.describe( "The bar's height at 320 px in French (walkthrough 3)", () => {
	test( 'is one across the steps', async ( { page, javaScriptEnabled } ) => {
		test.skip(
			! javaScriptEnabled,
			'The bar is the same without the script.'
		);
		await page.setExtraHTTPHeaders( {
			'x-cbuild-e2e-locale': 'fr_CA',
			'x-cbuild-e2e-translated': '1',
		} );
		await page.setViewportSize( { width: 320, height: 640 } );
		const heights: Record< string, number > = {};
		for ( const step of [
			'deck',
			'trucks',
			'wheels',
			'bearings',
			'hardware',
			'grip',
		] ) {
			await page.goto( linkTo( { ...fullBuild(), step } ) );
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			await page.evaluate( () => document.fonts.ready );
			heights[ step ] = await page
				.locator( '.cbuild-bar' )
				.evaluate( ( bar ) =>
					Math.round( bar.getBoundingClientRect().height )
				);
		}
		expect(
			new Set( Object.values( heights ) ).size,
			`the bar's height on each step: ${ JSON.stringify( heights ) }`
		).toBe( 1 );
	} );
} );
