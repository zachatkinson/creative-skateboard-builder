/**
 * The shelf of cards a step lists: the deck cards, compact and after a width under a theme header (F14, F31).
 */
import { builderFixture } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, Page } from './support/test';
import { Shelf, at, cards } from './support/shelf';

// Cowork's 1.0.0 review, F14 (#99): "two columns of compact cards about 134 px high … Six cards show at once at 1440
// by 900." On a phone, one column, still compact. Each card stays a 44 px target.
test.describe( 'Compact deck cards (F14)', () => {
	test( 'shows six decks at once at 1440 by 900, two to a row, and one column on a phone', async ( {
		page,
	}, info ) => {
		const phone = info.project.name.includes( 'phone' );
		if ( ! phone ) {
			await page.setViewportSize( { width: 1440, height: 900 } );
		}
		await page.goto( at() );
		await expect( cards( page ) ).toHaveCount( 30 );
		await cards( page )
			.first()
			.evaluate( ( item ) => item.scrollIntoView( { block: 'start' } ) );
		const boxes = await cards( page ).evaluateAll( ( items ) => {
			const bar = document
				.querySelector( '.cbuild-bar:not([hidden])' )
				?.getBoundingClientRect();
			// The screen's foot, or the bar's top where a bar sticks over it.
			const foot =
				bar && bar.top > 0 && bar.top < innerHeight
					? bar.top
					: innerHeight;
			return items.map( ( item ) => {
				const box = item.getBoundingClientRect();
				return {
					top: Math.round( box.top ),
					left: Math.round( box.left ),
					height: box.height,
					seen: box.top >= 0 && box.bottom <= foot,
				};
			} );
		} );
		for ( const box of boxes ) {
			expect( box.height, 'a 44 px target' ).toBeGreaterThanOrEqual( 44 );
			expect( box.height, 'about 134 px' ).toBeLessThanOrEqual( 170 );
		}
		const [ one, two, three ] = boxes;
		if ( phone ) {
			expect( two?.left, 'one column' ).toBe( one?.left );
			return;
		}
		expect( two?.top, 'two to a row' ).toBe( one?.top );
		expect( three?.left, 'and no third' ).toBe( one?.left );
		expect(
			boxes.filter( ( box ) => box.seen ).length,
			'six in view'
		).toBeGreaterThanOrEqual( 6 );
	} );

	// #130 (D-377): with the builder's gap between the deck's picture and its words, the cards keep their rows on each
	// theme: two to a row at 1440 and one on a phone. The gap itself is measured on decks with pictures (builder.spec.ts).
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `keeps two decks to a row at 1440 and one on a phone on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			const phone = info.project.name.includes( 'phone' );
			await withLook( context, { theme } );
			if ( ! phone ) {
				await page.setViewportSize( { width: 1440, height: 900 } );
			}
			await page.goto( at() );
			await expect( cards( page ) ).toHaveCount( 30 );
			const [ one, two, three ] = await cards( page ).evaluateAll(
				( items ) =>
					items.slice( 0, 3 ).map( ( item ) => {
						const box = item.getBoundingClientRect();
						return {
							top: Math.round( box.top ),
							left: Math.round( box.left ),
						};
					} )
			);
			if ( phone ) {
				expect( two?.left, 'one column' ).toBe( one?.left );
				return;
			}
			expect( two?.top, 'two to a row' ).toBe( one?.top );
			expect( three?.left, 'and no third' ).toBe( one?.left );
		} );
	}

	// Cowork's 1.1.0 review, F24 (#122): once a width is chosen, the first view at 1440 by 900 on the demo (Board size
	// Balanced) showed two cards, cut off, under the step's lead, a plugin's notice of about 70 px, the width, the
	// search, the brands and Sort. With the lead gone once a width is chosen and Sort on the brands' line, the builder
	// at the window's top shows, under a 70 px notice above the step, four whole cards on Kadence (two before) and two
	// on Twenty Twenty-Five, whose type is larger (none before). D-322's six need the page scrolled to the cards (D-360).
	for ( const [ theme, held ] of [
		[ 'twentytwentyfive', 2 ],
		[ 'kadence', 4 ],
	] as const ) {
		test( `shows ${ held } whole decks in the first view after a width at 1440 by 900, under a 70 px notice, on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				/phone|tablet/.test( info.project.name ),
				'A desktop: the stage beside the panel.'
			);
			test.skip(
				'no-js' === info.project.name,
				'Without the script every brand shows, with Apply, over several lines (D-314).'
			);
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 1440, height: 900 } );
			await page.goto( at() );
			await expect( cards( page ) ).toHaveCount( 30 );
			// Board size Balanced, the demo's: the builder's own class for it, as the Board size test sets it.
			await page
				.locator( '.cbuild' )
				.evaluate( ( root ) =>
					root.classList.add( 'cbuild--balanced' )
				);
			// A notice of another plugin's, as Mature Content's, 70 px high above the step.
			await page.locator( '.cbuild-step' ).evaluate( ( step ) => {
				const notice = document.createElement( 'div' );
				notice.style.blockSize = '70px';
				step.before( notice );
			} );
			// The builder at the window's top, as under a shop's header.
			await page
				.locator( '.cbuild' )
				.evaluate( ( builder ) =>
					builder.scrollIntoView( { block: 'start' } )
				);
			// The brands on one line with "N more" and Sort (#98). The row is laid out again for the narrower panel Balanced
			// gives it, in the frames after the class. Counted before then, the row still held the chips the wider panel had
			// room for and took two lines, and the cards were a line lower: 0 seen on Twenty Twenty-Five and 2 on Kadence
			// (#145). The count waits for the one line.
			const line = () =>
				page.evaluate( () => {
					// Each chip shown, those past the row being out of sight, "N more" and Sort: how far apart their middles are.
					const middles = [
						...document.querySelectorAll< HTMLElement >(
							'.cbuild-chips__options--row .cbuild-chips__chip, .cbuild-chips__options--row .cbuild-chips__more, .cbuild-sort'
						),
					]
						.filter( ( shown ) =>
							shown.checkVisibility( {
								visibilityProperty: true,
							} )
						)
						.map( ( shown ) => {
							const box = shown.getBoundingClientRect();
							return box.top + box.height / 2;
						} );
					// A chip and Sort at least, or there is no line to read.
					return middles.length >= 2
						? Math.max( ...middles ) - Math.min( ...middles )
						: Number.POSITIVE_INFINITY;
				} );
			await expect
				.poll( line, 'the brands, N more and Sort on one line' )
				.toBeLessThanOrEqual( 4 );
			const seen = await cards( page ).evaluateAll( ( items ) => {
				const bar = document
					.querySelector( '.cbuild-bar:not([hidden])' )
					?.getBoundingClientRect();
				const foot =
					bar && bar.top > 0 && bar.top < innerHeight
						? bar.top
						: innerHeight;
				return items.filter( ( item ) => {
					const box = item.getBoundingClientRect();
					return box.top >= 0 && box.bottom <= foot;
				} ).length;
			} );
			expect(
				seen,
				'whole cards in the first view'
			).toBeGreaterThanOrEqual( held );
			// The step's lead has done its work once the width is chosen.
			await expect( page.locator( '.cbuild-step__lead' ) ).toBeHidden();
		} );
	}
} );

// Cowork's 1.2.0 review, F31 (#148), after F24: on the demo at 1440 by 900, the theme's header puts the builder 129 px
// down, and once a width was pressed the first view held no whole deck: each card was 316 by 237 px, against 169 in
// 1.1.0, since a deck sold in seven widths listed its six others over three lines, and the stock took one more. The
// widths kit's six decks each come in seven widths, counted in stock, with names that wrap as the demo's do. A card
// stays near 1.1.0's height, and the first view under the header holds a whole one on each theme (D-399).
test.describe( 'Deck cards after a width, under a theme header (F31)', () => {
	const widths = (): Shelf =>
		( builderFixture() as { widths: Shelf } ).widths;

	/**
	 * Puts the builder `height` px below the window's top, as a theme's header above it does: the page scrolled to it, or
	 * a block that tall put before it where the page above is shorter.
	 *
	 * @param page   The page.
	 * @param height The header's height.
	 */
	const underHeader = ( page: Page, height: number ) =>
		page.locator( '.cbuild' ).evaluate( ( builder, above ) => {
			const top = builder.getBoundingClientRect().top + scrollY;
			if ( top < above ) {
				const header = document.createElement( 'div' );
				header.style.blockSize = `${ above - top }px`;
				builder.before( header );
			}
			scrollTo( 0, Math.max( 0, top - above ) );
		}, height );

	// 170 px, 1.1.0's card, where the names are set at the demo's size; Twenty Twenty-Five sets them at 22 px, and its
	// card is a name's line taller.
	for ( const [ theme, tallest ] of [
		[ 'twentytwentyfive', 190 ],
		[ 'kadence', 170 ],
		[ 'storefront', 170 ],
	] as const ) {
		test( `shows a whole deck under a 129 px header after a width is pressed, each card ${ tallest } px at most, on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			const phone = info.project.name.includes( 'phone' );
			await withLook( context, { theme } );
			if ( ! phone ) {
				await page.setViewportSize( { width: 1440, height: 900 } );
			}
			const url = new URL( widths().page );
			url.searchParams.set( 'cbuild[step]', 'deck' );
			await page.goto( url.toString() );
			// The shopper's press, as served without the script and through the store with it.
			const button = page.locator( '.cbuild-width__option', {
				has: page.locator( '.cbuild-chip__text', {
					hasText: /^8[.,]5″$/,
				} ),
			} );
			await button.click();
			await expect( cards( page ) ).toHaveCount( 6 );
			await expect( page.locator( '.cbuild[data-folded]' ) ).toHaveCount(
				0
			);
			await expect( page.locator( '.cbuild' ) ).not.toHaveAttribute(
				'aria-busy',
				'true'
			);
			// Board size Balanced, the demo's, as D-360's test sets it.
			await page
				.locator( '.cbuild' )
				.evaluate( ( root ) =>
					root.classList.add( 'cbuild--balanced' )
				);
			await underHeader( page, 129 );
			// Balanced lays the panel out again in the frames after the class; the cards are measured once they keep still.
			const measure = () =>
				cards( page ).evaluateAll( ( items ) => {
					const bar = document
						.querySelector( '.cbuild-bar:not([hidden])' )
						?.getBoundingClientRect();
					const foot =
						bar && bar.top > 0 && bar.top < innerHeight
							? bar.top
							: innerHeight;
					return items.map( ( item ) => {
						const box = item.getBoundingClientRect();
						// A name past two lines, as a long name takes in a wider fallback font (Linux's WebKit and Firefox in
						// CI, D-436), is the name's own height, not the card's: its lines past two are counted apart.
						const name =
							item.querySelector< HTMLElement >(
								'.cbuild-card__name'
							);
						let extra = 0;
						if ( name ) {
							const style = getComputedStyle( name );
							const line =
								parseFloat( style.lineHeight ) ||
								parseFloat( style.fontSize ) * 1.2;
							const lines = Math.round(
								name.getBoundingClientRect().height / line
							);
							extra = Math.max( 0, lines - 2 ) * line;
						}
						return {
							top: Math.round( box.top ),
							height: Math.round( box.height ),
							extra,
							whole: box.top >= 0 && box.bottom <= foot,
						};
					} );
				} );
			let boxes = await measure();
			await expect
				.poll( async () => {
					const before = JSON.stringify( boxes );
					boxes = await measure();
					return JSON.stringify( boxes ) === before;
				}, 'the cards laid out' )
				.toBe( true );
			// A phone's first view is the stage and the bar; its cards are held to the height alone.
			if ( ! phone ) {
				expect(
					boxes.filter( ( box ) => box.whole ).length,
					'whole decks in the first view under the header'
				).toBeGreaterThanOrEqual( 1 );
			}
			for ( const box of boxes ) {
				// A row's cards are as tall as its tallest, so a name's extra lines count for the row.
				const extra = Math.max(
					...boxes
						.filter( ( other ) => other.top === box.top )
						.map( ( other ) => other.extra )
				);
				expect(
					box.height - extra,
					`a deck card, ${ tallest } px at most, any name's lines past two apart (${ extra } px)`
				).toBeLessThanOrEqual( tallest );
			}
			// The other widths on one line: the six of seven said as a count, not listed. In French in french.spec.ts.
			await expect(
				cards( page ).first().locator( '.cbuild-card__also' )
			).toHaveText( 'Also in 6 other widths' );
		} );
	}
} );
