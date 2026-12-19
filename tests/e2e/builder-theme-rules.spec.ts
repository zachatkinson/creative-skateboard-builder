/**
 * The builder under a theme: the dimmed Next, and a theme's own fieldset, button and heading rules.
 */
import { BUILDER_KIT_PAGE } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, SITE } from './support/test';
import { fixture, id, linkTo, choose } from './support/builder';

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
