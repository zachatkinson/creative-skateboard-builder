/**
 * The builder's layout: the focus ring, the chosen card's line and forced colours.
 */
import { fullBuild } from './support/builds';
import { test, expect, Page } from './support/test';
import { id, linkTo, isRoute } from './support/builder';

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

test.describe( "The builder's styles", () => {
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
} );
