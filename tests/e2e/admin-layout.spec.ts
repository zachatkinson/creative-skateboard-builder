import { test, expect, Page } from './support/test';
import { openProductBoxes } from './support/cli';
import { login } from './support/login';

/**
 * Every screen of the admin kit, on a desktop 1440 pixels wide, with each card opened: every label and legend that
 * is drawn lies inside its card (or the kit's box, where a field is in no card) and over none of its controls (D-770).
 * The M15 walkthrough found most of the Build tab's labels off the card's left edge, pushed there by WooCommerce's
 * rule for an options panel's labels (float, 150 pixels wide, a margin of -150), while every test found each control
 * by its label and passed: a label hidden that way is still a label. WooCommerce drops the rule under 500 pixels, so
 * the phone projects never saw it, and no visual baseline covers the admin.
 */

const PRODUCTS = '/wp-admin/edit.php?post_type=product&s=';

// A product's editor, found by its name, with one of its tabs open. WooCommerce binds its tabs once its script has run.
async function product(
	page: Page,
	search: string,
	name: string,
	panel: string
) {
	await page.goto( PRODUCTS + encodeURIComponent( search ) );
	await page
		.locator( '#the-list' )
		.getByRole( 'link', { name, exact: true } )
		.first()
		.click();
	await expect( page.locator( '#woocommerce-product-data' ) ).toBeVisible( {
		timeout: 15_000,
	} );
	// A panel that loads the admin kit when it is first opened (part-specs.ts) names the kit's scripts: the test waits
	// for each to arrive, the kit's own sign that it can draw, not a fixed 5 s from the press. On a heavy run the
	// panel showed before them (#194).
	const kit = (
		( await page.locator( panel ).getAttribute( 'data-cbuild-kit' ) ) ?? ''
	)
		.split( ' ' )
		.filter( ( address ) => '' !== address );
	const arrived = Promise.all(
		kit.map( ( address ) =>
			page.waitForResponse(
				( response ) => response.url() === address && response.ok()
			)
		)
	);
	await expect( async () => {
		await page.locator( `a[href="${ panel }"]` ).click();
		await expect( page.locator( panel ) ).toBeVisible( { timeout: 2000 } );
	} ).toPass();
	await arrived;
}

const SCREENS: Array< {
	name: string;
	region: string;
	open: ( page: Page ) => Promise< unknown >;
} > = [
	{
		name: 'Settings',
		region: '#wpbody-content',
		open: ( page ) =>
			page.goto( '/wp-admin/admin.php?page=wc-settings&tab=cbuild' ),
	},
	{
		name: "a kit's Build tab",
		region: '#cbuild_build',
		open: ( page ) =>
			product(
				page,
				'Build tab test kit',
				'Build tab test kit',
				'#cbuild_build'
			),
	},
	{
		name: "a part's Part specs",
		region: '#cbuild_part_specs',
		// A deck the Builder test kit takes, which reads as the fixture makes it. The smoke test deck is taken only by
		// the Build tab test kit, which reads once a Build tab test has saved it: on a fresh site, as CI's, this ran
		// first and found no Part specs (D-1024).
		open: ( page ) =>
			product(
				page,
				'builder-test-deck-8-25',
				'Builder test deck 8.25',
				'#cbuild_part_specs'
			),
	},
	// Spec tables' own form, Add a chart, is in the header's modal with a script (D-1021): its one field, in the
	// modal's box. A chart's page holds the screen's cards.
	{
		name: "Spec tables' Add chart",
		region: '[role="dialog"]',
		open: async ( page ) => {
			await page.goto( '/wp-admin/admin.php?page=cbuild' );
			await page
				.locator( '.cbuild-header' )
				.getByRole( 'button', { name: 'Add a chart', exact: true } )
				.click();
		},
	},
	{
		name: "a maker's chart",
		region: '#wpbody-content',
		open: async ( page ) => {
			await page.goto( '/wp-admin/admin.php?page=cbuild' );
			await page
				.locator( '#wpbody-content' )
				.getByRole( 'link', { name: 'Independent', exact: true } )
				.first()
				.click();
		},
	},
	{
		name: 'the import',
		region: '#wpbody-content',
		open: ( page ) =>
			page.goto( '/wp-admin/admin.php?page=cbuild&tab=import' ),
	},
];

// Opens each shut card of the kit in the region, by its heading's button, until none is left shut.
async function openAll( page: Page, region: string ) {
	const shut = page.locator(
		`${ region } .cbuild-form__app .dataforms-layouts-card__field [role="button"][aria-expanded="false"]`
	);
	for ( let left = await shut.count(); left > 0; left = await shut.count() ) {
		await shut.first().click();
	}
}

// Each label and legend drawn in the region's kit, with what is wrong with its place: outside its card, or over one
// of its controls. A label hidden for a screen reader alone (a box a pixel wide), or in a shut `details`, is not
// drawn, and is left out.
async function misplaced( page: Page, region: string ) {
	return page.locator( region ).evaluate( ( root ) => {
		const inside = ( a: DOMRect, b: DOMRect ) =>
			a.left >= b.left - 1 &&
			a.right <= b.right + 1 &&
			a.top >= b.top - 1 &&
			a.bottom <= b.bottom + 1;
		const overlap = ( a: DOMRect, b: DOMRect ) =>
			Math.max(
				0,
				Math.min( a.right, b.right ) - Math.max( a.left, b.left )
			) *
				Math.max(
					0,
					Math.min( a.bottom, b.bottom ) - Math.max( a.top, b.top )
				) >
			1;
		const found: string[] = [];
		let checked = 0;
		for ( const app of Array.from(
			root.querySelectorAll( '.cbuild-form__app' )
		) ) {
			for ( const label of Array.from(
				app.querySelectorAll< HTMLElement >( 'label, legend' )
			) ) {
				const box = label.getBoundingClientRect();
				// A shut `details` lays out what it holds but draws none of it.
				if (
					box.width <= 1 ||
					box.height <= 1 ||
					! label.checkVisibility( { visibilityProperty: true } )
				) {
					continue;
				}
				checked++;
				const name = ( label.textContent || '' ).trim().slice( 0, 60 );
				const card =
					label.closest( '.dataforms-layouts-card__field' ) ?? app;
				if ( ! inside( box, card.getBoundingClientRect() ) ) {
					found.push( `${ name }: outside its card` );
				}
				const controls =
					label instanceof HTMLLabelElement
						? [ label.control ]
						: Array.from(
								label.parentElement?.querySelectorAll< HTMLElement >(
									'input:not([type=hidden]), select, textarea'
								) ?? []
							);
				for ( const control of controls ) {
					if (
						control &&
						! label.contains( control ) &&
						overlap( box, control.getBoundingClientRect() )
					) {
						found.push( `${ name }: over its control` );
						break;
					}
				}
			}
		}
		return { checked, found };
	} );
}

// Every box of the product editor open, whatever a test before left (#282, D-2454).
test.beforeEach( () => {
	openProductBoxes();
} );

test.describe( "The admin kit's labels on a desktop", () => {
	test.use( { viewport: { width: 1440, height: 900 } } );

	for ( const screen of SCREENS ) {
		test( `on ${ screen.name }, each label lies inside its card and over none of its controls`, async ( {
			page,
		}, info ) => {
			test.skip(
				'chromium-desktop' !== info.project.name,
				"WooCommerce floats an options panel's labels from 500 pixels up; one engine at one desktop width finds one pushed out."
			);
			await login( page );
			await screen.open( page );
			await expect(
				page.locator( `${ screen.region } .cbuild-form__app` ).first()
			).toBeVisible();
			await openAll( page, screen.region );
			const { checked, found } = await misplaced( page, screen.region );
			expect( checked, 'labels drawn' ).toBeGreaterThan( 0 );
			expect( found ).toEqual( [] );
		} );
	}
} );
