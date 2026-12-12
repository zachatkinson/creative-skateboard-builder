import { test, expect, answered, Page, inLocale } from './support/test';
import { core } from './support/admin-kit/core-words';
import { axe } from './support/axe';
import { openProductBoxes, wp } from './support/cli';
import { login } from './support/login';
import { forgetView } from './support/admin-kit/views';

/**
 * The Part specs panel (milestone 3): a tab on a product and a group of fields in each variation. Filled in by
 * keyboard, a wrong value named in WooCommerce's notice and on its field while the rest saves, a value from a maker's
 * chart shown with its field, and axe-clean in each state. From 1.5.0 it is drawn by the admin kit (D-621): DataForm
 * in cards, a measure with its unit after it, Not offered and Rank last in "In the builder", loaded once the tab or a
 * variation is opened. With no script, the server's form is the panel, as before (the no-js project, below).
 */

// The product is found by its SKU, which the fixture sets; its ID differs from site to site.
async function edit( page: Page, sku: string, name: string ) {
	await page.goto( `/wp-admin/edit.php?post_type=product&s=${ sku }` );
	await page
		.locator( '#the-list' )
		.getByRole( 'link', { name, exact: true } )
		.first()
		.click();
	await expect( page.locator( '#woocommerce-product-data' ) ).toBeVisible();
}

// The page that answers the save is waited for (TEST-4, D-3001): after a test's first Update the address already says
// `message=`, so a wait for it was over at once.
async function update( page: Page ) {
	await answered( page, () => page.locator( '#publish' ).click() );
}

// WooCommerce binds its tabs when its script has run, which at phone width can be after the first click.
async function tab( page: Page, target: string ) {
	await expect( async () => {
		await page.locator( `a[href="${ target }"]` ).click();
		await expect( page.locator( target ) ).toBeVisible( {
			timeout: 2000,
		} );
	} ).toPass();
}

// DataForm's drawing of a region's forms, once the kit has mounted there.
function kit( page: Page, region: string ) {
	return page.locator( `${ region } .cbuild-form__app` );
}

// A card of the kit is opened from the keyboard by its heading's button, where it is shut.
async function open( page: Page, region: string, card: string ) {
	const button = kit( page, region )
		.getByRole( 'button', { name: card, exact: true } )
		.first();
	if ( ( await button.getAttribute( 'aria-expanded' ) ) === 'false' ) {
		await button.focus();
		await page.keyboard.press( 'Enter' );
	}
	await expect( button ).toHaveAttribute( 'aria-expanded', 'true' );
}

// The fields of the open cards, in the window, whose middle or lower edge something else covers: what a tap there
// would miss.
async function clipped( page: Page, region: string ) {
	return page.locator( region ).evaluate( ( app ) =>
		Array.from(
			app.querySelectorAll< HTMLInputElement >(
				'.dataforms-layouts-card__field:not([data-closed]) input:not([type=hidden])'
			)
		)
			// Each field in the window, where a tap can reach it.
			.filter( ( input ) => {
				const box = input.getBoundingClientRect();
				return (
					box.height > 0 && box.top >= 0 && box.bottom <= innerHeight
				);
			} )
			.filter( ( input ) => {
				const box = input.getBoundingClientRect();
				return [ box.top + box.height / 2, box.bottom - 2 ].some(
					( y ) =>
						! input.contains(
							document.elementFromPoint( box.left + 8, y )
						)
				);
			} )
			.map( ( input ) => input.id )
	);
}

// Every box of the product editor open, whatever a test before left (#282, D-2454).
test.beforeEach( () => {
	openProductBoxes();
} );

test.describe( 'The Part specs panel', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"WooCommerce's product data box shows its tabs, and loads and saves variations, with a script."
	);

	test( 'a part is filled in by keyboard, and a wrong value is named while the rest saves', async ( {
		page,
	} ) => {
		const PANEL = '#cbuild_part_specs';
		await login( page );
		await edit( page, 'smoke-test-deck', 'Smoke test deck' );
		await tab( page, PANEL );
		await expect( page.locator( PANEL ) ).toBeVisible();

		await open( page, PANEL, 'Deck' );
		// CI's run on 93646fa (D-632): a card opened at once, so its fields are whole targets the moment it is open, and
		// not clipped under the next card's heading while its height grows.
		expect( await clipped( page, PANEL ) ).toEqual( [] );
		await axe( page, 'the Part specs tab', PANEL );

		// By keyboard alone: the width as a fraction, Tab to the length, and a length that is not one. The unit is
		// after each field, not in its name.
		const width = kit( page, PANEL ).getByLabel( 'Deck width', {
			exact: true,
		} );
		const length = kit( page, PANEL ).getByLabel( 'Deck length', {
			exact: true,
		} );
		await expect(
			page.locator( '#cbuild-spec-deck-width' ),
			"the server's control stands behind the kit's"
		).toBeHidden();
		await width.focus();
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.type( '8 1/4' );
		await page.keyboard.press( 'Tab' );
		await expect( length ).toBeFocused();
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.type( 'long' );
		await update( page );

		// In WooCommerce's notice, whole, and in the kit's summary after the field's label.
		await expect(
			page.getByRole( 'link', {
				name: 'Deck length was not saved: "long" is not a measurement. Use a number, or a fraction such as 8 1/4.',
				exact: true,
			} )
		).toBeVisible();
		// The notice is a link to its field (#19): followed by keyboard, it opens the tab and lands on the kit's
		// field, which says what was refused.
		const notice = page.locator( '#message, .notice' ).getByRole( 'link', {
			name: /^Deck length was not saved/,
		} );
		await notice.focus();
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( PANEL ) ).toBeVisible();
		await expect( length ).toBeFocused();
		await expect( length ).toHaveAccessibleDescription(
			/is not a measurement/
		);
		await expect( width ).toHaveValue( '8.25' );
		await expect( length ).toHaveValue( '' );
		await axe( page, 'the Part specs tab, with a value', PANEL );

		// As the fixture left it.
		await width.fill( '' );
		await update( page );
		await tab( page, PANEL );
		await expect( width ).toHaveValue( '' );
	} );

	// #116: "Not offered in the builder", ticked by keyboard, is listed apart by the Catalogue check, whose link lands
	// on the box; unticked, the part is offered again, as the fixture left it.
	test( 'a part ticked Not offered in the builder is listed by the Catalogue check, with a link to its box', async ( {
		page,
	} ) => {
		const PANEL = '#cbuild_part_specs';
		const box = kit( page, PANEL ).getByRole( 'checkbox', {
			name: 'Not offered in the builder',
		} );
		try {
			await login( page );
			await edit( page, 'smoke-test-deck', 'Smoke test deck' );
			await tab( page, PANEL );
			// Last, in a card of its own that is shut while neither of its fields is set.
			await open( page, PANEL, 'In the builder' );
			await expect( box ).not.toBeChecked();
			// A pointer reaches the box: its label, after it, once lay over it (M12's walkthrough).
			await box.click( { trial: true, timeout: 5000 } );
			await expect( box ).toHaveAccessibleName(
				'Not offered in the builder'
			);
			await expect( box ).toHaveAccessibleDescription(
				/no kit offers this part/
			);
			await box.focus();
			await page.keyboard.press( 'Space' );
			await expect(
				page.locator( '#cbuild-spec-not-offered' )
			).toBeChecked();
			await axe( page, 'the Part specs tab, Not offered ticked', PANEL );
			await update( page );
			await tab( page, PANEL );
			// Open now, as the part is kept out.
			await expect(
				kit( page, PANEL ).getByRole( 'button', {
					name: 'In the builder',
					exact: true,
				} )
			).toHaveAttribute( 'aria-expanded', 'true' );
			await expect( box ).toBeChecked();

			await page.goto( '/wp-admin/admin.php?page=cbuild&tab=check' );
			await forgetView( page, 'check' );
			await page.getByRole( 'button', { name: 'Run the check' } ).click();
			// The kit's table of every finding, in front of the server's lists (D-633): a part kept out is its own kind,
			// a filter away from the things to fix it opens on.
			const found = page.getByRole( 'region', { name: 'What it found' } );
			// DataViews' own words are core's, in the site's language (D-582), read once the page that shows them has its
			// table: the click sends the form, and the page before it holds no table and none of core's words for it.
			await expect(
				found.getByRole( 'searchbox', {
					name: 'Search by name or SKU',
				} )
			).toBeVisible();
			// The filter it opens on is on show, and its own Reset, before the bar's, clears it (D-792).
			await found
				.getByRole( 'button', {
					name: await core( page, 'Reset' ),
					exact: true,
				} )
				.first()
				.click();
			await found
				.getByRole( 'searchbox', { name: 'Search by name or SKU' } )
				.fill( 'smoke-test-deck' );
			const row = found
				.getByRole( 'row' )
				.filter( { hasText: 'Smoke test deck' } );
			await expect( row ).toContainText( 'Kept out on purpose' );
			await expect( row ).toContainText(
				'Not offered in the builder is ticked on its Part specs, so no kit offers it.'
			);
			await axe(
				page,
				'the Catalogue check, with a part kept out',
				'#wpbody-content .wrap'
			);
			await row.getByRole( 'link' ).click();
			await expect( page.locator( PANEL ) ).toBeVisible();
			await expect( box ).toBeFocused();

			// Unticked, as the fixture left it: the card is shut again, as neither of its fields is set.
			await page.keyboard.press( 'Space' );
			await update( page );
			await tab( page, PANEL );
			await open( page, PANEL, 'In the builder' );
			await expect( box ).not.toBeChecked();
		} finally {
			// Offered again whatever happened above: a run stopped with the box ticked kept the part out of every
			// project after it (the rtl and Firefox runs on a9555f3, after fr-ca's stopped at the check, D-722).
			const deck = wp(
				'wc product list --sku=smoke-test-deck --field=id --user=1'
			);
			wp(
				`eval "delete_post_meta( ${ deck }, '_cbuild_not_offered' );"`
			);
		}
	} );

	test( "a variation names its size in a maker's chart, and each figure says where it comes from", async ( {
		page,
	}, testInfo ) => {
		const FIELDS = '.woocommerce_variation:first-child .cbuild-part-specs';
		const variations = async () => {
			await tab( page, '#variable_product_options' );
			await page
				.locator(
					'.woocommerce_variation:first-child h3 .edit_variation'
				)
				.click();
			await expect( page.locator( FIELDS ) ).toBeVisible();
			// The variation's forms mount once its row is open.
			await expect( kit( page, FIELDS ).first() ).toBeVisible();
		};
		// Issue #22 (D-117) is closed, so axe's target-size runs here again with every other rule (the 1.6.0 audit's
		// S9-6); #22 reopens if it fails again. The cards' headings are still measured beside it: each at least
		// 24 px by 24 px, and none overlapping the next.
		const targets = async () => {
			const boxes = await kit( page, FIELDS )
				.locator( '[role="button"][aria-expanded]' )
				.evaluateAll( ( summaries ) =>
					summaries.map( ( summary ) => {
						const box = summary.getBoundingClientRect();
						return {
							top: box.top,
							bottom: box.bottom,
							width: box.width,
							height: box.height,
						};
					} )
				);
			expect( boxes.length ).toBeGreaterThan( 1 );
			boxes.forEach( ( box, at ) => {
				expect( box.width ).toBeGreaterThanOrEqual( 24 );
				expect( box.height ).toBeGreaterThanOrEqual( 24 );
				const before = boxes[ at - 1 ];
				if ( before ) {
					expect( box.top ).toBeGreaterThanOrEqual(
						before.bottom - 0.5
					);
				}
			} );
		};
		const save = async () => {
			// WooCommerce's own button, by its class: its name is WooCommerce's to translate.
			const button = page.locator( 'button.save-variation-changes' );
			await button.click();
			await expect( button ).toBeDisabled();
		};

		await login( page );
		await edit( page, 'panel-test-trucks', 'Panel test trucks' );
		await variations();
		await expect(
			page.getByRole( 'group', { name: 'Part specs' } ).first()
		).toBeVisible();

		await open( page, FIELDS, 'Trucks' );
		const chart = kit( page, FIELDS ).getByLabel(
			"Maker's chart and size"
		);
		await chart.selectOption( { label: 'Independent, size 149' } );
		await axe( page, "a variation's Part specs", FIELDS );
		await targets();
		await save();

		await page.reload();
		await variations();
		// The chart's figure outranks the variation's own field, so the field shows it and is not typed in, and
		// says where it comes from.
		const axle = kit( page, FIELDS ).getByLabel( 'Axle width', {
			exact: true,
		} );
		await expect( axle ).toBeVisible();
		await expect( axle ).toHaveValue( '8.5' );
		await expect( axle ).toBeDisabled();
		await expect(
			kit( page, FIELDS ).getByText(
				inLocale(
					testInfo.project.name,
					"In use: 8.5 in, from Independent's chart, size 149."
				)
			)
		).toBeVisible();
		await axe( page, "a variation's Part specs, with a chart", FIELDS );
		await targets();

		// As the fixture left it.
		await chart.selectOption( '' );
		await save();
		await page.reload();
		await variations();
		await open( page, FIELDS, 'Trucks' );
		await expect( axle ).toBeEnabled();
		await expect( axle ).toHaveValue( '' );
	} );

	// Cowork's review of 1.5.0, F2 (#201): a change in Part specs, the product's or a variation's, was lost with no
	// prompt, where the Build tab on the same screen warns. The kit's own warning, as there (docs/ADMIN-KIT.md).
	test( "leaving after a change in Part specs warns, the product's or a variation's, and Update leaves without a word", async ( {
		page,
	} ) => {
		const PANEL = '#cbuild_part_specs';
		const FIELDS = '.woocommerce_variation:first-child .cbuild-part-specs';
		const prompts: string[] = [];
		page.on( 'dialog', ( dialog ) => {
			prompts.push( dialog.type() );
			// Stay on the page.
			void dialog.dismiss();
		} );
		// Typed, not filled: Firefox and WebKit give a page the user activation a prompt needs only for trusted input.
		const type = async ( region: string, text: string ) => {
			const axle = kit( page, region ).getByLabel( 'Axle width', {
				exact: true,
			} );
			await axle.click();
			await page.keyboard.press( 'ControlOrMeta+a' );
			if ( '' === text ) {
				await page.keyboard.press( 'Backspace' );
			} else {
				await page.keyboard.type( text );
			}
		};
		const variation = async () => {
			await tab( page, '#variable_product_options' );
			await page
				.locator(
					'.woocommerce_variation:first-child h3 .edit_variation'
				)
				.click();
			await expect( kit( page, FIELDS ).first() ).toBeVisible();
			await open( page, FIELDS, 'Trucks' );
		};

		await login( page );
		await edit( page, 'panel-test-trucks', 'Panel test trucks' );

		// The product's own: changed, and left: the prompt, and the page stays.
		await tab( page, PANEL );
		await open( page, PANEL, 'Trucks' );
		await type( PANEL, '8' );
		await page.close( { runBeforeUnload: true } );
		await expect.poll( () => prompts ).toEqual( [ 'beforeunload' ] );
		expect( page.isClosed() ).toBe( false );
		await type( PANEL, '' );

		// A variation's: changed, and left: the prompt again.
		await variation();
		await type( FIELDS, '8' );
		await page.close( { runBeforeUnload: true } );
		await expect
			.poll( () => prompts )
			.toEqual( [ 'beforeunload', 'beforeunload' ] );
		expect( page.isClosed() ).toBe( false );

		// Update saves the variation first, then the product, and leaves without a word.
		await update( page );
		expect( prompts ).toEqual( [ 'beforeunload', 'beforeunload' ] );

		// As the fixture left it.
		await variation();
		await expect(
			kit( page, FIELDS ).getByLabel( 'Axle width', { exact: true } )
		).toHaveValue( '8' );
		await type( FIELDS, '' );
		await update( page );
		expect( prompts ).toEqual( [ 'beforeunload', 'beforeunload' ] );
	} );

	test( "an address that names a variation opens it, as the Catalogue check's links do", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page, 'panel-test-trucks', 'Panel test trucks' );
		await tab( page, '#variable_product_options' );
		const first = page.locator( '.woocommerce_variation' ).first();
		await expect( first ).toBeAttached();
		const id = await first.locator( 'input.variable_post_id' ).inputValue();
		const address = page.url().replace( /#.*$/, '' );

		// The variation: its tab, its row opened, and its fields in view.
		await page.goto( 'about:blank' );
		await page.goto( `${ address }#cbuild_variation_${ id }` );
		const fields = page
			.locator( '.woocommerce_variation' )
			.filter( {
				has: page.locator( `input.variable_post_id[value="${ id }"]` ),
			} )
			.locator( '.cbuild-part-specs' );
		await expect( fields ).toBeVisible();
		await expect( fields ).toBeInViewport();
		// And focus is in them, for a keyboard or a screen reader.
		await expect( fields.locator( ':focus' ) ).toHaveCount( 1 );

		// The product's own tab.
		await page.goto( 'about:blank' );
		await page.goto( `${ address }#cbuild_part_specs` );
		await expect( page.locator( '#cbuild_part_specs' ) ).toBeVisible();
		await expect(
			page.locator( '#variable_product_options' )
		).toBeHidden();
	} );

	// Issue #23: on a host that leaves PHP's max_input_vars at 1,000, 21 fields in each of a page's 15 variations
	// took a product's form past it, and PHP drops what is over without a word.
	test( 'a part with no specs adds nothing to what the product form sends, and an open group adds its own', async ( {
		page,
	} ) => {
		const sent = async () => {
			const [ request ] = await Promise.all( [
				page.waitForRequest(
					( asked ) =>
						asked.method() === 'POST' &&
						asked.url().includes( '/wp-admin/post.php' )
				),
				update( page ),
			] );
			return Array.from(
				new URLSearchParams( request.postData() ?? '' ).keys()
			).filter( ( name ) => name.startsWith( 'cbuild_' ) );
		};

		await login( page );
		await edit( page, 'panel-test-trucks', 'Panel test trucks' );
		// With its variations loaded and one open, as a shop manager leaves them.
		await tab( page, '#variable_product_options' );
		await page
			.locator( '.woocommerce_variation:first-child h3 .edit_variation' )
			.click();
		await expect(
			page.locator(
				'.woocommerce_variation:first-child .cbuild-part-specs'
			)
		).toBeVisible();
		expect( await sent() ).toEqual( [] );

		// A card opened sends nothing; a field typed in sends itself, as the kit writes into the server's control
		// and turns it on, and no other field is sent.
		const PANEL = '#cbuild_part_specs';
		const diameter = kit( page, PANEL ).getByLabel( 'Wheel diameter', {
			exact: true,
		} );
		await tab( page, PANEL );
		await open( page, PANEL, 'Wheels' );
		expect( await sent() ).toEqual( [] );
		await tab( page, PANEL );
		await open( page, PANEL, 'Wheels' );
		await diameter.fill( '54' );
		expect( await sent() ).toEqual( [ 'cbuild_specs[wheel_diameter]' ] );

		// A group that holds a value is drawn open and sends its fields, as before the kit: the Wheels group holds
		// Bearings included too (D-246), and from 1.4.0 the wheel's width (D-472). Emptied, as the fixture left it.
		await tab( page, PANEL );
		await diameter.fill( '' );
		expect( await sent() ).toEqual( [
			'cbuild_specs[wheel_diameter]',
			'cbuild_specs[wheel_width]',
			'cbuild_specs[bearings_included]',
		] );
	} );

	// The admin styling research's Should 6 (D-1066): paired measurements side by side, and the Picture a card of the
	// kit with the image, Choose and Remove, not an ID field in a classic row.
	test( "a deck's paired measurements sit side by side, and its Picture is a card with the image and its buttons", async ( {
		page,
	} ) => {
		await login( page );
		await edit(
			page,
			encodeURIComponent( 'Builder test deck 8.0' ),
			'Builder test deck 8.0'
		);
		await tab( page, '#cbuild_part_specs' );
		const app = kit( page, '#cbuild_part_specs' );
		await open( page, '#cbuild_part_specs', 'Deck' );
		const width = app.getByLabel( 'Deck width', { exact: true } );
		const length = app.getByLabel( 'Deck length', { exact: true } );
		const [ left, right ] = await Promise.all( [
			width.boundingBox(),
			length.boundingBox(),
		] );
		expect(
			Math.abs( left!.y - right!.y ),
			'on one line'
		).toBeLessThanOrEqual( 1 );
		expect( Math.abs( right!.x - left!.x ) ).toBeGreaterThan(
			left!.width - 1
		);

		await open( page, '#cbuild_part_specs', 'Picture' );
		const choose = app.getByRole( 'button', {
			name: 'Choose an image for Builder test deck 8.0',
		} );
		const remove = app.getByRole( 'button', {
			name: 'Remove the image for Builder test deck 8.0',
		} );
		const field = page.locator( '#cbuild-spec-layer' );
		await expect( choose ).toBeVisible();
		await expect( remove ).toBeVisible();
		await expect(
			app.locator( '.cbuild-layer__preview img' )
		).toBeVisible();
		await expect(
			field,
			"the ID is the page's without a script"
		).toBeHidden();
		await expect( app.locator( '.cbuild-layer__body' ) ).toContainText(
			'from the Media Library'
		);
		await axe(
			page,
			'Part specs with the Picture card',
			'#cbuild_part_specs'
		);

		// Remove takes the image off: the field emptied for the save, the image gone, focus on Choose.
		const was = await field.inputValue();
		expect( was ).not.toBe( '' );
		await remove.focus();
		await page.keyboard.press( 'Enter' );
		await expect( field ).toHaveValue( '' );
		await expect(
			app.locator( '.cbuild-layer__preview img' )
		).toBeHidden();
		await expect( remove ).toBeHidden();
		await expect( choose ).toBeFocused();
		await axe(
			page,
			'Part specs with the image taken off',
			'#cbuild_part_specs'
		);
	} );

	// The 1.8.0 release audit's UX-1 (D-2059): the Mixed pack's search had no name, as only the Build tab's searches
	// were named.
	test( "the Mixed pack's search is named", async ( { page } ) => {
		const PANEL = '#cbuild_part_specs';
		await login( page );
		await edit( page, 'cart-test-wheels', 'Cart test wheels' );
		await tab( page, PANEL );
		await open( page, PANEL, 'Wheel pack' );
		const panel = page.locator( PANEL );
		// WooCommerce's search for several: a group named by its label, its search box too.
		await expect(
			panel.getByRole( 'group', { name: 'Wheels in this pack' } )
		).toBeVisible();
		await expect(
			panel
				.locator( '.select2-search__field' )
				.and( page.getByLabel( 'Wheels in this pack' ) )
		).toHaveCount( 1 );
		// #261 (D-2174): the tick's help names the product photo the 3D view splits, as well as the gallery.
		await expect(
			panel.getByRole( 'checkbox', { name: 'Mixed pack', exact: true } )
		).toHaveAccessibleDescription(
			'Ticked, with no wheel listed, faces come from the first four gallery photos, or from a product photo of all four in a square or a row.'
		);
		await axe( page, "the Mixed pack's search", PANEL );
	} );

	// M18's walkthrough (D-2065): the search kept WooCommerce's classic field in its card, a box of half the row with its
	// label beside it and the chips cut off, where the card's other fields have their label above and span the card;
	// and on a phone each wheel's Move down wrapped onto a line of its own, apart from its Move up. Then (D-2067) a chip
	// with a long name ran past the box's right edge on a 412 px phone; it wraps inside the box.
	test( "the Mixed pack's search spans its card under its label, and each wheel's buttons keep together", async ( {
		page,
	} ) => {
		const PANEL = '#cbuild_part_specs';
		const id = ( sku: string ) =>
			wp( `wc product list --sku=${ sku } --field=id --user=1` ).trim();
		const pack = id( 'cart-test-wheels' );
		// A wheel whose chip, "name (SKU)", is wider than the search on a phone.
		const long = wp(
			`wc product create --name="Pack test wheels in party yellow 54" --sku=pack-test-wheels-party-yellow-54 --regular_price=40 --status=publish --porcelain --user=1`
		).trim();
		const listed = [ '52', '56', '58' ]
			.map( ( size ) => id( `builder-test-wheels-${ size }` ) )
			.concat( long )
			.join( ', ' );
		wp(
			`eval "update_post_meta( ${ pack }, '_cbuild_pack', array( 'wheels' => array( ${ listed } ), 'mixed' => false ) );"`
		);
		try {
			await login( page );
			await edit( page, 'cart-test-wheels', 'Cart test wheels' );
			await tab( page, PANEL );
			await open( page, PANEL, 'Wheel pack' );
			const panel = page.locator( PANEL );
			await expect(
				panel.getByRole( 'group', { name: 'Wheels in this pack' } )
			).toBeVisible();
			const order = panel.getByRole( 'list', {
				name: 'Order of the wheels in this pack',
			} );
			await expect( order.getByRole( 'listitem' ) ).toHaveCount( 4 );
			const box = await panel
				.locator( '.cbuild-pack__wheels' )
				.evaluate( ( select ) => {
					const rect = ( element: Element | null ) => {
						const { top, bottom, width } = (
							element as Element
						 ).getBoundingClientRect();
						return { top, bottom, width };
					};
					const row = select.parentElement as HTMLElement;
					return {
						label: rect( row.querySelector( 'label' ) ),
						field: rect(
							row.querySelector( '.select2-container' )
						),
						// The card's content: the box the kit draws the server's field in, inside the card's padding.
						card: rect( row.closest( '.cbuild-form__drawn' ) ),
						// The search's box, and the right edge of each wheel's chip in it: its box or its words, whichever
						// reaches further, as words held on one line run out of a box held to the field.
						right: (
							row.querySelector( '.select2-selection' ) as Element
						 ).getBoundingClientRect().right,
						chips: Array.from(
							row.querySelectorAll(
								'.select2-selection__choice'
							),
							( chip ) => {
								const words = document.createRange();
								words.selectNodeContents( chip );
								return {
									name: chip.textContent?.trim() ?? '',
									right: Math.max(
										chip.getBoundingClientRect().right,
										words.getBoundingClientRect().right
									),
								};
							}
						),
					};
				} );
			expect(
				box.label.bottom,
				'the label above the field'
			).toBeLessThanOrEqual( box.field.top );
			expect(
				box.field.width,
				"the field across the card's content"
			).toBeGreaterThanOrEqual( box.card.width - 1 );
			expect( box.chips ).toHaveLength( 4 );
			for ( const chip of box.chips ) {
				expect(
					chip.right,
					`the chip "${ chip.name }" inside the search's box`
				).toBeLessThanOrEqual( box.right );
			}
			// Each wheel's Move up and Move down on one row, however its name wraps.
			const rows = await order
				.getByRole( 'listitem' )
				.evaluateAll( ( items ) =>
					items.map( ( item ) =>
						Array.from( item.querySelectorAll( 'button' ) ).map(
							( button ) =>
								Math.round( button.getBoundingClientRect().top )
						)
					)
				);
			expect( rows ).toHaveLength( 4 );
			for ( const [ up, down ] of rows ) {
				expect( down, 'Move down on the row of Move up' ).toBe( up );
			}
			await axe( page, "the Mixed pack's search across its card", PANEL );
		} finally {
			wp( `eval "delete_post_meta( ${ pack }, '_cbuild_pack' );"` );
			wp( `wc product delete ${ long } --force=true --user=1` );
		}
	} );

	// The 1.8.0 release audit's UX-2 (D-2059): the Mixed pack's wheels were put in order by dragging their chips alone
	// (WCAG 2.5.7). Each wheel now has Move up and Move down, and the order they make is the one saved.
	test( "the Mixed pack's wheels are put in order by keyboard", async ( {
		page,
	} ) => {
		const PANEL = '#cbuild_part_specs';
		const id = ( sku: string ) =>
			wp( `wc product list --sku=${ sku } --field=id --user=1` ).trim();
		const pack = id( 'cart-test-wheels' );
		const [ w52, w56, w58 ] = [ '52', '56', '58' ].map( ( size ) =>
			id( `builder-test-wheels-${ size }` )
		);
		const saved = () =>
			JSON.parse(
				wp(
					`eval "echo wp_json_encode( get_post_meta( ${ pack }, '_cbuild_pack', true ) );"`
				)
			) as { wheels: number[] };
		wp(
			`eval "update_post_meta( ${ pack }, '_cbuild_pack', array( 'wheels' => array( ${ w52 }, ${ w56 }, ${ w58 } ), 'mixed' => false ) );"`
		);
		try {
			await login( page );
			await edit( page, 'cart-test-wheels', 'Cart test wheels' );
			await tab( page, PANEL );
			await open( page, PANEL, 'Wheel pack' );
			const panel = page.locator( PANEL );
			const order = panel.getByRole( 'list', {
				name: 'Order of the wheels in this pack',
			} );
			const wheels = order.getByRole( 'listitem' );
			await expect( wheels ).toHaveCount( 3 );
			await expect( wheels.first() ).toContainText(
				'Builder test wheels 52'
			);
			await expect(
				order.getByRole( 'button', {
					name: /^Move up Builder test wheels 52/,
				} )
			).toBeDisabled();
			await axe( page, 'the Mixed pack, its wheels in order', PANEL );

			// By keyboard alone: the first wheel down one place, and focus stays on it.
			const down = order.getByRole( 'button', {
				name: /^Move down Builder test wheels 52/,
			} );
			await down.focus();
			await page.keyboard.press( 'Enter' );
			await expect( wheels.nth( 1 ) ).toContainText(
				'Builder test wheels 52'
			);
			await expect(
				order.getByRole( 'button', {
					name: /^Move down Builder test wheels 52/,
				} )
			).toBeFocused();
			// The chips follow the order, which is the one posted.
			await expect(
				panel.locator( '.select2-selection__choice' ).first()
			).toContainText( 'Builder test wheels 56' );
			await update( page );
			expect( saved().wheels ).toEqual( [
				Number( w56 ),
				Number( w52 ),
				Number( w58 ),
			] );

			// In the plugin's own French (D-234), in the fr-ca project alone as french.spec.ts is: the compiled French is
			// made when the lanes land (tools/land-i18n.sh), so the other projects would read the .mo before it.
			if ( 'fr-ca' === test.info().project.name ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
				await page.reload();
				await tab( page, PANEL );
				await open( page, PANEL, 'Lot de roues' );
				const ordre = panel.getByRole( 'list', {
					name: 'Ordre des roues de ce lot',
				} );
				await expect( ordre.getByRole( 'listitem' ) ).toHaveCount( 3 );
				await ordre
					.getByRole( 'button', {
						name: /^Monter Builder test wheels 52/,
					} )
					.focus();
				await page.keyboard.press( 'Enter' );
				await expect( page.locator( '#a11y-speak-polite' ) ).toHaveText(
					/^Builder test wheels 52\b.* est maintenant la roue 1 sur 3\.$/
				);
				await axe( page, 'the Mixed pack in French', PANEL );
			}
		} finally {
			wp( `eval "delete_post_meta( ${ pack }, '_cbuild_pack' );"` );
		}
	} );
} );

test.describe( 'The Part specs panel with no script', () => {
	test.skip(
		( { javaScriptEnabled } ) => javaScriptEnabled,
		'The server form alone, as a browser with no script has it.'
	);

	test( "is the server's form, every control named as it is sent, and none of the kit is loaded", async ( {
		page,
	} ) => {
		const asked: string[] = [];
		page.on( 'request', ( request ) => asked.push( request.url() ) );
		await login( page );
		await edit( page, 'smoke-test-deck', 'Smoke test deck' );
		const panel = page.locator( '#cbuild_part_specs' );
		await expect( panel ).toBeAttached();
		await expect(
			panel.locator(
				'input#cbuild-spec-deck-width[name="cbuild_specs[deck_width]"]'
			)
		).toBeAttached();
		await expect(
			panel.locator(
				'input#cbuild-spec-not-offered[name="cbuild_not_offered"]'
			)
		).toBeAttached();
		// Not offered sits beside the rank, after the Layer image.
		const order = await panel
			.locator( '#cbuild-spec-layer, #cbuild-spec-not-offered' )
			.evaluateAll( ( found ) => found.map( ( one ) => one.id ) );
		expect( order ).toEqual( [
			'cbuild-spec-layer',
			'cbuild-spec-not-offered',
		] );
		await expect(
			panel.locator( '.cbuild-form__app' ),
			'nothing drawn in front of it'
		).toHaveCount( 0 );
		// Nor the script the screens share, nor a part DataViews loads once drawn (D-680, D-681).
		expect(
			asked.filter( ( url ) =>
				/\/build\/admin\/(part-specs-form|kit(-[a-z]+)?)\.js/.test(
					url
				)
			)
		).toEqual( [] );
	} );
} );
