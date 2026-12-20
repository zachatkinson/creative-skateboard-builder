/**
 * The board on the builder's stage: the top and the underside: each step opens on the side its part is seen on, and the keyboard turns it.
 */
import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { tab } from './support/keys';
import { phpIndexed, phpValue } from './support/php';
import { test, expect, Page, type Locator } from './support/test';
import {
	id,
	linkTo,
	heading,
	choose,
	runPhp,
	specsCode,
} from './support/builder';
import {
	description,
	picture,
	top,
	topSide,
	under,
} from './support/builder-board';

test.describe( 'The board turned over', () => {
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
		// One call sets the test up and one puts it back, as each costs a WP-CLI start (D-3762): the grip's layer as it
		// was, both sheets made into attachments, and the 8.5 in deck made 8.75 in wide.
		const made = JSON.parse(
			phpIndexed(
				`require_once ABSPATH . 'wp-admin/includes/image.php'; $made = array( 'had' => (string) get_post_meta( ${ grip }, '_cbuild_layer', true ), 'sheets' => array() ); foreach ( array( 'grip-sheet-printed', 'grip-sheet-plain' ) as $name ) { $u = wp_upload_bits( $name . '-e2e.png', null, (string) file_get_contents( WP_PLUGIN_DIR . '/creative-skateboard-builder/tests/e2e/fixtures/layers/' . $name . '.png' ) ); $a = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $name, 'post_status' => 'inherit' ), $u['file'] ); wp_update_attachment_metadata( $a, wp_generate_attachment_metadata( $a, $u['file'] ) ); $made['sheets'][ $name ] = (string) $a; } ${ specsCode(
					'builder-test-deck-8-5',
					{ deck_width: '8.7500' }
				) } echo wp_json_encode( $made );`
			)
		) as { had: string; sheets: Record< string, string > };
		const had = made.had;
		const sheets = made.sheets;
		const layerCode = ( attachment: string ) =>
			`$p = wc_get_product( ${ grip } ); $p->update_meta_data( '_cbuild_layer', '${ attachment }' ); $cbuild_index( $p );`;
		const layer = ( attachment: string ) =>
			runPhp( layerCode( attachment ) );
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
			runPhp(
				`${ layerCode( had ) } ${ specsCode( 'builder-test-deck-8-5', {
					deck_width: '8.5000',
				} ) } foreach ( ${ phpValue( Object.values( sheets ) ) } as $a ) { wp_delete_attachment( (int) $a, true ); }`
			);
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
} );
