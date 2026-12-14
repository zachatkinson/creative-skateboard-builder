import {
	test,
	expect,
	answered,
	inLocale,
	Locator,
	Page,
} from './support/test';
import { axe } from './support/axe';
import { openProductBoxes, wp } from './support/cli';
import { login } from './support/login';

/**
 * The kit's Build tab (milestone 4), on the admin kit from 1.5.0 (#156, D-609): its sections in DataForm's cards over
 * the tab's own form, Slots open and the rest shut with what they hold, Slots and Presets as the server draws them.
 * Set up by keyboard, a wrong value named in WooCommerce's notice with a link that leads to its field while the rest
 * saves, a slot's row and a layer moved by their buttons (WCAG 2.5.7), the trick buttons shown as the 3D view is ticked
 * (F53), and axe-clean in each state. With no script the tab's form is the page, and Update saves it as it stands.
 */

const PANEL = '#cbuild_build';

// The kit is found by its name, which the fixture sets; a kit has no SKU, and its ID differs from site to site.
async function edit( page: Page ) {
	await page.goto(
		'/wp-admin/edit.php?post_type=product&s=Build+tab+test+kit'
	);
	await page
		.locator( '#the-list' )
		.getByRole( 'link', { name: 'Build tab test kit', exact: true } )
		.first()
		.click();
	// The product editor is the heaviest admin page; Firefox on CI's runner took longer than five seconds to show it
	// once (run 43832149023), with the page whole by the failure's snapshot. A page load's wait, not the check's.
	await expect( page.locator( '#woocommerce-product-data' ) ).toBeVisible( {
		timeout: 15_000,
	} );
}

// The page that answers the save is waited for (TEST-4, D-3001): after a test's first Update the address already says
// `message=`, so a wait for it was over at once, and what followed read the page the form was on.
async function update( page: Page ) {
	await answered( page, () => page.locator( '#publish' ).click() );
}

// WooCommerce binds its tabs when its script has run, which at phone width can be after the first click. A click that
// lands on Product data's heading as the page moves shuts the box (#282, D-2454), so the box is opened first, on each
// try, and the link is pressed once it has stopped moving.
async function tab( page: Page ) {
	const toggle = page.locator(
		'#woocommerce-product-data .handle-actions .handlediv'
	);
	const link = page.locator( `a[href="${ PANEL }"]` );
	await page.waitForLoadState( 'load' );
	await expect( async () => {
		if ( 'false' === ( await toggle.getAttribute( 'aria-expanded' ) ) ) {
			await toggle.click();
		}
		await expect( toggle ).toHaveAttribute( 'aria-expanded', 'true', {
			timeout: 2000,
		} );
		const before = await link.boundingBox();
		await page.evaluate(
			() =>
				new Promise( ( done ) =>
					requestAnimationFrame( () => requestAnimationFrame( done ) )
				)
		);
		expect( await link.boundingBox() ).toEqual( before );
		await link.click();
		await expect( page.locator( PANEL ) ).toBeVisible( { timeout: 2000 } );
	} ).toPass();
}

async function type( page: Page, id: string | Locator, text: string ) {
	await ( typeof id === 'string' ? page.locator( id ) : id ).focus();
	await page.keyboard.press( 'ControlOrMeta+a' );
	await page.keyboard.type( text );
}

// DataForm's box, in front of the tab's own form.
function kit( page: Page ) {
	return page.locator( `${ PANEL } .cbuild-form__app` );
}

// A card, opened by its heading's button where it is shut.
async function card( page: Page, name: string ) {
	const button = kit( page )
		.getByRole( 'button', { name, exact: false } )
		.first();
	if ( ( await button.getAttribute( 'aria-expanded' ) ) === 'false' ) {
		await button.click();
	}
	await expect( button ).toHaveAttribute( 'aria-expanded', 'true' );
}

// Each row's first cell, in order, for a list by its label.
function cells( page: Page, list: string ) {
	return kit( page )
		.getByRole( 'group', { name: list } )
		.getByRole( 'row' )
		.filter( { has: page.getByRole( 'cell' ) } )
		.locator( 'td:first-of-type' );
}

// A row's action, from its menu, by the row's first cell.
async function act( page: Page, list: string, first: string, action: string ) {
	await kit( page )
		.getByRole( 'group', { name: list } )
		.getByRole( 'row' )
		.filter( {
			has: page.getByRole( 'cell', { name: first, exact: true } ),
		} )
		.getByRole( 'button', { name: `Actions for ${ first }`, exact: true } )
		.click();
	await page.getByRole( 'menuitem', { name: action } ).click();
	await expect( page.getByRole( 'menuitem', { name: action } ) ).toHaveCount(
		0
	);
}

// A fixed set's row moved by its own arrow button, which it shows in place of a menu (Should 2, D-1063). At a phone's
// width DataViews puts every action of a row in its menu, the arrows with them.
async function move( page: Page, list: string, first: string, action: string ) {
	const row = kit( page )
		.getByRole( 'group', { name: list } )
		.getByRole( 'row' )
		.filter( {
			has: page.getByRole( 'cell', { name: first, exact: true } ),
		} );
	const menu = row.getByRole( 'button', { name: `Actions for ${ first }` } );
	if ( ( page.viewportSize()?.width ?? 0 ) < 768 ) {
		await menu.click();
		await page.getByRole( 'menuitem', { name: action } ).click();
		return;
	}
	await expect(
		menu,
		'a fixed set has no menu: its moves are its buttons'
	).toHaveCount( 0 );
	// Each arrow names its row, so the tab's buttons tell the rows apart (S9-7).
	await expect(
		page.getByRole( 'button', {
			name: `${ action } ${ first }`,
			exact: true,
		} )
	).toHaveCount( 1 );
	await row
		.getByRole( 'button', { name: `${ action } ${ first }`, exact: true } )
		.click();
}

// The slots' labels in the order their rows stand in, the new slot's empty one left out.
async function slots( page: Page ) {
	return (
		await page
			.locator( `${ PANEL } .cbuild-kit-row input[id$="-label"]` )
			.evaluateAll( ( inputs ) =>
				inputs.map( ( input ) => ( input as HTMLInputElement ).value )
			)
	).filter( ( label ) => label !== '' );
}

// Every box of the product editor open, whatever a test before left (#282, D-2454), and the kit written again as the
// fixture makes it (ALL-K-3, D-3000): each test saves the kit and puts it back as its last step, so one that failed in
// between left its change for every test after it.
test.beforeEach( () => {
	openProductBoxes( 'build-tab-kit' );
} );

// With no script, WooCommerce's product data box shows no tab, and the Build tab's form is posted as the server drew it:
// the page an Update saves as it stands (D-609; BuildTabFormTest holds what it holds).
test.describe( 'The Build tab with no script', () => {
	test.skip(
		( { javaScriptEnabled } ) => javaScriptEnabled,
		'The page with no script alone'
	);

	test( "the tab's form is the page, and Update saves it as it stands", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await expect(
			page.locator( `${ PANEL } .cbuild-form__server` )
		).toBeAttached();
		await expect(
			page.locator( `${ PANEL } .cbuild-form__app` )
		).toHaveCount( 0 );
		await expect( page.locator( '#cbuild-kit-slots-1-units' ) ).toHaveValue(
			'2'
		);
		await expect(
			page.locator( '#post [name="cbuild_kit[end]"]' )
		).toHaveCount( 1 );
		// Where the 3D view opens is drawn, hidden, while the kit's board view is the 2D picture (D-660, D-690).
		await expect(
			page.locator( '#cbuild-kit-settings-view_3d_opens' )
		).toBeHidden();
		await expect(
			page.locator( '#cbuild-kit-settings-view_3d_opens' )
		).toHaveValue( 'build' );
		await expect(
			page.locator( '#cbuild-kit-settings-board_view' )
		).toHaveValue( '2d' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await expect( page.locator( '#cbuild-kit-slots-1-units' ) ).toHaveValue(
			'2'
		);
	} );
} );

test.describe( 'The Build tab', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"WooCommerce's product data box shows its tabs with a script."
	);

	test( 'a kit is set up by keyboard, a wrong value is named with a link to its field, and the rest saves', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await expect(
			page.getByRole( 'group', { name: 'Slot: Trucks' } )
		).toBeVisible();
		// The slots in their card, open, as the server drew them; the rest shut, with what they hold.
		await expect(
			kit( page ).locator( '#cbuild-kit-slots-card #cbuild-kit-slots' )
		).toBeVisible();
		await expect(
			page.locator( `${ PANEL } .cbuild-form__server` )
		).toBeHidden();
		await expect(
			kit( page ).getByText( '6 of 6 rules checked' )
		).toBeVisible();
		await expect(
			kit( page ).getByText( 'The 2D picture', { exact: true } )
		).toBeVisible();
		await axe( page, 'the Build tab', PANEL );
		// The start button's switch says what it shows (M12's audit).
		await card( page, 'Layout' );
		await expect(
			kit( page ).getByLabel(
				'Show "Build a complete with this deck" on its parts\' pages'
			)
		).toBeVisible();

		// By keyboard alone: the Trucks slot's settings opened, units that are no number, and a fee.
		const fold = page.locator(
			'#cbuild-kit-slots-1 details.cbuild-kit-fold'
		);
		await fold.locator( '> summary' ).focus();
		await page.keyboard.press( 'Enter' );
		await expect( fold ).toHaveAttribute( 'open', '' );
		await axe( page, 'the Build tab with a slot open', PANEL );
		await type( page, '#cbuild-kit-slots-1-units', 'two' );
		await card( page, 'Assembly' );
		await type( page, kit( page ).getByLabel( /^Fee/ ), '12' );
		await update( page );

		const notices = page.locator( '#woocommerce_errors' );
		await expect( notices ).toContainText(
			"The kit's slots were not saved."
		);
		const link = notices.getByRole( 'link', {
			name: 'The Trucks slot, Units per build: this is not a value the field takes.',
		} );
		await expect( link ).toBeVisible();

		// The link opens the tab and lands on the field, which is marked and tied to the sentence.
		await link.focus();
		await page.keyboard.press( 'Enter' );
		const units = page.locator( '#cbuild-kit-slots-1-units' );
		await expect( page.locator( PANEL ) ).toBeVisible();
		await expect( units ).toBeFocused();
		await expect( units ).toBeInViewport();
		await expect( units ).toHaveValue( 'two' );
		await expect( units ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( units ).toHaveAccessibleDescription(
			/this is not a value the field takes/
		);
		// The fee saved all the same.
		await card( page, 'Assembly' );
		await expect( kit( page ).getByLabel( /^Fee/ ) ).toHaveValue( '12' );
		await axe( page, 'the Build tab with a section not saved', PANEL );

		await type( page, '#cbuild-kit-slots-1-units', '2' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await expect( units ).toHaveValue( '2' );
		await expect( page.locator( `${ PANEL } [aria-invalid]` ) ).toHaveCount(
			0
		);
	} );

	// Cowork's review of 1.5.0, F1 (#200): WooCommerce's searches stand over our selects, and each was read by its
	// value or by nothing, with every slot's settings and the presets open. Each is named by its select's label now.
	test( "each search is named by its field's label, with every slot's settings and the presets open", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Presets' );
		// Every fold of the tab open: each slot's settings and attribute values, and each preset's parts.
		const folds = page.locator(
			`${ PANEL } details:not([open]) > summary`
		);
		while ( ( await folds.count() ) > 0 ) {
			await folds.first().click();
		}
		const trucks = page.locator( '#cbuild-kit-slots-1' );
		await expect(
			trucks.locator( '.select2-container' ).first()
		).toBeVisible();

		// A search for one part: a combobox named by its label, then the part it holds.
		await expect(
			trucks.getByRole( 'combobox', { name: /^Default part/ } )
		).toBeVisible();
		// A search for several: its search box named by its label.
		for ( const label of [ 'Categories', 'Products' ] ) {
			await expect(
				trucks.getByRole( 'textbox', { name: label, exact: true } )
			).toBeAttached();
		}
		// And what a search for several holds stays inside its box: WooCommerce's float for the panel's lists let it
		// spill over the next field at phone width.
		const spilled = await page
			.locator( `${ PANEL } .select2-selection--multiple` )
			.evaluateAll( ( boxes ) =>
				boxes
					.filter( ( box ) => {
						const list = box
							.querySelector( '.select2-selection__rendered' )
							?.getBoundingClientRect();
						const own = box.getBoundingClientRect();
						return (
							undefined !== list &&
							own.height > 0 &&
							list.bottom > own.bottom + 0.5
						);
					} )
					.map( ( box ) => box.getAttribute( 'aria-labelledby' ) )
			);
		expect( spilled ).toEqual( [] );
		// A preset's part, named by its slot.
		await expect(
			page
				.locator( '#cbuild-kit-presets-0' )
				.getByRole( 'combobox', { name: /^Deck/ } )
		).toBeVisible();
		await axe(
			page,
			"the Build tab with every slot's settings and the presets open",
			PANEL
		);
	} );

	// The 1.6.0 audit's S6-2: a kit's screen loads Part specs' script and the Build tab's, and each bound the Choose
	// buttons, so one press opened two media modals, one over the other.
	test( "a preset's Choose opens one media modal, and Escape closes it back to the button", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Presets' );
		await page
			.locator( '#cbuild-kit-presets-0 details:not([open]) > summary' )
			.first()
			.click();
		const choose = page.locator(
			'#cbuild-kit-presets-0 .cbuild-layer__choose'
		);
		await choose.click();
		const modals = page
			.locator( '.media-modal' )
			.filter( { visible: true } );
		await expect( modals ).toHaveCount( 1 );
		await page.keyboard.press( 'Escape' );
		await expect( modals, 'none left behind' ).toHaveCount( 0 );
		await expect( choose ).toBeFocused();
	} );

	// The walkthrough of M15, finding 7 (D-772): a fee of "abc". The section's link led to the server's section behind
	// the kit and left focus on the page; the refusal was listed again under the tab's own summary; and WordPress's
	// "Product updated." said nothing of what was not saved.
	test( "a refused fee is named once, its section's link leads to it, and the update is said to be partial", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Assembly' );
		const fee = kit( page ).getByLabel( /^Fee/ );
		const was = await fee.inputValue();
		await type( page, fee, 'abc' );
		await update( page );

		await expect( page.locator( '#message.updated' ) ).toContainText(
			'Product updated, apart from what the notice above says was not saved.'
		);
		const notices = page.locator( '#woocommerce_errors' );
		await expect( notices.getByRole( 'link' ) ).toHaveText( [
			"The kit's assembly settings were not saved. The Build tab shows them as you typed them, with what to put right.",
			'Fee ($): type a number, such as 0.25.',
		] );
		await notices.getByRole( 'link' ).first().focus();
		await page.keyboard.press( 'Enter' );
		await expect( fee ).toBeFocused();
		await expect( fee ).toHaveValue( 'abc' );
		await expect(
			page.locator( `${ PANEL } .cbuild-form__summary` )
		).toBeHidden();

		await type( page, fee, was );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
	} );

	test( "a slot's row moves by its buttons from the keyboard, and the kit keeps the order", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		const before = await slots( page );
		const last = before.length - 1;
		expect( before[ 0 ] ).toBe( 'Deck' );

		// The row is held by what it is, not by where it stands, since it is about to move.
		const row = page.locator( `${ PANEL } .cbuild-kit-row` ).filter( {
			has: page.locator(
				`input[id$="-label"][value="${ before[ last ] }"]`
			),
		} );
		// Each row's buttons carry the row's name, so a list of the tab's buttons tells them apart.
		await expect(
			page.getByRole( 'button', { name: /^Move up Slot: / } )
		).toHaveCount( before.length );
		const up = row.getByRole( 'button', { name: 'Move up' } );
		const down = row.getByRole( 'button', { name: 'Move down' } );

		// Up one: focus stays on the button, so it can be pressed again.
		await up.focus();
		await page.keyboard.press( 'Enter' );
		const moved = [ ...before ];
		moved.splice( last - 1, 0, ...moved.splice( last, 1 ) );
		expect( await slots( page ) ).toEqual( moved );
		await expect( up ).toBeFocused();
		// A screen reader hears where it went, of the slots the kit has: the row that adds one is not counted (D-774).
		await expect( page.locator( '#a11y-speak-polite' ) ).toHaveText(
			`${ before[ last ] } is now slot ${ last } of ${ before.length }.`
		);
		// The deck's row has nowhere to go up to.
		await expect(
			page
				.locator( `${ PANEL } .cbuild-kit-row` )
				.first()
				.getByRole( 'button', { name: 'Move up' } )
		).toBeDisabled();
		await axe( page, 'the Build tab with a row moved', PANEL );

		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		expect( await slots( page ) ).toEqual( moved );

		// And back down, with Space this time, so the kit is left as it was found.
		const again = down;
		await again.focus();
		await page.keyboard.press( 'Space' );
		expect( await slots( page ) ).toEqual( before );
		// Last again, with nowhere to go down to: the row that adds a slot is not one it can pass (D-774), so focus goes
		// to its other button.
		await expect( again ).toBeDisabled();
		await expect( up ).toBeFocused();
		await update( page );
		await tab( page );
		expect( await slots( page ) ).toEqual( before );
	} );

	// The admin styling research's Should 5 (D-1065): each slot a card closed to one line, headed by its label and how
	// many a build takes, its moves 24 pixel arrows beside the handle; the heading follows the fields as they are typed.
	test( 'each slot is a card of one line, its moves 24 pixel arrows, and its heading follows what is typed', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		const trucks = page.locator( '#cbuild-kit-slots-1' );
		const heading = trucks.locator( '> details > summary' );
		await expect( heading ).toHaveText( /^Trucks\s*2 per build$/ );
		const up = trucks.getByRole( 'button', {
			name: 'Move up Slot: Trucks',
		} );
		const sizes = await page
			.locator( `${ PANEL } .cbuild-kit-slot` )
			.evaluateAll( ( cards ) =>
				cards.map( ( slot ) => {
					const box = slot.getBoundingClientRect();
					const moves = Array.from(
						slot.querySelectorAll( 'button[data-cbuild-move]' )
					).map( ( button ) => {
						const own = button.getBoundingClientRect();
						return [ own.width, own.height ];
					} );
					return { height: Math.round( box.height ), moves };
				} )
			);
		// Every slot shut, one line high (two where a phone wraps its label), the row that adds one with it.
		expect( sizes.length ).toBeGreaterThanOrEqual( 8 );
		for ( const { height, moves } of sizes ) {
			expect( height, 'a shut slot is one line' ).toBeLessThanOrEqual(
				( page.viewportSize()?.width ?? 0 ) < 783 ? 74 : 52
			);
			for ( const [ width, tall ] of moves ) {
				expect(
					width,
					'a move is a 24 pixel target'
				).toBeGreaterThanOrEqual( 24 );
				expect( tall ).toBeGreaterThanOrEqual( 24 );
			}
		}
		// The arrows sit on the heading's line, inside the card.
		const line = await heading.boundingBox();
		const arrow = await up.boundingBox();
		expect(
			arrow &&
				line &&
				arrow.y >= line.y &&
				arrow.y + arrow.height <= line.y + line.height
		).toBe( true );
		await axe( page, 'the Build tab with its slots as cards', PANEL );

		// Opened, the slot's fields show; typed into, its heading follows them.
		await heading.click();
		await expect( trucks.locator( '> details' ) ).toHaveAttribute(
			'open',
			''
		);
		await type( page, '#cbuild-kit-slots-1-label', 'Hangers' );
		await type( page, '#cbuild-kit-slots-1-units', '3' );
		await expect( heading ).toHaveText( /^Hangers\s*3 per build$/ );
		await axe( page, 'the Build tab with a slot open', PANEL );
	} );

	// The 1.7.0 walkthrough's WALK-3 (D-1805): at 390 pixels the Hardware card's name ran into its count, "8 per
	// build". Each name keeps its words whole, with a real gap before its count, which wraps under it where the line
	// has no room.
	test( "at a phone's width each slot's name and count stand apart", async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await login( page );
		await edit( page );
		await tab( page );
		await expect( page.locator( '#cbuild-kit-slots-1' ) ).toBeVisible();
		const crowded = await page
			.locator( `${ PANEL } .cbuild-kit-slot > details > summary` )
			.evaluateAll( ( summaries ) =>
				summaries.flatMap( ( summary ) => {
					const name = summary.querySelector(
						'.cbuild-kit-slot__name'
					);
					const count = summary.querySelector< HTMLElement >(
						'.cbuild-kit-slot__count'
					);
					if ( ! name || ! count || count.hidden ) {
						return [];
					}
					const words = document.createRange();
					words.selectNodeContents( name );
					const text = words.getBoundingClientRect();
					const box = name.getBoundingClientRect();
					const own = count.getBoundingClientRect();
					const beside = own.top < text.bottom - 1;
					// In a right-to-left page the count is to the name's left.
					const rtl = 'rtl' === getComputedStyle( summary ).direction;
					const apart = rtl
						? text.left - own.right
						: own.left - text.right;
					const gap = beside ? apart : 8;
					const over = rtl
						? text.left < box.left - 0.5
						: text.right > box.right + 0.5;
					return over || gap < 8
						? [ `${ name.textContent }: ${ Math.round( gap ) } px` ]
						: [];
				} )
			);
		expect( crowded ).toEqual( [] );
	} );

	// #114: the Width guide, in its card (D-609). The shop's own rows, a list shown while the builder's are not used,
	// started from the builder's; a row removed and one added in the list's modal, saved; the guide hidden; and the
	// builder's rows put back, which leaves the kit as it was found.
	test( "the width guide takes rows of its own, hides, and goes back to the builder's rows", async ( {
		page,
	}, info ) => {
		// The builder's own first row, as the site's locale writes its number: 6,5 in French.
		const smallest = inLocale( info.project.name, '6.5 or smaller' );
		const ROWS = 'Your rows';
		await login( page );
		await edit( page );
		await tab( page );
		await expect(
			kit( page ).getByText( "The builder's rows", { exact: true } )
		).toBeVisible();
		await card( page, 'Width guide' );
		const shown = kit( page ).getByLabel( 'Show the width guide' );
		const plugins = kit( page ).getByLabel( "Use the builder's rows" );
		const rows = kit( page ).getByRole( 'group', { name: ROWS } );
		await expect( shown ).toBeChecked();
		await expect( plugins ).toBeChecked();
		await expect( rows ).toHaveCount( 0 );

		// Off: the builder's rows, to start from.
		await plugins.click();
		await expect( rows ).toBeVisible();
		await expect( cells( page, ROWS ).first() ).toHaveText( smallest );
		await axe( page, 'the Build tab, Width guide', PANEL );
		await act( page, ROWS, smallest, 'Remove' );
		await expect( cells( page, ROWS ).first() ).toHaveText( '7 to 8' );
		await rows.getByRole( 'button', { name: 'Add a row' } ).click();
		const modal = page.getByRole( 'dialog', { name: 'Add a row' } );
		await modal.getByLabel( 'Shoe size' ).fill( 'EU 46' );
		await modal.getByLabel( 'Deck width from' ).fill( '9' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal ).toHaveCount( 0 );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await expect(
			kit( page ).getByText( '4 rows of your own' )
		).toBeVisible();
		await card( page, 'Width guide' );
		await expect( plugins ).not.toBeChecked();
		await expect( cells( page, ROWS ).first() ).toHaveText( '7 to 8' );
		await expect( cells( page, ROWS ).last() ).toHaveText( 'EU 46' );

		// Hidden: its rows are kept.
		await shown.click();
		await update( page );
		await tab( page );
		await expect(
			kit( page ).getByText( 'Hidden', { exact: true } )
		).toBeVisible();
		await card( page, 'Width guide' );
		await expect( cells( page, ROWS ).last() ).toHaveText( 'EU 46' );

		// The builder's rows again, and shown: the kit as it was found.
		await shown.click();
		await plugins.click();
		await update( page );
		await tab( page );
		await expect(
			kit( page ).getByText( "The builder's rows", { exact: true } )
		).toBeVisible();
	} );

	// The walkthrough of M12, finding 9 (D-387): a list cut its chosen option short, "the builder's own otherw", at
	// 1440 px. Each list is as wide as its longest option, up to the field's width.
	test( 'each list shows its options whole on a desktop', async ( {
		page,
	}, info ) => {
		test.skip(
			info.project.name.includes( 'phone' ),
			'A phone is narrower than the longest option; its own picker shows each whole.'
		);
		await page.setViewportSize( { width: 1440, height: 900 } );
		await login( page );
		await edit( page );
		await tab( page );
		const cut = await page
			.locator( `${ PANEL } p.form-field select.short:not([multiple])` )
			.evaluateAll( ( lists ) =>
				lists
					.filter(
						( list ) =>
							( list as HTMLElement ).offsetParent !== null
					)
					.flatMap( ( list ) => {
						const pen = document
							.createElement( 'canvas' )
							.getContext( '2d' );
						if ( ! pen ) {
							return [];
						}
						const select = list as HTMLSelectElement;
						const style = getComputedStyle( select );
						pen.font = `${ style.fontWeight } ${ style.fontSize } ${ style.fontFamily }`;
						const room =
							select.clientWidth -
							parseFloat( style.paddingInlineStart ) -
							parseFloat( style.paddingInlineEnd );
						return [ ...select.options ]
							.filter(
								( option ) =>
									// A pixel for the canvas's measure against layout's: Firefox sizes the list to
									// the text to within it.
									pen.measureText( option.text ).width >
									room + 1
							)
							.map(
								( option ) => `${ select.id }: ${ option.text }`
							);
					} )
			);
		expect( cut, 'options cut short' ).toEqual( [] );
		// Every other field keeps the full width, up to 30em: the lists' own rule is scoped, not forced.
		const narrow = await page
			.locator(
				`${ PANEL } p.form-field :is(input, textarea).short, ${ PANEL } p.form-field .select2-container`
			)
			.evaluateAll( ( fields ) =>
				fields
					.filter(
						( field ) =>
							( field as HTMLElement ).offsetParent !== null
					)
					.flatMap( ( field ) => {
						const line = field.parentElement;
						if ( ! line ) {
							return [];
						}
						const style = getComputedStyle( line );
						const room =
							line.clientWidth -
							parseFloat( style.paddingInlineStart ) -
							parseFloat( style.paddingInlineEnd );
						const full = Math.min(
							room,
							30 *
								parseFloat( getComputedStyle( field ).fontSize )
						);
						const width = field.getBoundingClientRect().width;
						return Math.abs( width - full ) > 1
							? [
									`${ field.id || field.className }: ${ width } of ${ full }`,
								]
							: [];
					} )
			);
		expect( narrow, 'fields narrower than the full width' ).toEqual( [] );
	} );

	// #142: the assembly time in business days, beside the lead time. Typed as "2 - 4", it is kept as "2-4"; past 60
	// it is not saved, and the notice leads to the field in the Assembly card, which opens and shows it as typed.
	test( 'the assembly time in business days is typed beside the lead time, kept as 2-4, and refused past 60', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Assembly' );
		const days = kit( page ).getByLabel( 'Assembly time in business days' );
		await expect( days ).toHaveAccessibleDescription( /from 0 to 60/ );
		// In the Assembly card, after the lead time.
		const labels = await kit( page )
			.locator( 'label' )
			.evaluateAll( ( all ) =>
				all.map( ( one ) => one.textContent?.trim() ?? '' )
			);
		expect( labels.indexOf( 'Assembly time in business days' ) ).toBe(
			labels.indexOf( 'Assembly time' ) + 1
		);

		await type( page, days, '2 - 4' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Assembly' );
		await expect( days ).toHaveValue( '2-4' );

		await type( page, days, '61' );
		await type( page, kit( page ).getByLabel( /^Fee/ ), '14' );
		await update( page );
		// The walkthrough of M12, finding 6 (D-385): the notice names the assembly time alone, and leads to its field.
		await expect(
			page.locator( '#woocommerce_errors' ).getByRole( 'link', {
				name: "The kit's assembly time in business days was not saved. The Build tab shows it as you typed it, with what to put right.",
			} )
		).toBeVisible();
		const link = page.locator( '#woocommerce_errors' ).getByRole( 'link', {
			name: 'Assembly time in business days: type business days from 0 to 60, such as 2 or 2-4.',
		} );
		await link.focus();
		await page.keyboard.press( 'Enter' );
		// The card that holds it is open, and the field is DataForm's, as typed, with what to put right.
		await expect( days ).toBeFocused();
		await expect( days ).toBeInViewport();
		await expect( days ).toHaveValue( '61' );
		// DataForm ties the server's sentence to its control.
		await expect( days ).toHaveAccessibleDescription(
			/from 0 to 60, such as 2 or 2-4/
		);
		await expect(
			kit( page ).getByText(
				'type business days from 0 to 60, such as 2 or 2-4.'
			)
		).toBeVisible();
		// The fee saved all the same.
		await expect( kit( page ).getByLabel( /^Fee/ ) ).toHaveValue( '14' );
		await axe(
			page,
			'the Build tab with an assembly time not saved',
			PANEL
		);

		// Emptied, the kit has none.
		await days.fill( '' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Assembly' );
		await expect( days ).toHaveValue( '' );
		await expect( days ).not.toHaveAccessibleDescription(
			/from 0 to 60, such as 2 or 2-4/
		);
	} );

	// The rules by what they check (D-609), each one's settings shown while it is on.
	test( 'the rules are named by what they check, and a rule switched off hides its settings', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Rules' );
		await expect(
			kit( page ).getByText( 'Quantities are always checked.', {
				exact: false,
			} )
		).toBeVisible();
		const wheels = kit( page ).getByLabel( 'Wheels clear the trucks' );
		const low = kit( page ).getByLabel( 'Largest wheel on a low truck' );
		await expect( wheels ).toBeChecked();
		await expect( low ).toBeVisible();
		await expect( kit( page ).getByText( /\bR[1-8]\b/ ) ).toHaveCount( 0 );
		await axe( page, 'the Build tab, Rules', PANEL );

		await wheels.click();
		await expect( low ).toHaveCount( 0 );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await expect(
			kit( page ).getByText( '5 of 6 rules checked' )
		).toBeVisible();
		await card( page, 'Rules' );
		await expect( wheels ).not.toBeChecked();

		// On again: the kit as it was found.
		await wheels.click();
		await expect( low ).toBeVisible();
		await update( page );
		await tab( page );
		await expect(
			kit( page ).getByText( '6 of 6 rules checked' )
		).toBeVisible();
	} );

	// The picture's layers, a list only moved (D-609).
	test( "the picture's layers move by their row's menu, and the kit keeps the order", async ( {
		page,
	} ) => {
		const LAYERS = 'Layers, from the bottom';
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Picture' );
		await expect( cells( page, LAYERS ) ).toHaveText( [
			'Deck',
			'Grip tape',
			'Trucks',
			'Wheels',
		] );
		await expect(
			kit( page )
				.getByRole( 'group', { name: LAYERS } )
				.getByRole( 'button', { name: /^Add/ } )
		).toHaveCount( 0 );
		// The bottom layer has no Move down, the top one no Move up.
		const layers = kit( page ).getByRole( 'group', { name: LAYERS } );
		await expect(
			layers
				.getByRole( 'row' )
				.filter( {
					has: page.getByRole( 'cell', {
						name: 'Deck',
						exact: true,
					} ),
				} )
				.getByRole( 'button', { name: 'Move up Deck', exact: true } )
		).toHaveCount( 0 );
		await move( page, LAYERS, 'Wheels', 'Move up' );
		await expect( cells( page, LAYERS ) ).toHaveText( [
			'Deck',
			'Grip tape',
			'Wheels',
			'Trucks',
		] );
		// Said, as the Slots say a move (#203).
		await expect( page.locator( '#a11y-speak-polite' ) ).toHaveText(
			'Wheels is now layer 3 of 4, from the bottom.'
		);
		await axe( page, 'the Build tab, Picture', PANEL );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Picture' );
		await expect( cells( page, LAYERS ) ).toHaveText( [
			'Deck',
			'Grip tape',
			'Wheels',
			'Trucks',
		] );

		await move( page, LAYERS, 'Trucks', 'Move up' );
		await update( page );
		await tab( page );
		await card( page, 'Picture' );
		await expect( cells( page, LAYERS ) ).toHaveText( [
			'Deck',
			'Grip tape',
			'Trucks',
			'Wheels',
		] );
	} );

	// ALL-F2-2 (D-2416; WCAG 2.4.3): a layer moved to either end loses the arrow pressed, and focus fell to the page's
	// body. It goes to the row's other arrow. At a phone's width the arrows are in the row's menu, which keeps focus.
	test( 'a layer moved to either end by the keyboard keeps focus on its other arrow', async ( {
		page,
	} ) => {
		test.skip(
			( page.viewportSize()?.width ?? 0 ) < 768,
			"At a phone's width the moves are in the row's menu."
		);
		const LAYERS = 'Layers, from the bottom';
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Picture' );
		const layers = kit( page ).getByRole( 'group', { name: LAYERS } );
		await layers
			.getByRole( 'button', { name: 'Move up Grip tape', exact: true } )
			.focus();
		await page.keyboard.press( 'Enter' );
		await expect( cells( page, LAYERS ) ).toHaveText( [
			'Grip tape',
			'Deck',
			'Trucks',
			'Wheels',
		] );
		await expect(
			layers.getByRole( 'button', {
				name: 'Move down Grip tape',
				exact: true,
			} )
		).toBeFocused();
		await layers
			.getByRole( 'button', { name: 'Move down Trucks', exact: true } )
			.focus();
		await page.keyboard.press( 'Enter' );
		await expect( cells( page, LAYERS ) ).toHaveText( [
			'Grip tape',
			'Deck',
			'Wheels',
			'Trucks',
		] );
		await expect(
			layers.getByRole( 'button', {
				name: 'Move up Trucks',
				exact: true,
			} )
		).toBeFocused();
	} );

	// F53 (#192): the trick buttons shown the moment the 3D view is chosen, not after a save. From 1.5.0 Board view, a
	// radio group of three, in place of the 3D view's switch (#156, D-690), kept as saved.
	test( 'the trick buttons show as Board view takes in 3D, and go with the 2D picture; the choice is kept as saved', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		const board = kit( page ).getByRole( 'radiogroup', {
			name: 'Board view',
		} );
		const flat = board.getByRole( 'radio', {
			name: '2D picture',
			exact: true,
		} );
		const solid = board.getByRole( 'radio', {
			name: '3D view: the board opens in 3D',
		} );
		const both = board.getByRole( 'radio', {
			name: 'Both: the 2D picture with View in 3D',
			exact: true,
		} );
		// From 1.10.0 Shop default first, naming the shop's view (D-2543).
		await expect( board.getByRole( 'radio' ) ).toHaveCount( 4 );
		await expect( board.getByRole( 'radio' ).first() ).toHaveAccessibleName(
			'Shop default (Both: the 2D picture with View in 3D)'
		);
		await expect( flat ).toBeChecked();
		await expect(
			kit( page ).getByLabel( '3D view', { exact: true } )
		).toHaveCount( 0 );
		const tricks = kit( page ).getByLabel( 'Trick buttons' );
		await expect( tricks ).toHaveCount( 0 );
		// And where the view opens (the options audit's T2, D-660): on the build until another place is chosen.
		const opens = kit( page ).getByLabel( 'The 3D view opens on' );
		await expect( opens ).toHaveCount( 0 );
		await solid.check();
		await expect( tricks ).toBeVisible();
		await expect(
			tricks,
			"the kit's own On, as the update wrote it (D-2542)"
		).toHaveValue( '1' );
		await expect( opens ).toBeVisible();
		await expect( opens ).toHaveValue( 'build' );
		await expect( opens.locator( 'option' ) ).toHaveText( [
			'The build, as Reset view shows it',
			'The close-up, as Close up shows it',
			'The top, as Top shows it',
		] );
		await opens.selectOption( 'graphic' );
		await expect(
			page.locator( '#cbuild-kit-settings-view_3d_opens' )
		).toHaveValue( 'graphic' );
		await axe( page, 'the Build tab, Layout with the 3D view', PANEL );
		await both.check();
		await expect( tricks ).toBeVisible();
		await expect( opens ).toBeVisible();
		await flat.check();
		await expect( tricks ).toHaveCount( 0 );
		await expect( opens ).toHaveCount( 0 );
		// Saved, as the kit's other tests find it after: the build's place, which they read.
		await solid.check();
		await opens.selectOption( 'build' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		await expect( solid ).toBeChecked();
		await expect( tricks ).toBeVisible();
		await flat.check();
		await update( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		await expect( flat ).toBeChecked();
	} );

	// Milestone 16's kit switch (M16.md:121, the review's S14): See it at real size shows with the 3D view, on for a kit
	// that never set it, and is kept as saved through the admin kit's form.
	test( 'See it at real size shows with the 3D view, is on for a kit that never set it, and is kept as saved', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		const board = kit( page ).getByRole( 'radiogroup', {
			name: 'Board view',
		} );
		const flat = board.getByRole( 'radio', {
			name: '2D picture',
			exact: true,
		} );
		const solid = board.getByRole( 'radio', {
			name: '3D view: the board opens in 3D',
		} );
		const ar = kit( page ).getByLabel( 'See it at real size', {
			exact: true,
		} );
		await expect( flat ).toBeChecked();
		await expect( ar ).toHaveCount( 0 );
		await solid.check();
		await expect( ar ).toBeVisible();
		// From 1.10.0 the shop's default or the kit's own On or Off (D-2543).
		await expect( ar ).toHaveValue( '1' );
		await ar.selectOption( '0' );
		await expect( ar ).toHaveValue( '0' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		await expect( solid ).toBeChecked();
		await expect( ar ).toHaveValue( '0' );
		await ar.selectOption( 'shop' );
		await update( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		await expect( ar, 'Shop default, kept as saved' ).toHaveValue( 'shop' );
		await ar.selectOption( '1' );
		// Back as the kit's other tests find it: the 2D picture.
		await flat.check();
		await update( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		await expect( flat ).toBeChecked();
	} );

	// L2-5 of milestone 18 (D-1904): the 3D view card, each trick under the Trick buttons, then zoom, pan and each view
	// button, and where the view opens listing only the views left on, as saved.
	test( 'the 3D view card shows each trick with the Trick buttons, and where it opens lists only the views left on', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		const board = kit( page ).getByRole( 'radiogroup', {
			name: 'Board view',
		} );
		const flat = board.getByRole( 'radio', {
			name: '2D picture',
			exact: true,
		} );
		const solid = board.getByRole( 'radio', {
			name: '3D view: the board opens in 3D',
		} );
		const tricks = kit( page ).getByLabel( 'Trick buttons' );
		const ollie = kit( page ).getByLabel( 'Ollie', { exact: true } );
		const top = kit( page ).getByLabel( 'Top', { exact: true } );
		const opens = kit( page ).getByLabel( 'The 3D view opens on' );
		await expect( ollie ).toHaveCount( 0 );
		await solid.check();
		for ( const name of [
			'Ollie',
			'Kickflip',
			'Heelflip',
			'Pop shove-it',
			'360 flip',
			'Zoom',
			'Pan',
			'Top',
			'Underside',
			'Side',
		] ) {
			await expect(
				kit( page ).getByLabel( name, { exact: true } )
			).toBeChecked();
		}
		// From 1.10.0 Close up and the Trick buttons are the shop's default or the kit's own (D-2543).
		await expect(
			kit( page ).getByLabel( 'Close up', { exact: true } )
		).toHaveValue( '1' );
		await tricks.selectOption( '0' );
		await expect( ollie ).toHaveCount( 0 );
		await tricks.selectOption( 'shop' );
		await expect(
			ollie,
			"the shop's default is on, so the tricks show"
		).toBeVisible();
		await tricks.selectOption( '1' );
		await expect( ollie ).toBeVisible();
		await axe( page, 'the Build tab, the 3D view card', PANEL );
		await top.click();
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, '3D view' );
		await expect( top ).not.toBeChecked();
		await expect( opens.locator( 'option' ) ).toHaveText( [
			'The build, as Reset view shows it',
			'The close-up, as Close up shows it',
		] );
		// Back as the kit's other tests find it: Top on, the 2D picture.
		await top.click();
		await card( page, 'Layout' );
		await flat.check();
		await update( page );
		await tab( page );
		await card( page, 'Layout' );
		await expect( flat ).toBeChecked();
	} );

	// #260 (D-2173): where the view opens follows the view buttons as they change, not only as saved. A place whose
	// button goes off leaves the list, and the select moves to the build; a place turned on joins it, and is posted.
	test( 'where the 3D view opens follows the view buttons before the kit is saved (#260)', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Layout' );
		await card( page, '3D view' );
		await kit( page )
			.getByRole( 'radiogroup', { name: 'Board view' } )
			.getByRole( 'radio', { name: '3D view: the board opens in 3D' } )
			.check();
		const top = kit( page ).getByLabel( 'Top', { exact: true } );
		const graphic = kit( page ).getByLabel( 'Close up', {
			exact: true,
		} );
		const opens = kit( page ).getByLabel( 'The 3D view opens on' );
		const posted = page.locator( '#cbuild-kit-settings-view_3d_opens' );
		await opens.selectOption( 'top' );
		await top.click();
		await expect(
			opens.locator( 'option' ),
			'Top, turned off, leaves the list'
		).toHaveText( [
			'The build, as Reset view shows it',
			'The close-up, as Close up shows it',
		] );
		await expect( opens, 'and the select moves to the build' ).toHaveValue(
			'build'
		);
		await expect( posted ).toHaveValue( 'build' );
		await graphic.selectOption( '0' );
		await expect( opens.locator( 'option' ) ).toHaveText( [
			'The build, as Reset view shows it',
		] );
		await top.click();
		await expect(
			opens.locator( 'option' ),
			'Top, turned on, joins it'
		).toHaveText( [
			'The build, as Reset view shows it',
			'The top, as Top shows it',
		] );
		await opens.selectOption( 'top' );
		await expect( posted, 'and is posted' ).toHaveValue( 'top' );
	} );

	// The options audit's S1 and S2 (D-650): Save build and Link to this build, in Layout with the builder's other
	// switches, on for a kit that has neither, and each kept as saved.
	test( 'Save build and Link to this build are switched on, and each is kept as saved', async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Layout' );
		const save = kit( page ).getByLabel( 'Save build', { exact: true } );
		const share = kit( page ).getByLabel( 'Link to this build', {
			exact: true,
		} );
		// From 1.10.0 the shop's default or the kit's own On or Off (D-2543).
		await expect( save ).toHaveValue( '1' );
		await expect( share ).toHaveValue( '1' );
		await expect( save ).toHaveAccessibleDescription(
			/My builds, or offers a way to sign in/
		);
		await expect( share ).toHaveAccessibleDescription(
			/a link shared before still opens/
		);
		await save.selectOption( '0' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Layout' );
		await expect( save ).toHaveValue( '0' );
		await expect( share ).toHaveValue( '1' );
		await save.selectOption( '1' );
		await update( page );
		await tab( page );
		await card( page, 'Layout' );
		await expect( save ).toHaveValue( '1' );
	} );

	// Cowork's 1.10.0 review, #347 (D-3270): a kit that sets its own features is put on the shop's defaults by one box,
	// and each feature's list gives way to it while it is ticked.
	test( "Use the shop's defaults puts every feature on them in one save, and its lists give way while it is ticked", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Layout' );
		const follow = kit( page ).getByLabel( "Use the shop's defaults", {
			exact: true,
		} );
		const save = kit( page ).getByLabel( 'Save build', { exact: true } );
		await expect( follow ).not.toBeChecked();
		await expect( follow ).toHaveAccessibleDescription(
			/follows the shop's defaults/
		);
		await expect( save ).toHaveValue( '1' );
		await follow.check();
		await expect( save ).toHaveCount( 0 );
		await axe( page, "the Build tab on the shop's defaults", PANEL );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await card( page, 'Layout' );
		await expect( follow ).toBeChecked();
		await follow.uncheck();
		await expect( save, 'Shop default, as saved' ).toHaveValue( 'shop' );
		await expect( save.locator( 'option[value="shop"]' ) ).toHaveText(
			'Shop default (On)'
		);
	} );

	// The options audit's B6 (D-651): who chooses assembly, first in the Assembly card, the shopper's for a kit saved
	// before; the start's choice shows only while the shopper chooses, and the choice is kept as saved.
	test( "who chooses assembly is the first choice in Assembly, and the start's choice shows only for the shopper", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Assembly' );
		const choices = kit( page ).getByRole( 'radiogroup', {
			name: 'Who chooses assembly',
		} );
		const start = kit( page ).getByLabel(
			'Assembly is chosen when a build starts'
		);
		await expect(
			choices.getByRole( 'radio', { name: 'The shopper chooses' } )
		).toBeChecked();
		await expect( start ).toBeVisible();
		await choices.getByRole( 'radio', { name: 'Never assembled' } ).click();
		await expect( start ).toHaveCount( 0 );
		await choices
			.getByRole( 'radio', { name: 'Always assembled' } )
			.click();
		await expect( start ).toHaveCount( 0 );
		await axe( page, 'the Build tab, Assembly with who chooses it', PANEL );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		// The shut card says it.
		await expect(
			kit( page ).getByText( /^Always assembled, \$\d+[.,]\d{2} fee$/ )
		).toBeVisible();
		await card( page, 'Assembly' );
		await expect(
			choices.getByRole( 'radio', { name: 'Always assembled' } )
		).toBeChecked();
		await choices
			.getByRole( 'radio', { name: 'The shopper chooses' } )
			.click();
		await expect( start ).toBeVisible();
		await update( page );
		await tab( page );
		await card( page, 'Assembly' );
		await expect(
			choices.getByRole( 'radio', { name: 'The shopper chooses' } )
		).toBeChecked();
	} );

	// The options audit's C1 (D-652): a Question in a slot's settings, after its Label and before its Help text, kept
	// as typed, and emptied again.
	test( "a slot's question is typed in its settings and kept as saved", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await tab( page );
		const open = async () => {
			const fold = page.locator(
				'#cbuild-kit-slots-0 details.cbuild-kit-fold'
			);
			if ( null === ( await fold.getAttribute( 'open' ) ) ) {
				await fold.locator( '> summary' ).click();
			}
			await expect( fold ).toHaveAttribute( 'open', '' );
		};
		await open();
		const question = page
			.locator( '#cbuild-kit-slots-0' )
			.getByRole( 'textbox', {
				name: 'Question',
			} );
		await expect( question ).toHaveValue( '' );
		await expect( question ).toHaveAttribute( 'maxlength', '80' );
		await expect(
			page
				.locator( '#cbuild-kit-slots-0' )
				.getByText(
					'Left empty, the builder asks in its own words, such as "Choose your deck".',
					{ exact: false }
				)
		).toBeVisible();
		await axe( page, 'the Build tab, a slot with its question', PANEL );
		await type( page, question, 'Which deck do you ride?' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await tab( page );
		await open();
		await expect( question ).toHaveValue( 'Which deck do you ride?' );
		await question.fill( '' );
		await update( page );
		await tab( page );
		await open();
		await expect( question ).toHaveValue( '' );
	} );

	// #142 in French: the field's label, and its error, in the plugin's French.
	test( 'the assembly time and its error are said in French', async ( {
		page,
	}, info ) => {
		test.skip( 'fr-ca' !== info.project.name, 'The fr-ca project alone' );
		await page.setExtraHTTPHeaders( {
			'x-cbuild-e2e-locale': 'fr_CA',
			'x-cbuild-e2e-translated': '1',
		} );
		await login( page );
		await edit( page );
		await tab( page );
		await card( page, 'Assemblage' );
		const days = kit( page ).getByLabel(
			'Délai d’assemblage en jours ouvrables'
		);
		await type( page, days, 'deux jours' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toContainText(
			'Délai d’assemblage en jours ouvrables : tapez un nombre de jours ouvrables, par exemple 2, ou un intervalle, le plus petit nombre d’abord, par exemple 2-4.'
		);
		await tab( page );
		// The card that holds it opens, and DataForm ties the sentence to the field, in French as in English.
		await expect( days ).toHaveValue( 'deux jours' );
		await expect( days ).toHaveAccessibleDescription(
			/tapez un nombre de jours ouvrables/
		);
		// The auditor's M12 minor 7: axe on the field with its error showing, in French as in English.
		await axe(
			page,
			'the Build tab with an assembly time not saved, in French',
			PANEL
		);

		await days.fill( '' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
	} );

	test( 'a product that is not a kit has no Build fields in its form', async ( {
		page,
	} ) => {
		await login( page );
		await page.goto(
			'/wp-admin/edit.php?post_type=product&s=smoke-test-deck'
		);
		await page
			.locator( '#the-list' )
			.getByRole( 'link', { name: 'Smoke test deck', exact: true } )
			.first()
			.click();
		await expect(
			page.locator( '#woocommerce-product-data' )
		).toBeVisible();
		await expect( page.locator( `a[href="${ PANEL }"]` ) ).toBeHidden();
		await expect(
			page.locator( '#post [name^="cbuild_kit"]' )
		).toHaveCount( 0 );
	} );
} );

// Last in the file, so it meets what the tests above saved (ALL-K-3, D-3000): the kit's slots in order, its fee, and
// the documents it holds, read from the site.
const stored = (): string =>
	wp(
		`eval '$p = get_page_by_path( "build-tab-test-kit", OBJECT, "product" ); $k = new CreativeBranding\\SkateboardBuilder\\Adapter\\KitProduct( $p->ID ); $d = array_filter( $k->documents() ); echo implode( ",", array_column( $d["_cbuild_slots"]["slots"], "key" ) ), " fee ", $d["_cbuild_assembly"]["fee"], " ", implode( ",", array_keys( $d ) );'`
	);

test( 'the kit is the fixture’s again before each test, whatever the one before it saved', () => {
	const made =
		'deck,trucks,wheels,risers,bearings,hardware,grip,extras fee 0 _cbuild_slots,_cbuild_rules,_cbuild_presets,_cbuild_assembly';
	expect( stored() ).toBe( made );
	// As a test that failed after its save leaves it: the slots in another order, a fee, and the settings saved.
	wp(
		`eval '$p = get_page_by_path( "build-tab-test-kit", OBJECT, "product" ); $k = new CreativeBranding\\SkateboardBuilder\\Adapter\\KitProduct( $p->ID ); $s = $k->document( "_cbuild_slots" ); $s["slots"] = array_reverse( $s["slots"] ); $a = $k->document( "_cbuild_assembly" ); $a["fee"] = "12"; foreach ( array( "_cbuild_slots" => $s, "_cbuild_assembly" => $a, "_cbuild_settings" => array( "schema_version" => 1, "view_3d" => true ) ) as $key => $document ) { CreativeBranding\\SkateboardBuilder\\Adapter\\KitDocuments::write( $k, $key, $document ); } $k->save();'`
	);
	expect( stored() ).toBe(
		'extras,grip,hardware,bearings,risers,wheels,trucks,deck fee 12 _cbuild_slots,_cbuild_rules,_cbuild_presets,_cbuild_assembly,_cbuild_settings'
	);
	openProductBoxes( 'build-tab-kit' );
	expect( stored() ).toBe( made );
} );
