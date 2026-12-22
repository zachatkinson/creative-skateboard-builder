/**
 * The builder under a theme: the accent, the radios and the primary button on a classic and a dark theme.
 */
import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import {
	groundOf,
	luminance,
	over as overlay,
	paintContrast,
	parse,
	ratio as contrastRatio,
} from './support/contrast';
import { withLook } from './support/look';
import { test, expect } from './support/test';
import { fixture, id, linkTo, pickDeck } from './support/builder';

// Cowork's review of 0.9.0, F3 (#68): on the demo's dark theme a native radio drew an unpicked card's as a white disc
// and a picked one's as a white ring, so the unpicked one looked filled in.
// A classic theme names no colour presets, so the accent is the text's colour. A fill in it once painted its words in
// the same colour as itself, and the theme's list numbers and indent showed beside the rail's own numbers.
test.describe( 'Fills in the accent on a classic theme', () => {
	for ( const [ theme, scheme ] of [
		[ 'storefront', 'light' ],
		[ 'kadence', 'dark' ],
	] as const ) {
		// Found by axe on the bar (the auditor's M12 minor 7): Storefront's text is #6d6d6d, 5.2:1 on white, and the
		// builder's muted words, the text at 72 %, were 2.95:1 (D-380).
		test( `passes axe on the blank start on ${ theme }, ${ scheme }, its muted words included`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"axe runs as a script in the page; the colours are the stylesheet's, the same with JavaScript."
			);
			await withLook( context, { theme, scheme } );
			// The colours are the same at every width. The bar sticks over the screen's foot, and whatever the screen
			// leaves under it axe reads as a covered target: "Back to the shop" under Storefront's tall header, and from
			// 1.13.0 the width guide's link under the chips (D-4000), whose 44 px row ran 20 px under the bar's total.
			// The bar's own tests hold focus clear of it (D-160). So a desktop, scrolled to the builder's end, where the
			// bar rests in its own place over nothing.
			await page.setViewportSize( { width: 1280, height: 900 } );
			await page.goto( fixture().page );
			await expect( page.locator( '.cbuild-step__lead' ) ).toBeVisible();
			await page
				.locator( '.cbuild' )
				.evaluate( ( builder ) =>
					builder.scrollIntoView( { block: 'end' } )
				);
			await axe(
				page,
				`the blank start on ${ theme }, ${ scheme }`,
				'.cbuild'
			);
		} );

		test( `the current step and a pressed width read on ${ theme }, ${ scheme }, and the rail has no list numbers`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme, scheme } );
			await page.goto( linkTo( { _width: '8in' } ) );
			// The contrast between a fill's words, as painted, and its ground (support/contrast.ts, D-3434).
			const contrast = ( selector: string ) =>
				paintContrast( page.locator( selector ).first() );
			expect(
				await contrast(
					'.cbuild-progress__step--current .cbuild-progress__label'
				),
				'the current step'
			).toBeGreaterThanOrEqual( 4.5 );
			expect(
				await contrast( '.cbuild-chip[aria-pressed="true"]' ),
				'the pressed width'
			).toBeGreaterThanOrEqual( 4.5 );

			const tiles = await page
				.locator( '.cbuild-presets__tiles' )
				.evaluate( ( element ) => {
					const own = getComputedStyle( element );
					return {
						list: own.listStyleType,
						margin: own.marginInlineStart,
						padding: own.paddingInlineStart,
					};
				} );
			// The theme's list rules leave the card alone: its unseen radio lies over the whole card, so a press anywhere
			// on it picks it (#68), and its words keep inside the card's own padding.
			// The three boxes are read in one layout: the theme's web fonts can land after the page's load, and a swap
			// between two reads moved the card under its radio by 2 px on Linux (CI run 50557364817, no-js).
			const { box, control, words } = await page
				.locator( '.cbuild-cards .cbuild-card' )
				.first()
				.evaluate( ( card ) => {
					const rect = ( element: Element | null ) => {
						if ( ! element ) {
							return null;
						}
						const { x, y, width, height } =
							element.getBoundingClientRect();
						return { x, y, width, height };
					};
					return {
						box: rect( card ),
						control: rect(
							card.querySelector( '.cbuild-card__control' )
						),
						words: rect(
							card.querySelector( '.cbuild-card__about' )
						),
					};
				} );
			expect( box ).not.toBeNull();
			expect( control ).not.toBeNull();
			expect( words ).not.toBeNull();
			if ( box && control && words ) {
				// Inside the card's border, a pixel each side.
				const edges = [
					control.x - box.x,
					control.y - box.y,
					box.x + box.width - ( control.x + control.width ),
					box.y + box.height - ( control.y + control.height ),
				];
				for ( const edge of edges ) {
					expect(
						edge,
						'the radio, over the whole card'
					).toBeGreaterThanOrEqual( 0 );
					expect(
						edge,
						'the radio, over the whole card'
					).toBeLessThanOrEqual( 2 );
				}
				expect(
					words.x,
					"the words, inside the card's padding"
				).toBeGreaterThan( box.x + 4 );
			}

			expect( tiles, 'the ready builds' ).toEqual( {
				list: 'none',
				margin: '0px',
				padding: '0px',
			} );

			const list = await page
				.locator( '.cbuild-progress__list' )
				.evaluate( ( element ) => {
					const own = getComputedStyle( element );
					const step = getComputedStyle(
						element.querySelector( 'li' ) as Element
					);
					return {
						list: own.listStyleType,
						step: step.listStyleType,
						margin: own.marginInlineStart,
					};
				} );
			expect( list ).toEqual( {
				list: 'none',
				step: 'none',
				margin: '0px',
			} );
		} );
	}
} );

test.describe( 'Radios on a dark theme whose contrast colour is dark', () => {
	test( 'an unpicked radio is a ring and a picked one has its dot, each standing out from its ground', async ( {
		page,
		context,
	} ) => {
		await withLook( context, { theme: 'kadence', scheme: 'demo-dark' } );
		await page.goto( linkTo( { _width: '8in' } ) );
		const radio = page.getByRole( 'radio', {
			name: 'Choose Builder test deck 8.0',
		} );
		// The radio's ground, its ring and its dot, each as a relative luminance laid over the ground (support/contrast.ts,
		// D-3434), and whether the dot is drawn.
		const drawn = async () => {
			const read = await radio.evaluate( ( input ) => {
				const own = getComputedStyle( input );
				const dot = getComputedStyle( input, '::before' );
				const grounds: string[] = [];
				for (
					let at: Element | null = input;
					at;
					at = at.parentElement
				) {
					grounds.push( getComputedStyle( at ).backgroundColor );
				}
				return {
					own: own.backgroundColor,
					grounds,
					ring: own.borderTopColor,
					dot: dot.backgroundColor,
					shown:
						dot.content !== 'none' &&
						dot.transform !== 'matrix(0, 0, 0, 0, 0, 0)',
				};
			} );
			const ground = groundOf( read.grounds );
			return {
				opaque: 1 === parse( read.own ).a,
				ground: luminance( ground ),
				ring: luminance( overlay( parse( read.ring ), ground ) ),
				dot: luminance( overlay( parse( read.dot ), ground ) ),
				shown: read.shown,
			};
		};
		const unpicked = await drawn();
		expect( unpicked.shown, 'no dot before a pick' ).toBe( false );
		expect( unpicked.opaque, 'a ground of its own, over any photo' ).toBe(
			true
		);
		expect(
			contrastRatio( unpicked.ring, unpicked.ground ),
			'its ring stands out from its own ground (WCAG 1.4.11)'
		).toBeGreaterThanOrEqual( 3 );
		expect(
			unpicked.ground,
			'a dark disc on a dark theme, not a white one'
		).toBeLessThan( 0.2 );
		await radio.check();
		// Read until the dot has grown in: straight after the check it is mid-transition (ALL-J2-7, D-3435).
		await expect
			.poll( async () => ( await drawn() ).shown, {
				message: 'the dot once picked',
			} )
			.toBe( true );
		await expect
			.poll(
				async () => {
					const picked = await drawn();
					return contrastRatio( picked.dot, picked.ground );
				},
				{ message: 'the dot stands out from the ground' }
			)
			.toBeGreaterThanOrEqual( 3 );
	} );
} );

// ALL-G-2 (D-2411): on the demo's dark Kadence the contrast preset is dark too (#2a2a2a on a #0b0b0b page, D-229), and
// the accent was that preset unguarded: the chosen card's border and tick, the current step, a pressed width and the
// primary button about 1.3:1 (WCAG 1.4.3, 1.4.11). The accent is the text's colour there.
test.describe( 'The accent on a dark theme whose contrast colour is dark', () => {
	test( 'passes axe with a card chosen, a width pressed and the rail in view, and the chosen card stands out', async ( {
		page,
		context,
	}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"axe runs as a script in the page; the colours are the stylesheet's, the same with JavaScript."
		);
		await withLook( context, { theme: 'kadence', scheme: 'demo-dark' } );
		await page.goto( fixture().page );
		await pickDeck( page, '8.0' );
		await expect( page.locator( '.cbuild-card--chosen' ) ).toHaveCount( 1 );
		// The widths, folded behind the chosen one once a deck is listed, opened again: the pressed one shows.
		await page.locator( '.cbuild-width__chosen' ).click();
		await expect(
			page.locator( '.cbuild-width__option[aria-pressed="true"]' )
		).toBeVisible();
		await page
			.locator( '.cbuild-progress' )
			.evaluate( ( rail ) => rail.scrollIntoView( { block: 'start' } ) );
		await axe(
			page,
			'the demo-dark builder with a card chosen and a width pressed',
			'.cbuild'
		);
		// The chosen card's border against the page, which axe does not measure (WCAG 1.4.11): the ground its parent
		// and the page paint, a see-through one mixed with what is under it (D-3434).
		const contrast = await paintContrast(
			page.locator( '.cbuild-card--chosen' ),
			{ part: 'border', from: 'parent' }
		);
		expect(
			contrast,
			"the chosen card's border on the page"
		).toBeGreaterThanOrEqual( 3 );
	} );
} );

// The release audit of 1.9.0 (D-2429): the accent's guard (D-2411) reads the words' side from `currentcolor`, and
// the primary button sets its own `color` to the colour on the accent, so on a block theme the guard took the words
// for the text and filled the button in them: white on white on Twenty Twenty-Five light, near black on near black
// on its dark scheme. axe called it 1:1 and left it for review, not as a violation, and the accent's own cases ran on
// classic themes and Kadence, whose Next is dimmed at the blank start. So the words are read here, as painted, on
// the block theme, on the classic themes whose rule for a `button` gives it their own fill and words (D-321), and on
// a shop's own accent, which the button keeps.
test.describe( 'The primary button on its own fill (D-2429)', () => {
	// The last: a block theme whose contrast preset is dark on a dark page, as the demo's Kadence's is (D-2411), and
	// which, unlike Kadence, leaves a `button` alone, so the button's own accent is the text's colour.
	for ( const [ theme, scheme, style ] of [
		[ 'twentytwentyfive', 'light', '' ],
		[ 'twentytwentyfive', 'dark', '' ],
		[ 'twentytwentyfive', 'prototype', '' ],
		[ 'storefront', 'light', '' ],
		[ 'storefront', 'dark', '' ],
		[ 'kadence', 'demo-dark', '' ],
		[
			'twentytwentyfive',
			'dark',
			'.cbuild { --wp--preset--color--contrast: #2a2a2a; color: #f4f1ea }',
		],
	] as const ) {
		test( `Next and Add to cart read on their own fill on ${ theme }, ${ scheme }${
			style ? ', its contrast preset dark' : ''
		}`, async ( { page, context }, info ) => {
			await withLook( context, { theme, scheme } );
			/**
			 * The contrast between each shown primary button's words, as painted, and its own fill (D-3434).
			 */
			const read = async () =>
				Promise.all(
					(
						await page
							.locator(
								'.cbuild-button--primary, .cbuild-step__next'
							)
							.filter( { visible: true } )
							.all()
					).map( async ( button ) => ( {
						name: ( ( await button.textContent() ) ?? '' ).trim(),
						fill: await button.evaluate(
							( element ) =>
								getComputedStyle( element ).backgroundColor
						),
						ratio: await paintContrast( button ),
					} ) )
				);
			const steps = [
				{
					deck: id( 'builder-test-deck-8-0' ),
					step: 'deck',
				},
				{
					...fullBuild( {
						wheels: 'builder-test-wheels-52',
						hardware: 'builder-test-bolts-1',
					} ),
					step: 'review',
				},
			];
			for ( const picked of steps ) {
				await page.goto( linkTo( picked ) );
				// Added by hand: a page without the script never fires the load event addStyleTag waits for.
				await page.evaluate( ( css ) => {
					const sheet = document.createElement( 'style' );
					sheet.textContent = css;
					document.head.append( sheet );
				}, style );
				const shown = await read();
				expect(
					shown.length,
					`a primary button on ${ picked.step }`
				).toBeGreaterThan( 0 );
				for ( const { name, ratio, fill } of shown ) {
					expect(
						ratio,
						`"${ name }" on its fill, ${ picked.step }`
					).toBeGreaterThanOrEqual( 4.5 );
					if ( 'prototype' === scheme ) {
						expect( fill, "the shop's own accent" ).toBe(
							'rgb(242, 230, 0)'
						);
					}
				}
				if ( info.project.name !== 'no-js' ) {
					await axe(
						page,
						`the ${ picked.step } on ${ theme }, ${ scheme }`,
						'.cbuild-bar'
					);
				}
			}
		} );
	}
} );
