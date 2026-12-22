/**
 * The builder's layout: the board's size on a desktop, and a width's dimmed state and the marks beside the total.
 */
import { axe } from './support/axe';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, type Locator, inLocale } from './support/test';
import { id, linkTo, runPhp } from './support/builder';
import { phpIndexed } from './support/php';

// Cowork's 1.0.0 review, F12 (#97): Board size's labels are "Large, 60 % of the width" and "Balanced, 50 % of the
// width", but the panel stopped growing at 520 or 640 px, so past about 1,300 px the board took more. The board's
// share holds at every desktop width, with the stage on either side.
test.describe( 'Board size on a desktop (#97)', () => {
	for ( const width of [ 1280, 1440, 1920 ] ) {
		test( `keeps the board at 60 % on large and 50 % on balanced at ${ width } px`, async ( {
			page,
		} ) => {
			await page.setViewportSize( { width, height: 900 } );
			// The kit's own page gives the builder the screen's width (D-283).
			await page.goto( BUILDER_KIT_PAGE );
			await expect( page.locator( '.cbuild__layout' ) ).toHaveCSS(
				'display',
				'grid'
			);
			// The builder's own classes for the kit's Layout (templates/builder/builder.php), set here so one kit
			// serves every case; the setting that sets them is the integration suite's.
			const share = ( classes: string[] ) =>
				page.locator( '.cbuild' ).evaluate( ( root, set ) => {
					root.classList.remove(
						'cbuild--balanced',
						'cbuild--stage-right'
					);
					root.classList.add( ...set );
					const layout = root
						.querySelector( '.cbuild__layout' )
						?.getBoundingClientRect();
					const stage = root
						.querySelector( '.cbuild__stage' )
						?.getBoundingClientRect();
					return layout && stage ? stage.width / layout.width : 0;
				}, classes );
			for ( const [ classes, expected ] of [
				[ [], 0.6 ],
				[ [ 'cbuild--balanced' ], 0.5 ],
				[ [ 'cbuild--stage-right' ], 0.6 ],
				[ [ 'cbuild--stage-right', 'cbuild--balanced' ], 0.5 ],
			] as const ) {
				expect(
					await share( [ ...classes ] ),
					`the board's share with ${
						classes.join( ' and ' ) || 'the defaults'
					}`
				).toBeCloseTo( expected, 2 );
			}
		} );
	}
} );

test.describe( "The builder's styles", () => {
	// The measured CSS coverage's unused rules (D-1301): the total's and the chosen width's summaries draw no marker in
	// any engine, by list-style alone. WebKit from Safari 18.4 draws the marker as a list item's, and no longer reads
	// ::-webkit-details-marker, so the rules for it went.
	test( 'draws no marker beside the total or the chosen width', async ( {
		page,
	} ) => {
		await page.goto( linkTo( { step: 'deck', _width: '8in' } ) );
		for ( const summary of [
			'.cbuild-bar__total',
			'.cbuild-width__chosen',
		] ) {
			await expect( page.locator( summary ) ).toBeVisible();
			expect(
				await page.locator( summary ).evaluate( ( shown ) => {
					const own = getComputedStyle( shown );
					const box = shown.getBoundingClientRect();
					const first =
						shown.firstElementChild!.getBoundingClientRect();
					// From the summary's inline start, whichever way its text runs.
					return Math.round(
						'rtl' === own.direction
							? box.right -
									first.right -
									parseFloat( own.paddingRight ) -
									parseFloat( own.borderRightWidth )
							: first.left -
									box.left -
									parseFloat( own.paddingLeft ) -
									parseFloat( own.borderLeftWidth )
					);
				} ),
				`${ summary }'s words at its start`
			).toBe( 0 );
		}
	} );

	// The measured CSS coverage's unused rules (D-1301): a width with no deck in stock is dimmed, and so is a sold-out
	// size beside the picked wheels. The sold-out size is a switched-off control, dimmed at the builder's --cbuild-dim.
	// From 1.13.0 the width is switched off too, "None in stock" (#381, D-3801), its words the builder's muted colour,
	// not faded, so they still read on every theme (the 1.8.0 release audit's UX-3, D-2059).
	test( 'dims a width with no deck in stock and a sold-out size of the wheels picked', async ( {
		page,
		context,
	}, info ) => {
		// The width as the language writes it: fr-ca's decimal comma, its words in English.
		const width = ( name: string ) =>
			page.getByRole( 'button', {
				name: inLocale( info.project.name, name ),
			} );
		const dim = ( shown: Locator ) =>
			shown.evaluate( ( chip ) => getComputedStyle( chip ).opacity );
		const stockCode = ( status: string ) =>
			`$p = wc_get_product( ${ id(
				'builder-test-deck-8-25'
			) } ); $p->set_stock_status( '${ status }' ); $cbuild_index( $p );`;
		const wheels: Record< string, number > = {};
		try {
			runPhp( stockCode( 'outofstock' ) );
			await page.goto( linkTo( { step: 'deck' } ) );
			await expect( width( '8.25″, none in stock' ) ).toBeDisabled();
			await expect( width( '8.25″, none in stock' ) ).toContainText(
				inLocale( info.project.name, 'None in stock' )
			);
			const colour = ( shown: Locator ) =>
				shown.evaluate( ( chip ) => getComputedStyle( chip ).color );
			expect(
				await dim( width( '8.25″, none in stock' ) ),
				'the width with none in stock is not faded'
			).toBe( '1' );
			expect(
				await colour( width( '8.25″, none in stock' ) ),
				'its words in the muted colour'
			).not.toBe( await colour( width( '8″, 1 deck' ) ) );
			expect( await dim( width( '8″, 1 deck' ) ) ).toBe( '1' );
			// On Storefront, whose text is the lightest of the themes the builder is tried on (D-380). axe runs as a
			// script in the page; with no script the colours are the stylesheet's, the same.
			if ( info.project.name !== 'no-js' ) {
				await withLook( context, { theme: 'storefront' } );
				await page.goto( linkTo( { step: 'deck' } ) );
				await expect( width( '8.25″, none in stock' ) ).toBeVisible();
				// Stacked, the bar sticks at the window's foot, and axe counts a target it covers in part as too small
				// wherever the page happens to stand: on webkit-tablet, Storefront's first screen ends on the widths under
				// the bar's top. They are brought into view as a shopper scrolls to them, clear of the bar by the page's
				// scroll padding, as the builder's own axe pass does (D-288, D-388, D-2072).
				// The width's own options, not those of who the board is for above it (#380).
				await page
					.locator( '.cbuild-width .cbuild-width__options' )
					.evaluate( ( options ) =>
						options.scrollIntoView( { block: 'nearest' } )
					);
				await axe(
					page,
					'the widths, one with no deck in stock, on Storefront',
					'.cbuild-width .cbuild-width__options'
				);
				await context.clearCookies( { name: 'cbuild_e2e_theme' } );
			}
			// One call, as each is a WP-CLI start (D-3762): the deck back in stock, and one look of wheels in 52 and 54 mm,
			// the 54 sold out, with their variations' IDs.
			Object.assign(
				wheels,
				JSON.parse(
					phpIndexed(
						`${ stockCode( 'instock' ) } $a = new WC_Product_Attribute(); $a->set_name( 'diameter' ); $a->set_options( array( '52', '54' ) ); $a->set_variation( true ); $p = new WC_Product_Variable( wc_get_product_id_by_sku( 'builder-test-wheels-look' ) ); $p->set_name( 'Builder test look wheels' ); $p->set_sku( 'builder-test-wheels-look' ); $p->set_status( 'publish' ); $p->set_attributes( array( $a ) ); $p->set_category_ids( array( get_term_by( 'slug', 'builder-test-wheels', 'product_cat' )->term_id ) ); $p->save(); foreach ( array( '52' => 'instock', '54' => 'outofstock' ) as $o => $s ) { $v = new WC_Product_Variation( wc_get_product_id_by_sku( 'builder-test-wheels-look-' . $o ) ); $v->set_parent_id( $p->get_id() ); $v->set_sku( 'builder-test-wheels-look-' . $o ); $v->set_attributes( array( 'diameter' => $o ) ); $v->set_regular_price( '31' ); $v->set_stock_status( $s ); $v->update_meta_data( '_cbuild_specs', array( 'wheel_diameter' => $o . '.0000', 'set_size' => '4' ) ); $cbuild_index( $v ); } WC_Product_Variable::sync( $p->get_id() ); $cbuild_index( wc_get_product( $p->get_id() ) ); $ids = array(); foreach ( array( '52', '54' ) as $o ) { $ids[ $o ] = wc_get_product_id_by_sku( 'builder-test-wheels-look-' . $o ); } echo wp_json_encode( $ids );`
					)
				) as Record< string, number >
			);
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					trucks: id( 'builder-test-trucks-139' ),
					wheels: wheels[ '52' ] ?? 0,
					step: 'wheels',
				} )
			);
			const sizes = page.getByRole( 'group', {
				name: 'Size for Builder test look wheels',
			} );
			await expect(
				sizes.getByRole( 'radio', { name: '54 mm, sold out' } )
			).toBeDisabled();
			const chip = ( size: string ) =>
				sizes.locator(
					`input[value="${ wheels[ size ] }"] + .cbuild-chip`
				);
			// The stylesheet's own dimming, read from the page, not a second copy of its number (ALL-J2-18).
			const dimmed = await page.evaluate( () =>
				getComputedStyle(
					document.querySelector( '.cbuild' ) ?? document.body
				)
					.getPropertyValue( '--cbuild-dim' )
					.trim()
			);
			expect( Number( dimmed ), '--cbuild-dim' ).toBeLessThan( 1 );
			expect(
				Number( await dim( chip( '54' ) ) ),
				'the sold-out size'
			).toBeCloseTo( Number( dimmed ), 5 );
			expect( await dim( chip( '52' ) ), 'the size picked' ).toBe( '1' );
			// Where the pointer meets a size: the sold-out one says it can't be picked, the other that it can.
			const pointer = ( shown: Locator ) =>
				shown.evaluate( ( label ) => {
					label.scrollIntoView( { block: 'center' } );
					const box = label.getBoundingClientRect();
					const under = document.elementFromPoint(
						box.left + box.width / 2,
						box.top + box.height / 2
					);
					return under ? getComputedStyle( under ).cursor : '';
				} );
			expect( await pointer( chip( '54' ) ), 'the sold-out size' ).toBe(
				'not-allowed'
			);
			expect( await pointer( chip( '52' ) ), 'the size picked' ).toBe(
				'pointer'
			);
		} finally {
			runPhp(
				`${ stockCode( 'instock' ) } foreach ( array( 'builder-test-wheels-look-52', 'builder-test-wheels-look-54', 'builder-test-wheels-look' ) as $s ) { $i = wc_get_product_id_by_sku( $s ); if ( $i ) { wc_get_product( $i )->delete( true ); } }`
			);
		}
	} );
} );
