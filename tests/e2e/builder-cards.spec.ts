import { axe } from './support/axe';
import { now as pageNow, fetchHeld } from './support/held';
import { withLook } from './support/look';
import type { BrowserContext, TestInfo } from '@playwright/test';
import { shiftsOf, recordShifts, shiftTotal } from './support/shifts';
import { test, expect, Page, gotoAsServed, WAIT_POLLING } from './support/test';
import { fixture, id, linkTo, cardSwitches } from './support/builder';

/**
 * The step's cards: the brand chips in one row, the deck step's compact cards, and cards side by side on every step.
 * Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

// #98 (F13), to the mockup of 18 November: on a desktop the brand chips sit in one row under the search, the brands
// with the most decks first, and "N more" at the end opens the rest in place with focus on the first new chip. Phones
// keep the Filters fold (D-279), and without the script every chip shows. The shelf kit's four brands fit in one row
// at 1280 px, so the test widens each chip until they don't: the store measures the row as the page lays it out.
/**
 * The shelf's first brand chips at least `rem` wide from the first paint: the style goes in the page's own head, so
 * the row the server sends wraps before any script runs.
 *
 * @param page  The page.
 * @param shelf The shelf's address.
 * @param rem   The chips' least width, in rem.
 */
async function wideChips( page: Page, shelf: string, rem: number ) {
	await page.route(
		( url ) => url.href.startsWith( shelf.split( '?' )[ 0 ]! ),
		async ( route ) => {
			const response = await fetchHeld( route );
			if ( ! response ) {
				return;
			}
			const body = ( await response.text() ).replace(
				'</head>',
				`<style>.cbuild .cbuild-chips__group:first-of-type .cbuild-chip { min-inline-size: ${ rem }rem; }</style></head>`
			);
			await route.fulfill( { response, body } ).catch( () => null );
		}
	);
}

/**
 * The builder's script held back a second, as on a slow phone or network, so the page the server sent is painted
 * before the store runs, and one measure of it read as that page is laid out, into `window.first`.
 *
 * @param page     The page.
 * @param selector What is measured.
 * @param measure  Its top or its height.
 */
async function firstLayout(
	page: Page,
	selector: string,
	measure: 'top' | 'height'
) {
	await page.route( /\/build\/builder\/view\.js/, async ( route ) => {
		// Fixed wait: the view script is held a second so the first layout is read before it hydrates; the span is the case.
		await new Promise( ( done ) => setTimeout( done, 1000 ) );
		await route.continue();
	} );
	await page.addInitScript(
		( [ at, side ] ) => {
			document.addEventListener( 'DOMContentLoaded', () => {
				( window as unknown as { first?: number | undefined } ).first =
					document.querySelector( at )?.getBoundingClientRect()[
						side
					];
			} );
		},
		[ selector, measure ] as const
	);
}

/**
 * The theme's look at a phone's width or a desktop's, by the project.
 *
 * @param page    The page.
 * @param context Its context.
 * @param theme   The theme.
 * @param info    The test's info.
 * @return Whether it is a phone's width.
 */
async function lookAtWidth(
	page: Page,
	context: BrowserContext,
	theme: string,
	info: TestInfo
): Promise< boolean > {
	const phone = info.project.name.includes( 'phone' );
	await withLook( context, { theme } );
	await page.setViewportSize(
		phone ? { width: 390, height: 844 } : { width: 1440, height: 900 }
	);
	return phone;
}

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
			{ timeout: 15_000, polling: WAIT_POLLING }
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
		await wideChips( page, shelfAt(), 15 );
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
		await firstLayout( page, '.cbuild-cards', 'top' );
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
		await wideChips( page, shelfAt(), 12 );
		// The builder's script held back a second, as on a slow phone or network, so the page the server sent is
		// painted before the store folds the row: a fast local site would hydrate before its first paint and hide a shift.
		await firstLayout( page, '.cbuild-chips__options--row', 'height' );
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

// Cowork's 1.0.0 review, F14 (#99): the deck step's cards are compact, the deck small and upright at the start from its
// layer image, cut out on the card's own ground, or its photo where it has none; then the brand, the name, the price
// and "Also in…" or "Only in…". The card keeps its reading order, its 44 px target and its focus ring; other steps keep
// theirs. Rendered by the server, so the no-js project holds it too. Six in view at 1440 by 900 is the shelf kit's
// test, which lists enough decks (shelf-long.spec.ts).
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
			const phone = await lookAtWidth( page, context, theme, info );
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
			const phone = await lookAtWidth( page, context, theme, info );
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
