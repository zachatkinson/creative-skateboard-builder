import { twoFrames } from './support/shifts';
import { fullBuild } from './support/builds';
import { fixture, linkTo } from './support/builder';
import { deckStep } from './support/graphic-editor';
import { test, expect, Page } from './support/test';

/**
 * Room at the end of every scroll box the bar covers (#382, D-3792, D-3793). The bar sticks at the foot of the
 * window at every width, on a desktop under the panel too, whose column scrolls on its own beside the stage: where the
 * builder's foot is below the window's, as on the builder's first landing, the bar is drawn over the panel's foot, and
 * the end of the step stayed under it ("Start from a ready build"'s cards, the graphic's upload form). Focus was kept
 * clear (D-160), but the content's end had no room. Each box is scrolled to its end and its last element's bottom is
 * read against the top of what covers it: the bar, or what the bar says over itself.
 */

/**
 * The widths of #382: a phone, a tablet, a laptop and the owner's desktop, each at a screen's common height; and the
 * narrowest phone the builder is laid out for, 320 px (WCAG 1.4.10 Reflow), the spec review's gap.
 */
const SCREENS = [
	{ width: 320, height: 568 },
	{ width: 390, height: 844 },
	{ width: 768, height: 1024 },
	{ width: 1280, height: 800 },
	{ width: 1600, height: 900 },
] as const;

/** The text each box is read in: the reader's default, and twice its size (WCAG 1.4.4). */
const TEXT = [ 'default', '200 % text' ] as const;

/** What one box's end was read as: the box, its last element, and how far that runs under what covers it. */
interface End {
	box: string;
	last: string;
	under: number;
}

/**
 * Each scroll box the bar covers, scrolled to its end, read. The panel, where it scrolls on its own, is read with the
 * page where its foot is at the window's foot, the most of it the bar covers while its foot is on the screen, and
 * again with the page at its end; the page is read at its end.
 *
 * @param page     The page.
 * @param scripted Whether the script runs.
 */
async function ends( page: Page, scripted: boolean ): Promise< End[] > {
	// The sizes the script keeps are written the frame after a change: two frames, and they are in. Without the script
	// the page answers no promise, and there is nothing to wait for.
	if ( scripted ) {
		await twoFrames( page );
	}
	return page.evaluate( () => {
		const bar = document.querySelector( '.cbuild-bar' )!;
		const panel = document.querySelector< HTMLElement >( '.cbuild__body' )!;
		// An element the shopper sees, in the flow: what the bar says over itself is placed out of it, and what a closed
		// disclosure holds is not drawn, though its boxes keep a size (the guided start's, last in the step from #428).
		const seen = ( element: Element ): boolean => {
			const style = getComputedStyle( element );
			return (
				element.checkVisibility() &&
				element.getBoundingClientRect().height > 0 &&
				! [ 'absolute', 'fixed' ].includes( style.position ) &&
				'hidden' !== style.visibility &&
				'0' !== style.opacity
			);
		};
		// The panel's last element seen, as deep as it goes: the last card's button, the upload's last line.
		const last = (): Element => {
			let at: Element = panel;
			let next = Array.from( at.children ).filter( seen ).pop();
			while ( next ) {
				at = next;
				next = Array.from( at.children ).filter( seen ).pop();
			}
			return at;
		};
		// The top of what covers the page's foot: the bar, or what it says over itself while it says something.
		const top = (): number =>
			Math.min(
				bar.getBoundingClientRect().top,
				...Array.from(
					bar.querySelectorAll(
						'.cbuild-bar__missing, .cbuild__limited'
					)
				)
					.map( ( line ) => line.getBoundingClientRect() )
					.filter( ( line ) => line.height > 0 )
					.map( ( line ) => line.top )
			);
		const read = ( box: string ): End => {
			const end = last();
			return {
				box,
				last: `${ end.tagName.toLowerCase() }.${ String( end.className ) }`,
				under:
					Math.round(
						( end.getBoundingClientRect().bottom - top() ) * 10
					) / 10,
			};
		};
		const scroller = document.scrollingElement!;
		const out: End[] = [];
		const own =
			'auto' === getComputedStyle( panel ).overflowY &&
			panel.scrollHeight > panel.clientHeight;
		if ( own ) {
			window.scrollTo( 0, 0 );
			panel.scrollTop = panel.scrollHeight;
			window.scrollBy(
				0,
				Math.max(
					0,
					panel.getBoundingClientRect().bottom - innerHeight
				)
			);
			panel.scrollTop = panel.scrollHeight;
			out.push( read( "the panel, its foot at the window's" ) );
		}
		scroller.scrollTop = scroller.scrollHeight;
		panel.scrollTop = panel.scrollHeight;
		out.push( read( own ? 'the panel, the page at its end' : 'the page' ) );
		return out;
	} );
}

/**
 * Each box's end, read in each of `TEXT`: the text is set in place, then put back.
 *
 * @param page     The page.
 * @param scripted Whether the script runs.
 */
async function endsInEachText(
	page: Page,
	scripted: boolean
): Promise< Record< string, End[] > > {
	const seen: Record< string, End[] > = {};
	for ( const text of TEXT ) {
		// Twice the root's own size, as a reader's text setting sets it, whatever the theme starts from.
		await page.evaluate( ( twice ) => {
			const root = document.documentElement;
			root.style.removeProperty( 'font-size' );
			if ( twice ) {
				root.style.setProperty(
					'font-size',
					`${ parseFloat( getComputedStyle( root ).fontSize ) * 2 }px`,
					'important'
				);
			}
		}, '200 % text' === text );
		seen[ text ] = await ends( page, scripted );
	}
	return seen;
}

/**
 * Expect every box's last element clear of what covers it, in every text.
 *
 * @param seen What `endsInEachText` read.
 */
function expectClear( seen: Record< string, End[] > ): void {
	const under = Object.entries( seen ).flatMap( ( [ text, read ] ) =>
		read
			.filter( ( end ) => end.under > 0.5 )
			.map(
				( end ) =>
					`${ text }, ${ end.box }: ${ end.last } ${ end.under } px under`
			)
	);
	expect( under, JSON.stringify( seen ) ).toEqual( [] );
}

/**
 * Open a page of the builder on a screen, and wait for it to be ready where the script runs.
 *
 * @param page              The page.
 * @param at                The address.
 * @param screen            The screen.
 * @param screen.width      Its width.
 * @param screen.height     Its height.
 * @param javaScriptEnabled Whether the script runs.
 */
async function open(
	page: Page,
	at: string,
	screen: { width: number; height: number },
	javaScriptEnabled: boolean
): Promise< void > {
	await page.setViewportSize( screen );
	await page.goto( at );
	if ( javaScriptEnabled ) {
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await page.evaluate( () => document.fonts.ready );
	}
}

test.describe( 'Room at the end for the bar (#382)', () => {
	for ( const screen of SCREENS ) {
		test( `leaves the deck step's end clear of the bar at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await open( page, fixture().page, screen, javaScriptEnabled );
			expectClear( await endsInEachText( page, javaScriptEnabled ) );
		} );

		test( `leaves the review's end clear of the bar at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await open(
				page,
				linkTo( { ...fullBuild(), step: 'review' } ),
				screen,
				javaScriptEnabled
			);
			expectClear( await endsInEachText( page, javaScriptEnabled ) );
		} );

		// The owner's second place: the deck that takes a graphic, picked, has the upload's form at the step's end.
		test( `leaves the graphic's upload clear of the bar at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await open( page, deckStep(), screen, javaScriptEnabled );
			await expect( page.locator( '#cbuild-graphic' ) ).toBeVisible();
			expectClear( await endsInEachText( page, javaScriptEnabled ) );
		} );
	}

	// The M23 walkthrough, W4 (D-4042): at 390 px with the page at its end, the bar lay over the picture's Underside and
	// Top, the last controls of the stage that sticks on top: the builder's foot rose to the bar's, and the stage, held
	// in the builder, stood over the bar's place. Its controls stay clear of the bar wherever the page is scrolled to.
	for ( const screen of [ SCREENS[ 1 ], SCREENS[ 3 ] ] ) {
		test( `leaves the picture's controls clear of the bar at the page's end at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				'Without the script the picture has no Underside and Top.'
			);
			await open(
				page,
				linkTo( { ...fullBuild(), step: 'review' } ),
				screen,
				true
			);
			const sides = page.locator( '.cbuild-picture__sides button' );
			await expect( sides.first() ).toBeVisible();
			const under = await page.evaluate( async () => {
				const scroller = document.scrollingElement!;
				scroller.scrollTop = scroller.scrollHeight;
				await new Promise( ( done ) =>
					requestAnimationFrame( () => requestAnimationFrame( done ) )
				);
				const bar = document
					.querySelector( '.cbuild-bar' )!
					.getBoundingClientRect();
				return Array.from(
					document.querySelectorAll< HTMLElement >(
						'.cbuild-picture__controls button'
					)
				)
					.filter( ( button ) => button.offsetHeight > 0 )
					.map( ( button ) => {
						const box = button.getBoundingClientRect();
						const across =
							box.left < bar.right && box.right > bar.left;
						return {
							button: button.textContent?.trim() ?? '',
							under: across
								? Math.round( box.bottom - bar.top )
								: 0,
						};
					} )
					.filter( ( read ) => read.under > 0 );
			} );
			expect( under ).toEqual( [] );
		} );
	}

	// The stage's room for the bar is the sticky box's alone and moves nothing in the flow (D-4055): the rail starts at
	// the stage's foot and the step at the rail's. In the builder's grid the rail's row, shorter than the room, kept
	// what it could not take back, 47 px under the rail at 768 px, which put the deck cards under a theme's header
	// below the first view (shelf-deck-cards.spec.ts, F31).
	for ( const screen of [ SCREENS[ 0 ], SCREENS[ 1 ], SCREENS[ 2 ] ] ) {
		test( `keeps the rail at the stage's foot and the step at the rail's at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await open( page, fixture().page, screen, javaScriptEnabled );
			const gaps = await page.evaluate( () => {
				const box = ( selector: string ): DOMRect =>
					document.querySelector( selector )!.getBoundingClientRect();
				const stage = box( '.cbuild__stage' );
				const rail = box( '.cbuild > .cbuild-progress' );
				const steps = box( '.cbuild-progress__list' );
				const panel = box( '.cbuild__panel' );
				// The rail's own foot: its padding and its rule under the steps, as the rail is drawn with no room.
				const style = getComputedStyle(
					document.querySelector( '.cbuild > .cbuild-progress' )!
				);
				const foot =
					parseFloat( style.paddingBlockEnd ) +
					parseFloat( style.borderBlockEndWidth );
				// Whole pixels, a fraction under nothing as nothing: Firefox's -0.2 rounds to -0.
				const px = ( value: number ): number =>
					Math.round( value ) || 0;
				return {
					railUnderStage: px( rail.top - stage.bottom ),
					stepUnderRail: px( panel.top - rail.bottom ),
					railPastSteps: px( rail.bottom - steps.bottom - foot ),
				};
			} );
			expect( gaps ).toEqual( {
				railUnderStage: 0,
				stepUnderRail: 0,
				railPastSteps: 0,
			} );
		} );
	}

	// What a press of the dimmed Next says sits over the bar, and covers what is under it as the bar does (D-383).
	for ( const screen of [ SCREENS[ 1 ], SCREENS[ 4 ] ] ) {
		test( `leaves the end clear of what the bar says over itself at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				'Without JavaScript Next is never dimmed: the form is sent.'
			);
			await open( page, linkTo( { _width: '8in' } ), screen, true );
			const missing = page.locator( '.cbuild-bar__missing' );
			// From the keyboard: Playwright will not click a control that says it is disabled.
			await page.locator( '.cbuild-bar__next:visible' ).focus();
			await page.keyboard.press( 'Enter' );
			await expect( missing ).not.toBeEmpty();
			expectClear( await endsInEachText( page, javaScriptEnabled ) );
			await expect( missing, 'still said' ).not.toBeEmpty();
		} );
	}

	// D-163: a theme's own bar fixed at the screen's foot, under the builder's, which sits above it. The theme pads its
	// page for its bar and sets the bar's offset itself, as HOOKS.md has it; with the script the builder measures it too.
	for ( const screen of [ SCREENS[ 1 ], SCREENS[ 3 ] ] ) {
		test( `leaves the end clear of the bar above a theme's bar at ${ screen.width } px`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await open( page, fixture().page, screen, javaScriptEnabled );
			// Put in by hand: addStyleTag() waits for a load event the page never sends without the script.
			await page.evaluate( () => {
				const style = document.createElement( 'style' );
				style.textContent =
					':root { --cbuild-bar-offset: 56px; } body { padding-block-end: 56px; } .theme-bar { position: fixed; inset: auto 0 0; z-index: 20; block-size: 56px; background: #000; }';
				const theirs = document.createElement( 'div' );
				theirs.className = 'theme-bar';
				document.head.append( style );
				document.body.append( theirs );
			} );
			await expect( page.locator( '.cbuild-bar' ) ).toHaveCSS(
				'bottom',
				'56px'
			);
			expectClear( await endsInEachText( page, javaScriptEnabled ) );
		} );
	}

	// At the panel's end the wheel scrolls on to the page, which brings the panel's foot up from under the bar and onto
	// the screen: held in the panel, the end of the step stayed under the bar or below the window (D-3792).
	test( "scrolls on to the page at the panel's end", async ( {
		page,
		isMobile,
	} ) => {
		test.skip( !! isMobile, 'A wheel is a desktop pointer.' );
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( fixture().page );
		const panel = page.locator( '.cbuild__body' );
		// Both scroll, the panel and the page: where either did not, "stays at its end" and "goes on to the page" read
		// nothing (TJS-26).
		expect(
			await panel.evaluate(
				( box ) => box.scrollHeight > box.clientHeight
			),
			'the panel scrolls'
		).toBe( true );
		expect(
			await page.evaluate(
				() =>
					document.documentElement.scrollHeight >
					document.documentElement.clientHeight
			),
			'the page scrolls'
		).toBe( true );
		await panel.evaluate( ( box ) => ( box.scrollTop = box.scrollHeight ) );
		const at = ( await panel.boundingBox() )!;
		await page.mouse.move( at.x + at.width / 2, at.y + at.height / 3 );
		// The panel at its end as a wheel leaves it. Its extent is the layout's, a part of a pixel (on CI's Linux
		// 818.41 px: a box 626.34 px tall): set by a script the end sits on that part, and the first wheel snaps the
		// panel to the whole pixel a wheel stops at, its end. scrollHeight and clientHeight are rounded each on its own,
		// so their difference can read a pixel past it; the end is where a wheel leaves the panel, read as it settles.
		await page.mouse.wheel( 0, 300 );
		let settled = -1;
		await expect
			.poll( async () => {
				const now = await panel.evaluate( ( box ) => box.scrollTop );
				const same = now === settled;
				settled = now;
				return same;
			} )
			.toBe( true );
		// The next wheel goes on to the page, and the panel takes none of it: no last pixel of its own first.
		await page.mouse.wheel( 0, 300 );
		await expect
			.poll( () => page.evaluate( () => window.scrollY ) )
			.toBeGreaterThan( 0 );
		expect(
			await panel.evaluate( ( box ) => box.scrollTop ),
			'the panel stays at its end'
		).toBe( settled );
	} );
} );
