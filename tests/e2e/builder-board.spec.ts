import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { wp } from './support/cli';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { tab } from './support/keys';
import { withLook } from './support/look';
import { stateAnswered } from './support/state';
import { test, expect, Page, type Locator, SITE } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	choose,
	pickDeck,
	runPhp,
	setSpecs,
} from './support/builder';

/**
 * The board picture: in either direction, on the stage, turned over, and a deck with no layer image. Split from
 * builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

test.describe( 'The board in either direction', () => {
	// Milestone 7's plan, Internationalisation: "`rtl` asserts the layers unmirrored and the labels mirrored". The
	// board is drawn left to right in every language, as a deck is seen from below, and its layers' edges are its left
	// and top (D-195); the labelled photos beside it follow the page's direction.
	test( 'draws each layer from the left in every direction, and lays the labelled photos out in the page’s', async ( {
		page,
	} ) => {
		// Every part picked: the picture draws the picks alone (D-213).
		await page.goto(
			linkTo( {
				...fullBuild( { hardware: 'builder-test-bolts-1' } ),
				step: 'review',
			} )
		);
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		const board = page.locator( '#cbuild-picture .cbuild-board' ).first();
		await expect( board.locator( '.cbuild-board__layer' ) ).toHaveCount(
			7
		);
		// Measured in the board's own box, before it is turned: on a phone the stage draws the board on its side
		// (D-271), and a mirrored layer is still found from the left of the board.
		const placed = await board.evaluate( ( element ) =>
			Array.from(
				element.querySelectorAll< HTMLElement >(
					'.cbuild-board__layer'
				)
			).map( ( layer ) => ( {
				asked: parseFloat(
					layer.style.getPropertyValue( '--cbuild-layer-x' )
				),
				drawn:
					( ( layer.offsetParent === element
						? layer.offsetLeft
						: layer.getBoundingClientRect().left -
							element.getBoundingClientRect().left ) /
						( element as HTMLElement ).offsetWidth ) *
					100,
				// offsetLeft is in whole pixels: one, as a share of the board, is as close as it can measure.
				pixel: 100 / ( element as HTMLElement ).offsetWidth,
			} ) )
		);
		const sides = placed.map( ( layer ) => layer.asked );
		expect(
			Math.min( ...sides ),
			'the wheels stand out to both sides, so a mirrored layer would be found'
		).toBeLessThan( Math.max( ...sides ) );
		for ( const layer of placed ) {
			expect(
				Math.abs( layer.drawn - layer.asked ),
				'each layer is where its own x says, from the left'
			).toBeLessThan( Math.max( 0.5, layer.pixel ) );
		}

		const labels = page.locator(
			'#cbuild-picture .cbuild-picture__item:visible'
		);
		expect( await labels.count() ).toBeGreaterThan( 1 );
		const first = await labels.nth( 0 ).boundingBox();
		const second = await labels.nth( 1 ).boundingBox();
		const rtl = await page.evaluate(
			() =>
				getComputedStyle(
					document.querySelector( '.cbuild' ) as Element
				).direction === 'rtl'
		);
		expect(
			( ( first?.x ?? 0 ) - ( second?.x ?? 0 ) ) * ( rtl ? 1 : -1 ),
			'the first labelled photo starts the line on the page’s own side'
		).toBeGreaterThan( 0 );
	} );
} );

test.describe( 'The board on the stage', () => {
	for ( const [ theme, width, height ] of [
		[ 'kadence', 390, 844 ],
		[ 'kadence', 820, 1180 ],
		[ 'kadence', 1000, 800 ],
		[ 'kadence', 1280, 900 ],
		// Storefront's content is 786 pixels wide here: the stacked layout on a desktop's short screen.
		[ 'storefront', 1280, 900 ],
	] as const ) {
		test( `is drawn whole inside the stage on ${ theme } at ${ width } by ${ height }`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme } );
			await page.setViewportSize( { width, height } );
			// At the review, with the whole build on the board and the parts that have no layer named above it.
			await page.goto( fixture().page );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await expect( page.locator( '.cbuild-review' ) ).toBeVisible();
			await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false'
			);
			// The stage and the board measured together, once the picture has settled: measured apart, straight after
			// the answer, the board was once read before the stage's new height (D-288). One that never fits still fails.
			await expect
				.poll( () =>
					page.evaluate( () => {
						const stage = document
							.querySelector( '.cbuild__stage' )
							?.getBoundingClientRect();
						const board = [
							...document.querySelectorAll< HTMLElement >(
								'.cbuild__stage .cbuild-board'
							),
						]
							.find( ( one ) => one.offsetParent !== null )
							?.getBoundingClientRect();
						if ( ! stage || ! board ) {
							return 'no stage or no board';
						}
						const over = {
							top: stage.top - board.top,
							foot: board.bottom - stage.bottom,
							start: stage.left - board.left,
							end: board.right - stage.right,
						};
						return Object.entries( over )
							.filter( ( [ , by ] ) => by > 1 )
							.map( ( [ edge, by ] ) => `${ edge } by ${ by }` );
					} )
				)
				.toEqual( [] );
		} );
	}
} );

test.describe( 'The board turned over', () => {
	const picture = ( page: Page ) => page.locator( '#cbuild-picture' );
	const top = ( page: Page ) =>
		picture( page ).locator( '.cbuild-board--top' );
	const under = ( page: Page ) =>
		picture( page ).locator( '.cbuild-board:not(.cbuild-board--top)' );
	const description = ( page: Page ) =>
		picture( page ).locator( '.cbuild-picture__description' );
	// The two buttons by the board, a side each (F28, #128).
	const topSide = ( page: Page ) =>
		picture( page ).getByRole( 'button', { name: 'Top', exact: true } );
	const underSide = ( page: Page ) =>
		picture( page ).getByRole( 'button', {
			name: 'Underside',
			exact: true,
		} );

	test( 'the grip step shows the top, filled with the grip and the bolt heads, and the next step the underside', async ( {
		page,
	} ) => {
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-54' ),
				bearings: id( 'builder-test-bearings' ),
				hardware: id( 'builder-test-bolts-1-25' ),
				step: 'grip',
			} )
		);
		await expect( heading( page ) ).toHaveText(
			/: Choose your grip tape$/
		);
		await expect( top( page ) ).toBeVisible();
		await expect( under( page ) ).toBeHidden();
		await expect(
			top( page ).locator( '.cbuild-board__layer--hardware' ),
			'a head at each of the eight holes'
		).toHaveCount( 8 );
		await expect(
			top( page ).locator( '.cbuild-board__layer--wheels' )
		).toHaveCount( 4 );
		await expect( description( page ) ).toContainText(
			'Seen from the top.'
		);
		await expect(
			picture( page )
				.locator( '.cbuild-picture__item:visible' )
				.filter( { hasText: 'Hardware: ' } ),
			'the heads are drawn, so the bolts have no labelled photo'
		).toHaveCount( 0 );

		// With the grip picked: by its link, so the page is drawn with it with the script or without.
		await page.goto(
			linkTo( {
				...fullBuild(),
				step: 'grip',
			} )
		);
		await expect(
			top( page ).locator( '.cbuild-board__layer--grip' )
		).toHaveCount( 1 );
		const grip = await top( page )
			.locator( '.cbuild-board__layer--grip' )
			.evaluate( ( layer ) => {
				const style = getComputedStyle( layer );
				return {
					image: style.backgroundImage,
					mask: style.maskImage || style.webkitMaskImage,
				};
			} );
		const deck = await top( page )
			.locator( '.cbuild-board__layer--deck' )
			.evaluate( ( layer ) => {
				const style = getComputedStyle( layer );
				return style.maskImage || style.webkitMaskImage;
			} );
		// The layer image or its resized copy, which wp-env makes (D-214): named by the file or by its attachment.
		expect( grip.image, 'the swatch' ).toMatch(
			/builder-test-grip|\/layers\/\d+-/
		);
		expect( grip.mask, "in the deck's outline" ).toBe( deck );
		expect( grip.image, 'the swatch is not the deck' ).not.toBe(
			grip.mask
		);

		// With the script or without: the click answers in place or loads the next page.
		await page.getByRole( 'button', { name: 'Next: Review' } ).click();
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		await expect( under( page ) ).toBeVisible();
		await expect( top( page ) ).toBeHidden();
		await expect( description( page ) ).toContainText(
			'Seen from underneath.'
		);
	} );

	// Cowork's review of 1.1.0, F27 (#127): "Each step opens on its part's side: deck, trucks and wheels underneath;
	// hardware and grip on top; review underneath." The hardware step showed the underside, where no bolt head is drawn.
	// By each step's link, so the page is the server's with the script or without.
	test( "each step opens on the side its part is seen on, the hardware's bolt heads on the top", async ( {
		page,
	} ) => {
		const picks = {
			...fullBuild(),
		};
		const sides: Record< string, string > = {};
		for ( const step of [
			'deck',
			'trucks',
			'wheels',
			'risers',
			'bearings',
			'hardware',
			'grip',
			'review',
		] ) {
			await page.goto( linkTo( { ...picks, step } ) );
			// One side drawn at a time.
			await expect(
				picture( page ).locator( '.cbuild-board:visible' )
			).toHaveCount( 1 );
			sides[ step ] = ( await top( page ).isVisible() )
				? 'top'
				: 'underside';
			if ( 'hardware' === step ) {
				await expect(
					top( page ).locator(
						'.cbuild-board__layer--hardware:visible'
					),
					"the shopper's bolts, a head at each hole"
				).toHaveCount( 8 );
				await expect( description( page ) ).toContainText(
					'Seen from the top.'
				);
			}
		}
		expect( sides ).toEqual( {
			deck: 'underside',
			trucks: 'underside',
			wheels: 'underside',
			risers: 'underside',
			bearings: 'underside',
			hardware: 'top',
			grip: 'top',
			review: 'underside',
		} );
	} );

	// Cowork's 1.0.0 review, F18 (#103): a grip's image is its whole sheet, drawn once at its real size, centred on the deck
	// and cut by its outline. A printed sheet, a plain one and a 1.0.x swatch, on an 8 in deck and an 8.75 in one.
	test( 'a grip sheet is drawn once at its size centred on the deck, and a 1.0.x swatch is repeated as before', async ( {
		page,
	} ) => {
		const grip = id( 'builder-test-grip' );
		const had = wp( `post meta get ${ grip } _cbuild_layer` );
		const sheets: Record< string, string > = {};
		for ( const name of [ 'grip-sheet-printed', 'grip-sheet-plain' ] ) {
			runPhp(
				`require_once ABSPATH . 'wp-admin/includes/image.php'; $u = wp_upload_bits( '${ name }-e2e.png', null, (string) file_get_contents( WP_PLUGIN_DIR . '/creative-skateboard-builder/tests/e2e/fixtures/layers/${ name }.png' ) ); $a = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => '${ name }', 'post_status' => 'inherit' ), $u['file'] ); wp_update_attachment_metadata( $a, wp_generate_attachment_metadata( $a, $u['file'] ) ); update_option( 'e2e_${ name.replace(
					/-/g,
					'_'
				) }_for_cbuild', $a );`
			);
			sheets[ name ] = wp(
				`option get e2e_${ name.replace( /-/g, '_' ) }_for_cbuild`
			);
		}
		const layer = ( attachment: string ) =>
			runPhp(
				`$p = wc_get_product( ${ grip } ); $p->update_meta_data( '_cbuild_layer', '${ attachment }' ); $cbuild_index( $p );`
			);
		const drawn = async ( deck: string ) => {
			await page.goto(
				linkTo( {
					deck: id( deck ),
					trucks: id(
						'builder-test-deck-8-0' === deck
							? 'builder-test-trucks-139'
							: 'builder-test-trucks-149'
					),
					wheels: id( 'builder-test-wheels-54' ),
					bearings: id( 'builder-test-bearings' ),
					hardware: id( 'builder-test-bolts-1-25' ),
					grip,
					step: 'grip',
				} )
			);
			const on = top( page ).locator( '.cbuild-board__layer--grip' );
			await expect( on ).toBeVisible();
			return on.evaluate( ( span ) => {
				const style = getComputedStyle( span );
				const deckLayer = span.parentElement?.querySelector(
					'.cbuild-board__layer--deck'
				);
				const box = span.getBoundingClientRect();
				const deckBox = deckLayer?.getBoundingClientRect();
				return {
					size: style.backgroundSize,
					repeat: style.backgroundRepeat,
					position: style.backgroundPosition,
					box: deckBox
						? [
								Math.round( box.width - deckBox.width ),
								Math.round( box.height - deckBox.height ),
							]
						: null,
					below: [ ...( span.parentElement?.children ?? [] ) ]
						.slice(
							[
								...( span.parentElement?.children ?? [] ),
							].indexOf( span )
						)
						.some( ( after ) =>
							after.matches( '.cbuild-board__layer--hardware' )
						),
				};
			} );
		};
		try {
			setSpecs( 'builder-test-deck-8-5', { deck_width: '8.7500' } );
			for ( const name of [ 'grip-sheet-printed', 'grip-sheet-plain' ] ) {
				layer( sheets[ name ] ?? '' );
				// The usual 9 by 33 in sheet: on the 8 by 31.5 in deck, and on the 8.75 by 32 in one, where it is narrower
				// than the deck and the maple shows at its edges.
				for ( const [ deck, size ] of [
					[ 'builder-test-deck-8-0', '112.5% 104.762%' ],
					[ 'builder-test-deck-8-5', '102.857% 103.125%' ],
				] as const ) {
					const seen = await drawn( deck );
					// As numbers to three places: WebKit writes the percentage it computed to six (104.761902%).
					expect(
						seen.size
							.split( ' ' )
							.map( ( part ) => parseFloat( part ).toFixed( 3 ) ),
						`${ name } on ${ deck }`
					).toEqual(
						size
							.split( ' ' )
							.map( ( part ) => parseFloat( part ).toFixed( 3 ) )
					);
					expect( seen.repeat, 'drawn once' ).toBe( 'no-repeat' );
					expect( seen.position, 'centred' ).toBe( '50% 50%' );
					expect(
						seen.box,
						"the deck's box, cut by its outline"
					).toEqual( [ 0, 0 ] );
					expect( seen.below, 'under the bolt heads' ).toBe( true );
				}
			}
			layer( had );
			const swatch = await drawn( 'builder-test-deck-8-0' );
			expect( swatch.repeat, 'a 1.0.x swatch nose to tail' ).toBe(
				'repeat-x'
			);
			expect( swatch.size ).toBe( 'auto 100%' );
		} finally {
			layer( had );
			setSpecs( 'builder-test-deck-8-5', { deck_width: '8.5000' } );
			for ( const attachment of Object.values( sheets ) ) {
				wp( `post delete ${ attachment } --force` );
			}
		}
	} );

	// F27 (#127): "A turn the shopper makes lasts until they change step." Pressed on the wheels, the next step showed
	// the top. F28 (#128): "a two-option control, Underside and Top", the side shown marked to the eye and to
	// assistive tech.
	test( 'turns with Underside and Top from the keyboard, says the side, shows it in the bar, and keeps it until the step changes', async ( {
		page,
	}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The buttons are the script's: without them the step's own side is shown."
		);
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		await expect(
			picture( page ).getByRole( 'group', { name: 'Your board' } )
		).toBeVisible();
		// S9-12 (D-1290): the board is a region named by its title, which is no heading, so the page's h1 comes first.
		await expect(
			page.getByRole( 'region', { name: 'Your board' } )
		).toBeVisible();
		await expect(
			page
				.locator( '.cbuild' )
				.getByRole( 'heading', { name: 'Your board' } )
		).toHaveCount( 0 );
		/**
		 * Which side the buttons say is shown, to assistive tech, and whether each looks it.
		 */
		const said = async () => [
			await underSide( page ).getAttribute( 'aria-pressed' ),
			await topSide( page ).getAttribute( 'aria-pressed' ),
		];
		await expect.poll( said ).toEqual( [ 'true', 'false' ] );
		// The auditor's M12 minor 7: axe on the group with each side pressed (D-369).
		await axe(
			page,
			'the two sides, the underside pressed',
			'#cbuild-picture'
		);
		await topSide( page ).focus();
		await page.keyboard.press( 'Enter' );
		await expect.poll( said ).toEqual( [ 'false', 'true' ] );
		await expect(
			topSide( page ),
			'the shopper keeps their place'
		).toBeFocused();
		await expect( top( page ) ).toBeVisible();
		await expect( under( page ) ).toBeHidden();
		await expect( description( page ) ).toContainText(
			'Seen from the top.'
		);
		// The bar draws no board of its own: the stage is in view at every width (S6-3, D-1139).
		await expect( page.locator( '.cbuild-bar .cbuild-board' ) ).toHaveCount(
			0
		);
		await axe( page, 'the board turned to its top', '#cbuild-picture' );

		// A pick is answered on the same step: the shopper's side stays.
		await choose( page, 'Builder test wheels 54' );
		// Answered once the top draws the wheels picked at its edges.
		await expect(
			top( page ).locator( '.cbuild-board__layer--wheels' )
		).toHaveCount( 4 );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect
			.poll( said, 'the step keeps the turn' )
			.toEqual( [ 'false', 'true' ] );
		await expect( top( page ) ).toBeVisible();

		await page.getByRole( 'button', { name: 'Next: Bearings' } ).click();
		await expect( heading( page ) ).toHaveText( /: Choose your bearings$/ );
		// The step has landed when focus is on its heading and the builder is no longer busy: pressed before, focus
		// went on to the heading under the key (2 runs in 10 before this wait).
		await expect( heading( page ) ).toBeFocused();
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect
			.poll(
				said,
				"the bearings step opens underneath: the turn was the last step's"
			)
			.toEqual( [ 'true', 'false' ] );
		await expect( under( page ) ).toBeVisible();
		await expect( description( page ) ).toContainText(
			'Seen from underneath.'
		);

		await choose( page, 'Builder test bearings' );
		await page.getByRole( 'button', { name: 'Next: Hardware' } ).click();
		await expect( heading( page ) ).toHaveText( /: Choose your hardware$/ );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect
			.poll( said, 'the hardware step opens on its own side, the top' )
			.toEqual( [ 'false', 'true' ] );
		await expect( top( page ) ).toBeVisible();
		await underSide( page ).focus();
		await page.keyboard.press( 'Space' );
		await expect.poll( said ).toEqual( [ 'true', 'false' ] );
		await expect( under( page ) ).toBeVisible();
		await expect( description( page ) ).toContainText(
			'Seen from underneath.'
		);
		// Pressed again, the side shown stays.
		await page.keyboard.press( 'Space' );
		await expect.poll( said ).toEqual( [ 'true', 'false' ] );
		await expect( under( page ) ).toBeVisible();
	} );

	// F28 (#128): "the turn button reads Show the top whether or not the top is showing, and looks the same in both
	// states". The side shown is filled, bold and ticked; the other plain. Each at least 24 by 24 px (WCAG 2.5.8) and
	// ringed in focus.
	test( 'marks the side shown on its button by more than colour, each a target of 24 px or more with a focus ring', async ( {
		page,
	}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The buttons are the script's: without them the step's own side is shown."
		);
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				step: 'trucks',
			} )
		);
		/**
		 * How a button is drawn: its fill, its weight, its tick and its size.
		 *
		 * @param button The button.
		 */
		const look = ( button: Locator ) =>
			button.evaluate( ( shown ) => {
				const style = getComputedStyle( shown );
				const tick = getComputedStyle( shown, '::before' );
				const box = shown.getBoundingClientRect();
				return {
					filled: 'rgba(0, 0, 0, 0)' !== style.backgroundColor,
					bold: parseInt( style.fontWeight, 10 ) >= 600,
					ticked:
						'none' !== tick.content && 0 < parseFloat( tick.width ),
					big: box.width >= 24 && box.height >= 24,
				};
			} );
		const pressed = { filled: true, bold: true, ticked: true, big: true };
		const plain = { filled: false, bold: false, ticked: false, big: true };
		await expect.poll( () => look( underSide( page ) ) ).toEqual( pressed );
		await expect.poll( () => look( topSide( page ) ) ).toEqual( plain );
		await topSide( page ).click();
		await expect.poll( () => look( topSide( page ) ) ).toEqual( pressed );
		await expect.poll( () => look( underSide( page ) ) ).toEqual( plain );
		await axe( page, 'the two sides, the top pressed', '#cbuild-picture' );
		for ( const side of [ underSide( page ), topSide( page ) ] ) {
			await side.focus();
			await tab( page, true );
			await tab( page );
			await expect( side ).toBeFocused();
			await expect( side ).toHaveCSS( 'outline-style', 'solid' );
		}
	} );

	// Cowork's review of 1.0.0, F17 (#102): on a phone the board lay across the stage's whole width, and the button
	// that turns it sat over its tail. The mockup has the button at the stage's foot, under the board. Found by its
	// class, so the French and right-to-left projects, whose words differ, measure it too.
	for ( const [ width, height, at ] of [
		[ 390, 844, 'wheels' ],
		[ 820, 1180, 'wheels' ],
		[ 1280, 900, 'wheels' ],
		// The whole board, as the review's baselines showed the button over its tail.
		[ 390, 844, 'review' ],
		[ 820, 1180, 'review' ],
		[ 1280, 900, 'review' ],
	] as const ) {
		test( `keeps the button that turns the board clear of either side of it at ${ width } by ${ height }, on the ${ at }`, async ( {
			page,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"The button is the script's: without it there is nothing over the board."
			);
			await page.setViewportSize( { width, height } );
			if ( 'review' === at ) {
				await page.goto( fixture().page );
				// With the script a ready build opens in place, with no page load.
				await page
					.locator( '.cbuild-presets' )
					.getByRole( 'button', { name: 'Start from Street' } )
					.click();
				await expect( heading( page ) ).toHaveText(
					/: Check your build$/
				);
			} else {
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						trucks: id( 'builder-test-trucks-139' ),
						step: 'wheels',
					} )
				);
			}
			const turn = picture( page ).locator( '.cbuild-picture__sides' );
			await expect( turn ).toBeVisible();
			/**
			 * The drawn layers of the side shown that the button's box crosses, each with the overlap.
			 *
			 * @param shown The side's board.
			 */
			const covered = ( shown: Locator ) =>
				shown.evaluate( ( board ) => {
					const button = document
						.querySelector(
							'#cbuild-picture .cbuild-picture__sides'
						)
						?.getBoundingClientRect();
					if ( ! button ) {
						return [ 'no button' ];
					}
					return [
						...board.querySelectorAll< HTMLElement >(
							'.cbuild-board__layer'
						),
					]
						.map( ( layer ) => {
							// A turned board's layers measure as the boxes they fill on the screen.
							const box = layer.getBoundingClientRect();
							const across =
								Math.min( box.right, button.right ) -
								Math.max( box.left, button.left );
							const down =
								Math.min( box.bottom, button.bottom ) -
								Math.max( box.top, button.top );
							return box.width > 0 && across > 0.5 && down > 0.5
								? `${ layer.className } by ${ Math.round(
										across
									) } by ${ Math.round( down ) }`
								: '';
						} )
						.filter( Boolean );
				} );
			await expect( under( page ) ).toBeVisible();
			await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false'
			);
			await expect
				.poll( () => covered( under( page ) ), 'the underside' )
				.toEqual( [] );
			const box = ( await turn.boundingBox() )!;
			// Where it is on the stage, not the screen or the page: the click may scroll the page, and on a phone the
			// stage is sticky.
			const onPage = () =>
				turn.evaluate(
					( button ) =>
						button.getBoundingClientRect().top -
						( document
							.querySelector( '#cbuild-picture' )
							?.getBoundingClientRect().top ?? 0 )
				);
			const before = await onPage();
			// Below the board's whole box, not only clear of what is drawn: a longer deck than the fixture's fills it.
			const board = ( await under( page ).boundingBox() )!;
			expect(
				box.y,
				'the button sits under the board'
			).toBeGreaterThanOrEqual( board.y + board.height - 1 );
			expect( box.height ).toBeGreaterThanOrEqual( 44 );
			expect( box.width ).toBeGreaterThanOrEqual( 44 );

			await topSide( page ).click();
			await expect( topSide( page ) ).toHaveAttribute(
				'aria-pressed',
				'true'
			);
			await expect( top( page ) ).toBeVisible();
			// Measured once the turn's motion has settled, where the top rests.
			await page.waitForFunction(
				() =>
					document
						.querySelector( '#cbuild-picture' )
						?.getAnimations( { subtree: true } )
						.every( ( one ) => 'running' !== one.playState ) ?? true
			);
			await expect
				.poll( () => covered( top( page ) ), 'the top' )
				.toEqual( [] );
			const turned = ( await turn.boundingBox() )!;
			expect( turned.height ).toBeGreaterThanOrEqual( 44 );
			expect(
				Math.abs( ( await onPage() ) - before ),
				'the button stays put on the stage as the board turns'
			).toBeLessThan( 1 );
		} );
	}

	// A phone held sideways: the stage is about 133 px high, too short for the heading, the side line, the board and
	// the button stacked. The button goes up beside the heading, so the board keeps a row of its own, drawn, and
	// clear of the button (M11's walkthrough fix had left it no height at all).
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		test( `draws the board clear of the button on a phone held sideways on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"The button is the script's: without it there is nothing to turn."
			);
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 844, height: 390 } );
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			const turn = picture( page ).locator( '.cbuild-picture__sides' );
			await expect( turn ).toBeVisible();
			await expect
				.poll( () =>
					picture( page ).evaluate( ( figure ) => {
						if (
							figure
								.getAnimations( { subtree: true } )
								.some( ( one ) => 'running' === one.playState )
						) {
							return 'moving';
						}
						const board = figure
							.querySelector(
								'.cbuild-board:not(.cbuild-board--top) .cbuild-board__image'
							)
							?.getBoundingClientRect();
						const button = figure
							.querySelector( '.cbuild-picture__sides' )
							?.getBoundingClientRect();
						if ( ! board || ! button ) {
							return 'missing';
						}
						if ( board.width < 80 || board.height < 20 ) {
							return `the board is ${ Math.round( board.width ) } by ${ Math.round( board.height ) }`;
						}
						const apart =
							board.right <= button.left ||
							button.right <= board.left ||
							board.bottom <= button.top ||
							button.bottom <= board.top;
						return apart ? 'drawn, clear' : 'under the button';
					} )
				)
				.toBe( 'drawn, clear' );
		} );
	}

	// Cowork's 1.1.0 review, F21 (#119): held sideways (750 by 342 on Kadence) the stage was a strip 116 px high, the
	// board 47 by 13 px, and the heading's box 1 px high, so the side line was drawn over it. The board is to be no
	// smaller than on a 320 px phone held upright, 261 by 69 px, and no two of the stage's words may overlap.
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		for ( const [ width, height ] of [
			[ 750, 342 ],
			[ 844, 390 ],
		] as const ) {
			test( `draws the board at least 261 by 69 with no words over each other, held sideways at ${ width } by ${ height } on ${ theme }`, async ( {
				page,
				context,
				javaScriptEnabled,
			} ) => {
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height } );
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						step: 'trucks',
					} )
				);
				await expect( under( page ) ).toBeVisible();
				/**
				 * What is wrong with the stage as it rests: the board shown smaller than 261 by 69, any of its words
				 * drawn over another or over the board, or any of them past the stage's edge, where it is cut off.
				 *
				 * @param side The board shown, the underside or the top.
				 */
				const wrong = ( side: string ) =>
					picture( page ).evaluate( ( figure, shownSide ) => {
						if (
							figure
								.getAnimations( { subtree: true } )
								.some( ( one ) => 'running' === one.playState )
						) {
							return 'moving';
						}
						const box = figure
							.querySelector( shownSide )
							?.getBoundingClientRect();
						if ( ! box ) {
							return 'no board';
						}
						const long = Math.max( box.width, box.height );
						const short = Math.min( box.width, box.height );
						const said: string[] = [];
						if ( long < 261 - 0.5 || short < 69 - 0.5 ) {
							said.push(
								`the board is ${ Math.round( box.width ) } by ${ Math.round( box.height ) }`
							);
						}
						// The stage's words as they are drawn: the heading's, the side line's and the button's
						// lines, from the text itself, so a heading whose box is 1 px high still shows its words
						// where they are. Each line is as high as its line-height, about its middle: a font's
						// ascent and descent reach past it (Twenty Twenty-Five's heading by 3 px) with no glyph
						// there.
						const words: { name: string; box: DOMRect }[] = [];
						for ( const [ name, selector ] of [
							[ 'the heading', '.cbuild-picture__heading' ],
							[ 'the side line', '.cbuild-picture__side' ],
							[ 'the button', '.cbuild-picture__sides' ],
						] as const ) {
							const shown = figure.querySelector( selector );
							if (
								! shown ||
								0 === shown.getClientRects().length ||
								'hidden' ===
									getComputedStyle( shown ).visibility
							) {
								continue;
							}
							const range = document.createRange();
							range.selectNodeContents( shown );
							const high = parseFloat(
								getComputedStyle( shown ).lineHeight
							);
							for ( const line of range.getClientRects() ) {
								if ( line.width > 0 && line.height > 0 ) {
									const lined =
										high > 0 && high < line.height
											? high
											: line.height;
									words.push( {
										name,
										box: new DOMRect(
											line.left,
											line.top +
												( line.height - lined ) / 2,
											line.width,
											lined
										),
									} );
								}
							}
						}
						words.push( { name: 'the board', box } );
						// The stage cuts off what runs past its edges: each word, the button's whole box and the
						// board inside it.
						const stage = figure
							.closest( '.cbuild__stage' )
							?.getBoundingClientRect();
						const button = figure
							.querySelector( '.cbuild-picture__sides' )
							?.getBoundingClientRect();
						for ( const one of [
							...words,
							...( button && button.height > 0
								? [ { name: 'the button', box: button } ]
								: [] ),
						] ) {
							if (
								stage &&
								( one.box.top < stage.top - 0.5 ||
									one.box.bottom > stage.bottom + 0.5 ||
									one.box.left < stage.left - 0.5 ||
									one.box.right > stage.right + 0.5 )
							) {
								said.push( `${ one.name } past the stage` );
							}
						}
						const meet = ( a: DOMRect, b: DOMRect ) =>
							Math.min( a.right, b.right ) -
								Math.max( a.left, b.left ) >
								0.5 &&
							Math.min( a.bottom, b.bottom ) -
								Math.max( a.top, b.top ) >
								0.5;
						words.forEach( ( one, at ) => {
							for ( const other of words.slice( at + 1 ) ) {
								if (
									one.name !== other.name &&
									meet( one.box, other.box )
								) {
									said.push(
										`${ one.name } over ${ other.name }`
									);
								}
							}
						} );
						return said.length
							? [ ...new Set( said ) ].join( '; ' )
							: 'whole, clear';
					}, side );
				await expect
					.poll( () =>
						wrong( '.cbuild-board:not(.cbuild-board--top)' )
					)
					.toBe( 'whole, clear' );
				// Turned over, the button says "Show the underside", the longer name.
				const turn = picture( page ).locator(
					'.cbuild-picture__sides'
				);
				// With no script the picture has no turn button, and both sides are drawn (ALL-K-7, D-3008). With one
				// it is seen at every size: where the test returned without it, a stylesheet that hid it skipped the
				// top side's check and passed.
				if ( ! javaScriptEnabled ) {
					await expect( turn ).toBeHidden();
					return;
				}
				await expect( turn ).toBeVisible();
				await topSide( page ).click();
				await expect( topSide( page ) ).toHaveAttribute(
					'aria-pressed',
					'true'
				);
				await expect
					.poll( () => wrong( '.cbuild-board--top' ) )
					.toBe( 'whole, clear' );
			} );
		}
	}

	// Milestone 11's walkthrough: on Kadence at 390 px the button lay about 5 px over the board's lower edge, where the
	// theme's taller heading left the board's row shorter. Each side's whole box, on the themes with a heading of their
	// own, held and stacked.
	for ( const theme of [ 'kadence', 'storefront' ] ) {
		for ( const [ width, height ] of [
			[ 390, 844 ],
			[ 820, 1180 ],
		] as const ) {
			test( `keeps the button under either side of the board on ${ theme } at ${ width } by ${ height }`, async ( {
				page,
				context,
			}, info ) => {
				test.skip(
					info.project.name === 'no-js',
					"The button is the script's: without it there is nothing to turn."
				);
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height } );
				await page.goto( fixture().page );
				await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
					'data-ready',
					''
				);
				// The preset's answer waited for as long as it takes, then the review it draws (#227).
				await stateAnswered( page, () =>
					page
						.locator( '.cbuild-presets' )
						.getByRole( 'button', { name: 'Start from Street' } )
						.click()
				);
				await expect( heading( page ) ).toHaveText(
					/: Check your build$/
				);
				await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
					'aria-busy',
					'false'
				);
				const turn = picture( page ).locator(
					'.cbuild-picture__sides'
				);
				await expect( turn ).toBeVisible();
				/**
				 * How far the side's board reaches past the button's top, measured together once its motion has settled.
				 *
				 * @param shown The side's board.
				 */
				const over = ( shown: Locator ) =>
					shown.evaluate( ( board ) => {
						const button = document
							.querySelector(
								'#cbuild-picture .cbuild-picture__sides'
							)
							?.getBoundingClientRect();
						const still =
							document
								.querySelector( '#cbuild-picture' )
								?.getAnimations( { subtree: true } )
								.every(
									( one ) => 'running' !== one.playState
								) ?? true;
						if ( ! button || ! still ) {
							return 'not yet';
						}
						const by =
							board.getBoundingClientRect().bottom - button.top;
						return by > 0.5
							? `over it by ${ by.toFixed( 1 ) }`
							: 'clear';
					} );
				await expect
					.poll( () => over( under( page ) ), 'the underside' )
					.toBe( 'clear' );

				await topSide( page ).click();
				await expect( topSide( page ) ).toHaveAttribute(
					'aria-pressed',
					'true'
				);
				await expect( top( page ) ).toBeVisible();
				await expect
					.poll( () => over( top( page ) ), 'the top' )
					.toBe( 'clear' );
			} );
		}
	}

	test( 'has no button without the script, and a deck with no layer image has no top', async ( {
		page,
	}, info ) => {
		// Every slot before the grip picked: nothing is picked for the shopper (D-213), so a link stops at the first
		// empty one.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-25' ),
				trucks: id( 'builder-test-trucks-149' ),
				wheels: id( 'builder-test-wheels-54' ),
				bearings: id( 'builder-test-bearings' ),
				hardware: id( 'builder-test-bolts-1-25' ),
				step: 'grip',
			} )
		);
		await expect( heading( page ) ).toHaveText(
			/: Choose your grip tape$/
		);
		await expect(
			picture( page ).getByRole( 'button', { name: 'Top', exact: true } )
		).toHaveCount( 0 );
		await expect( top( page ) ).toBeHidden();
		// The deck's photo takes the board's place (#82): nothing is drawn, so neither side is named, and each part
		// shows its labelled photo.
		await expect( picture( page ) ).toHaveClass( /cbuild-picture--hero/ );
		await expect( description( page ) ).not.toContainText( 'Seen from', {
			useInnerText: true,
		} );
		await expect( under( page ) ).toBeHidden();
		if ( info.project.name === 'no-js' ) {
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			await expect(
				picture( page ).getByRole( 'button', {
					name: 'Top',
					exact: true,
				} )
			).toHaveCount( 0 );
			await expect( under( page ) ).toBeVisible();
		}
	} );
} );

test.describe( 'A deck with no layer image on the stage (#82)', () => {
	test( "shows the deck's photo at the board's size, and the stage sticks only once there is a part to show", async ( {
		page,
	}, info ) => {
		// A radio sends nothing without the script: the build link's case, without it, is the test of the top above.
		test.skip( info.project.name === 'no-js', 'a pick needs the script' );
		// Stacked, as on a tablet or a phone: the stage's container narrower than 64rem.
		const narrow = ( page.viewportSize()?.width ?? 0 ) < 1024;
		await page.goto( fixture().page );
		const stage = page.locator( '.cbuild__stage' );
		const position = () =>
			stage.evaluate(
				( element ) => getComputedStyle( element ).position
			);
		// Before a pick, on a tablet or a phone, the outline scrolls with the page and leaves the screen to the step.
		expect( await position() ).toBe( narrow ? 'static' : 'relative' );

		// The 8.25 in deck has no layer image: its photo takes the board's place.
		await pickDeck( page, '8.25' );
		const picture = page.locator( '#cbuild-picture' );
		await expect( picture ).toHaveClass( /cbuild-picture--hero/ );
		const photo = picture.locator(
			'.cbuild-picture__item:first-child .cbuild-picture__photo'
		);
		await expect( photo ).toBeVisible();
		await expect
			.poll( async () => {
				const [ shown, room ] = await Promise.all( [
					photo.boundingBox(),
					stage.boundingBox(),
				] );
				return ( shown?.height ?? 0 ) / ( room?.height ?? 1 );
			}, "the deck's photo fills the stage's height as the board would" )
			.toBeGreaterThan( narrow ? 0.4 : 0.6 );
		expect( await position() ).toBe( narrow ? 'sticky' : 'relative' );

		// With a layer image the board is drawn, as before.
		await pickDeck( page, '8.0' );
		await expect( picture ).not.toHaveClass( /cbuild-picture--hero/ );
		await expect(
			picture.locator(
				'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--deck'
			)
		).toHaveCount( 1 );
	} );

	// Milestone 11's walkthrough: on a kit's own page the photo was drawn at its file's height, since a theme's or
	// WooCommerce's rule for every image (`img`, `.woocommerce img`: height auto) outweighed the size the stage gives it
	// at no weight. Taller than its item, it lay under the deck's own caption and the other parts' tiles.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		for ( const [ width, height ] of [
			[ 1280, 900 ],
			[ 390, 844 ],
		] as const ) {
			test( `keeps the deck's photo inside its own place on ${ theme } at ${ width } by ${ height }, clear of its caption and the other tiles`, async ( {
				page,
				context,
				baseURL,
			}, info ) => {
				test.skip(
					info.project.name === 'no-js',
					"Without the script the photo stands in for no board: the picture lists each part as a tile of its own, the deck's caption under it."
				);
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height } );
				const kit = new URL( BUILDER_KIT_PAGE, baseURL || SITE );
				kit.searchParams.set(
					'cbuild[deck]',
					String( id( 'builder-test-deck-8-25' ) )
				);
				kit.searchParams.set(
					'cbuild[trucks]',
					String( id( 'builder-test-trucks-139' ) )
				);
				kit.searchParams.set( 'cbuild[step]', 'wheels' );
				await page.goto( kit.toString() );
				const picture = page.locator(
					'.cbuild__stage #cbuild-picture'
				);
				await expect( picture ).toHaveClass( /cbuild-picture--hero/ );
				const photo = picture.locator(
					'.cbuild-picture__item:first-child .cbuild-picture__photo'
				);
				await expect( photo ).toBeVisible();
				await expect
					.poll( () =>
						photo.evaluate(
							( image ) =>
								( image as HTMLImageElement ).complete &&
								( image as HTMLImageElement ).naturalHeight > 0
						)
					)
					.toBe( true );
				const wrong = () =>
					picture.evaluate( ( figure ) => {
						const items = [
							...figure.querySelectorAll< HTMLElement >(
								'.cbuild-picture__item'
							),
						].filter(
							( item ) => item.getClientRects().length > 0
						);
						const first = items[ 0 ];
						const image = first
							?.querySelector( '.cbuild-picture__photo' )
							?.getBoundingClientRect();
						const label = first
							?.querySelector( '.cbuild-picture__label' )
							?.getBoundingClientRect();
						if ( ! first || ! image || ! label ) {
							return [ 'no photo' ];
						}
						const own = first.getBoundingClientRect();
						const meets = ( box: DOMRect ) =>
							Math.min( box.right, image.right ) -
								Math.max( box.left, image.left ) >
								0.5 &&
							Math.min( box.bottom, image.bottom ) -
								Math.max( box.top, image.top ) >
								0.5;
						const found: string[] = [];
						const past = {
							top: own.top - image.top,
							foot: image.bottom - own.bottom,
							start: own.left - image.left,
							end: image.right - own.right,
						};
						for ( const [ edge, by ] of Object.entries( past ) ) {
							if ( by > 1 ) {
								found.push(
									`past its item's ${ edge } by ${ Math.round(
										by
									) }`
								);
							}
						}
						if ( meets( label ) ) {
							found.push( 'under its caption' );
						}
						items.slice( 1 ).forEach( ( item, at ) => {
							if ( meets( item.getBoundingClientRect() ) ) {
								found.push( `under tile ${ at + 2 }` );
							}
						} );
						return found;
					} );
				await expect
					.poll( wrong, "the deck's photo, where it lies" )
					.toEqual( [] );
			} );
		}
	}
} );
