/**
 * The kit's Build tab (milestone 4), on the admin kit from 1.5.0 (#156, D-609): a kit set up by keyboard, a wrong value named with its link, the searches, and a refused fee.
 */
import { test, expect } from './support/test';
import { axe } from './support/axe';
import { login } from './support/login';
import {
	PANEL,
	card,
	edit,
	kit,
	openBoxes,
	scriptOnly,
	tab,
	type,
	update,
} from './support/build-tab';

openBoxes();

// @quiet-webkit: on WebKit each test holds the runner to itself, as two workers' admin screens took these past the
// minute there (support/quiet.ts, D-3788).
test.describe( 'The Build tab', { tag: '@quiet-webkit' }, () => {
	scriptOnly();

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
	} );
} );
