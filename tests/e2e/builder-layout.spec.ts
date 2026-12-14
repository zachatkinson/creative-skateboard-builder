import { axe } from './support/axe';
import { STREET, fullBuild } from './support/builds';
import { wp } from './support/cli';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { now as pageNow } from './support/held';
import { withLook } from './support/look';
import { shiftsOf, recordShifts, shiftTotal } from './support/shifts';
import { STATE } from './support/state';
import {
	test,
	expect,
	gotoAsServed,
	inLocale,
	Page,
	type Locator,
	SITE,
} from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	pickDeck,
	settled,
	isRoute,
	runPhp,
	cardSwitches,
} from './support/builder';

/**
 * The builder's layout and styles: its stylesheet's states, the board's size on a desktop, the brand chips, compact
 * and side-by-side cards, the phone bar and its sizes. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12,
 * D-3439).
 */

// #98 (F13), to the mockup of 18 November: on a desktop the brand chips sit in one row under the search, the brands
// with the most decks first, and "N more" at the end opens the rest in place with focus on the first new chip. Phones
// keep the Filters fold (D-279), and without the script every chip shows. The shelf kit's four brands fit in one row
// at 1280 px, so the test widens each chip until they don't: the store measures the row as the page lays it out.
test.describe( 'The brand chips in one row', () => {
	const shelfAt = (): string => {
		const url = new URL( fixture().shelf.page );
		url.searchParams.set( 'cbuild[_width]', '8.25in' );
		return url.toString();
	};

	test( 'shows what fits beside N more, which opens the rest by the keyboard with focus on the first new chip', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		test.skip(
			info.project.name.endsWith( '-phone' ),
			'A phone keeps the Filters fold; the phone part is below.'
		);
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( shelfAt() );
		const group = page.locator( '.cbuild-chips__group' ).first();
		const chips = group.locator( '.cbuild-chips__chip' );
		const more = group.locator( '.cbuild-chips__more' );
		await expect( chips ).toHaveCount( 4 );
		if ( ! javaScriptEnabled ) {
			// Nothing hidden that the script would have to show.
			for ( const chip of await chips.all() ) {
				await expect( chip ).toBeVisible();
			}
			await expect( more ).toBeHidden();
			return;
		}
		await page.locator( '.cbuild[data-ready]' ).waitFor();
		// Chips small enough that all four fit in the row, whatever the panel's width: no N more.
		const small = await page.addStyleTag( {
			content:
				'.cbuild .cbuild-chips__group:first-of-type .cbuild-chip { min-inline-size: 0; padding-inline: 0.25em; font-size: 0.625rem; }',
		} );
		for ( const chip of await chips.all() ) {
			await expect( chip ).toBeVisible();
		}
		await expect( more ).toBeHidden();
		await small.evaluate( ( style ) => ( style as Element ).remove() );

		// Each chip at least 12rem wide: some fit beside the button, never all. 15rem left none beside "N more brands".
		await page.addStyleTag( {
			content:
				'.cbuild .cbuild-chips__group:first-of-type .cbuild-chip { min-inline-size: 12rem; }',
		} );
		await expect( more ).toBeVisible();
		await expect( more ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( more ).toHaveAttribute(
			'aria-controls',
			( await group
				.locator( '.cbuild-chips__options' )
				.getAttribute( 'id' ) ) ?? ''
		);
		const shown = await chips.evaluateAll(
			( all ) =>
				all.filter(
					( chip ) => 'hidden' !== getComputedStyle( chip ).visibility
				).length
		);
		expect( shown ).toBeGreaterThan( 0 );
		expect( shown ).toBeLessThan( 4 );
		await expect( more ).toHaveText( new RegExp( `^${ 4 - shown }\\D` ) );
		// One row: every chip shown and the button share a line.
		const tops = await group
			.locator( '.cbuild-chips__chip, .cbuild-chips__more' )
			.evaluateAll( ( all ) =>
				all
					.filter(
						( node ) =>
							'hidden' !== getComputedStyle( node ).visibility
					)
					.map( ( node ) =>
						Math.round( node.getBoundingClientRect().top )
					)
			);
		expect( new Set( tops ).size ).toBe( 1 );
		// The chips past the row are out of the tab order: Tab from the last shown chip reaches the button. Safari
		// tabs to no button unless the shopper asks it to, so there the button is focused as a shopper would reach it.
		await chips
			.nth( shown - 1 )
			.locator( 'input' )
			.focus();
		if ( info.project.name.startsWith( 'webkit' ) ) {
			await more.focus();
		} else {
			await page.keyboard.press( 'Tab' );
		}
		await expect( more ).toBeFocused();

		await page.keyboard.press( 'Enter' );
		await expect( more ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( chips.nth( shown ).locator( 'input' ) ).toBeFocused();
		for ( const chip of await chips.all() ) {
			await expect( chip ).toBeVisible();
		}
		// Show fewer, in the shopper's language.
		await expect( more ).not.toHaveText( /^\d/ );
		await axe( page, 'the brand chips opened', '.cbuild-chips' );

		// A chip chosen past the row stays in view once the rest fold again.
		await page.keyboard.press( 'Space' );
		await expect( chips.nth( shown ).locator( 'input' ) ).toBeChecked();
		await expect( chips.nth( shown ).locator( 'input' ) ).toBeFocused();
		await more.click();
		await expect( more ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( chips.nth( shown ) ).toBeVisible();
	} );

	/**
	 * Wait until the stylesheet's own timer for a page whose script never came has run out: its animation named `name`,
	 * of no length after its 4 s delay, finished. A fixed 4.5 s stood here (TEST-3, D-3201), which a loaded machine's
	 * late first paint could outrun.
	 *
	 * @param page The page.
	 * @param name The animation's name.
	 */
	const lifted = ( page: Page, name: string ) =>
		page.waitForFunction(
			( named ) => {
				const runs = document
					.getAnimations()
					.filter(
						( one ) =>
							( one as CSSAnimation ).animationName === named
					);
				return (
					runs.length > 0 &&
					runs.every( ( one ) => 'finished' === one.playState )
				);
			},
			name,
			{ timeout: 15_000 }
		);

	// The interim audit of M11: a page that will run the script clips the row to one line until the store folds it. If
	// the script never comes (a blocker, a policy, an error), the clip is lifted after a while, so no brand is cut off
	// and no focusable chip is out of sight.
	test( 'shows every brand if the script never comes', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		test.skip(
			! javaScriptEnabled || info.project.name.endsWith( '-phone' ),
			'Only a desktop with the script clips the row.'
		);
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.route(
			( url ) => url.href.startsWith( shelfAt().split( '?' )[ 0 ]! ),
			async ( route ) => {
				const response = await route.fetch();
				const body = ( await response.text() ).replace(
					'</head>',
					'<style>.cbuild .cbuild-chips__group:first-of-type .cbuild-chip { min-inline-size: 15rem; }</style></head>'
				);
				await route.fulfill( { response, body } );
			}
		);
		await page.route( /\/build\/builder\/view\.js/, ( route ) =>
			route.abort()
		);
		// As the server sends it: the fixture's goto waits for the ready mark the store never sets here.
		await gotoAsServed( page, shelfAt(), { waitUntil: 'load' } );
		const chips = page
			.locator( '.cbuild-chips__group' )
			.first()
			.locator( '.cbuild-chips__chip' );
		expect( await chips.count() ).toBeGreaterThan( 3 );
		// Once the clip's 4 s are up, each chip scrolled to is seen: one cut off by the clip stays out of sight.
		await lifted( page, 'cbuild-unclip' );
		for ( const chip of await chips.all() ) {
			await chip.scrollIntoViewIfNeeded();
			await expect( chip ).toBeInViewport();
		}
	} );

	// #107: the no-script submits (the search's Go, the chips' and the sort's Apply) were shown until the store hid them
	// as it hydrated, and the step's cards moved up by their height. A page that will run the script hides them from
	// the first paint; if the script never comes, they come back, so the form still sends.
	test( 'moves no card as the store hydrates, and keeps the submits for a page whose script never comes', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		test.skip(
			! javaScriptEnabled || info.project.name.endsWith( '-phone' ),
			'Only a page with the script hides the submits; a phone folds the chips behind Filters.'
		);
		await page.setViewportSize( { width: 1280, height: 2000 } );
		await page.route( /\/build\/builder\/view\.js/, async ( route ) => {
			await new Promise( ( done ) => setTimeout( done, 1000 ) );
			await route.continue();
		} );
		await page.addInitScript( () => {
			document.addEventListener( 'DOMContentLoaded', () => {
				( window as unknown as { first?: number | undefined } ).first =
					document
						.querySelector( '.cbuild-cards' )
						?.getBoundingClientRect().top;
			} );
		} );
		await page.goto( shelfAt() );
		await page.locator( '.cbuild[data-ready]' ).waitFor();
		const cards = await page.evaluate( () => ( {
			first: ( window as unknown as { first?: number | undefined } )
				.first,
			ready: document
				.querySelector( '.cbuild-cards' )
				?.getBoundingClientRect().top,
		} ) );
		expect(
			cards.first,
			'the cards are in the first layout'
		).toBeGreaterThan( 0 );
		expect(
			cards.ready,
			'the cards stay where the first layout put them'
		).toBe( cards.first );

		await page.unrouteAll( { behavior: 'ignoreErrors' } );
		await page.route( /\/build\/builder\/view\.js/, ( route ) =>
			route.abort()
		);
		await gotoAsServed( page, shelfAt(), { waitUntil: 'load' } );
		await lifted( page, 'cbuild-submit-back' );
		await expect(
			page.locator( '.cbuild-chips__apply' ),
			'Apply is back for a page whose script never came'
		).toBeVisible();
		await expect( page.locator( '.cbuild-search__go' ) ).toBeVisible();
	} );

	test( 'keeps the row one line from the first paint, so folding it moves nothing under it', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		test.skip(
			! javaScriptEnabled || info.project.name.endsWith( '-phone' ),
			'Only a desktop with the script folds the row.'
		);
		await page.setViewportSize( { width: 1280, height: 900 } );
		// Chips a third of the row wide from the first paint, so the row the server sends wraps and the script folds it.
		// The style goes in the page's own head, so the row wraps from the first paint, before any script runs.
		await page.route(
			( url ) => url.href.startsWith( shelfAt().split( '?' )[ 0 ]! ),
			async ( route ) => {
				const response = await route.fetch();
				const body = ( await response.text() ).replace(
					'</head>',
					'<style>.cbuild .cbuild-chips__group:first-of-type .cbuild-chip { min-inline-size: 12rem; }</style></head>'
				);
				await route.fulfill( { response, body } );
			}
		);
		// The builder's script held back a second, as on a slow phone or network, so the page the server sent is
		// painted before the store folds the row: a fast local site would hydrate before its first paint and hide a shift.
		await page.route( /\/build\/builder\/view\.js/, async ( route ) => {
			await new Promise( ( done ) => setTimeout( done, 1000 ) );
			await route.continue();
		} );
		// The row's height as the page the server sent is laid out, before the store runs.
		await page.addInitScript( () => {
			document.addEventListener( 'DOMContentLoaded', () => {
				( window as unknown as { first?: number | undefined } ).first =
					document
						.querySelector( '.cbuild-chips__options--row' )
						?.getBoundingClientRect().height;
			} );
		} );
		await page.goto( shelfAt() );
		await page.locator( '.cbuild[data-ready]' ).waitFor();
		const group = page.locator( '.cbuild-chips__group' ).first();
		await expect( group.locator( '.cbuild-chips__more' ) ).toBeVisible();
		const heights = await page.evaluate( () => ( {
			first: ( window as unknown as { first?: number | undefined } )
				.first,
			folded: document
				.querySelector( '.cbuild-chips__options--row' )
				?.getBoundingClientRect().height,
		} ) );
		expect(
			heights.first,
			'the row is in the first layout'
		).toBeGreaterThan( 0 );
		expect(
			heights.first,
			'the row keeps its height as the store folds it, so nothing under it moves'
		).toBe( heights.folded );
	} );

	test( 'keeps the chips behind Filters on a phone, every brand there and no N more', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The fold is the script’s.' );
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( shelfAt() );
		await page.locator( '.cbuild[data-ready]' ).waitFor();
		const group = page.locator( '.cbuild-chips__group' ).first();
		await page.locator( '.cbuild-chips__toggle' ).click();
		for ( const chip of await group
			.locator( '.cbuild-chips__chip' )
			.all() ) {
			await expect( chip ).toBeVisible();
		}
		await expect( group.locator( '.cbuild-chips__more' ) ).toBeHidden();
	} );
} );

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
		for ( const width of [ 320, 390, 430 ] ) {
			await page.setViewportSize( { width, height: 844 } );
			for ( const picks of builds ) {
				await page.goto( linkTo( picks ) );
				await expect( heading( page ) ).toBeVisible();
				const at = `${ width } px, step ${ picks.step }`;
				const drawn = await rail();
				expect( drawn.scrolls, `${ at }: the rail scrolls` ).toBe(
					false
				);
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
			for ( const width of [ 320, 390, 430 ] ) {
				await page.setViewportSize( { width, height: 844 } );
				for ( const picks of builds ) {
					await page.goto( linkTo( picks ) );
					await expect( heading( page ) ).toBeVisible();
					const at = `${ width } px, step ${ picks.step }`;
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
										getComputedStyle( nav )
											.borderBottomWidth
									),
								rows: new Set(
									pills.map( ( box ) =>
										Math.round( box.top )
									)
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
					expect(
						drawn.name,
						`${ at }: the name shows`
					).not.toBeNull();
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
		const small = () =>
			page.locator( '.cbuild' ).evaluate( ( root ) => {
				const found: string[] = [];
				for ( const node of root.querySelectorAll< HTMLElement >(
					// "Back to the shop" and "Sign in to save this build" too (#86), and every link the builder draws on its
					// own line: a part that does not fit, See why, Back, the error summary's (the 1.7.0 audit's UX-12).
					'button, select, input[type="search"], summary, .cbuild-chip, .cbuild-progress__link, .cbuild-card__page, .cbuild__back, .cbuild-save__sign-in a, .cbuild-hidden__name, .cbuild-found__why, .cbuild-step__back, .cbuild-errors a, .cbuild-swap, .cbuild-guide__skip'
				) ) {
					const box = node.getBoundingClientRect();
					if (
						box.width > 0 &&
						( box.width < 44 || box.height < 44 )
					) {
						found.push(
							`${ node.className || node.tagName } ${ Math.round( box.width ) }x${ Math.round( box.height ) }`
						);
					}
				}
				return found;
			} );
		for ( const link of [
			linkTo( { step: 'deck' } ),
			linkTo( { step: 'deck', _width: '8in' } ),
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} ),
		] ) {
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
		for ( const link of [
			linkTo( { step: 'deck' } ),
			linkTo( { step: 'deck', _width: '8in' } ),
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} ),
		] ) {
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

test.describe( 'The phone bar', () => {
	const PHONE = { width: 390, height: 700 };

	// The prototype's footer: the same bar holds the total on a phone and under the panel on a desktop, and the
	// summary's sidebar is gone (D-271).
	test( 'holds the total on a phone and on a desktop, with no summary beside it', async ( {
		page,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( fixture().page );
		const bar = page.locator( '.cbuild-bar' );
		await expect( bar ).toBeVisible();
		await expect( page.locator( '.cbuild-summary' ) ).toHaveCount( 0 );
		// Cowork's review, minor 18: the disclosure says what it does, open and shut.
		const summary = bar.locator( 'summary' );
		await expect( summary ).toHaveText( /Show the parts$/, {
			useInnerText: true,
		} );
		await summary.click();
		await expect( summary ).toHaveText( /Hide the parts$/, {
			useInnerText: true,
		} );
		await summary.click();
		await page.setViewportSize( { width: 1280, height: 800 } );
		await expect( bar ).toBeVisible();
		await expect( bar.locator( '.cbuild-bar__amount' ) ).toBeVisible();
		// Zach's call on the comparison with the prototype: the sum is labelled "Total" above it, as the prototype's is.
		// A screen reader hears the total once, in its own words, so the label is not read.
		const label = bar.locator( '.cbuild-bar__label' );
		await expect( label ).toHaveText( 'Total' );
		await expect( label ).toHaveAttribute( 'aria-hidden', 'true' );
		const above = await label.boundingBox();
		const amount = await bar.locator( '.cbuild-bar__amount' ).boundingBox();
		expect(
			above && amount && above.y + above.height <= amount.y + 1,
			'the label above the sum'
		).toBe( true );
	} );

	// Claude in Cowork's recheck, N6: at 412 pixels under Kadence, "Show the parts" broke over two lines beside the
	// total, and the theme's marker for a disclosure showed beside it. Under the total, whole, it also leaves the bar
	// as high whatever the total is, so Next stays where it was as a pick widens it.
	for ( const theme of [ 'storefront', 'kadence', 'twentytwentyfive' ] ) {
		test( `says "Show the parts" whole under the total on ${ theme }, with no marker, and keeps its height`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 412, height: 900 } );
			await page.goto( fixture().page );
			const bar = page.locator( '.cbuild-bar' );
			const total = bar.locator( 'summary' );
			await expect( total ).toBeVisible();
			const read = () =>
				total.evaluate( ( summary ) => {
					const more = summary.querySelector(
						'.cbuild-bar__more--show'
					)!;
					// The amount's own text, inside the shown part, which holds the estimate's line under it (D-230).
					const sum = summary.querySelector(
						'.cbuild-bar__amount > :first-child'
					)!;
					const estimate = summary.querySelector< HTMLElement >(
						'.cbuild-bar__estimate'
					)!;
					return {
						shown: sum.getClientRects().length,
						estimate: estimate.getBoundingClientRect().height,
						said:
							! estimate.hidden &&
							'visible' ===
								getComputedStyle( estimate ).visibility,
						display: getComputedStyle( summary ).display,
						lines: more.getClientRects().length,
						under:
							more.getBoundingClientRect().top >=
							sum.getBoundingClientRect().bottom - 1,
						height: Math.round(
							summary
								.closest( '.cbuild-bar' )!
								.getBoundingClientRect().height
						),
					};
				} );
			const before = await read();
			expect( before.display, 'no list item, so no marker' ).not.toBe(
				'list-item'
			);
			expect( before.lines, '"Show the parts" on one line' ).toBe( 1 );
			expect( before.under, 'under the total' ).toBe( true );
			// Without JavaScript a pick changes the total with the next page, which draws the bar afresh.
			if ( ! javaScriptEnabled ) {
				return;
			}
			// The auditor's M12 minor 7: axe on the bar of a blank build and of a started one (D-374).
			await axe(
				page,
				`the bar of a blank build on ${ theme }`,
				'.cbuild-bar'
			);
			await pickDeck( page, '8.0' );
			await settled( page );
			await expect( total ).not.toContainText( '$15.00' );
			const after = await read();
			// Beside the board's picture "Total:" broke the line on CI's fonts, and the bar grew under the thumb
			// (D-207): the amount alone is shown.
			expect( after.shown, 'the amount on one line' ).toBe( 1 );
			// The deck brings the estimate, a line of its own under the amount (F2, D-230). A blank build can have none,
			// so it keeps no line for one, which would take a row of decks from the first view (F24; D-374). The deck's
			// press keeps the line, so the estimate an answer brings late moves nothing (F20, #118; D-356): the bar grows
			// by that line alone, and a wider total never grows it.
			expect( before.said, 'no estimate on a blank build' ).toBe( false );
			expect( before.estimate, 'and no line kept for one' ).toBe( 0 );
			expect( after.said, 'the estimate, once a deck is picked' ).toBe(
				true
			);
			expect(
				Math.abs( after.height - before.height - after.estimate ),
				"the bar grows by the estimate's line alone"
			).toBeLessThanOrEqual( 1 );
			await axe(
				page,
				`the bar of a started build on ${ theme }`,
				'.cbuild-bar'
			);
			await total.evaluate( ( summary ) => {
				(
					summary.querySelector(
						'.cbuild-bar__estimate'
					) as HTMLElement
				 ).style.display = 'none';
			} );
			// With its line taken out as well, the bar is the blank build's: a wider total adds nothing.
			expect(
				Math.abs( ( await read() ).height - before.height ),
				'as high with a wider total, the estimate aside'
			).toBeLessThanOrEqual( 1 );
		} );

		test( `keeps its words readable on ${ theme }'s dark colours, and its open parts list too`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"axe runs as a script in the page; the bar's colours are its stylesheet's, the same with JavaScript."
			);
			// The e2e theme mu-plugin answers these for this request alone (D-162).
			await withLook( context, { theme, scheme: 'dark' } );
			await page.setViewportSize( PHONE );
			await page.goto( fixture().page );
			const bar = page.locator( '.cbuild-bar' );
			await expect( bar ).toBeVisible();
			await axe(
				page,
				`the phone bar on ${ theme }, dark`,
				'.cbuild-bar'
			);
			await bar.locator( 'summary' ).click();
			await axe(
				page,
				`the phone bar's parts list on ${ theme }, dark`,
				'.cbuild-bar'
			);
		} );
	}

	for ( const theme of [ 'storefront', 'kadence', 'twentytwentyfive' ] ) {
		test( `stays at the foot of the screen on ${ theme }, with nothing of the theme's over it`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js' && theme === 'storefront',
				"Storefront's hidden overflow is undone by the builder's script; without it the bar stays at the builder's end (D-163)."
			);
			await withLook( context, { theme } );
			await page.setViewportSize( PHONE );
			await page.goto( fixture().page );
			await expect( page.locator( '.cbuild-bar' ) ).toBeVisible();
			// Halfway down the builder, with the builder above and below the screen.
			await page.locator( '.cbuild' ).evaluate( ( root ) => {
				const box = root.getBoundingClientRect();
				window.scrollTo(
					0,
					window.scrollY + box.top + box.height / 2 - innerHeight / 2
				);
			} );
			await expect
				.poll( () =>
					page.locator( '.cbuild-bar' ).evaluate( ( bar ) => {
						const box = bar.getBoundingClientRect();
						const onScreen =
							box.top >= 0 && box.bottom <= innerHeight + 1;
						const points = [ 0.25, 0.5, 0.75 ].flatMap( ( x ) =>
							[ 0.2, 0.8 ].map( ( y ) =>
								document.elementFromPoint(
									box.left + box.width * x,
									box.top + box.height * y
								)
							)
						);
						return {
							onScreen,
							covered: points.filter(
								( node ) => ! node || ! bar.contains( node )
							).length,
						};
					} )
				)
				.toEqual( { onScreen: true, covered: 0 } );
		} );
	}

	// The auditor's M10 review, 1 (WCAG 2.4.11): on a phone the stage sticks at the top of the screen, and a control
	// that takes focus going back up the step, or the heading Next moves focus to, is never behind it.
	// At a phone's width and a tablet's, where the stage sticks on top too (the spec reviewer's M10 S7).
	for ( const [ width, height ] of [
		[ 390, 700 ],
		[ 820, 1180 ],
	] as const ) {
		test( `keeps the control in focus clear of the stage on top at ${ width } by ${ height }, going back up the step and after Next`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await page.setViewportSize( { width, height } );
			await page.goto( linkTo( { _width: '8in' } ) );
			await expect(
				page.locator( '.cbuild-card' ).first()
			).toBeVisible();
			const seen = () =>
				page.evaluate( () => {
					const focused = document.body.ownerDocument.activeElement;
					if ( ! ( focused instanceof HTMLElement ) ) {
						return 'nothing in focus';
					}
					const box = focused.getBoundingClientRect();
					const at = document.elementFromPoint(
						box.left + Math.min( box.width / 2, 20 ),
						box.top + Math.min( box.height / 2, 10 )
					);
					if ( at?.closest( '.cbuild__stage' ) ) {
						return 'behind the stage';
					}
					if (
						at?.closest( '.cbuild-bar' ) &&
						! focused.closest( '.cbuild-bar' )
					) {
						return 'under the bar';
					}
					return 'clear';
				} );
			await page.evaluate( () =>
				window.scrollTo( 0, document.documentElement.scrollHeight )
			);
			await page
				.locator( '.cbuild-cards input[type="radio"]' )
				.last()
				.focus();
			for ( let back = 0; back < 6; back++ ) {
				await page.keyboard.press( 'Shift+Tab' );
				expect( await seen(), `after ${ back + 1 } Shift+Tab` ).toBe(
					'clear'
				);
			}
			if ( ! javaScriptEnabled ) {
				return;
			}
			await page.locator( '.cbuild-card' ).first().click();
			await settled( page );
			await page.evaluate( () =>
				window.scrollTo( 0, document.documentElement.scrollHeight )
			);
			await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
			await expect( heading( page ) ).toBeFocused();
			expect( await seen(), "the next step's heading" ).toBe( 'clear' );
		} );
	}

	// COH-D-8 (the 1.9.0 release audit; D-2355): without the script, a theme's taller stage, set on the builder as
	// HOOKS.md says, keeps focus clear of it too. The page's root can't read what is set on the builder, so each control
	// keeps its own margin from the stage (WCAG 2.4.11).
	test( "keeps the control in focus clear of a theme's taller stage without the script", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false !== javaScriptEnabled,
			'With the script the stage is measured where it is drawn.'
		);
		await page.setViewportSize( { width: 390, height: 700 } );
		// A deck picked, so the stage holds a picture and sticks on top (a bare stage scrolls with the page).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				step: 'trucks',
				_width: '8in',
			} )
		);
		// Added by hand: addStyleTag waits for a load event that a page without JavaScript never sends.
		await page.evaluate( () => {
			const style = document.createElement( 'style' );
			style.textContent = '.cbuild { --cbuild-stage-height: 55svh; }';
			document.head.append( style );
		} );
		await expect( page.locator( '.cbuild-card' ).first() ).toBeVisible();
		await expect( page.locator( '.cbuild__stage' ) ).toHaveCSS(
			'position',
			'sticky'
		);
		await page.evaluate( () =>
			window.scrollTo( 0, document.documentElement.scrollHeight )
		);
		await page
			.locator( '.cbuild-cards input[type="radio"]' )
			.last()
			.focus();
		for ( let back = 0; back < 6; back++ ) {
			await page.keyboard.press( 'Shift+Tab' );
			const behind = await page.evaluate( () => {
				const focused = document.body.ownerDocument.activeElement;
				if ( ! ( focused instanceof HTMLElement ) ) {
					return 'nothing in focus';
				}
				if ( focused.closest( '.cbuild__stage' ) ) {
					return 'clear';
				}
				const box = focused.getBoundingClientRect();
				const at = document.elementFromPoint(
					box.left + Math.min( box.width / 2, 20 ),
					box.top + Math.min( box.height / 2, 10 )
				);
				return at?.closest( '.cbuild__stage' )
					? 'behind the stage'
					: 'clear';
			} );
			expect( behind, `after ${ back + 1 } Shift+Tab` ).toBe( 'clear' );
		}
	} );

	test( 'opens the parts list above itself, and its button moves the build on', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( linkTo( { _width: '8in' } ) );
		const bar = page.locator( '.cbuild-bar' );
		await page.locator( '.cbuild-card' ).first().click();
		// The shopper opens the list on the page the pick's answer drew, as `settled()` says: a tap pressed as the
		// answer scrolled the page under the bar was lost in WebKit (CI run 43554697648). The two tests after this
		// one hold the list open across the answer.
		if ( javaScriptEnabled ) {
			await settled( page );
		}
		await bar.locator( 'summary' ).click();
		const lines = bar.locator( '.cbuild-bar__lines' );
		await expect( lines ).toBeVisible();
		const [ list, own ] = await Promise.all( [
			lines.boundingBox(),
			bar.boundingBox(),
		] );
		// Compared in sixtieths of a pixel, the unit Firefox lays out in: with the estimate the bar's top falls on a
		// fraction, and Firefox gave the sum 599.8333740 against 599.8333129 for one and the same line (CI run
		// 44264444652, D-234).
		const sixtieths = ( px: number ) => Math.round( px * 60 );
		expect( sixtieths( list!.y + list!.height ) ).toBeLessThanOrEqual(
			sixtieths( own!.y + 1 )
		);
		// With JavaScript the store moves the step without a page load, and without it the form is sent.
		await bar.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
	} );

	test( 'keeps the parts list open when a pick is answered after it opens', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Without JavaScript a pick is answered by a page load.'
		);
		await page.setViewportSize( PHONE );
		let release = (): void => {};
		const held = new Promise< void >( ( done ) => ( release = done ) );
		await page.route( STATE, async ( route ) => {
			await held;
			// A request the store has given up on, as the one asked ahead for Next once a pick is made, is gone.
			await route.continue().catch( () => undefined );
		} );
		await page.goto( linkTo( { _width: '8in' } ) );
		const bar = page.locator( '.cbuild-bar' );
		// Listened for first: a press asks at once (D-308), so the request leaves with the click.
		const asked = page.waitForRequest( STATE );
		await page.locator( '.cbuild-card' ).first().click();
		await asked;
		await bar.locator( 'summary' ).click();
		const lines = bar.locator( '.cbuild-bar__lines' );
		await expect( lines ).toBeVisible();
		const reply = page.waitForResponse( STATE );
		release();
		await reply;
		await settled( page );
		await expect( lines ).toBeVisible();
	} );

	test( 'opens the parts list on a press held while a pick is answered', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Without JavaScript a pick is answered by a page load.'
		);
		await page.setViewportSize( PHONE );
		let release = (): void => {};
		const held = new Promise< void >( ( done ) => ( release = done ) );
		await page.route( STATE, async ( route ) => {
			await held;
			// A request the store has given up on, as the one asked ahead for Next once a pick is made, is gone.
			await route.continue().catch( () => undefined );
		} );
		await page.goto( linkTo( { _width: '8in' } ) );
		// Listened for first: a press asks at once (D-308), so the request leaves with the click.
		const asked = page.waitForRequest( STATE );
		await page.locator( '.cbuild-card' ).first().click();
		await asked;
		const total = await page.locator( '.cbuild-bar summary' ).boundingBox();
		await page.mouse.move(
			( total?.x ?? 0 ) + ( total?.width ?? 0 ) / 2,
			( total?.y ?? 0 ) + ( total?.height ?? 0 ) / 2
		);
		await page.mouse.down();
		const reply = page.waitForResponse( STATE );
		release();
		await reply;
		await settled( page );
		await page.mouse.up();
		await expect( page.locator( '.cbuild-bar__lines' ) ).toBeVisible();
	} );

	for ( const [ name, kind ] of [
		[ 'a blank build', 'blank' ],
		// Cowork's 0.8.0 review, F2 (D-230): with the estimate the bar is taller.
		[ 'the bar giving the estimate', 'estimate' ],
		// M11 audit, finding 7 (WCAG 2.4.11): what a press of the dimmed Next says sits over the bar, and covers what is
		// under it as the bar does.
		[ 'with what the dimmed Next says shown over the bar', 'missing' ],
	] as const ) {
		test( `never covers the control in focus, ${ name }`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				'missing' === kind && ! javaScriptEnabled,
				'Without JavaScript Next is never dimmed: the form is sent.'
			);
			await page.setViewportSize( PHONE );
			const at = new URL( fixture().page );
			if ( 'estimate' === kind ) {
				at.searchParams.set(
					'cbuild[deck]',
					String( fixture().parts[ 'builder-test-deck-8-25' ] )
				);
				at.searchParams.set( 'cbuild[step]', 'trucks' );
			}
			if ( 'missing' === kind ) {
				// The decks listed, none picked, so the cards run down under the bar.
				at.searchParams.set( 'cbuild[_width]', '8in' );
			}
			await page.goto( at.toString() );
			if ( 'estimate' === kind ) {
				await expect(
					page.locator( '.cbuild-bar__estimate' )
				).toBeVisible();
			}
			const bar = page.locator( '.cbuild-bar' );
			const missing = bar.locator( '.cbuild-bar__missing' );
			if ( 'missing' === kind ) {
				await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
					'data-ready',
					''
				);
				// From the keyboard: Playwright will not click a control that says it is disabled.
				await bar.locator( '.cbuild-bar__next:visible' ).focus();
				await page.keyboard.press( 'Enter' );
				await expect( missing ).not.toBeEmpty();
			}
			await page.locator( '.cbuild__heading' ).focus();
			const covered: string[] = [];
			for ( let stop = 0; stop < 40; stop++ ) {
				await page.keyboard.press( 'Tab' );
				const seen = await page.evaluate( () => {
					const own = document.querySelector( '.cbuild-bar' );
					const focused = own?.ownerDocument
						.activeElement as HTMLElement | null;
					if (
						! focused?.closest( '.cbuild' ) ||
						! own ||
						own.contains( focused )
					) {
						return null;
					}
					const box = focused.getBoundingClientRect();
					// The bar's top, or the top of what it says over itself while it says something.
					const said = own
						.querySelector( '.cbuild-bar__missing' )
						?.getBoundingClientRect();
					const top = Math.min(
						own.getBoundingClientRect().top,
						said && said.height > 0 ? said.top : Infinity
					);
					return box.bottom > top + 1
						? `${ focused.className || focused.tagName } ${ box.bottom } > ${ top }`
						: '';
				} );
				if ( null === seen ) {
					continue;
				}
				if ( '' !== seen ) {
					covered.push( seen );
				}
			}
			expect( covered ).toEqual( [] );
			await expect( bar ).toBeVisible();
			if ( 'missing' === kind ) {
				await expect( missing, 'still said' ).not.toBeEmpty();
			}
		} );
	}

	test( "stops where the builder ends, and never covers the theme's footer", async ( {
		page,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( fixture().page );
		await page.evaluate( () =>
			window.scrollTo( 0, document.documentElement.scrollHeight )
		);
		const [ bar, root ] = await Promise.all( [
			page.locator( '.cbuild-bar' ).boundingBox(),
			page.locator( '.cbuild' ).boundingBox(),
		] );
		expect( bar!.y + bar!.height ).toBeLessThanOrEqual(
			root!.y + root!.height + 1
		);
	} );
} );

// Cowork's 1.0.0 review, F14 (#99): the deck step's cards are compact, the deck small and upright at the start from its
// layer image, cut out on the card's own ground, or its photo where it has none; then the brand, the name, the price
// and "Also in…" or "Only in…". The card keeps its reading order, its 44 px target and its focus ring; other steps keep
// theirs. Rendered by the server, so the no-js project holds it too. Six in view at 1440 by 900 is the shelf kit's
// test, which lists enough decks (shelf.spec.ts).
test.describe( 'Compact deck cards (F14)', () => {
	const card = ( page: Page, width: '8.0' | '8.25' | '8.5' ) =>
		page.locator( '.cbuild-cards > li' ).filter( {
			has: page.getByRole( 'radio', {
				name: `Choose Builder test deck ${ width }`,
			} ),
		} );

	test( "draws a deck's layer image small and upright, its photo where it has none, and keeps other steps' cards", async ( {
		page,
	} ) => {
		await page.goto( linkTo( { step: 'deck', _width: '8.5in' } ) );
		await expect( page.locator( '.cbuild-cards' ).first() ).toHaveClass(
			/cbuild-cards--compact/
		);
		const drawn = card( page, '8.5' ).locator( '.cbuild-card__photo' );
		await expect( drawn ).toHaveClass( /cbuild-card__photo--drawn/ );
		// The layer image's WebP renditions, made for the picture (D-194, D-214), offered at the card's small size.
		await expect( drawn ).toHaveAttribute( 'srcset', /\.webp \d+w/ );
		// The server's markup keeps core's `auto, ` for a lazy image (wp-includes/media.php:1267, 2165); the store's re-render has
		// the size alone. Either way the rendition is chosen for the card's small size.
		await expect( drawn ).toHaveAttribute( 'sizes', /^(auto, )?\d+px$/ );
		const shape = await drawn.evaluate( ( image ) => ( {
			width: Number( image.getAttribute( 'width' ) ),
			height: Number( image.getAttribute( 'height' ) ),
		} ) );
		expect( shape.height, 'upright' ).toBeGreaterThan( shape.width );
		await expect(
			card( page, '8.5' ).locator( '.cbuild-card__also' )
		).toHaveText( /^(Also|Only) in / );

		const box = await card( page, '8.5' ).boundingBox();
		expect( box?.height ?? 0, 'a 44 px target' ).toBeGreaterThanOrEqual(
			44
		);
		expect( box?.height ?? 999, 'compact' ).toBeLessThanOrEqual( 170 );
		// The radio is named by its part, and the rest of the card describes it, as before.
		await expect(
			card( page, '8.5' ).getByRole( 'radio' )
		).toHaveAttribute( 'aria-describedby', /-about .*-notes$/ );

		await page.goto( linkTo( { step: 'deck', _width: '8.25in' } ) );
		await expect(
			card( page, '8.25' ).locator( '.cbuild-card__photo' )
		).not.toHaveClass( /cbuild-card__photo--drawn/ );

		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( page.locator( '.cbuild-cards' ).first() ).not.toHaveClass(
			/cbuild-cards--compact/
		);
	} );

	// #130 (D-377): the deck's picture and its words are kept apart by the builder's gap, the space the cards keep, not
	// the theme's smallest step (0.5rem by default, less on some themes), at which the words read as pressed against a
	// tall deck. At least 16 px on each theme, beside a layer image (8.5″) and a photo (8.25″), and the words still
	// clear of the chosen card's tick (D-322). The rows are the shelf kit's test, which lists enough decks.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `keeps 16 px or more between the deck and its words on ${ theme }, clear of the tick`, async ( {
			page,
			context,
		}, info ) => {
			await withLook( context, { theme } );
			if ( ! info.project.name.includes( 'phone' ) ) {
				await page.setViewportSize( { width: 1440, height: 900 } );
			}
			for ( const width of [ '8.5', '8.25' ] as const ) {
				await page.goto(
					linkTo( { step: 'deck', _width: `${ width }in` } )
				);
				const item = card( page, width );
				await expect(
					item.locator( '.cbuild-card__photo' )
				).toBeVisible();
				// Chosen as the shopper's own pick paints it, so its tick is drawn; nothing is sent.
				await item
					.locator( '.cbuild-card__control' )
					.evaluate( ( radio ) => {
						( radio as HTMLInputElement ).checked = true;
					} );
				const measured = await item.evaluate( ( li ) => {
					const rtl = 'rtl' === getComputedStyle( li ).direction;
					const box = li
						.querySelector( '.cbuild-card__photo' )
						?.getBoundingClientRect();
					const words = [
						...li.querySelectorAll(
							'.cbuild-card__body > :not(.cbuild-card__photo)'
						),
					];
					const boxes = words
						.map( ( word ) => word.getBoundingClientRect() )
						.filter( ( word ) => word.width > 0 );
					const gap = box
						? Math.min(
								...boxes.map( ( word ) =>
									rtl
										? box.left - word.right
										: word.left - box.right
								)
							)
						: -1;
					// The tick where the chosen card draws it: its ::before, from the card's padding box.
					const own = li.getBoundingClientRect();
					const look = getComputedStyle( li );
					const tick = getComputedStyle( li, '::before' );
					const size = parseFloat( tick.width );
					const top =
						own.top +
						parseFloat( look.borderTopWidth ) +
						parseFloat( tick.top );
					const left = rtl
						? own.left +
							parseFloat( look.borderLeftWidth ) +
							parseFloat( tick.left )
						: own.right -
							parseFloat( look.borderRightWidth ) -
							parseFloat( tick.right ) -
							size;
					// Any line of the words under the tick.
					const range = document.createRange();
					const under = words.some( ( word ) => {
						range.selectNodeContents( word );
						return [ ...range.getClientRects() ].some(
							( line ) =>
								line.width > 0 &&
								line.left < left + size &&
								line.right > left &&
								line.top < top + size &&
								line.bottom > top
						);
					} );
					return {
						gap,
						under,
						tick: 'none' !== tick.content && size > 0,
					};
				} );
				expect(
					measured.gap,
					`${ width }: the deck and its words, 16 px apart or more`
				).toBeGreaterThanOrEqual( 15.5 );
				expect( measured.tick, `${ width }: the tick is drawn` ).toBe(
					true
				);
				expect(
					measured.under,
					`${ width }: the words clear of the tick`
				).toBe( false );
			}
		} );
	}

	test( 'rings the compact card, not the radio inside it, when the keyboard reaches it', async ( {
		page,
	}, info ) => {
		test.skip( info.project.name.includes( 'phone' ), 'a keyboard' );
		await page.goto( linkTo( { step: 'deck', _width: '8.5in' } ) );
		// A key pressed first, so the focus that follows is the keyboard's, and :focus-visible.
		await page.keyboard.press( 'Shift' );
		await card( page, '8.5' ).getByRole( 'radio' ).focus();
		const ring = await card( page, '8.5' ).evaluate(
			( item ) => getComputedStyle( item ).outlineStyle
		);
		expect( ring ).not.toBe( 'none' );
	} );
} );

/**
 * #131 (D-391): every step's cards put the part's picture beside its words, as the deck step's compact cards do, in a
 * square 5rem box, the size the square photos of trucks, wheels and bearings still show their colour at. Each step holds
 * at least as many whole cards in a screen as it did with the photo on top: measured on the three themes at 1440 by 900
 * and 390 by 844, the step's first card at the window's top and the list filled to 24 with copies of it, the bar's top
 * the screen's foot. The deck step's compact cards are as they were.
 */
test.describe( 'Cards side by side on every step (#131)', () => {
	// The step, with a part picked in each step before it.
	const at = ( step: string ): string => {
		const picks: Record< string, number > = {};
		for ( const [ slot, part ] of Object.entries( {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			wheels: id( 'builder-test-wheels-52' ),
			bearings: id( 'builder-test-bearings' ),
			hardware: id( 'builder-test-bolts-1' ),
		} ) ) {
			if ( slot === step ) {
				break;
			}
			picks[ slot ] = part;
		}
		return linkTo( { ...picks, step } );
	};
	const steps = [ 'trucks', 'wheels', 'hardware', 'grip' ] as const;

	for ( const step of steps ) {
		test( `puts the picture in a 5rem square beside the words on the ${ step } step`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				'Measured by a script in the page; the layout is the stylesheet’s, the same without one.'
			);
			await page.goto( at( step ) );
			const item = page
				.locator( '.cbuild-cards:not(.cbuild-cards--compact) > li' )
				.filter( {
					has: page.locator( '.cbuild-card__photo:visible' ),
				} )
				.first();
			await expect( item ).toBeVisible();
			const measured = await item.evaluate( ( li ) => {
				const rem = parseFloat(
					getComputedStyle( document.documentElement ).fontSize
				);
				const photo = li
					.querySelector( '.cbuild-card__photo' )
					?.getBoundingClientRect();
				const words = [
					...li.querySelectorAll(
						'.cbuild-card__body > :not(.cbuild-card__photo)'
					),
				]
					.map( ( word ) => word.getBoundingClientRect() )
					.filter( ( word ) => word.width > 0 );
				return {
					rem,
					width: photo?.width ?? 0,
					height: photo?.height ?? 0,
					// Beside: no word over the picture's column, and the first word starts within its height.
					clear: words.every(
						( word ) =>
							! photo ||
							word.left >= photo.right ||
							word.right <= photo.left
					),
					beside:
						!! photo &&
						( words[ 0 ]?.top ?? Number.POSITIVE_INFINITY ) <
							photo.bottom,
				};
			} );
			expect( measured.width, 'the picture 5rem wide' ).toBeCloseTo(
				5 * measured.rem,
				0
			);
			expect( measured.height, 'and square' ).toBeCloseTo(
				measured.width,
				0
			);
			expect( measured.clear, 'no word over the picture' ).toBe( true );
			expect( measured.beside, 'the words beside it' ).toBe( true );
			// The radio is named by its part and the rest of the card describes it, in the same order as before.
			await expect( item.getByRole( 'radio' ) ).toHaveAttribute(
				'aria-describedby',
				/-about .*-notes$/
			);
			await axe( page, `the ${ step } step's cards`, '.cbuild-step' );
		} );
	}

	/**
	 * The whole cards above the bar on each step, the step's first card at the window's top and the list filled to 24
	 * with copies of it.
	 *
	 * @param page   The page.
	 * @param byHand Whether the first card's pick and rating are hidden here, to make it plain (D-393). Without, the
	 *               card is as the server drew it, and must have neither shown (D-409).
	 */
	const countWhole = async (
		page: Page,
		byHand: boolean
	): Promise< Record< string, number > > => {
		const counted: Record< string, number > = {};
		for ( const step of [ ...steps, 'bearings' ] as const ) {
			await page.goto( at( step ) );
			await page.waitForSelector( '.cbuild[data-ready]' );
			await page.evaluate( () => document.fonts.ready );
			const list = page
				.locator( '.cbuild-cards:not(.cbuild-cards--sold-out)' )
				.first();
			if ( ! byHand ) {
				await expect(
					list.locator(
						'.cbuild-card__picked:visible, .cbuild-card__rating:visible'
					),
					`no pick or rating on the ${ step } step`
				).toHaveCount( 0 );
			}
			counted[ step ] = await list.evaluate( ( cards, hide ) => {
				const first = cards.querySelector( ':scope > li' );
				if ( hide ) {
					// A plain card: no ready build's pick and no rating (D-393).
					first
						?.querySelectorAll< HTMLElement >(
							'.cbuild-card__picked, .cbuild-card__rating'
						)
						.forEach( ( extra ) => {
							extra.hidden = true;
						} );
				}
				while (
					first &&
					cards.querySelectorAll( ':scope > li' ).length < 24
				) {
					cards.append( first.cloneNode( true ) );
				}
				first?.scrollIntoView( { block: 'start' } );
				const bar = document
					.querySelector( '.cbuild-bar:not([hidden])' )
					?.getBoundingClientRect();
				const foot =
					bar && bar.top > 0 && bar.top < innerHeight
						? bar.top
						: innerHeight;
				return [ ...cards.querySelectorAll( ':scope > li' ) ].filter(
					( item ) => {
						const box = item.getBoundingClientRect();
						return box.top >= 0 && box.bottom <= foot;
					}
				).length;
			}, byHand );
		}
		return counted;
	};

	// The step's first card at the window's top, the list filled to 24 with copies of it: the whole cards above the bar.
	// Before #131, at 1440 by 900: trucks 2, 2, 3; wheels 2, 2, 3; bearings 8, 8, 9; hardware 8, 8, 6; grip 2, 2, 3 on
	// Kadence, Twenty Twenty-Five and Storefront. At 390 by 844 each step's count is as it was (D-391). The card is
	// plain: a ready build's pick and a rating are a line more where a part has them, held by the test after (D-393).
	const held: Record<
		string,
		Record<
			'desktop' | 'phone',
			Record< ( typeof steps )[ number ] | 'bearings', number >
		>
	> = {
		kadence: {
			desktop: {
				trucks: 6,
				wheels: 6,
				bearings: 8,
				hardware: 12,
				grip: 8,
			},
			phone: { trucks: 2, wheels: 2, bearings: 3, hardware: 3, grip: 3 },
		},
		twentytwentyfive: {
			desktop: {
				trucks: 6,
				wheels: 6,
				bearings: 8,
				hardware: 10,
				grip: 6,
			},
			phone: { trucks: 2, wheels: 2, bearings: 3, hardware: 3, grip: 2 },
		},
		storefront: {
			desktop: {
				trucks: 6,
				wheels: 6,
				bearings: 9,
				hardware: 12,
				grip: 9,
			},
			phone: { trucks: 2, wheels: 2, bearings: 2, hardware: 3, grip: 2 },
		},
	};
	for ( const [ theme, sizes ] of Object.entries( held ) ) {
		test( `holds as many whole cards in a screen on every step on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				'chromium-desktop' !== info.project.name &&
					'chromium-phone' !== info.project.name,
				'A layout count, one engine at each width.'
			);
			const phone = info.project.name.includes( 'phone' );
			await withLook( context, { theme } );
			await page.setViewportSize(
				phone
					? { width: 390, height: 844 }
					: { width: 1440, height: 900 }
			);
			const counted = await countWhole( page, true );
			for ( const [ step, least ] of Object.entries(
				sizes[ phone ? 'phone' : 'desktop' ]
			) ) {
				expect(
					counted[ step ],
					`whole ${ step } cards in a screen`
				).toBeGreaterThanOrEqual( least );
			}
		} );

		// D-409: with the kit's Ready-build picks on cards and Ratings on cards off, the server draws each card plain,
		// with no line kept for either, and the step holds as many whole cards as #131's plain card does.
		test( `holds as many whole cards with the kit's picks and ratings off on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				'chromium-desktop' !== info.project.name &&
					'chromium-phone' !== info.project.name,
				'A layout count, one engine at each width.'
			);
			const phone = info.project.name.includes( 'phone' );
			await withLook( context, { theme } );
			await page.setViewportSize(
				phone
					? { width: 390, height: 844 }
					: { width: 1440, height: 900 }
			);
			cardSwitches( false, false );
			try {
				const counted = await countWhole( page, false );
				for ( const [ step, least ] of Object.entries(
					sizes[ phone ? 'phone' : 'desktop' ]
				) ) {
					expect(
						counted[ step ],
						`whole ${ step } cards in a screen, both off`
					).toBeGreaterThanOrEqual( least );
				}
			} finally {
				cardSwitches( null, null );
			}
		} );

		// A part a ready build picks and the shop rates (the trucks 139, Street's, rated 4.5): its rating sits beside
		// its price, so the card is a line taller at most, the "Picked for" line, at either width (#137, D-393).
		test( `a card with a ready build's pick and a rating is a line taller at most on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				'chromium-desktop' !== info.project.name &&
					'chromium-phone' !== info.project.name,
				'A layout measure, one engine at each width.'
			);
			await withLook( context, { theme } );
			await page.setViewportSize(
				info.project.name.includes( 'phone' )
					? { width: 390, height: 844 }
					: { width: 1440, height: 900 }
			);
			await page.goto( at( 'trucks' ) );
			await page.waitForSelector( '.cbuild[data-ready]' );
			await page.evaluate( () => document.fonts.ready );
			const card = page
				.locator( '.cbuild-cards > li' )
				.filter( { hasText: 'Picked for Street' } )
				.first();
			await expect(
				card.locator( '.cbuild-card__rating' ),
				'rated'
			).toBeVisible();
			const measured = await card.evaluate( ( item ) => {
				const picked = item.querySelector< HTMLElement >(
					'.cbuild-card__picked'
				);
				const rating = item.querySelector< HTMLElement >(
					'.cbuild-card__rating'
				);
				const price = item.querySelector( '.cbuild-card__price' );
				const rich = item.getBoundingClientRect().height;
				const line = picked ? picked.getBoundingClientRect().height : 0;
				const beside =
					!! rating &&
					!! price &&
					Math.abs(
						rating.getBoundingClientRect().top -
							price.getBoundingClientRect().top
					) < price.getBoundingClientRect().height;
				if ( picked && rating ) {
					picked.hidden = true;
					rating.hidden = true;
				}
				const plain = item.getBoundingClientRect().height;
				const gap = parseFloat(
					getComputedStyle(
						item.querySelector( '.cbuild-card__about' ) ?? item
					).rowGap
				);
				return { rich, plain, line, gap, beside };
			} );
			expect( measured.line, 'one line of small type' ).toBeLessThan(
				30
			);
			expect(
				measured.rich - measured.plain,
				'the pick and the rating add a line at most'
			).toBeLessThanOrEqual( measured.line + measured.gap + 1 );
			expect( measured.beside, 'the rating beside the price' ).toBe(
				true
			);
		} );
	}

	// Nothing moves as a picture loads: each card's picture box is set before its file comes (CLS 0).
	test( 'moves nothing as the pictures load', async ( {
		page,
		browserName,
		javaScriptEnabled,
	} ) => {
		test.skip(
			'chromium' !== browserName || ! javaScriptEnabled,
			'Layout shift entries are Chromium’s, read by a script.'
		);
		// Every file held back until the cards are in view, so they are laid out before any picture comes: a shift is
		// counted only where it is seen.
		let release = (): void => undefined;
		const gate = new Promise< void >( ( resolve ) => {
			release = resolve;
		} );
		await page.route(
			/\/wp-content\/uploads\/.*\.(png|jpe?g|webp)$/,
			async ( route ) => {
				await gate;
				await route.continue();
			}
		);
		// The step's own shifts (support/shifts.ts, D-3434): a theme's header settling as its font arrives is the theme's.
		await page.addInitScript( recordShifts, [ '.cbuild-step' ] );
		// Not the load event: it waits on the pictures above the fold, which the gate holds until after this, so on a
		// phone, where some cards are above the fold, it never came. The builder's ready mark instead, which the support's
		// goto waits for (#177, D-2212).
		await page.goto( at( 'wheels' ), { waitUntil: 'domcontentloaded' } );
		const photos = page.locator(
			'.cbuild-cards:not(.cbuild-cards--sold-out) .cbuild-card__photo:not([hidden])'
		);
		await expect( photos.first() ).toBeAttached();
		await page
			.locator( '.cbuild-cards' )
			.first()
			.evaluate( ( list ) => list.scrollIntoView( { block: 'start' } ) );
		await page.evaluate(
			() =>
				new Promise( ( resolve ) =>
					requestAnimationFrame( () =>
						requestAnimationFrame( resolve )
					)
				)
		);
		// The fonts that are loading, not document.fonts.ready: WebKit holds that until the page's load event.
		await page.evaluate( () =>
			Promise.all(
				[ ...document.fonts ]
					.filter( ( font ) => 'loading' === font.status )
					.map( ( font ) => font.loaded )
			)
		);
		// From the gate's release on, once the fonts are in, as the review's thumbnails are counted (D-424): the theme's
		// font arriving moves a rating beside its price, before any picture could load (#177, D-2212).
		const from = await pageNow( page );
		release();
		await expect
			.poll( () =>
				photos.evaluateAll( ( images ) =>
					images.every(
						( image ) =>
							( image as HTMLImageElement ).complete &&
							( image as HTMLImageElement ).naturalWidth > 0
					)
				)
			)
			.toBe( true );
		// Two frames for the last image's paint, and its shift if it made one.
		await page.evaluate(
			() =>
				new Promise( ( resolve ) =>
					requestAnimationFrame( () =>
						requestAnimationFrame( resolve )
					)
				)
		);
		const ours = await shiftsOf( page, {
			since: from,
			within: '.cbuild-step',
		} );
		const shifted = shiftTotal( ours );
		const moved = ours.flatMap( ( shift ) => shift.moved );
		expect(
			shifted,
			`the step's layout shift as the pictures load; what moved: ${ moved.join(
				'; '
			) }`
		).toBe( 0 );
	} );
} );

// #153 (D-510): on a phone, in the theme's content width, the bar's buttons took a row of their own under the total:
// on the trucks step in English on Twenty Twenty-Five and Storefront, and at the review in French on every theme, up to
// 199 px of bar. Next's and Add to cart's words now break inside the button, so the row stays beside the total: the
// stated limit is the buttons beside the total at 390 px, in English and French, on the three themes, with each
// button at least the 44 px target and no word cut.
test.describe( 'The bar on a phone (#153)', () => {
	const builds = {
		step: {
			deck: 'builder-test-deck-8-0',
			step: 'trucks',
		},
		review: { ...STREET, step: 'review' },
	};
	const places: [ string, keyof typeof builds, boolean ][] = [
		[ 'the trucks step', 'step', false ],
		[ 'the review', 'review', false ],
		[ 'the review with its delivery lines', 'review', true ],
	];
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		for ( const french of [ false, true ] ) {
			const language = french ? 'French' : 'English';
			test( `keeps Back and Next beside the total at 390 px on ${ theme } in ${ language }`, async ( {
				page,
				context,
				baseURL,
			} ) => {
				const url = baseURL || SITE;
				if ( french ) {
					await page.setExtraHTTPHeaders( {
						'x-cbuild-e2e-locale': 'fr_CA',
						'x-cbuild-e2e-translated': '1',
					} );
				}
				await page.setViewportSize( { width: 390, height: 844 } );
				for ( const [ name, where, delivery ] of places ) {
					await context.clearCookies();
					await withLook( context, {
						theme,
						...( delivery ? { delivery: '1' } : {} ),
					} );
					// On the kit's own page, in the theme's content width.
					const kit = new URL( BUILDER_KIT_PAGE, url );
					for ( const [ key, value ] of Object.entries(
						builds[ where ]
					) ) {
						kit.searchParams.set(
							`cbuild[${ key }]`,
							'step' === key ? value : String( id( value ) )
						);
					}
					await page.goto( kit.toString() );
					const bar = page.locator( '.cbuild-bar' );
					await expect( bar.locator( 'summary' ) ).toBeVisible();
					if ( delivery ) {
						await expect(
							bar.locator( '.cbuild-bar__ships' )
						).toBeVisible();
					}
					const measured = await bar.evaluate( ( shown ) => {
						const total = shown
							.querySelector( '.cbuild-bar__parts' )!
							.getBoundingClientRect();
						const buttons = [
							...shown.querySelectorAll< HTMLElement >(
								'.cbuild-bar__actions .cbuild-button'
							),
						].filter( ( button ) => button.checkVisibility() );
						// The total's own words, by their text, not their boxes: an unbroken line wider than the total's
						// column runs out of it.
						const words = [
							'.cbuild-bar__label',
							'.cbuild-bar__amount > :first-child',
							'.cbuild-bar__estimate',
							'.cbuild-bar__more--show',
						].flatMap( ( selector ) => {
							const element =
								shown.querySelector< HTMLElement >( selector );
							if ( ! element?.checkVisibility() ) {
								return [];
							}
							const range = document.createRange();
							range.selectNodeContents( element );
							return [ range.getBoundingClientRect() ];
						} );
						return {
							height: Math.round(
								shown.getBoundingClientRect().height
							),
							buttons: buttons.map( ( button ) => {
								const box = button.getBoundingClientRect();
								return {
									name: button.textContent?.trim() ?? '',
									over: words.some(
										( word ) =>
											word.left < box.right - 1 &&
											word.right > box.left + 1 &&
											word.top < box.bottom - 1 &&
											word.bottom > box.top + 1
									),
									beside:
										box.top < total.bottom - 1 &&
										box.bottom > total.top + 1 &&
										( box.left >= total.right - 1 ||
											box.right <= total.left + 1 ),
									width: box.width,
									height: box.height,
									cut:
										button.scrollWidth >
											button.clientWidth + 1 ||
										button.scrollHeight >
											button.clientHeight + 1,
									inside: box.right <= 390 && box.left >= 0,
								};
							} ),
						};
					} );
					expect(
						measured.buttons.length,
						`Back and Next on ${ name }`
					).toBe( 2 );
					for ( const button of measured.buttons ) {
						const said = `${ button.name } on ${ name }, in a bar ${ measured.height } px high`;
						expect(
							button.beside,
							`${ said }: beside the total`
						).toBe( true );
						expect( button.cut, `${ said }: no word cut` ).toBe(
							false
						);
						expect(
							button.over,
							`${ said }: clear of the total's words`
						).toBe( false );
						expect(
							button.inside,
							`${ said }: on the screen`
						).toBe( true );
						expect(
							Math.min( button.width, button.height ),
							`${ said }: the 44 px target`
						).toBeGreaterThanOrEqual( 44 );
					}
				}
			} );
		}
	}
} );

// A theme's rules that outrank the builder's own (Cowork's review of 1.2.0, F32 and F33, D-416): the hostile theme
// fixture (tests/e2e/mu-plugins/cbuild-e2e-hostile.php) prints, after every stylesheet, a row's link colour, a
// paragraph's and a heading's margins at a class and an element, and every button in its own padding and colours.
// #338 (D-3173, D-3221): the bar's and the stage's sizes are registered not to inherit, so the script's write after a
// press restyles the page's root alone, not every element under it. A theme reads them on the root; the graphic
// editor, whose room reads both, is given them where it reads them.
test.describe( "The bar's and the stage's sizes (#338)", () => {
	test( "are kept on the page's root and the graphic editor, and inherited by nothing under them", async ( {
		page,
	}, info ) => {
		test.skip(
			'no-js' === info.project.name,
			'The script keeps the sizes.'
		);
		await page.setViewportSize( { width: 390, height: 844 } );
		// The kit that offers the shopper's own graphic, so the editor is on the page to read (ALL-J2-5): on the
		// builder test kit, which offers none, the editor's half was never checked.
		await page.goto(
			linkTo(
				{ deck: id( 'builder-test-deck-8-0' ), step: 'trucks' },
				fixture().graphic.page
			)
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		const read = () =>
			page.evaluate( () => {
				const sizes = ( element: Element | null ): string[] =>
					element
						? [ '--cbuild-bar-size', '--cbuild-stage-size' ].map(
								( name ) =>
									getComputedStyle( element )
										.getPropertyValue( name )
										.trim()
							)
						: [];
				return {
					root: sizes( document.documentElement ),
					body: sizes( document.body ),
					builder: sizes( document.querySelector( '.cbuild' ) ),
					editor: sizes(
						document.querySelector( '.cbuild-graphic__editor' )
					),
				};
			} );
		// On a phone the bar sticks at the foot and the stage at the top, so both have a size on the root.
		await expect
			.poll( async () =>
				( await read() ).root.map( ( one ) => parseFloat( one ) > 0 )
			)
			.toEqual( [ true, true ] );
		const kept = await read();
		expect( kept.body, 'the body' ).toEqual( [ '0px', '0px' ] );
		expect( kept.builder, 'the builder' ).toEqual( [ '0px', '0px' ] );
		expect( kept.editor, 'the graphic editor' ).toEqual( kept.root );
	} );
} );
