import { test, expect } from './support/test';
import { axe } from './support/axe';
import { openProductBoxes, wp } from './support/cli';
import { login } from './support/login';
import {
	editProduct,
	open,
	tab,
	updateProduct,
} from './support/product-editor';

/**
 * The Part specs panel's Mixed pack card (1.8.0, D-1901): a wheel pack's wheels chosen in WooCommerce's own product
 * search, named by its label, spanning its card, and put in order by keyboard as well as by dragging, the order saved.
 * Split from part-specs.spec.ts (D-3516), and picked with it before a commit: tools/browser-php.mjs and tools/focused.sh
 * take a spec named <spec>-<x>.spec.ts as part of <spec>.spec.ts's family.
 */

// Every box of the product editor open, whatever a test before left (#282, D-2454).
test.beforeEach( () => {
	openProductBoxes();
} );

test.describe( 'The Mixed pack card', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"WooCommerce's product data box shows its tabs, and loads and saves variations, with a script."
	);
	// The 1.8.0 release audit's UX-1 (D-2059): the Mixed pack's search had no name, as only the Build tab's searches
	// were named.
	test( "the Mixed pack's search is named", async ( { page } ) => {
		const PANEL = '#cbuild_part_specs';
		await login( page );
		await editProduct( page, 'cart-test-wheels', 'Cart test wheels' );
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
		// A wheel whose chip, "name (SKU)", is wider than the search on a phone, listed in the pack after three, in
		// one call (D-3762).
		const [ pack, long ] = wp(
			`eval '$long = new WC_Product_Simple(); $long->set_name( "Pack test wheels in party yellow 54" ); $long->set_sku( "pack-test-wheels-party-yellow-54" ); $long->set_regular_price( "40" ); $long->set_status( "publish" ); $long->save(); $pack = wc_get_product_id_by_sku( "cart-test-wheels" ); $wheels = array_map( fn( $size ) => wc_get_product_id_by_sku( "builder-test-wheels-$size" ), array( 52, 56, 58 ) ); $wheels[] = $long->get_id(); update_post_meta( $pack, "_cbuild_pack", array( "wheels" => $wheels, "mixed" => false ) ); echo $pack, " ", $long->get_id();'`
		).split( ' ' );
		try {
			await login( page );
			await editProduct( page, 'cart-test-wheels', 'Cart test wheels' );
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
			wp(
				`eval "delete_post_meta( ${ pack }, '_cbuild_pack' ); wc_get_product( ${ long } )->delete( true );"`
			);
		}
	} );

	// The 1.8.0 release audit's UX-2 (D-2059): the Mixed pack's wheels were put in order by dragging their chips alone
	// (WCAG 2.5.7). Each wheel now has Move up and Move down, and the order they make is the one saved.
	test( "the Mixed pack's wheels are put in order by keyboard", async ( {
		page,
	} ) => {
		const PANEL = '#cbuild_part_specs';
		// The pack and its three wheels, listed in it in that order, in one call (D-3762).
		const [ pack, w52, w56, w58 ] = wp(
			`eval '$pack = wc_get_product_id_by_sku( "cart-test-wheels" ); $wheels = array_map( fn( $size ) => wc_get_product_id_by_sku( "builder-test-wheels-$size" ), array( 52, 56, 58 ) ); update_post_meta( $pack, "_cbuild_pack", array( "wheels" => $wheels, "mixed" => false ) ); echo $pack, " ", implode( " ", $wheels );'`
		).split( ' ' );
		const saved = () =>
			JSON.parse(
				wp(
					`eval "echo wp_json_encode( get_post_meta( ${ pack }, '_cbuild_pack', true ) );"`
				)
			) as { wheels: number[] };
		try {
			await login( page );
			await editProduct( page, 'cart-test-wheels', 'Cart test wheels' );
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
			await updateProduct( page );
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
