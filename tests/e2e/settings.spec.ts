import { test, expect, Page, answered, inLocale } from './support/test';
import { axe } from './support/axe';
import { firstCells, moveRow } from './support/admin-kit/rows';
import { login } from './support/login';
import { wp } from './support/cli';

/**
 * WooCommerce > Settings > Builder on the admin kit (M15, #156, D-608): DataForm in four cards over the tab's own
 * form. The mapping is a table with an Add and Edit modal, whose Unit shows only for a length and which refuses a line
 * another holds; which source wins is the three sources, only moved; the rare settings are in shut cards. One Save,
 * WooCommerce's, all or nothing, with the server's refusal named on its field. The form with no script is the page, as
 * SettingsPageTest holds; WooCommerce keeps its save button off until a script sees a change, so it is not run here.
 */

const TAB = '/wp-admin/admin.php?page=wc-settings&tab=cbuild';

async function save( page: Page ) {
	await answered( page, () =>
		// WooCommerce's own button, by its class: its name is WooCommerce's to translate.
		page.locator( 'button.woocommerce-save-button' ).click()
	);
}

// The tab as a new shop has it, whatever an earlier run left.
function reset() {
	wp( 'option delete cbuild_settings' );
}

// Each row's first cell, in order, for a list by its label.
function cells( page: Page, list: string ) {
	return firstCells( page, page, list );
}

// A fixed set's row moved by its own arrow button (support/admin-kit/rows.ts).
async function move( page: Page, list: string, first: string, action: string ) {
	await moveRow( page, page, list, first, action );
}

test.describe( 'WooCommerce > Settings > Builder', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"WooCommerce's settings screen keeps its save button disabled until a script sees a change."
	);
	// Each test starts from no settings, and the file leaves none behind: the reset after each test was the next
	// one's before it, a WP-CLI call each (D-3762).
	test.beforeEach( () => reset() );
	test.afterAll( () => reset() );

	test( 'the mapping is added in a modal that shows Unit for a length and refuses a line twice, and the sources move', async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( TAB );
		const kit = page.locator( '.cbuild-form__app' );
		await expect( page.locator( '.cbuild-form__server' ) ).toBeHidden();
		const empty = kit.getByText( 'No attribute feeds a spec yet.', {
			exact: false,
		} );
		await expect( empty ).toBeVisible();
		// The empty mapping's words start where its Add button does, not centred over it (Should 2, D-1063): their
		// left edges, or their right edges in a language written right to left.
		const rtl = await page.evaluate( () => 'rtl' === document.dir );
		const start = ( box: { x: number; width: number } | null ) =>
			null === box ? NaN : box.x + ( rtl ? box.width : 0 );
		const words = start( await empty.boundingBox() );
		const button = start(
			await kit
				.getByRole( 'button', { name: 'Add a mapping' } )
				.boundingBox()
		);
		expect(
			Math.abs( words - button ),
			"the empty mapping's words line up with its button"
		).toBeLessThanOrEqual( 1 );
		await axe( page, 'the Builder tab on the kit', '#mainform' );

		const add = kit.getByRole( 'button', { name: 'Add a mapping' } );
		const modal = page.getByRole( 'dialog', { name: 'Add a mapping' } );
		await add.click();
		await modal.getByLabel( 'Attribute' ).fill( 'pa_width' );
		await modal.getByLabel( 'Spec' ).selectOption( 'deck_width' );
		await modal.getByLabel( 'Unit' ).selectOption( 'mm' );
		await axe( page, "the mapping's modal", '[role="dialog"]' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal ).toHaveCount( 0 );
		await expect( cells( page, 'Attribute mapping' ) ).toHaveText( [
			'pa_width',
		] );

		// The same attribute for the same spec is refused in the modal, which says why and stays open.
		await add.click();
		await modal.getByLabel( 'Attribute' ).fill( 'pa_width' );
		await modal.getByLabel( 'Spec' ).selectOption( 'deck_width' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal.getByRole( 'alert' ) ).toHaveText(
			'This attribute already feeds this spec.'
		);
		// A spec that is not a length has no unit to choose.
		await modal.getByLabel( 'Spec' ).selectOption( 'hole_pattern' );
		await expect( modal.getByRole( 'alert' ) ).toHaveCount( 0 );
		await expect( modal.getByLabel( 'Unit' ) ).toHaveCount( 0 );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal ).toHaveCount( 0 );

		// Which source wins: three rows, only moved.
		const sources = 'Which source wins';
		await expect( cells( page, sources ) ).toHaveText( [
			"The maker's chart",
			"The part's own field",
			'A mapped attribute',
		] );
		await expect(
			page
				.getByRole( 'group', { name: sources } )
				.getByRole( 'button', { name: /^Add/ } )
		).toHaveCount( 0 );
		await move( page, sources, 'A mapped attribute', 'Move up' );
		await move( page, sources, 'A mapped attribute', 'Move up' );
		// Each move said, as the Build tab's Slots say theirs (#203).
		await expect( page.locator( '#a11y-speak-polite' ) ).toHaveText(
			'A mapped attribute is now source 1 of 3.'
		);

		await save( page );
		await expect( page.locator( '#message.updated' ) ).toBeVisible();
		await expect( cells( page, 'Attribute mapping' ) ).toHaveText( [
			'pa_width',
			'pa_width',
		] );
		await expect( cells( page, sources ) ).toHaveText( [
			'A mapped attribute',
			"The maker's chart",
			"The part's own field",
		] );
		expect(
			JSON.parse( wp( 'option get cbuild_settings --format=json' ) )
				.source_order
		).toEqual( [ 'attribute', 'table', 'field' ] );
	} );

	// #400: DataViews 22 draws a row action's label as its text and never its icon, so each move read "Move down The
	// maker's chart" in the row. Each is an arrow alone, named by its row for a screen reader and in its tooltip, at
	// every width, in English and in the plugin's French (D-4080).
	test( "the sources' moves are arrows alone, named by their row and shown in a tooltip", async ( {
		page,
	}, info ) => {
		const french = 'fr-ca' === info.project.name;
		if ( french ) {
			await page.setExtraHTTPHeaders( {
				'x-cbuild-e2e-locale': 'fr_CA',
				'x-cbuild-e2e-translated': '1',
			} );
		}
		const said = french
			? {
					list: 'Quelle source l’emporte',
					first: 'Le tableau du fabricant',
					down: 'Descendre Le tableau du fabricant',
					up: 'Monter Un attribut associé',
				}
			: {
					list: 'Which source wins',
					first: "The maker's chart",
					down: "Move down The maker's chart",
					up: 'Move up A mapped attribute',
				};
		await login( page );
		await page.goto( TAB );
		const group = page.getByRole( 'group', { name: said.list } );
		const row = group.getByRole( 'row' ).filter( {
			has: page.getByRole( 'cell', { name: said.first, exact: true } ),
		} );
		const arrow = row.getByRole( 'button', {
			name: said.down,
			exact: true,
		} );
		await expect( arrow ).toHaveAccessibleName( said.down );
		await expect(
			arrow.locator( 'svg[data-icon="arrow-down"]' )
		).toBeVisible();
		// Nothing but the arrow shows: no button of the list's rows has words of its own.
		const buttons = group.locator( 'tbody' ).getByRole( 'button' );
		await expect( buttons ).toHaveCount( 4 );
		for ( const button of await buttons.all() ) {
			expect( ( await button.innerText() ).trim() ).toBe( '' );
		}
		await expect(
			group
				.locator( 'tbody' )
				.getByRole( 'button', { name: said.up, exact: true } )
		).toHaveCount( 1 );
		// The name shown on hover where the screen has a pointer that hovers, and on focus from a keyboard on every
		// screen, a phone's too, and Escape puts it away (WCAG 1.4.13). WordPress's tooltip opens on neither a touch
		// nor a phone's hover, which a phone has not: a tap moves the row, and a screen reader reads the name. A mouse
		// comes to the arrow by moving: WordPress's tooltip (Ariakit) opens only for a move it sees, and Linux WebKit's
		// first move after a page loads carries none (movementX and screenX 0), so the pointer moves once before it
		// comes to the arrow.
		const tip = page.getByRole( 'tooltip' );
		if (
			await page.evaluate( () => matchMedia( '(hover: hover)' ).matches )
		) {
			await page.mouse.move( 1, 1 );
			await arrow.hover();
			await expect( tip ).toHaveText( said.down );
			await page.keyboard.press( 'Escape' );
			await expect( tip ).toBeHidden();
			await page.mouse.move( 0, 0 );
		}
		await arrow.focus();
		await page.keyboard.press( 'Shift+Tab' );
		await page.keyboard.press( 'Tab' );
		await expect( arrow ).toBeFocused();
		await expect( tip ).toHaveText( said.down );
		await page.keyboard.press( 'Escape' );
		await expect( tip ).toBeHidden();
		await expect( arrow ).toBeFocused();
		await axe( page, 'the sources and their arrows', '#mainform' );
	} );

	test( "the rare settings wait in shut cards, and the server's refusal opens its card and is named on its field", async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( TAB );
		const kit = page.locator( '.cbuild-form__app' );
		const rate = kit.getByLabel( 'Requests a minute from one address' );
		await expect( rate ).toBeHidden();

		await kit
			.getByRole( 'button', { name: 'Advanced: visitor requests' } )
			.click();
		await rate.fill( '60' );
		await kit.getByLabel( 'Trusted proxy header' ).fill( 'Not a header' );
		await save( page );

		const refusal =
			"Type the header's name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.";
		const summary = page.locator( '.cbuild-form__summary' );
		await expect( summary ).toBeFocused();
		await expect( summary ).toContainText(
			'1 field needs a change before the form can be saved.'
		);
		await expect( kit.getByText( refusal ) ).toBeVisible();
		await axe( page, 'a refused setting', '#mainform' );
		await summary
			.getByRole( 'link', { name: `Trusted proxy header: ${ refusal }` } )
			.click();
		await expect( kit.getByLabel( 'Trusted proxy header' ) ).toBeFocused();
		await expect( rate ).toHaveValue( '60' );
		// All or nothing: the rate typed beside the refused header is not saved either.
		expect(
			wp( 'option list --search=cbuild_settings --format=count' ).trim()
		).toBe( '0' );

		await kit
			.getByLabel( 'Trusted proxy header' )
			.fill( 'X-Forwarded-For' );
		await expect( kit.getByText( refusal ) ).toHaveCount( 0 );
		await save( page );
		await expect( page.locator( '#message.updated' ) ).toBeVisible();
		await kit
			.getByRole( 'button', { name: 'Advanced: visitor requests' } )
			.click();
		await expect( rate ).toHaveValue( '60' );
	} );

	test( "the kits' own features card is drawn as the shut cards above it: full width, its title where theirs is and its chevron on the right", async ( {
		page,
	} ) => {
		// The suite's shop has kits that set features of their own (fixtures/shop.php), so the card is drawn (D-4075).
		await login( page );
		await page.goto( TAB );
		const above = page
			.locator( '.cbuild-form__app' )
			.getByRole( 'button', { name: 'Advanced: visitor requests' } );
		const own = page.locator( 'details.cbuild-kits-own' );
		const summary = own.locator( 'summary' );
		await expect( summary ).toBeVisible();
		const box = async ( one: ReturnType< Page[ 'locator' ] > ) =>
			( await one.boundingBox() )!;
		// Where a line starts, in the page's direction: the right edge in right-to-left.
		const rtl = await page.evaluate(
			() => 'rtl' === getComputedStyle( document.body ).direction
		);
		const start = ( one: { x: number; width: number } ) =>
			rtl ? one.x + one.width : one.x;
		const theirs = await box( above );
		const mine = await box( summary );
		expect( Math.abs( mine.x - theirs.x ) ).toBeLessThanOrEqual( 1 );
		expect( Math.abs( mine.width - theirs.width ) ).toBeLessThanOrEqual(
			2
		);
		const theirTitle = await box(
			above.getByText( 'Advanced: visitor requests', { exact: true } )
		);
		const myTitle = await box(
			summary.getByText( 'Kits that set their own features', {
				exact: true,
			} )
		);
		// Its heading stands before the card, for a screen reader's list of headings, not inside the summary (A-13).
		await expect(
			page.getByRole( 'heading', {
				name: 'Kits that set their own features',
			} )
		).toHaveCount( 1 );
		await expect( summary.getByRole( 'heading' ) ).toHaveCount( 0 );
		expect(
			Math.abs( start( myTitle ) - start( theirTitle ) )
		).toBeLessThanOrEqual( 1 );
		// The title is not squeezed by the count beside it, at a phone's width too: at least as wide as the count.
		const count = await box(
			summary.locator( '.cbuild-kits-own__summary' )
		);
		expect( myTitle.width ).toBeGreaterThanOrEqual( count.width * 0.8 );
		const theirChevron = await box( above.locator( 'svg' ).last() );
		const myChevron = await box( summary.locator( 'svg' ) );
		expect(
			Math.abs( start( myChevron ) - start( theirChevron ) )
		).toBeLessThanOrEqual( 1 );

		await summary.click();
		await expect( own ).toHaveAttribute( 'open', '' );
		await expect( own.getByRole( 'table' ) ).toBeVisible();
		await axe(
			page,
			"the kits' own features, open",
			'details.cbuild-kits-own'
		);
	} );

	// The pre-audit walkthrough's defect 11 (D-3296): DataForm's number control brought 250 down to 200 as it was left,
	// and the save said only "Your settings have been saved.". A whole number past its range is now sent as typed, and
	// the server refuses it on its field, as the form with no script has it.
	test( 'a whole number past its range is refused on its field, not brought within it unsaid', async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( TAB );
		const kit = page.locator( '.cbuild-form__app' );
		await kit
			.getByRole( 'button', { name: 'Proofs, approval and printing' } )
			.click();
		const least = kit.getByLabel( 'Least resolution to order' );
		await least.fill( '250' );
		await least.blur();
		await expect( least, 'kept as typed' ).toHaveValue( '250' );
		await save( page );
		const refusal = 'Type a whole number from 50 to 200.';
		const summary = page.locator( '.cbuild-form__summary' );
		await expect( summary ).toBeFocused();
		await expect( summary ).toContainText(
			'1 field needs a change before the form can be saved.'
		);
		await expect( kit.getByText( refusal ) ).toBeVisible();
		await expect( least ).toHaveValue( '250' );
		expect(
			wp( 'option list --search=cbuild_settings --format=count' ).trim()
		).toBe( '0' );
		await least.fill( '120' );
		await expect( kit.getByText( refusal ) ).toHaveCount( 0 );
		await save( page );
		await expect( page.locator( '#message.updated' ) ).toBeVisible();
		expect(
			JSON.parse( wp( 'option get cbuild_settings --format=json' ) )
				.graphic_least_dpi
		).toBe( 120 );
	} );

	// ALL-M-3 (D-2930): the three cards 1.10.0 added had no browser test, so axe never read them open, nothing saved
	// a field of theirs through the kit, and no refusal was seen to open its card and land on its field.
	test( "the kits' features, the graphics and the printing open, pass axe, save by keyboard and name a refusal on its field", async ( {
		page,
	}, info ) => {
		await login( page );
		await page.goto( TAB );
		const kit = page.locator( '.cbuild-form__app' );
		const cards = [
			'Kit features',
			"Shoppers' own graphics",
			'Proofs, approval and printing',
		];
		const largest = kit.getByLabel( 'Largest file' );
		const bleed = kit.getByLabel( 'Print bleed' );
		const guide = kit.getByRole( 'radiogroup', {
			name: 'Help me choose',
		} );
		for ( const field of [ largest, bleed, guide ] ) {
			await expect( field ).toBeHidden();
		}
		for ( const card of cards ) {
			await kit.getByRole( 'button', { name: card } ).click();
		}
		for ( const field of [ largest, bleed, guide ] ) {
			await expect( field ).toBeVisible();
		}
		await axe( page, 'the three cards of 1.10.0, open', '#mainform' );

		// By keyboard alone: a number typed over, a radio moved by its arrow, and a bleed no parser reads.
		await largest.focus();
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.type( '12' );
		await guide.getByRole( 'radio', { name: 'On' } ).focus();
		await page.keyboard.press( 'ArrowDown' );
		await expect(
			guide.getByRole( 'radio', { name: 'Off' } )
		).toBeChecked();
		await bleed.focus();
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.type( '1/8' );
		await save( page );

		// The page writes its numbers as the project's locale does (WordPress's number_format_i18n()).
		const refusal = inLocale(
			info.project.name,
			'Type the bleed in inches, from 0 to 0.5, with up to three decimals, such as 0.125.'
		);
		const summary = page.locator( '.cbuild-form__summary' );
		await expect( summary ).toBeFocused();
		await expect( summary ).toContainText(
			'1 field needs a change before the form can be saved.'
		);
		// The refusal opens its card; the two with nothing refused are shut again.
		await expect( kit.getByText( refusal ) ).toBeVisible();
		await expect( bleed ).toBeVisible();
		await expect( largest ).toBeHidden();
		await axe( page, 'a refused print setting', '#mainform' );
		await summary
			.getByRole( 'link', { name: `Print bleed: ${ refusal }` } )
			.click();
		await expect( bleed ).toBeFocused();
		await expect( bleed ).toHaveValue( '1/8' );
		// All or nothing: neither the file's size nor the feature typed beside the refused bleed is saved.
		expect(
			wp( 'option list --search=cbuild_settings --format=count' ).trim()
		).toBe( '0' );

		// A comma, as a French keypad types the decimal point (D-2924).
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.type( '0,25' );
		await expect( kit.getByText( refusal ) ).toHaveCount( 0 );
		await save( page );
		await expect( page.locator( '#message.updated' ) ).toBeVisible();
		const stored = JSON.parse(
			wp( 'option get cbuild_settings --format=json' )
		);
		expect( [
			stored.graphic_megabytes,
			stored.graphic_print_bleed,
			stored.switch_defaults.guide,
		] ).toEqual( [ 12, '0.25', false ] );
		for ( const card of cards ) {
			await kit.getByRole( 'button', { name: card } ).click();
		}
		await expect( largest ).toHaveValue( '12' );
		await expect( bleed ).toHaveValue( '0.25' );
		await expect(
			guide.getByRole( 'radio', { name: 'Off' } )
		).toBeChecked();
	} );

	test( 'the builds and new kits are saved by keyboard', async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( TAB );
		const kit = page.locator( '.cbuild-form__app' );
		const discount = kit.getByLabel( 'Build discount (%)' );
		await discount.focus();
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.type( '7.5' );
		await kit
			.getByRole( 'radio', { name: 'The kit and every part' } )
			.check();
		// The Recommended order (the options audit's B1, D-661): best-selling first until the shop chooses its own.
		const order = kit.getByRole( 'radiogroup', {
			name: 'Recommended order',
		} );
		await expect(
			order.getByRole( 'radio', { name: 'Featured, then by popularity' } )
		).toBeChecked();
		await order
			.getByRole( 'radio', { name: "The shop's own order" } )
			.check();
		await kit.getByRole( 'button', { name: 'New kits' } ).click();
		await kit
			.getByLabel( 'Assembly time', { exact: true } )
			.fill( '2 business days' );
		await save( page );
		await expect( page.locator( '#message.updated' ) ).toBeVisible();

		await expect( discount ).toHaveValue( '7.5' );
		await expect(
			kit.getByRole( 'radio', { name: 'The kit and every part' } )
		).toBeChecked();
		await expect(
			order.getByRole( 'radio', { name: "The shop's own order" } )
		).toBeChecked();
		await kit.getByRole( 'button', { name: 'New kits' } ).click();
		await expect(
			kit.getByLabel( 'Assembly time', { exact: true } )
		).toHaveValue( '2 business days' );
	} );

	// Cowork's 1.11.0 review, #363: the kit drew no card's description and only each field's short help, so the kits
	// that keep their own features (#347) and the plugin's reasons to copy (#353) were only on the page it hides.
	test( "each card says what it is for under its heading, and the reasons field says what a typed one replaces and lists the plugin's own", async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( TAB );
		const kit = page.locator( '.cbuild-form__app' );
		await expect(
			kit.getByText(
				'What every build is sold on, and the order each step lists its parts in.'
			)
		).toBeVisible();
		await kit.getByRole( 'button', { name: 'Kit features' } ).click();
		await expect(
			kit.getByText(
				'A kit set up before these defaults existed keeps its own features, and is listed under the cards.',
				{ exact: false }
			)
		).toBeVisible();
		await kit
			.getByRole( 'button', { name: 'Advanced: visitor requests' } )
			.click();
		await expect(
			kit.getByText(
				"Counts each visitor's requests by IP address. The address is never stored: a scrambled form of it is kept for the minute it is counted in."
			)
		).toBeVisible();
		await kit
			.getByRole( 'button', { name: 'Proofs, approval and printing' } )
			.click();
		const reasons = kit.getByLabel( 'Reasons to refuse a graphic' );
		// The help tied to the field, so a screen reader hears it with the field.
		await expect( reasons ).toHaveAccessibleDescription(
			/A reason typed here takes the place of all three/
		);
		await expect(
			kit.getByText(
				`"The graphic uses art you don't own or have permission to print.", "The graphic is too low in resolution to print well on the deck." and "The graphic shows something the shop doesn't print."`
			)
		).toBeVisible();
		await axe(
			page,
			'the cards with their descriptions, open',
			'#mainform'
		);
	} );
} );
