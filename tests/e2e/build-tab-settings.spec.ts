/**
 * The kit's Build tab (milestone 4), on the admin kit from 1.5.0 (#156, D-609): the assembly time, the rules, the switches, the slot's question and the kit's state between tests.
 */
import { test, expect } from './support/test';
import { axe } from './support/axe';
import { openProductBoxes, wp } from './support/cli';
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

test.describe( 'The Build tab', () => {
	scriptOnly();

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
} );
