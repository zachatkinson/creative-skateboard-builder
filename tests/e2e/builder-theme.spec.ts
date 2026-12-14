import { axe } from './support/axe';
import { holdState } from './support/state';
import { fullBuild } from './support/builds';
import {
	contrastOf,
	groundOf,
	groundSaid,
	luminance,
	over as overlay,
	paintContrast,
	paintOf,
	parse,
	ratio as contrastRatio,
} from './support/contrast';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { now as pageNow } from './support/held';
import { tab } from './support/keys';
import { withLook } from './support/look';
import { clearBuilds, saveBuilds } from './support/saved-builds';
import { shiftsOf, recordShifts, shiftTotal } from './support/shifts';
import {
	test,
	expect,
	answered,
	Page,
	type Locator,
	SITE,
} from './support/test';
import { type BrowserContext } from '@playwright/test';
import {
	fixture,
	id,
	linkTo,
	next,
	choose,
	pickDeck,
	isRoute,
	runPhp,
	saver,
	customer,
} from './support/builder';

/**
 * The builder on a shop's theme: the accent, dark themes' radios and accent, the primary button, the dimmed Next, a
 * theme's own rules, the full-width builder, the start button on a theme, and a hostile theme. Split from
 * builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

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
			// The colours are the same at every width. The bar sticks over the screen's foot, and whatever the first
			// screen leaves under it, "Back to the shop" under Storefront's tall header, axe reads as a covered target;
			// the bar's own tests hold focus clear of it (D-160). So a desktop, scrolled to the panel's head.
			await page.setViewportSize( { width: 1280, height: 900 } );
			await page.goto( fixture().page );
			await expect( page.locator( '.cbuild-step__lead' ) ).toBeVisible();
			await page
				.locator( '.cbuild__back' )
				.evaluate( ( link ) =>
					link.scrollIntoView( { block: 'center' } )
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
			const card = page.locator( '.cbuild-cards .cbuild-card' ).first();
			const box = await card.boundingBox();
			const control = await card
				.locator( '.cbuild-card__control' )
				.boundingBox();
			const words = await card
				.locator( '.cbuild-card__about' )
				.boundingBox();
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

// Milestone 11's walkthrough (#100, F15): on Kadence the step's Next had aria-disabled and was never dimmed, since the
// theme's rule for every `button` outweighed the dimmed look at no weight; Storefront's did too. Pressed, Next keeps
// focus, and on a desktop the pointer is over it, so the look must hold under a theme's `button:focus` and
// `button:hover` as well. The look is D-310's: the builder's muted words and border on its surface.
test.describe( 'The dimmed Next on a theme (#100)', () => {
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `is dimmed on ${ theme } at rest, focused and under the pointer, and lit by a pick`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				'Next is dimmed by the script alone (D-310).'
			);
			await withLook( context, { theme } );
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			const button = page
				.locator( '.cbuild-bar__next' )
				.filter( { visible: true } );
			await expect( button ).toHaveAttribute( 'aria-disabled', 'true' );
			/**
			 * The button's colours, and the dimmed look's as the builder's tokens give them in the bar.
			 */
			const look = () =>
				button.evaluate( ( dim ) => {
					const token = document.createElement( 'span' );
					token.style.cssText =
						'background-color: var(--cbuild-surface); color: var(--cbuild-muted); border: 1px solid var(--cbuild-muted)';
					dim.parentElement?.append( token );
					const want = getComputedStyle( token );
					const own = getComputedStyle( dim );
					const both = {
						shown: [
							own.backgroundColor,
							own.color,
							own.borderTopColor,
						].join( ' | ' ),
						dimmed: [
							want.backgroundColor,
							want.color,
							want.borderTopColor,
						].join( ' | ' ),
					};
					token.remove();
					return both;
				} );
			// A theme's button may ease between its colours (Kadence's does), so the look is read once it has settled.
			const dimmed = () =>
				look().then( ( { shown, dimmed: want } ) =>
					shown === want ? 'dimmed' : `${ shown }, not ${ want }`
				);
			await page.mouse.move( 0, 0 );
			await expect.poll( dimmed, 'at rest' ).toBe( 'dimmed' );

			await button.focus();
			await page.keyboard.press( 'Enter' );
			await expect( page.locator( '.cbuild-bar__missing' ) ).toHaveText(
				'Choose your trucks first.'
			);
			await expect( button ).toBeFocused();
			await expect
				.poll( dimmed, 'focused after a press' )
				.toBe( 'dimmed' );

			if ( ! info.project.name.endsWith( '-phone' ) ) {
				await button.hover( { force: true } );
				await expect
					.poll( dimmed, 'under the pointer' )
					.toBe( 'dimmed' );
			}

			await choose( page, 'Builder test trucks 139' );
			await expect( button ).toHaveAttribute( 'aria-disabled', 'false' );
			await expect
				.poll( dimmed, 'lit once the step has a pick' )
				.not.toBe( 'dimmed' );
		} );

		// Milestone 11's walkthrough: on a phone the words a press says sat over the bar's own, and the estimate read
		// "Complete from about $29" under them. They cover none of the bar's words, and none is cut.
		test( `says what is missing clear of the bar's words on a phone on ${ theme }`, async ( {
			page,
			context,
			baseURL,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				'Next is dimmed by the script alone (D-310).'
			);
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 390, height: 844 } );
			// On the kit's own page, in the theme's content width, where Back and Next take a row under the total.
			const kit = new URL( BUILDER_KIT_PAGE, baseURL || SITE );
			kit.searchParams.set(
				'cbuild[deck]',
				String( id( 'builder-test-deck-8-0' ) )
			);
			kit.searchParams.set( 'cbuild[step]', 'trucks' );
			await page.goto( kit.toString() );
			const bar = page.locator( '.cbuild-bar' );
			await expect(
				bar.locator( '.cbuild-bar__estimate' )
			).toBeVisible();
			const button = bar
				.locator( '.cbuild-bar__next' )
				.filter( { visible: true } );
			await expect( button ).toHaveAttribute( 'aria-disabled', 'true' );
			// A dimmed Next is aria-disabled, which Playwright's click() waits on as disabled; a shopper can tap it.
			await button.click( { force: true } );
			await expect( bar.locator( '.cbuild-bar__missing' ) ).toHaveText(
				'Choose your trucks first.'
			);
			const crossed = await bar.evaluate( ( shown ) => {
				const said = shown
					.querySelector( '.cbuild-bar__missing' )
					?.getBoundingClientRect();
				if ( ! said ) {
					return [ 'no message' ];
				}
				const words = [
					'.cbuild-bar__label',
					'.cbuild-bar__amount > :first-child',
					'.cbuild-bar__estimate',
					'.cbuild-bar__more--show',
					'.cbuild-bar__back',
					'.cbuild-bar__next:not([hidden])',
				];
				return words.flatMap( ( selector ) => {
					const box = shown
						.querySelector( selector )
						?.getBoundingClientRect();
					if ( ! box || box.width === 0 ) {
						return [];
					}
					const across =
						Math.min( box.right, said.right ) -
						Math.max( box.left, said.left );
					const down =
						Math.min( box.bottom, said.bottom ) -
						Math.max( box.top, said.top );
					return across > 0.5 && down > 0.5
						? [
								`${ selector } by ${ Math.round(
									across
								) } by ${ Math.round( down ) }`,
							]
						: [];
				} );
			} );
			expect( crossed, "the bar's words the message covers" ).toEqual(
				[]
			);
			const estimate = await bar
				.locator( '.cbuild-bar__estimate' )
				.evaluate( ( shown ) => ( {
					scroll: shown.scrollWidth,
					client: shown.clientWidth,
				} ) );
			expect( estimate.scroll, 'the estimate whole' ).toBeLessThanOrEqual(
				estimate.client
			);
			const said = ( await bar
				.locator( '.cbuild-bar__missing' )
				.boundingBox() )!;
			expect( said.x, 'on the screen' ).toBeGreaterThanOrEqual( 0 );
			expect( said.x + said.width ).toBeLessThanOrEqual( 390 );
		} );
	}
} );

// Cowork's 1.0.0 review, F11 (#96): a theme's plain rules for a fieldset, a button and a heading outranked the
// builder's resets, which sat at no weight inside :where(). On Kadence the fieldsets were boxed and padded, Filters
// and Show the top took the theme's button fill, Filters showed on a desktop, and the step's heading had 60 px above
// it. Storefront boxes and pads a fieldset too. Twenty Twenty-Five, which styles none of them, must look as it did.
test.describe( "A theme's own fieldset, button and heading rules (#96)", () => {
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `leave the builder's fieldsets, plain buttons and step heading as the builder draws them on ${ theme }`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 1280, height: 900 } );
			// The deck step with a width picked: the width line, the brand chips and the step's cards, each a fieldset.
			await page.goto( linkTo( { _width: '8in' } ) );
			await expect(
				page.locator( '.cbuild-step__fieldset' )
			).toBeVisible();
			// Each shown fieldset, by its class, with any border, padding or margin a theme gave it. The sizes and the
			// filters' groups keep the small space the builder puts above them.
			const boxed = await page
				.locator( '.cbuild fieldset' )
				.evaluateAll( ( sets ) =>
					sets
						.filter( ( set ) => set.getClientRects().length > 0 )
						.flatMap( ( set ) => {
							const own = getComputedStyle( set );
							const spaced = ! set.matches(
								'.cbuild-sizes, .cbuild-filters__group'
							);
							const wrong = [
								[ 'border', own.borderTopWidth ],
								[ 'border', own.borderInlineStartWidth ],
								[ 'padding', own.paddingTop ],
								[ 'padding', own.paddingInlineStart ],
								[ 'padding', own.paddingInlineEnd ],
								[ 'margin', own.marginInlineStart ],
								...( spaced
									? [
											[ 'margin', own.marginTop ],
											[ 'margin', own.marginBottom ],
										]
									: [] ),
							].filter( ( [ , value ] ) => value !== '0px' );
							return wrong.map(
								( [ what, value ] ) =>
									`${ set.className } ${ what } ${ value }`
							);
						} )
				);
			expect( boxed, 'no fieldset boxed, padded or spaced' ).toEqual(
				[]
			);
			// The step's heading, under Back to the shop, with no theme margin round it.
			const title = page.locator( '.cbuild__heading' );
			await expect( title ).toHaveCSS( 'margin-top', '0px' );
			await expect( title ).toHaveCSS( 'margin-bottom', '0px' );
			// Filters, which only a phone needs: the chips are open beside it from 48rem.
			await expect(
				page.locator( '.cbuild-chips__toggle' )
			).toBeHidden();
			// Without the script the board is never turned, so there is no Show the top to look at.
			if ( test.info().project.name === 'no-js' ) {
				return;
			}
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			// The side not shown: a plain button (F28, #128).
			const turn = page
				.locator( '.cbuild__stage .cbuild-picture__sides' )
				.getByRole( 'button', { name: 'Top', exact: true } );
			await expect( turn ).toBeVisible();
			// The picture is a grid whatever the theme's rule for a figure (Storefront's normalize sets every figure to a
			// block), so the button keeps its row under the board and nothing of the board lies over it.
			await expect(
				page.locator( '.cbuild__stage .cbuild-picture' )
			).toHaveCSS( 'display', 'grid' );
			expect(
				await turn.evaluate( ( button ) => {
					button.scrollIntoView( { block: 'center' } );
					const box = button.getBoundingClientRect();
					const top = document.elementFromPoint(
						box.x + box.width / 2,
						box.y + box.height / 2
					);
					return button.contains( top )
						? 'the button'
						: top?.outerHTML.slice( 0, 120 );
				} ),
				"what is on top of the button's middle"
			).toBe( 'the button' );
			// A plain button is drawn second to the step's one action: no fill and no shadow of the theme's, at rest or
			// under the pointer, whose rule on Kadence outweighs a single class.
			for ( const state of [ 'at rest', 'under the pointer' ] ) {
				if ( state === 'under the pointer' ) {
					await turn.hover();
				}
				await expect( turn, state ).toHaveCSS(
					'background-color',
					'rgba(0, 0, 0, 0)'
				);
				await expect( turn, state ).toHaveCSS( 'box-shadow', 'none' );
				// The builder's inline-flex, made a flex box by its row: not the theme's inline-block.
				await expect( turn, state ).toHaveCSS( 'display', /flex$/ );
			}
			// What the builder hides stays hidden, whatever the theme's `display` for a button.
			expect(
				await page
					.locator( '.cbuild button[hidden]' )
					.evaluateAll(
						( hidden ) =>
							hidden.filter(
								( button ) => button.getClientRects().length > 0
							).length
					),
				'no hidden button shown'
			).toBe( 0 );
		} );
	}

	test( 'leave Filters a plain button on a phone, on kadence', async ( {
		page,
		context,
	} ) => {
		test.skip(
			test.info().project.name === 'no-js',
			'Filters is the script’s: without it the chips are open.'
		);
		await withLook( context, { theme: 'kadence' } );
		await page.setViewportSize( { width: 390, height: 844 } );
		// The shelf kit's deck step, with enough decks to have chips behind Filters.
		const shelf = new URL( fixture().shelf.page );
		shelf.searchParams.set( 'cbuild[_width]', '8.25in' );
		await page.goto( shelf.toString() );
		const filters = page.locator( '.cbuild-chips__toggle' );
		await expect( filters ).toBeVisible();
		await expect( filters ).toHaveCSS(
			'background-color',
			'rgba(0, 0, 0, 0)'
		);
		await expect( filters ).toHaveCSS( 'box-shadow', 'none' );
	} );
} );

/**
 * The builder at full width, on the page that holds the kit's Builder block (M12's walkthrough), on each theme at a
 * phone's 390 by 844.
 */
test.describe( 'The full-width builder on a theme', () => {
	const PHONE = { width: 390, height: 844 };

	/**
	 * The page on a theme, at a phone's size unless another is given, on the trucks step with a deck and trucks picked.
	 *
	 * @param page          The page.
	 * @param context       The browser context.
	 * @param theme         The theme's slug.
	 * @param baseURL       The site.
	 * @param screen        The window's size.
	 * @param screen.width  Its width.
	 * @param screen.height Its height.
	 */
	async function opened(
		page: Page,
		context: import( '@playwright/test' ).BrowserContext,
		theme: string,
		baseURL: string | undefined,
		screen: { width: number; height: number } = PHONE
	): Promise< void > {
		await withLook( context, { theme } );
		await page.setViewportSize( screen );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'trucks',
			} )
		);
		await page.evaluate( async () => {
			await document.fonts.ready;
		} );
	}

	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		// Kadence and Storefront: the bar stood 804 to 903 px on the 844 px screen. Sticky inside the panel, it could rise
		// no higher than the panel's top, which the page's title, the stage and the rail put near the screen's foot.
		test( `shows the whole bar in the first view on ${ theme }, a part picked`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled && 'storefront' === theme,
				"Storefront's overflow: hidden stops a sticky box without the script (D-163)."
			);
			await opened( page, context, theme, baseURL );
			const bar = page.locator( '.cbuild-bar' );
			await expect( bar ).toBeVisible();
			await expect
				.poll(
					() =>
						bar.evaluate( ( element ) => {
							const box = element.getBoundingClientRect();
							return box.top >= 0 &&
								box.bottom <= window.innerHeight + 0.5
								? 'whole'
								: `${ Math.round( box.top ) } to ${ Math.round(
										box.bottom
									) } on ${ window.innerHeight } px`;
						} ),
					{ message: 'the bar, whole on the screen' }
				)
				.toBe( 'whole' );
		} );
	}

	// The limit's line (D-364) was drawn at the builder's top: 110 px above the screen on a phone scrolled to the card
	// pressed, and at full width with no gutter, its rule at 0 px and its words at 11. It is drawn over the bar, in the
	// panel's column, and moves nothing as it comes.
	for ( const [ size, screen ] of [
		[ 'phone', PHONE ],
		[ 'desktop', { width: 1440, height: 900 } ],
	] as const ) {
		test( `says the limit in view at the card pressed, in the panel's column, on a ${ size } (D-364)`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			test.skip( ! javaScriptEnabled, "The limit is the store's." );
			test.slow();
			await withLook( context, { theme: 'kadence' } );
			await page.setViewportSize( screen );
			await page.goto( linkTo( { _width: '8in' } ) );
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			const deck = page.getByRole( 'radio', {
				name: 'Choose Builder test deck 8.0',
			} );
			// Where a shopper presses it: the card in the middle of the screen.
			await deck.evaluate( ( radio ) =>
				( radio.closest( 'li' ) ?? radio ).scrollIntoView( {
					block: 'center',
				} )
			);
			// The shifts with no recent input from here (support/shifts.ts, D-3434).
			await page.evaluate( recordShifts, [ '.cbuild' ] );
			const since = await pageNow( page );
			const release = await holdState( page );
			await deck.check();
			const late =
				'The shop did not answer in time. Try again in a moment.';
			const line = page.locator( '.cbuild__limited' );
			await expect( line ).toHaveText( late, { timeout: 20000 } );
			await expect( page.locator( '.cbuild__status' ) ).toHaveText(
				late
			);
			// A moment for anything the line moved to be reported.
			await page.waitForTimeout( 500 );
			const seen = await line.evaluate( ( element ) => {
				const box = element.getBoundingClientRect();
				const words = document
					.querySelector( '.cbuild__heading' )!
					.getBoundingClientRect();
				// A press passes through it, so it is found by the point only while it takes presses.
				( element as HTMLElement ).style.pointerEvents = 'auto';
				const at = document.elementFromPoint(
					box.left + box.width / 2,
					box.top + box.height / 2
				);
				( element as HTMLElement ).style.pointerEvents = '';
				return {
					top: Math.round( box.top ),
					bottom: Math.round( box.bottom ),
					left: Math.round( box.left ),
					right: Math.round( box.right ),
					from: Math.round( words.left ),
					to: Math.round( words.right ),
					screen: window.innerHeight,
					drawn: !! at && element.contains( at ),
				};
			} );
			const shift = shiftTotal( await shiftsOf( page, { since } ) );
			release();
			await page.unroute( isRoute );
			expect(
				seen.top >= 0 && seen.bottom <= seen.screen,
				`on the screen: ${ seen.top } to ${ seen.bottom } on ${ seen.screen } px`
			).toBe( true );
			expect( seen.drawn, 'drawn over what is under it' ).toBe( true );
			expect(
				seen.left >= seen.from - 1 && seen.right <= seen.to + 1,
				`in the panel's column, ${ seen.from } to ${ seen.to } px: ${ seen.left } to ${ seen.right } px`
			).toBe( true );
			expect( shift, 'nothing moved as it came' ).toBe( 0 );
		} );
	}

	// The auditor's third pass on M12: the line comes 10 s after the press, over the bar's top edge, where a deck the
	// shopper picked with Space just above the bar keeps focus. It covered the card, and nothing scrolled it clear: on a
	// phone the page's scroll padding grew, and on a desktop the panel, which scrolls inside itself, had none (D-383).
	for ( const [ size, screen, long ] of [
		[ 'phone', PHONE, false ],
		[ 'desktop', { width: 1440, height: 900 }, false ],
		// The shelf kit's 46 decks: the panel scrolls inside itself, under its own scroll padding.
		[ 'desktop, the panel scrolled', { width: 1440, height: 900 }, true ],
	] as const ) {
		test( `keeps the card in focus clear of the limit's line on a ${ size } (D-383)`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			test.skip( ! javaScriptEnabled, "The limit is the store's." );
			test.slow();
			await withLook( context, { theme: 'kadence' } );
			await page.setViewportSize( screen );
			if ( long ) {
				const at = new URL( fixture().shelf.page );
				at.searchParams.set( 'cbuild[_width]', '8.25in' );
				await page.goto( at.toString() );
			} else {
				await page.goto( linkTo( { _width: '8in' } ) );
			}
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			// The step's last deck, placed with its foot 4 px above the bar, and focused there.
			const value = await page
				.locator(
					'.cbuild-step .cbuild-cards:not(.cbuild-cards--sold-out) .cbuild-card__control:not([disabled]):not(:checked)'
				)
				.last()
				.getAttribute( 'value' );
			const card = page.locator(
				`.cbuild-step .cbuild-card__control[value="${ value }"]`
			);
			const placed = await card.evaluate( ( input, panel ) => {
				const bar = document.querySelector( '.cbuild-bar' )!;
				// On a desktop the bar is under the panel: the page brought to it first, and with the long step to its
				// foot, so the page can scroll no further and only the panel can move the card.
				bar.scrollIntoView( { block: 'nearest' } );
				if ( panel ) {
					window.scrollTo( 0, document.documentElement.scrollHeight );
				}
				const body = input.closest< HTMLElement >( '.cbuild__body' );
				const by =
					input.getBoundingClientRect().bottom -
					( bar.getBoundingClientRect().top - 4 );
				if (
					body &&
					'auto' === window.getComputedStyle( body ).overflowY &&
					body.scrollHeight > body.clientHeight
				) {
					body.scrollTop += by;
				} else {
					window.scrollBy( 0, by );
				}
				( input as HTMLElement ).focus( { preventScroll: true } );
				return Math.round(
					bar.getBoundingClientRect().top -
						input.getBoundingClientRect().bottom
				);
			}, long );
			if ( long ) {
				expect(
					await page
						.locator( '.cbuild__body' )
						.evaluate( ( body ) => body.scrollTop ),
					'the panel scrolled inside itself'
				).toBeGreaterThan( 0 );
			}
			expect( placed, 'the card just above the bar' ).toBeGreaterThan(
				0
			);
			expect( placed, 'the card just above the bar' ).toBeLessThan( 12 );
			const release = await holdState( page );
			await page.keyboard.press( 'Space' );
			await expect( card ).toBeChecked();
			const line = page.locator( '.cbuild__limited' );
			await expect( line ).not.toBeEmpty( { timeout: 20000 } );
			await expect
				.poll(
					() =>
						page.evaluate( () => {
							const own =
								document.querySelector( '.cbuild__limited' )!;
							const focused = own.ownerDocument.activeElement!;
							const said = own.getBoundingClientRect();
							const box = focused.getBoundingClientRect();
							return said.height > 0 &&
								box.bottom <= said.top + 1 &&
								box.top >= 0 &&
								box.bottom <= window.innerHeight
								? 'clear'
								: `${ focused.className }: ${ Math.round(
										box.top
									) } to ${ Math.round(
										box.bottom
									) }, the line from ${ Math.round( said.top ) }`;
						} ),
					{ message: 'the card in focus, clear of the line' }
				)
				.toBe( 'clear' );
			await expect( card, 'focus kept' ).toBeFocused();
			release();
			await page.unroute( isRoute );
		} );
	}

	// At full width the builder spans what the theme gives a full-width block, the screen on Kadence and Twenty
	// Twenty-Five. Stacked, its words, picture and buttons keep the page's gutter: on a phone "Your board" and the
	// picture were 7 px from the edge on Kadence, and 10 px on Twenty Twenty-Five, beside a heading at 16 and 30. Beside
	// the stage, the frame's panes keep the builder's gap, and nothing is under 16 px from the edge (D-384).
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		for ( const [ size, screen ] of [
			[ 'phone', PHONE ],
			[ 'desktop', { width: 1440, height: 900 } ],
		] as const ) {
			test( `keeps the page's gutter on ${ theme } on a ${ size }`, async ( {
				page,
				context,
				baseURL,
			} ) => {
				await opened( page, context, theme, baseURL, screen );
				await expect( page.locator( '.cbuild-bar' ) ).toBeVisible();
				const near = await page.evaluate( ( stacked ) => {
					// The page's gutter, as the stacked builder reads it: the theme's root padding, never under 16 px.
					const probe = document.createElement( 'div' );
					probe.style.paddingLeft = stacked
						? 'max(1rem, var(--wp--style--root--padding-left, 0px))'
						: '1rem';
					probe.style.paddingRight = stacked
						? 'max(1rem, var(--wp--style--root--padding-right, 0px))'
						: '1rem';
					document.body.append( probe );
					const gutter = {
						left: parseFloat(
							getComputedStyle( probe ).paddingLeft
						),
						right: parseFloat(
							getComputedStyle( probe ).paddingRight
						),
					};
					probe.remove();
					const width = document.documentElement.clientWidth;
					return [
						'.cbuild-picture__heading',
						'.cbuild-picture',
						'.cbuild__heading',
						'.cbuild-bar__total',
						'.cbuild-bar__next:not([hidden])',
					].flatMap( ( selector ) => {
						const box = document
							.querySelector( selector )!
							.getBoundingClientRect();
						return box.left < gutter.left - 0.5 ||
							width - box.right < gutter.right - 0.5
							? [
									`${ selector }: ${ Math.round(
										box.left
									) } to ${ Math.round(
										box.right
									) } px of ${ width }, the gutter ${
										gutter.left
									} and ${ gutter.right }`,
								]
							: [];
					} );
				}, 'phone' === size );
				expect(
					near,
					'nothing nearer the edge than the gutter'
				).toEqual( [] );
			} );
		}
	}

	// S10-11: a theme's root padding is physical, left and right in either direction, so right to left the builder's
	// start takes the right padding. A theme whose two differ kept them on the wrong sides in the rtl project.
	test( 'keeps a theme’s left and right padding on their own sides, in either direction', async ( {
		page,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( BUILDER_KIT_PAGE );
		await expect(
			page.locator( '.cbuild[class~="alignfull"]' )
		).toHaveCount( 1 );
		// Set where the builder reads them, over the theme's own on the page's body.
		await page.locator( '.cbuild' ).evaluate( ( builder: HTMLElement ) => {
			builder.style.setProperty(
				'--wp--style--root--padding-left',
				'20px'
			);
			builder.style.setProperty(
				'--wp--style--root--padding-right',
				'48px'
			);
		} );
		const sides = await page.evaluate( () =>
			[ '.cbuild__body', '.cbuild__stage', '.cbuild-bar' ].map(
				( selector ) => {
					const style = getComputedStyle(
						document.querySelector( selector )!
					);
					return `${ selector }: ${ style.paddingLeft } ${ style.paddingRight }`;
				}
			)
		);
		expect( sides ).toEqual( [
			'.cbuild__body: 20px 48px',
			'.cbuild__stage: 20px 48px',
			'.cbuild-bar: 20px 48px',
		] );
	} );
} );

// #133 (D-377): "Build a complete with this deck" is drawn as the theme's own button, the page's second action. Measured
// at 1280 px before: Kadence drew it as Add to cart's twin, 3 px taller; Storefront in its grey secondary; Twenty
// Twenty-Five as an underlined link. Now on each theme it is a button, with Add to cart's weight and, on a line of its
// own, its height, in colours that are not Add to cart's.
test.describe( 'The start button on a theme (#133)', () => {
	/**
	 * Tabs from Add to cart to the start button on a theme, and expects its outline, ring or background to differ from
	 * how it rests.
	 *
	 * @param page    The page.
	 * @param context The browser context, for the theme's cookie.
	 * @param baseURL The site.
	 * @param theme   The theme.
	 * @param engine  The browser's engine: WebKit, as Safari, tabs to a link with Option held.
	 * @param styles  A theme's own rules, added to the page.
	 */
	const tabbedMark = async (
		page: Page,
		context: BrowserContext,
		baseURL: string | undefined,
		theme: string,
		engine: string,
		styles = ''
	): Promise< void > => {
		await withLook( context, { theme } );
		await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
		if ( styles ) {
			await page.addStyleTag( { content: styles } );
		}
		const start = page.locator( '.cbuild-start__link' );
		await expect( start ).toBeVisible();
		const focusMark = () =>
			start.evaluate( ( link ) => {
				const style = getComputedStyle( link );
				return `outline ${ style.outlineStyle } ${ style.outlineWidth } ${ style.outlineColor } | shadow ${ style.boxShadow } | background ${ style.backgroundColor }`;
			} );
		const rest = await focusMark();
		await page.locator( 'form.cart .single_add_to_cart_button' ).focus();
		for ( let i = 0; i < 10; i++ ) {
			await tab( page );
			if (
				await start.evaluate(
					( link ) => link === link.ownerDocument.activeElement
				)
			) {
				break;
			}
		}
		await expect( start, 'tabbed to' ).toBeFocused();
		await expect
			.poll( focusMark, { message: `a mark of focus, from ${ rest }` } )
			.not.toBe( rest );
	};

	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `is ${ theme }'s button, second to Add to cart, with its weight and height`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			await withLook( context, { theme } );
			if ( ! info.project.name.includes( 'phone' ) ) {
				await page.setViewportSize( { width: 1280, height: 900 } );
			}
			await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
			const start = page.locator( '.cbuild-start__link' );
			await expect( start ).toBeVisible();
			const add = page.locator( 'form.cart .single_add_to_cart_button' );
			await expect( add ).toBeVisible();
			// Fonts in, so both are measured as drawn.
			await page.evaluate( async () => {
				await document.fonts.ready;
			} );
			const drawn = ( locator: Locator ) =>
				locator.evaluate( ( element ) => {
					const style = getComputedStyle( element );
					const range = document.createRange();
					range.selectNodeContents( element );
					// The words' lines, by their tops.
					const lines = new Set(
						[ ...range.getClientRects() ].map( ( rect ) =>
							Math.round( rect.top )
						)
					).size;
					return {
						weight: style.fontWeight,
						height: element.getBoundingClientRect().height,
						lines,
						underline:
							style.textDecorationLine.includes( 'underline' ),
						background: style.backgroundColor,
						color: style.color,
						border:
							'none' !== style.borderTopStyle &&
							parseFloat( style.borderTopWidth ) > 0,
						ring: 'none' !== style.boxShadow,
						filled: ! /^(transparent|rgba\(.*, 0\))$/.test(
							style.backgroundColor
						),
						padding:
							parseFloat( style.paddingInlineStart ) > 0 &&
							parseFloat( style.paddingInlineEnd ) > 0,
					};
				} );
			const ours = await drawn( start );
			const theirs = await drawn( add );

			expect( ours.underline, 'no underline' ).toBe( false );
			expect(
				ours.filled || ours.border || ours.ring,
				'a background, a border or a ring'
			).toBe( true );
			expect( ours.padding, 'padding' ).toBe( true );
			// In line with the quantity and Add to cart: on Twenty Twenty-Five WooCommerce's add-to-cart form block pads
			// every child after its first by 4 px (M12's walkthrough, #133).
			const edges = await start.evaluate( ( link ) => {
				const form = document
					.querySelector( 'form.cart' )!
					.getBoundingClientRect();
				const box = link.getBoundingClientRect();
				return 'rtl' === getComputedStyle( link ).direction
					? { ours: box.right, theirs: form.right }
					: { ours: box.left, theirs: form.left };
			} );
			expect(
				Math.abs( edges.ours - edges.theirs ),
				`in line with the quantity and Add to cart: ${ edges.ours } and ${ edges.theirs } px`
			).toBeLessThanOrEqual( 0.5 );
			if ( ! javaScriptEnabled ) {
				// Add to cart's colours, weight and height as drawn are read by the page's script (D-377); without it
				// the button is the theme's own as it stands, which on Kadence and Twenty Twenty-Five is Add to cart's.
				return;
			}
			expect(
				`${ ours.background } | ${ ours.color }`,
				"its colours are not Add to cart's"
			).not.toBe( `${ theirs.background } | ${ theirs.color }` );
			expect( ours.weight, "Add to cart's weight" ).toBe( theirs.weight );
			// At a desktop's width each is on one line, so the heights below are compared there (ALL-M-12): a button
			// that wrapped left the comparison out and the test green.
			if ( ( page.viewportSize()?.width ?? 0 ) >= 1024 ) {
				expect(
					[ ours.lines, theirs.lines ],
					'each on one line at a desktop width'
				).toEqual( [ 1, 1 ] );
			}
			if ( 1 === ours.lines && 1 === theirs.lines ) {
				expect(
					Math.abs( ours.height - theirs.height ),
					`Add to cart's height: ${ ours.height } and ${ theirs.height } px`
				).toBeLessThanOrEqual( 0.5 );
			}
			// The auditor's M12 minor 7: axe on the button as the theme draws it, with its colours copied (D-377).
			await axe(
				page,
				`the start button on ${ theme }`,
				'.cbuild-start'
			);
		} );

		// A theme's button may change size at a breakpoint: the copy follows Add to cart from 1280 px to a phone's 390.
		test( `keeps Add to cart's weight and height on ${ theme } from 1280 to 390 px`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			test.skip( ! javaScriptEnabled, 'The copy is the script (D-377).' );
			test.skip(
				info.project.name.includes( 'phone' ),
				'A desktop window, narrowed.'
			);
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 1280, height: 900 } );
			await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
			const start = page.locator( '.cbuild-start__link' );
			await expect( start ).toBeVisible();
			await page.evaluate( async () => {
				await document.fonts.ready;
			} );
			/**
			 * What the two buttons differ by: weight, font size, line height, the block padding with the borders, and the
			 * height where both are on one line, as both must be at a desktop's width (ALL-M-12).
			 *
			 * @param wide Whether the width is a desktop's.
			 */
			const differ = ( wide: boolean ) =>
				start.evaluate( ( ours, oneLine ) => {
					const add = document.querySelector(
						'form.cart .single_add_to_cart_button'
					);
					if ( ! add ) {
						return [ 'no Add to cart' ];
					}
					const read = ( element: Element ) => {
						const style = getComputedStyle( element );
						const range = document.createRange();
						range.selectNodeContents( element );
						const block = [
							'paddingTop',
							'paddingBottom',
							'borderTopWidth',
							'borderBottomWidth',
						].reduce(
							( sum, key ) =>
								sum +
								parseFloat(
									style.getPropertyValue(
										key.replace(
											/[A-Z]/g,
											( letter ) =>
												`-${ letter.toLowerCase() }`
										)
									)
								),
							0
						);
						return {
							weight: style.fontWeight,
							size: style.fontSize,
							line: style.lineHeight,
							block: Math.round( block * 2 ) / 2,
							height: element.getBoundingClientRect().height,
							lines: new Set(
								[ ...range.getClientRects() ].map( ( rect ) =>
									Math.round( rect.top )
								)
							).size,
						};
					};
					const a = read( add );
					const b = read( ours );
					const off = [ 'weight', 'size', 'line', 'block' ]
						.filter(
							( key ) =>
								a[ key as keyof typeof a ] !==
								b[ key as keyof typeof b ]
						)
						.map(
							( key ) =>
								`${ key }: ${ b[ key as keyof typeof b ] } and ${
									a[ key as keyof typeof a ]
								}`
						);
					if ( oneLine && ( 1 !== a.lines || 1 !== b.lines ) ) {
						off.push( `lines: ${ b.lines } and ${ a.lines }` );
					}
					if (
						1 === a.lines &&
						1 === b.lines &&
						Math.abs( a.height - b.height ) > 0.5
					) {
						off.push( `height: ${ b.height } and ${ a.height }` );
					}
					return off;
				}, wide );
			await expect
				.poll( () => differ( true ), { message: 'at 1280 px' } )
				.toEqual( [] );
			await page.setViewportSize( { width: 390, height: 844 } );
			await expect
				.poll( () => differ( false ), { message: 'at 390 px' } )
				.toEqual( [] );
		} );

		// The auditor's third pass on M12, a minor: the outline pinned background and ring at `:focus` too, so a
		// theme's focus mark drawn as a shadow or a background was lost. Tabbed to, the button shows the theme's mark.
		test( `shows ${ theme }'s focus mark when tabbed to`, async ( {
			page,
			context,
			baseURL,
			browserName,
		} ) => {
			await tabbedMark( page, context, baseURL, theme, browserName );
		} );
	}

	// A theme whose focus mark is a shadow alone, as a theme may draw it on `.button:focus`.
	test( "shows a theme's focus mark drawn as a shadow when tabbed to", async ( {
		page,
		context,
		baseURL,
		browserName,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			"The theme's rules are added by script; the outline is the script's (D-377)."
		);
		await tabbedMark(
			page,
			context,
			baseURL,
			'kadence',
			browserName,
			'.button:focus{outline:none;box-shadow:0 0 0 3px rgb(26, 32, 44)}'
		);
	} );
} );

// The auditor's third pass on M12, should-fix: where the theme draws both buttons alike, the outline took Add to cart's
// fill as the start button's words and ring, read against nothing. On Kadence with a light accent and dark words, as
// a shop sets them in the Customizer, that fill read about 1.6:1 on the white page (WCAG 1.4.3, 1.4.11).
test.describe( 'The start button on a light accent', () => {
	/**
	 * Kadence's button colours in the site's theme mods, as the Customizer's Buttons panel keeps them; null puts back
	 * what the site had. The e2e theme fixture shows Kadence by cookie and leaves the active theme as it is, so
	 * Kadence reads the active theme's mods.
	 *
	 * @param colours The fill and the words, or null.
	 */
	const accent = ( colours: { fill: string; words: string } | null ): void =>
		runPhp(
			null === colours
				? "$o = 'theme_mods_' . get_option( 'stylesheet' ); $b = get_option( 'e2e_theme_mods_for_cbuild', null ); delete_option( 'e2e_theme_mods_for_cbuild' ); if ( is_array( $b ) && is_array( $b['mods'] ?? null ) ) { update_option( $o, $b['mods'] ); } elseif ( is_array( $b ) ) { delete_option( $o ); }"
				: `$o = 'theme_mods_' . get_option( 'stylesheet' ); if ( false === get_option( 'e2e_theme_mods_for_cbuild' ) ) { update_option( 'e2e_theme_mods_for_cbuild', array( 'mods' => get_option( $o, null ) ), false ); } $m = (array) get_option( $o, array() ); $m['buttons_background'] = array( 'color' => '${ colours.fill }', 'hover' => '${ colours.fill }' ); $m['buttons_color'] = array( 'color' => '${ colours.words }', 'hover' => '${ colours.words }' ); update_option( $o, $m );`
		);

	test.beforeAll( () => accent( { fill: '#F7C948', words: '#1A202C' } ) );
	test.afterAll( () => accent( null ) );

	test( 'reads against the page on Kadence, and is still second to Add to cart', async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			"The outline is the script's (D-377); without it the button is the theme's own."
		);
		await withLook( context, { theme: 'kadence' } );
		await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
		const start = page.locator( '.cbuild-start__link' );
		const add = page.locator( 'form.cart .single_add_to_cart_button' );
		await expect( start ).toBeVisible();
		await expect(
			add,
			"the theme mods are Kadence's: Add to cart's light fill"
		).toHaveCSS( 'background-color', 'rgb(247, 201, 72)' );
		await axe(
			page,
			'the start button on a light accent',
			'.cbuild-start'
		);
		const colours = ( locator: Locator ) =>
			locator.evaluate( ( element ) => {
				const style = getComputedStyle( element );
				return `${ style.backgroundColor } | ${ style.color }`;
			} );
		expect(
			await colours( start ),
			"its colours are not Add to cart's"
		).not.toBe( await colours( add ) );
	} );
} );

// Cowork's review of 1.2.0, F32 (#149, D-416): on the demo a Kadence Blocks row coloured its links cream, and the start
// button, a link, took them on Add to cart's yellow fill: 1.20:1. The script took the button for Add to cart's twin only
// where both its fill and its words were Add to cart's, so it kept the theme's unreadable button. The hostile theme
// fixture draws the same: a dark row round the add-to-cart form whose links are cream, and every button yellow.
test.describe( "The start button under a row's link colour (#149)", () => {
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		test( `reads at 4.5:1 on ${ theme }, and is still second to Add to cart`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				"Add to cart's colours are read by the script (D-377); without it the button is the theme's own."
			);
			await withLook( context, { theme, hostile: '1' } );
			await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
			const start = page.locator( '.cbuild-start__link' );
			const add = page.locator( 'form.cart .single_add_to_cart_button' );
			await expect( start ).toBeVisible();
			await expect(
				page.locator( '.cbuild-e2e-row .cbuild-start__link' ),
				"the fixture's row is round the button"
			).toHaveCount( 1 );
			// The words against the fill they sit on: the button's own, laid over each behind it by its alpha
			// (D-3434).
			const contrast = async () => {
				const paint = await start.evaluate( paintOf, {
					part: 'words' as const,
					from: 'own' as const,
				} );
				return {
					words: paint.colour,
					fill: groundSaid( paint ),
					ratio: Math.round( contrastOf( paint ) * 100 ) / 100,
				};
			};
			const read = await contrast();
			expect(
				read.ratio,
				`its words ${ read.words } on ${ read.fill }`
			).toBeGreaterThanOrEqual( 4.5 );
			// Focused, the button is the theme's own with its focus mark (D-377), and its words still read.
			await start.focus();
			const focused = await contrast();
			expect(
				focused.ratio,
				`focused, its words ${ focused.words } on ${ focused.fill }`
			).toBeGreaterThanOrEqual( 4.5 );
			await start.blur();
			const colours = ( locator: Locator ) =>
				locator.evaluate( ( element ) => {
					const style = getComputedStyle( element );
					return `${ style.backgroundColor } | ${ style.color }`;
				} );
			expect(
				await colours( start ),
				"its colours are not Add to cart's"
			).not.toBe( await colours( add ) );
			await axe(
				page,
				`the start button under a row's link colour on ${ theme }`,
				'.cbuild-start'
			);
		} );
	}
} );

test.describe( 'A hostile theme', () => {
	/**
	 * The fixture on or off for the next page, with the bar's delivery and arrival lines said, as another plugin says
	 * them on the demo.
	 *
	 * @param context The browser context.
	 * @param baseURL The site.
	 * @param on      Whether the hostile rules are printed.
	 */
	const hostile = async (
		context: BrowserContext,
		baseURL: string | undefined,
		on: boolean
	): Promise< void > => {
		await context.clearCookies( { name: 'cbuild_e2e_hostile' } );
		await withLook( context, {
			delivery: '1',
			...( on ? { hostile: '1' } : {} ),
		} );
	};

	const review = () =>
		linkTo( {
			...fullBuild(),
			step: 'review',
		} );

	/**
	 * A phone's width, where the bar holds the delivery lines at the review (D-250): a desktop project's window
	 * narrowed to an iPhone 13's, as Cowork measured.
	 *
	 * @param page    The page.
	 * @param project The project's name.
	 */
	const phone = async ( page: Page, project: string ): Promise< void > => {
		if ( ! project.includes( 'phone' ) ) {
			await page.setViewportSize( { width: 390, height: 664 } );
		}
	};

	// Back and Next are at the reader's own base size and a padding of their own, so they fit beside the total on a
	// phone; a theme's padding for every `button` outranked that at no weight, and on Twenty Twenty-Five the bar's
	// buttons went under the total, 54 px more of bar.
	test( "keeps Back and Next at the bar's own size under a theme's button padding", async ( {
		page,
		context,
		baseURL,
	}, info ) => {
		await phone( page, info.project.name );
		const sizes = () =>
			page.locator( '.cbuild-bar__actions' ).evaluate( ( actions ) =>
				[ ...actions.querySelectorAll( '.cbuild-button' ) ]
					.filter( ( button ) => button.checkVisibility() )
					.map( ( button ) => {
						const style = getComputedStyle( button );
						return `${ button.className }: ${ style.paddingInlineStart } ${ style.paddingInlineEnd } ${ style.fontSize }`;
					} )
			);
		await hostile( context, baseURL, false );
		await page.goto( review() );
		const own = await sizes();
		expect( own.length, 'Back and Add to cart' ).toBe( 2 );
		await hostile( context, baseURL, true );
		await page.goto( review() );
		expect( await sizes(), 'with the hostile theme' ).toEqual( own );
	} );

	// Cowork's review of 1.2.0, F33 (#150): at the review on a phone the bar holds the delivery and arrival lines, and
	// Kadence's `.single-content p`, a class and an element, gave each 32 px below over the builder's `:where()` reset:
	// 64 px of the demo's 198 px bar on an iPhone 13.
	// The real-theme runs (Zach, 26 November; D-466): in 1.3.0 the compare's lost rules (D-450) and F32 and F33 all
	// passed on Twenty Twenty-Five and broke on a real theme, so this runs on Kadence and Storefront too.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `keeps the bar no taller at the review on a phone under a theme's paragraph margin (#150), on ${ theme }`, async ( {
			page,
			context,
			baseURL,
		}, info ) => {
			await withLook( context, { theme } );
			await phone( page, info.project.name );
			const bar = page.locator( '.cbuild-bar' );
			const lines = page.locator( '.cbuild-bar__more-lines' );
			const measured = () =>
				bar.evaluate( ( element ) => ( {
					height: element.getBoundingClientRect().height,
					margins: [
						...element.querySelectorAll(
							'.cbuild-bar__more-lines > *'
						),
					].map(
						( line ) =>
							`${ line.className }: ${
								getComputedStyle( line ).marginBlockStart
							} ${ getComputedStyle( line ).marginBlockEnd }`
					),
				} ) );
			await hostile( context, baseURL, false );
			await page.goto( review() );
			await expect( lines ).toContainText( 'This build ships free' );
			await expect( lines ).toContainText( 'Arrives' );
			const own = await measured();
			await hostile( context, baseURL, true );
			await page.goto( review() );
			await expect( lines ).toContainText( 'This build ships free' );
			const theirs = await measured();
			expect( theirs.margins, "the lines' margins" ).toEqual(
				own.margins
			);
			expect(
				theirs.height,
				`the bar, ${ own.height } px without the theme's rules`
			).toBeLessThanOrEqual( own.height + 0.5 );
		} );
	}

	// The sweep: the builder's start, a step and the review, each with the fixture off and then on. The bar and the
	// first card or ready build may differ by no more than LIMIT px, a rounding's worth, and axe finds no failure, colour
	// contrast among them, with the fixture on. A deck's page has no bar or cards: its test below runs axe alone.
	const LIMIT = 2;
	const sweep: [ string, () => string ][] = [
		[ 'the start', () => fixture().page ],
		[ 'a step', () => linkTo( { _width: '8in' } ) ],
		[ 'the review', review ],
	];
	for ( const [ name, address ] of sweep ) {
		test( `keeps ${ name }'s bar and cards, and its contrast, under the hostile theme`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			// Read by the page's layout alone, so the same with JavaScript off.
			const heights = async () => {
				const height = async ( selector: string ) => {
					const shown = page
						.locator( selector )
						.filter( { visible: true } )
						.first();
					const box = ( await shown.count() )
						? await shown.boundingBox()
						: null;
					return box ? Math.round( box.height * 2 ) / 2 : null;
				};
				return {
					bar: await height( '.cbuild-bar' ),
					card: await height( '.cbuild-cards > li, .cbuild-preset' ),
				};
			};
			await hostile( context, baseURL, false );
			await page.goto( address() );
			const own = await heights();
			expect(
				own.bar ?? own.card,
				'a bar or a card to measure'
			).not.toBeNull();
			await hostile( context, baseURL, true );
			await page.goto( address() );
			const theirs = await heights();
			for ( const key of [ 'bar', 'card' ] as const ) {
				expect(
					null === theirs[ key ],
					`the ${ key } shown as without the theme's rules`
				).toBe( null === own[ key ] );
				expect(
					Math.abs( ( theirs[ key ] ?? 0 ) - ( own[ key ] ?? 0 ) ),
					`the ${ key }: ${ theirs[ key ] } px, ${ own[ key ] } px without the theme's rules`
				).toBeLessThanOrEqual( LIMIT );
			}
			if ( javaScriptEnabled ) {
				// axe runs in the page, which a browser with JavaScript off does not allow.
				await axe(
					page,
					`${ name } under the hostile theme`,
					'.cbuild'
				);
			}
		} );
	}

	// The real-theme runs (Zach, 26 November; D-466): in 1.3.0 the compare's lost rules (D-450) and F32 and F33 all
	// passed on Twenty Twenty-Five and broke on a real theme, so this runs on Kadence and Storefront too.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `keeps a deck page's start button readable under the hostile theme, on ${ theme }`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				"The button's colours are the script's (D-377, D-416); without it the button is the theme's own."
			);
			await withLook( context, { theme } );
			await hostile( context, baseURL, true );
			await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
			await expect( page.locator( '.cbuild-start__link' ) ).toBeVisible();
			await axe(
				page,
				'a deck page under the hostile theme',
				'.cbuild-start'
			);
			// Tabbed to from Add to cart, under a theme whose focus is a dark fill eased in, and judged once it has
			// eased: the outline keeps its words on its own ground (F34, #157).
			await page.locator( '.single_add_to_cart_button' ).focus();
			await tab( page );
			const start = page.locator( '.cbuild-start__link' );
			await expect( start ).toBeFocused();
			await expect
				.poll( () =>
					start.evaluate( ( link ) => link.getAnimations().length )
				)
				.toBe( 0 );
			await axe(
				page,
				'a deck page under the hostile theme, its start button focused',
				'.cbuild-start'
			);
		} );
	}

	// The wide sweep (D-419): every text block the builder draws, measured with the fixture off and then on, on the
	// start with "Help me choose" open and with its answers sent, a deck step after a width, a hardware step, the review
	// and the review with an error, the change panel, and My builds' compare; at the project's width and, on a desktop
	// project, a phone's too. Each block's top within its screen and its height may differ by no more than LIMIT px: a
	// theme's margins for its paragraphs, headings and lists are its content's, not the builder's.
	type Block = {
		top: number;
		height: number;
		below: number;
		margin: string;
	};
	const guided = (): string => {
		const url = new URL( fixture().page );
		for ( const [ key, value ] of Object.entries( {
			shoe: '3',
			style: 'street',
			asked: '1',
		} ) ) {
			url.searchParams.set( `cbuild[_guide][${ key }]`, value );
		}
		return url.toString();
	};
	const saved = [ 'Hostile street', 'Hostile park' ];
	const unsave = ( index?: number ) => clearBuilds( saver( index ), saved );
	const screens: [
		string,
		string,
		( page: Page, js: boolean ) => Promise< void >,
	][] = [
		[
			'the start with Help me choose open',
			'.cbuild',
			async ( page ) => {
				await page.goto( fixture().page );
				const ask = page.locator( '.cbuild-guide__ask' );
				await ask.locator( 'summary' ).click();
				await expect( ask ).toHaveAttribute( 'open', '' );
			},
		],
		[
			"the start with the guide's answers sent",
			'.cbuild',
			async ( page ) => {
				await page.goto( guided() );
				await expect(
					page.locator( '.cbuild-guide__builds' )
				).toBeVisible();
			},
		],
		[
			'a deck step after a width',
			'.cbuild',
			async ( page ) => {
				await page.goto( linkTo( { _width: '8in' } ) );
			},
		],
		[
			'a hardware step',
			'.cbuild',
			async ( page ) => {
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						trucks: id( 'builder-test-trucks-139' ),
						wheels: id( 'builder-test-wheels-54' ),
						bearings: id( 'builder-test-bearings' ),
						step: 'hardware',
					} )
				);
			},
		],
		[
			'the review',
			'.cbuild',
			async ( page ) => {
				await page.goto( review() );
			},
		],
		[
			'the review with an error',
			'.cbuild',
			async ( page ) => {
				await page.goto(
					linkTo( {
						...fullBuild( {
							deck: 'builder-test-deck-8-5',
							trucks: 'builder-test-trucks-149',
							wheels: 'builder-test-wheels-56',
							hardware: 'builder-test-bolts-1',
						} ),
						step: 'review',
						preset: 1,
					} )
				);
				await expect( page.locator( '.cbuild-errors' ) ).toBeVisible();
			},
		],
		[
			'the change panel',
			'.cbuild',
			async ( page, js ) => {
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						trucks: id( 'builder-test-trucks-139' ),
						step: 'deck',
					} )
				);
				// With the script the pick itself opens the panel; without it, Next sends the form and the server
				// answers with the panel as a step of its own.
				await pickDeck( page, '8.5' );
				if ( ! js ) {
					await next( page, 'Next: Trucks' );
				}
				await expect( page.locator( '.cbuild-changes' ) ).toBeVisible();
			},
		],
	];

	/**
	 * Every text block shown in a screen's root: its top within its parent's box and its height, to the half pixel, by
	 * its element, its place among the root's elements of that name and its classes; and its block margins, to say why.
	 *
	 * @param page The page.
	 * @param root The screen's root.
	 */
	const blocks = async (
		page: Page,
		root: string
	): Promise< Map< string, Block > > => {
		// A primary button keeps the theme's own fill and padding (D-321), so the change panel's Use these is taller
		// under the fixture's button rule; held at one size in both runs, it moves none of the words measured. The
		// bar's buttons have their own test (D-417).
		// Added by hand: addStyleTag waits for a load event that a page without JavaScript never sends.
		await page.evaluate( () => {
			const style = document.createElement( 'style' );
			style.textContent =
				'.cbuild .cbuild-button--primary{padding-block:0!important}';
			document.head.append( style );
		} );
		return new Map(
			await page
				.locator( root )
				.filter( { visible: true } )
				.first()
				.evaluate( ( scope ) => {
					const half = ( value: number ) =>
						Math.round( value * 2 ) / 2;
					const found: [ string, Block ][] = [];
					for ( const tag of [
						'p',
						'h1',
						'h2',
						'h3',
						'h4',
						'h5',
						'h6',
						'ul',
						'ol',
						'dl',
						'li',
						'dt',
						'dd',
						'legend',
						'summary',
						'figcaption',
						'caption',
						'table',
						'th',
						'td',
					] ) {
						scope
							.querySelectorAll( tag )
							.forEach( ( block, at ) => {
								const box = block.getBoundingClientRect();
								// A screen reader's text is off the screen, where a margin moves nothing.
								if (
									! block.checkVisibility() ||
									box.height <= 1 ||
									block.closest( '.screen-reader-text' )
								) {
									return;
								}
								const parent = (
									block.parentElement ?? scope
								).getBoundingClientRect();
								const style = getComputedStyle( block );
								const classes = [ ...block.classList ]
									.map( ( name ) => `.${ name }` )
									.join( '' );
								found.push( [
									`${ tag }[${ at }]${ classes }`,
									{
										top: half( box.top - parent.top ),
										height: half( box.height ),
										below: half(
											parent.bottom - box.bottom
										),
										margin: `${ style.marginBlockStart } ${ style.marginBlockEnd }`,
									},
								] );
							} );
					}
					return found;
				} )
		);
	};

	/**
	 * The blocks a theme's rules moved by more than LIMIT px, or showed or hid.
	 *
	 * @param own    The blocks with the fixture off.
	 * @param theirs The same with it on.
	 */
	const moved = (
		own: Map< string, Block >,
		theirs: Map< string, Block >
	): string[] => [
		...[ ...own ].flatMap( ( [ key, box ] ) => {
			const other = theirs.get( key );
			if ( ! other ) {
				return [ `${ key }: hidden` ];
			}
			return Math.abs( other.top - box.top ) > LIMIT ||
				Math.abs( other.height - box.height ) > LIMIT ||
				Math.abs( other.below - box.below ) > LIMIT
				? [
						`${ key }: top ${ other.top }, height ${ other.height }, below ${ other.below }, margin ${ other.margin }; ${ box.top }, ${ box.height }, ${ box.below }, ${ box.margin } without`,
					]
				: [];
		} ),
		...[ ...theirs.keys() ]
			.filter( ( key ) => ! own.has( key ) )
			.map( ( key ) => `${ key }: shown` ),
	];

	/**
	 * The widths a screen is measured at: the project's own, and on a desktop project a phone's too.
	 *
	 * @param project The project's name.
	 */
	const widths = ( project: string ) =>
		project.includes( 'phone' )
			? [ null ]
			: [ null, { width: 390, height: 844 } ];

	for ( const [ name, root, open ] of screens ) {
		test( `keeps every text block of ${ name } where the builder puts it under the hostile theme`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		}, info ) => {
			const found: string[] = [];
			for ( const size of widths( info.project.name ) ) {
				if ( size ) {
					await page.setViewportSize( size );
				}
				const width = page.viewportSize()?.width;
				await hostile( context, baseURL, false );
				await open( page, javaScriptEnabled );
				const own = await blocks( page, root );
				expect( own.size, 'text blocks to measure' ).toBeGreaterThan(
					0
				);
				await hostile( context, baseURL, true );
				await open( page, javaScriptEnabled );
				const theirs = await blocks( page, root );
				found.push(
					...moved( own, theirs ).map(
						( line ) => `${ width } px, ${ line }`
					)
				);
			}
			expect( found, `${ name }: the blocks a theme moved` ).toEqual(
				[]
			);
		} );
	}

	test( "keeps every text block of My builds' compare where the builder puts it under the hostile theme", async ( {
		page,
		context,
		baseURL,
	}, info ) => {
		await customer( page );
		unsave();
		const street = {
			...fullBuild(),
		};
		const builds = [
			street,
			{ ...street, wheels: id( 'builder-test-wheels-52' ) },
		];
		saveBuilds(
			saver(),
			fixture().kit,
			builds.map( ( picks, at ) => ( { name: saved[ at ]!, picks } ) )
		);
		try {
			await hostile( context, baseURL, false );
			await page.goto( '/my-account/my-builds/' );
			for ( const name of saved ) {
				await page
					.getByRole( 'checkbox', { name: `Compare ${ name }` } )
					.check();
			}
			await answered( page, () =>
				page
					.getByRole( 'button', {
						name: 'Compare the ticked builds',
					} )
					.click()
			);
			const address = page.url();
			// The compare's own table. The link back to My builds above it is a paragraph of the account page, spaced
			// as the theme spaces that page's words, WooCommerce's own among them (D-419).
			const root = '.cbuild-compare';
			const found: string[] = [];
			for ( const size of widths( info.project.name ) ) {
				if ( size ) {
					await page.setViewportSize( size );
				}
				const width = page.viewportSize()?.width;
				await hostile( context, baseURL, false );
				await page.goto( address );
				await expect( page.locator( '.cbuild-compare' ) ).toBeVisible();
				const own = await blocks( page, root );
				await hostile( context, baseURL, true );
				await page.goto( address );
				const theirs = await blocks( page, root );
				found.push(
					...moved( own, theirs ).map(
						( line ) => `${ width } px, ${ line }`
					)
				);
			}
			expect( found, 'the compare: the blocks a theme moved' ).toEqual(
				[]
			);
		} finally {
			unsave();
		}
	} );
} );
