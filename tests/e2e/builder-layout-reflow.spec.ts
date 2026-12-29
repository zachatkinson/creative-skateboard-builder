/**
 * The builder's layout: the stage and the bar at small sizes, reflow, zoom and the text spacing a page takes, and the review's rows and the bar's height at 320 px.
 */
import type { Page } from '@playwright/test';
import { fullBuild } from './support/builds';
import { test, expect } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	startFromStreet,
} from './support/builder';
import { overflows, threeSteps } from './support/builder-layout';
import { shelf } from './support/shelf';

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
		javaScriptEnabled,
	} ) => {
		await page.setViewportSize( { width: 320, height: 180 } );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		// The cards are laid out for good before Tab: the builder drawn whole (marked ready where the script runs, its end
		// read where it does not, D-3786) and its fonts loaded. A card moved by a late font or the first render after the
		// browser scrolled it into view read 26 px seen on CI's WebKit (run 50640220134).
		await expect(
			page.locator(
				false === javaScriptEnabled
					? '.cbuild:has(.cbuild__end)'
					: '.cbuild[data-ready]'
			)
		).toHaveCount( 1 );
		await page.evaluate( () => document.fonts.ready );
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

	test( 'reflows at 320 CSS pixels with nothing scrolling sideways', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		await page.goto( fixture().page );
		expect( await overflows( page ) ).toEqual( [] );
		await startFromStreet( page ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		expect( await overflows( page ) ).toEqual( [] );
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
		await startFromStreet( page ).click();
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

/** What the bar and its Next measure at one step. */
type BarSeen = {
	sideways: number;
	wider: number;
	clipped: boolean;
	outside: boolean;
	height: number;
};

/** The text each walk reads the bar in: the reader's default, twice its size (WCAG 1.4.4) and WCAG 1.4.12's spacing. */
const TEXT = [ 'default', '200 % text', '1.4.12 spacing' ] as const;

/**
 * The bar at 320 px on each step that has a pick: what the page and the bar's Next measure there, in each of `TEXT`,
 * on one load of the step (the text is changed in place, then put back).
 *
 * @param page   The page.
 * @param french Whether the walk is in French (fr_CA), whose Next is the longest.
 */
async function barAtEachStep( page: Page, french = true ) {
	if ( french ) {
		await page.setExtraHTTPHeaders( {
			'x-cbuild-e2e-locale': 'fr_CA',
			'x-cbuild-e2e-translated': '1',
		} );
	}
	await page.setViewportSize( { width: 320, height: 640 } );
	const seen: Record< string, Record< string, BarSeen > > = {};
	for ( const step of [
		'deck',
		'trucks',
		'wheels',
		'bearings',
		'hardware',
		'grip',
	] ) {
		await page.goto( linkTo( { ...fullBuild(), step } ) );
		await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount( 1 );
		await page.evaluate( () => document.fonts.ready );
		seen[ step ] = await page.evaluate( ( texts ) => {
			const measure = () => {
				const bar = document.querySelector( '.cbuild-bar' )!;
				const next = document.querySelector( '.cbuild-bar__next' )!;
				const box = bar.getBoundingClientRect();
				const own = next.getBoundingClientRect();
				const root = document.documentElement;
				return {
					sideways: root.scrollWidth - root.clientWidth,
					// How far the bar reaches past the screen's edges.
					wider: Math.round(
						Math.max( 0, box.right - root.clientWidth, -box.left )
					),
					clipped:
						next.scrollWidth > next.clientWidth ||
						next.scrollHeight > next.clientHeight,
					outside:
						own.right > box.right + 0.5 ||
						own.left < box.left - 0.5,
					height: Math.round( box.height ),
				};
			};
			// Twice the root's own size, as a reader's text setting sets it, whatever the theme starts from.
			const base = parseFloat(
				getComputedStyle( document.documentElement ).fontSize
			);
			const css: Record< string, string > = {
				default: '',
				'200 % text': `html { font-size: ${ base * 2 }px !important; }`,
				'1.4.12 spacing':
					'.cbuild * { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; } .cbuild p { margin-block-end: 2em !important; }',
			};
			const style = document.createElement( 'style' );
			document.head.append( style );
			const out: Record< string, ReturnType< typeof measure > > = {};
			for ( const text of texts ) {
				style.textContent = css[ text ] ?? '';
				out[ text ] = measure();
			}
			style.remove();
			return out;
		}, TEXT );
	}
	return seen;
}

/**
 * The bar's height on each step, in one of `TEXT`.
 *
 * @param seen What `barAtEachStep` measured.
 * @param text The text.
 */
function heights(
	seen: Record< string, Record< string, BarSeen > >,
	text: string
) {
	return new Set( Object.values( seen ).map( ( s ) => s[ text ]?.height ) );
}

// The 1.12.0 walkthrough, defect 3: in French at 320 px the Next button's words broke onto two lines on the hardware and
// review steps, so the bar was 172 px on some steps and 157 on the others. One height on every step that has a pick (the
// review has no "Show the parts" line, as it lists them, and is shorter by design).
test.describe( "The bar's height at 320 px in French (walkthrough 3)", () => {
	test( 'is one across the steps', async ( { page, javaScriptEnabled } ) => {
		test.skip(
			! javaScriptEnabled,
			'The bar is the same without the script.'
		);
		const seen = await barAtEachStep( page );
		expect(
			heights( seen, 'default' ).size,
			`the bar's height on each step: ${ JSON.stringify( seen ) }`
		).toBe( 1 );
	} );
} );

// The M22 diff audit's A11Y-1: Next is a flex button, where text-overflow does nothing, and its row is as wide as its
// words' one line, so "Suivant : Récapitulatif" at 320 px ran past the bar's edge or was cut on both sides. Next wraps
// and keeps two lines of room instead (D-3751). The 1.12.0 audit's N-1: at the bar's narrow width Next may be narrower
// than a word, so the walk also takes the text at 200 % and with WCAG 1.4.12's spacing, in English and in French, and
// the bar keeps one height across the steps in each.
test.describe( 'Next at 320 px (A11Y-1, N-1)', () => {
	for ( const french of [ true, false ] ) {
		test( `loses no words and leaves the page no wider, in ${
			french ? 'French' : 'English'
		}, at 200 % text and with 1.4.12's spacing`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				'The bar is the same without the script.'
			);
			const seen = await barAtEachStep( page, french );
			for ( const [ step, texts ] of Object.entries( seen ) ) {
				for ( const [ text, found ] of Object.entries( texts ) ) {
					const where = `${ step }, ${ text }`;
					expect(
						found.wider,
						`${ where }: the bar is wider than the screen`
					).toBe( 0 );
					// At twice the text, Twenty Twenty-Five's header row (nowrap) is wider than the screen: the theme's.
					if ( '200 % text' !== text ) {
						expect(
							found.sideways,
							`${ where }: the page scrolls sideways`
						).toBe( 0 );
					}
					expect(
						found.clipped,
						`${ where }: Next's words are clipped`
					).toBe( false );
					expect(
						found.outside,
						`${ where }: Next is outside the bar`
					).toBe( false );
				}
			}
			// One height at the reader's size and with the spacing (D-3751). At twice the text Next's words take a third
			// line where Back shares its row and not on the first step, which has no Back: holding one height there would
			// keep three lines of room at every size (D-3781).
			for ( const text of [ 'default', '1.4.12 spacing' ] ) {
				expect(
					heights( seen, text ).size,
					`${ text }: the bar's height on each step: ${ JSON.stringify(
						seen
					) }`
				).toBe( 1 );
			}
		} );
	}
} );

/**
 * In the page, at twice the root's text size, as a reader's text setting sets it, the parts list open: each box of the
 * builder's past the screen's edges (D-3783), each word laid over more than one line though a line of the builder holds
 * it (#404), and each two lines of words drawn over each other (#404: "Changer" over the review's price). What is read
 * and not shown is left out.
 *
 * @param at Where, for the message.
 */
async function largeText( at: string ): Promise< {
	outside: string[];
	broken: string[];
	over: string[];
} > {
	const root = document.documentElement;
	const style = document.createElement( 'style' );
	style.textContent = `html { font-size: ${
		2 * parseFloat( getComputedStyle( root ).fontSize )
	}px !important; }`;
	document.head.append( style );
	const parts =
		document.querySelector< HTMLDetailsElement >( '.cbuild-bar__parts' );
	if ( parts ) {
		parts.open = true;
	}
	// The sizes the script keeps are written the frame after a change: two frames, and they are in.
	await new Promise( ( done ) =>
		requestAnimationFrame( () => requestAnimationFrame( done ) )
	);
	const width = root.clientWidth;
	const builder = document.querySelector( '.cbuild' )!;
	// The widest line a word's box can ever hold, the content box of the panel, the stage or the bar it is in: a word
	// wider breaks wherever it is, as a long link does.
	const line = ( one: Element ): number => {
		const box =
			one.closest( '.cbuild__body, .cbuild__stage, .cbuild-bar' ) ??
			builder;
		const padded = getComputedStyle( box );
		return (
			box.clientWidth -
			parseFloat( padded.paddingLeft ) -
			parseFloat( padded.paddingRight )
		);
	};
	// What sticks over the page, or lies over it, is drawn over the words under it as the page scrolls, by design: a
	// word is compared with the words of its own layer, that sticky or fixed box's or the page's, so the bar's words
	// are still read against each other (TJS-12).
	const layerOf = ( one: Element ): Element | null => {
		for (
			let up: Element | null = one;
			up && up !== builder;
			up = up.parentElement
		) {
			if (
				[ 'sticky', 'fixed' ].includes(
					getComputedStyle( up ).position
				)
			) {
				return up;
			}
		}
		return null;
	};
	// What is read and not shown is clipped to nothing (%cbuild-hidden), and its words with it: Firefox gives the
	// picture's hidden caption's spans their one line's width, 2,500 px, inside the 1 px box that clips them (CI run
	// 50571423547).
	const unshown = ( one: Element ): boolean => {
		for (
			let up: Element | null = one;
			up && up !== builder;
			up = up.parentElement
		) {
			if (
				up.getBoundingClientRect().width <= 1 &&
				'visible' !== getComputedStyle( up ).overflowX
			) {
				return true;
			}
		}
		return false;
	};
	const said = ( one: Element ) =>
		`${ at }: ${ one.className || one.tagName } "${ (
			one.textContent ?? ''
		)
			.trim()
			.slice( 0, 30 ) }"`;
	const outside = [ ...builder.querySelectorAll( '*' ) ]
		.filter( ( one ) => {
			const box = one.getBoundingClientRect();
			return (
				box.width > 1 &&
				( box.right > width + 0.5 || box.left < -0.5 ) &&
				! unshown( one )
			);
		} )
		.map(
			( one ) =>
				`${ said( one ) } ${ Math.round(
					one.getBoundingClientRect().left
				) } to ${ Math.round( one.getBoundingClientRect().right ) }`
		);
	// What a box that scrolls or clips (the parts list, at most 60vh, scrolls) leaves past its edges is not drawn: a
	// word is read as far as the boxes around it show it, and not at all where they show none of it.
	const shownOf = ( one: Element, box: DOMRect ): DOMRect | null => {
		let { left, top, right, bottom } = box;
		for (
			let up: Element | null = one.parentElement;
			up && up !== builder;
			up = up.parentElement
		) {
			const flow = getComputedStyle( up );
			if (
				'visible' !== flow.overflowX ||
				'visible' !== flow.overflowY
			) {
				const edge = up.getBoundingClientRect();
				left = Math.max( left, edge.left );
				top = Math.max( top, edge.top );
				right = Math.min( right, edge.right );
				bottom = Math.min( bottom, edge.bottom );
			}
		}
		return right - left > 0 && bottom - top > 0
			? new DOMRect( left, top, right - left, bottom - top )
			: null;
	};
	const broken: string[] = [];
	const lines: { box: DOMRect; of: Element; layer: Element | null }[] = [];
	const walker = document.createTreeWalker( builder, NodeFilter.SHOW_TEXT );
	for ( let node = walker.nextNode(); node; node = walker.nextNode() ) {
		const of = node.parentElement!;
		if (
			// A closed disclosure's content keeps its boxes, unseen: checkVisibility() leaves it out.
			! of.checkVisibility( { visibilityProperty: true } ) ||
			unshown( of )
		) {
			continue;
		}
		for ( const word of ( node.textContent ?? '' ).matchAll( /\S+/g ) ) {
			const range = document.createRange();
			range.setStart( node, word.index );
			range.setEnd( node, word.index + word[ 0 ].length );
			const boxes = [ ...range.getClientRects() ].filter(
				( box ) => box.width > 0
			);
			const tops = new Set(
				boxes.map( ( box ) => Math.round( box.top ) )
			);
			const long = boxes.reduce( ( sum, box ) => sum + box.width, 0 );
			if ( tops.size > 1 && long <= line( of ) ) {
				broken.push( `${ at }: "${ word[ 0 ] }" in ${ said( of ) }` );
			}
			const layer = layerOf( of );
			for ( const box of boxes ) {
				const shown = shownOf( of, box );
				if ( shown ) {
					lines.push( { box: shown, of, layer } );
				}
			}
		}
	}
	// Two words of different elements, neither inside the other, drawn over each other: by more than a pixel across,
	// and by more than a fifth of the shorter's height, as a word's box is its font's, taller than a tight line, so
	// the lines of a price at a line height of 1.2 touch by a few pixels and are not drawn over each other.
	const over = new Set< string >();
	lines.forEach( ( one, at1 ) => {
		for ( const two of lines.slice( at1 + 1 ) ) {
			if (
				one.layer === two.layer &&
				one.of !== two.of &&
				! one.of.contains( two.of ) &&
				! two.of.contains( one.of ) &&
				Math.min( one.box.right, two.box.right ) -
					Math.max( one.box.left, two.box.left ) >
					1 &&
				Math.min( one.box.bottom, two.box.bottom ) -
					Math.max( one.box.top, two.box.top ) >
					Math.min( one.box.height, two.box.height ) / 5
			) {
				over.add(
					`${ said( one.of ) } over ${ said( two.of ).replace(
						`${ at }: `,
						''
					) }`
				);
			}
		}
	} );
	return { outside, broken, over: [ ...over ] };
}

// The 1.12.0 lane's finding (D-3783): at 320 px with the text at 200 %, the cards' words ran 12 px past the screen
// beside a 5rem picture, the rail's name under its pill past either edge, and the review's link field held the review
// 421 px wide (WCAG 1.4.10). On every step, the parts list open, nothing of the builder's own reaches past the screen.
// The 1.13.0 review's #404: the builder's `overflow-wrap: anywhere` let a card's or a row's column shrink to a letter,
// so 1,044 words broke inside their letters on one deck step, and the review's Change was drawn over the price. No
// word breaks inside its letters that a line of the builder holds, on every step, the deck step at a width, the review
// and the width help with its answer, and no words are drawn over each other.
test.describe( 'The builder at 320 px with the text at 200 % (D-3783, #404)', () => {
	for ( const french of [ false, true ] ) {
		test( `keeps every step's cards, the rail and the parts list inside the screen, and every word whole, in ${
			french ? 'French' : 'English'
		}`, async ( { page, javaScriptEnabled } ) => {
			test.skip(
				! javaScriptEnabled,
				'The text is doubled by a script; the styles are the same without one.'
			);
			if ( french ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
			}
			await page.setViewportSize( { width: 320, height: 640 } );
			// The width help, a height answered with the nearest width that has decks (#381).
			const help = new URL( shelf().page );
			help.searchParams.set( 'cbuild[step]', 'deck' );
			help.searchParams.set( 'cbuild[_fit]', 'height-0' );
			const pages: [ string, string ][] = [
				...[
					'deck',
					'trucks',
					'wheels',
					'bearings',
					'hardware',
					'grip',
					'review',
				].map( ( step ): [ string, string ] => [
					step,
					linkTo( { ...fullBuild(), step } ),
				] ),
				[ 'deck at 8″', linkTo( { step: 'deck', _width: '8in' } ) ],
				[ 'width help', help.toString() ],
			];
			const found = { outside: [], broken: [], over: [] } as Awaited<
				ReturnType< typeof largeText >
			>;
			for ( const [ at, link ] of pages ) {
				await page.goto( link );
				await expect(
					page.locator( '.cbuild[data-ready]' )
				).toHaveCount( 1 );
				await page.evaluate( () => document.fonts.ready );
				const seen = await page.evaluate( largeText, at );
				found.outside.push( ...seen.outside );
				found.broken.push( ...seen.broken );
				found.over.push( ...seen.over );
			}
			expect( found.outside, 'past the screen at 320 px' ).toEqual( [] );
			expect(
				found.broken,
				`${ found.broken.length } words broken inside their letters`
			).toEqual( [] );
			expect( found.over, 'words drawn over words' ).toEqual( [] );
		} );
	}
} );
