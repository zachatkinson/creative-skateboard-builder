/**
 * The builder under a theme: the start button on a theme, on a light accent and under a row's link colour.
 */
import { axe } from './support/axe';
import { contrastOf, groundSaid, paintOf } from './support/contrast';
import { tab } from './support/keys';
import { withLook } from './support/look';
import { test, expect, Page, type Locator } from './support/test';
import { type BrowserContext } from '@playwright/test';
import { id, runPhp } from './support/builder';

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
