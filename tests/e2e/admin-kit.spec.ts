import { test, expect, Page } from './support/test';
import { submit } from './support/admin-kit/rows';
import { axe } from './support/axe';
import { login } from './support/login';
import { wp } from './support/cli';
import { forgetView } from './support/admin-kit/views';

/**
 * The admin kit (M15, docs/ADMIN-KIT.md), on its fixture page (tests/e2e/mu-plugins/cbuild-e2e-admin-kit.php): the
 * server's form inside the kit's mount, drawn by DataForm 22. Each M15 screen is built on what this holds: an edit
 * posts through the server's own controls, the server's refusal is named on its field until it is edited, a field
 * shows only when its condition holds, and with no script the server's form is the page.
 */

const PAGE = '/wp-admin/tools.php?page=cbuild-e2e-admin-kit';

// The page that answers the save is waited for (TEST-4, D-3001): the address is the fixture's before the press and
// after it, so a wait for the address was over at once, and what followed read the page the form was on.
async function save( page: Page ) {
	await submit( page, 'Save' );
}

test.describe( 'The admin kit', () => {
	// The fixture's own values before each test, whatever one before it saved and did not live to put back (ALL-K-3,
	// D-3000): with none saved the page shows its defaults, and a refusal a test left is gone with them.
	test.beforeEach( () => {
		wp(
			`eval "delete_option( 'e2e_admin_kit_for_cbuild' ); delete_transient( 'e2e_admin_kit_refused_for_cbuild' );"`
		);
	} );

	test( 'DataForm stands for the server form, and an edit saves through it', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'DataForm is drawn by the script.' );
		await login( page );
		await page.goto( PAGE );
		const kit = page.locator( '.cbuild-form__app' );
		await expect( kit.getByLabel( 'Assembly time' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-form__server' ) ).toBeHidden();
		// The fixture's own part: WordPress's menu around it is core's markup.
		await axe( page, 'the kit drawn', '.wrap' );

		await kit.getByLabel( 'Assembly time' ).fill( '7' );
		await save( page );
		await expect( page.getByText( 'Saved.' ) ).toBeVisible();
		await expect( kit.getByLabel( 'Assembly time' ) ).toHaveValue( '7' );
	} );

	// The browser's own prompt, only after a change, and never for the Save (docs/ADMIN-KIT.md).
	test( 'leaving the page warns only once something differs, and a Save leaves without a word', async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, "The warning is the script's." );
		await login( page );
		const prompts: string[] = [];
		const listen = ( on: Page ) =>
			on.on( 'dialog', ( dialog ) => {
				prompts.push( dialog.type() );
				// Stay on the page.
				void dialog.dismiss();
			} );

		// Looked at, and left: no prompt. A click gives the page the user activation a prompt needs.
		const looked = await context.newPage();
		listen( looked );
		await looked.goto( PAGE );
		await looked
			.locator( '.cbuild-form__app' )
			.getByLabel( 'Assembly time' )
			.click();
		await looked.close( { runBeforeUnload: true } );
		await expect.poll( () => looked.isClosed() ).toBe( true );
		expect( prompts ).toEqual( [] );

		// Changed, and left: the prompt, and the page stays.
		listen( page );
		await page.goto( PAGE );
		const kit = page.locator( '.cbuild-form__app' );
		// Typed, not filled: Firefox and WebKit give a page the user activation a prompt needs only for trusted input.
		await kit.getByLabel( 'Assembly time' ).click();
		// A value other than the one saved, whatever an earlier run left: the same value is no change.
		const was = await kit.getByLabel( 'Assembly time' ).inputValue();
		await kit.getByLabel( 'Assembly time' ).selectText();
		await page.keyboard.type( '6' === was ? '5' : '6' );
		await page.close( { runBeforeUnload: true } );
		await expect.poll( () => prompts ).toEqual( [ 'beforeunload' ] );
		expect( page.isClosed() ).toBe( false );

		// Saved: no prompt.
		await save( page );
		await expect( page.getByText( 'Saved.' ) ).toBeVisible();
		expect( prompts ).toEqual( [ 'beforeunload' ] );
	} );

	test( "the server's refusal is named on its field, and goes once the field is edited", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'DataForm is drawn by the script.' );
		await login( page );
		await page.goto( PAGE );
		const kit = page.locator( '.cbuild-form__app' );
		// A rule across two fields that only the server holds, so the server is the one to say no.
		const refusal = 'Offering assembly needs at least one day.';
		await kit.getByLabel( 'Offer assembly' ).check();
		await kit.getByLabel( 'Assembly time' ).fill( '0' );
		await save( page );
		await expect( kit.getByText( refusal ) ).toBeVisible();
		// The summary names it, has focus as the page loads, and its link lands on DataForm's own control.
		const summary = page.locator( '.cbuild-form__summary' );
		await expect( summary ).toBeFocused();
		await expect( summary ).toContainText(
			'1 field needs a change before the form can be saved.'
		);
		await summary
			.getByRole( 'link', { name: `Assembly time: ${ refusal }` } )
			.click();
		await expect( kit.getByLabel( 'Assembly time' ) ).toBeFocused();
		await axe( page, 'a refused field', '.wrap' );
		await kit.getByLabel( 'Assembly time' ).fill( '4' );
		await expect( kit.getByText( refusal ) ).toHaveCount( 0 );
		await save( page );
		await expect( page.getByText( 'Saved.' ) ).toBeVisible();
	} );

	test( 'a field shows only while its condition holds', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'DataForm is drawn by the script.' );
		await login( page );
		await page.goto( PAGE );
		const kit = page.locator( '.cbuild-form__app' );
		await kit.getByLabel( 'Unit' ).selectOption( 'mm' );
		await expect( kit.getByLabel( 'Note for inches' ) ).toHaveCount( 0 );
		await kit.getByLabel( 'Unit' ).selectOption( 'in' );
		await kit.getByLabel( 'Note for inches' ).fill( 'Imperial trucks' );
		await save( page );
		await expect( kit.getByLabel( 'Note for inches' ) ).toHaveValue(
			'Imperial trucks'
		);
	} );

	test( 'a list adds in a modal, edits, moves, removes with an Undo, and saves in its order', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The table is drawn by the script.' );
		await login( page );
		await page.goto( PAGE );
		const list = page.locator( '.cbuild-form__list' );
		const sizes = () =>
			list
				.getByRole( 'row' )
				.filter( { has: page.getByRole( 'cell' ) } )
				.locator( 'td:first-of-type' );
		const act = async ( size: string, action: string ) => {
			await list
				.getByRole( 'row' )
				.filter( {
					has: page.getByRole( 'cell', { name: size, exact: true } ),
				} )
				.getByRole( 'button', { name: `Actions for ${ size }` } )
				.click();
			await page.getByRole( 'menuitem', { name: action } ).click();
			// The menu closes with a transition, as a shopper waits for it to: on WebKit a phone's next press could open
			// the next row's menu while this one still stood, and two items had the name (CI run 46163520657).
			await expect(
				page.getByRole( 'menuitem', { name: 'Edit' } ),
				`the row's menu closes after ${ action }`
			).toHaveCount( 0 );
		};
		const add = list.getByRole( 'button', { name: 'Add a row' } );
		const addRow = async ( size: string, from: string, to: string ) => {
			await add.click();
			const modal = page.getByRole( 'dialog', { name: 'Add a row' } );
			await modal.getByLabel( 'Shoe size' ).fill( size );
			await modal.getByLabel( 'From', { exact: true } ).fill( from );
			await modal.getByLabel( 'To', { exact: true } ).fill( to );
			await modal.getByRole( 'button', { name: 'Done' } ).click();
			await expect( modal ).toHaveCount( 0 );
		};
		await expect( sizes() ).toHaveText( [ '8' ] );
		await axe( page, 'a list', '.wrap' );

		// The modal's own form: a required column holds it open, and Enter is Done.
		await add.click();
		const modal = page.getByRole( 'dialog', { name: 'Add a row' } );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal ).toBeVisible();
		await axe( page, "a list's modal", '[role="dialog"]' );
		await modal.getByLabel( 'Shoe size' ).fill( '10' );
		await modal.getByLabel( 'From', { exact: true } ).fill( '8.25' );
		await modal.getByLabel( 'To', { exact: true } ).fill( '8.5' );
		await modal.getByLabel( 'To', { exact: true } ).press( 'Enter' );
		await expect( modal ).toHaveCount( 0 );
		await expect( sizes() ).toHaveText( [ '8', '10' ] );
		// Each row's menu is named by its row, so a screen reader's list of buttons tells them apart (M15's audit).
		const menus = list.locator( 'tbody tr .dataviews-all-actions-button' );
		await expect( menus ).toHaveCount( 2 );
		const names = await menus.evaluateAll( ( buttons ) =>
			buttons.map( ( button ) => button.getAttribute( 'aria-label' ) )
		);
		expect( names, "each row's menu has a name of its own" ).toEqual( [
			'Actions for 8',
			'Actions for 10',
		] );
		expect( new Set( names ).size ).toBe( names.length );

		await act( '10', 'Move up' );
		await expect( sizes() ).toHaveText( [ '10', '8' ] );
		// The move said, in the list's own words (#203).
		await expect( page.locator( '#a11y-speak-polite' ) ).toHaveText(
			'Shoe size 10 is now row 1 of 2.'
		);

		await act( '8', 'Remove' );
		await expect( sizes() ).toHaveText( [ '10' ] );
		const snackbar = page.locator( '.cbuild-form__snackbar' );
		await expect( snackbar ).toContainText( 'Row removed.' );
		await expect( add ).toBeFocused();
		// It stands 24 px past the admin menu, open or folded, and 16 px in where the menu is gone (the 1.6.0 audit's
		// S6-14: 184 px from the edge, with the menu folded to 36).
		const placed = () =>
			snackbar.evaluate( ( bar ) => {
				const box = bar.getBoundingClientRect();
				const menu = document
					.getElementById( 'adminmenuwrap' )
					?.getBoundingClientRect().width;
				return {
					start:
						'rtl' === document.documentElement.dir
							? window.innerWidth - box.right
							: box.left,
					wanted: menu ? menu + 24 : 16,
				};
			} );
		let at = await placed();
		expect( at.start ).toBe( at.wanted );
		await page.evaluate( () => document.body.classList.add( 'folded' ) );
		at = await placed();
		expect( at.start ).toBe( at.wanted );
		await page.evaluate( () => document.body.classList.remove( 'folded' ) );
		await snackbar.getByRole( 'button', { name: 'Undo' } ).click();
		await expect( sizes() ).toHaveText( [ '10', '8' ] );
		await expect( snackbar ).toHaveCount( 0 );

		await act( '8', 'Edit' );
		const edit = page.getByRole( 'dialog', { name: 'Edit the row' } );
		await expect( edit.getByLabel( 'To', { exact: true } ) ).toHaveValue(
			'8.25'
		);
		await edit.getByLabel( 'Shoe size' ).fill( '9' );
		await edit.getByRole( 'button', { name: 'Done' } ).click();
		await expect( sizes() ).toHaveText( [ '10', '9' ] );

		await addRow( '12', '8.5', '9' );
		await expect( add ).toBeDisabled();
		await expect( list ).toContainText( 'The guide holds 3 rows at most.' );

		await save( page );
		await expect( page.getByText( 'Saved.' ) ).toBeVisible();
		await expect( sizes() ).toHaveText( [ '10', '9', '12' ] );

		// The server's refusal of the list: named in the summary, and under the table.
		await act( '9', 'Edit' );
		await page
			.getByRole( 'dialog', { name: 'Edit the row' } )
			.getByLabel( 'From', { exact: true } )
			.fill( '9.5' );
		await page
			.getByRole( 'dialog', { name: 'Edit the row' } )
			.getByRole( 'button', { name: 'Done' } )
			.click();
		await save( page );
		const refusal = 'Row 2: From is wider than To.';
		await expect( page.locator( '.cbuild-form__summary' ) ).toContainText(
			`Width guide: ${ refusal }`
		);
		await expect( list ).toContainText( refusal );
		await page
			.locator( '.cbuild-form__summary' )
			.getByRole( 'link', { name: `Width guide: ${ refusal }` } )
			.click();
		await expect( list ).toBeFocused();
		await expect( list ).toHaveAccessibleDescription( refusal );

		// Back to the one row the other tests start from.
		await act( '12', 'Remove' );
		await act( '9', 'Remove' );
		await act( '10', 'Edit' );
		const back = page.getByRole( 'dialog', { name: 'Edit the row' } );
		await back.getByLabel( 'Shoe size' ).fill( '8' );
		await back.getByLabel( 'From', { exact: true } ).fill( '8' );
		await back.getByLabel( 'To', { exact: true } ).fill( '8.25' );
		await back.getByRole( 'button', { name: 'Done' } ).click();
		await save( page );
		await expect( sizes() ).toHaveText( [ '8' ] );
	} );

	test( "a table's view kept in the plugin's scope of core's preferences comes back after a reload", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'Kept by the script.' );
		// Core preloads a user's kept preferences with the page; a user who has none (CI's fresh site) has them
		// fetched instead, and a view set before that GET of users/me returns is never written, here or in the
		// browser's own copy, so the reload finds none (D-1027, D-1059). The administrator is given a kept record
		// first, as any user who has opened the editor has.
		try {
			wp( 'user meta get 1 wp_persisted_preferences --format=json' );
		} catch {
			wp(
				`user meta update 1 wp_persisted_preferences '{"_modified":"2026-12-01T00:00:00.000Z"}' --format=json`
			);
		}
		// The view this test keeps is forgotten before the page opens, and again after: set to nothing in the page, the
		// reset went through core's debounced write, never waited for, so a test after it could read the old view
		// (TJS-25).
		forgetView( 'e2e' );
		// Forgotten after on a failure too, as the comment above says (RR-J-6).
		try {
			await login( page );
			await page.goto( PAGE );
			const scope = 'creative-skateboard-builder/e2e';
			type Preferences = {
				wp: {
					data: {
						select: ( store: string ) => {
							get: ( s: string, n: string ) => unknown;
						};
						dispatch: ( store: string ) => {
							set: ( s: string, n: string, v: unknown ) => void;
						};
					};
				};
			};
			const read = () =>
				page.evaluate(
					( where ) =>
						( window as unknown as Preferences ).wp.data
							.select( 'core/preferences' )
							.get( where, 'view' ),
					scope
				);
			// The save is core's PUT to users/me, sent at once (a write within 2.5 s of another is held back), which
			// api-fetch may send as a POST with X-HTTP-Method-Override; a GET of users/me?context=edit matches the address
			// too, so the wait asks for a write, not a read (D-1026, D-1059). It asks for this write: a page that wrote a
			// preference of its own as it was drawn, as a table's view at a phone's width, has core hold the next back for
			// 2.5 s, and a reload after the page's write found the server without this one (#196).
			const saved = page.waitForResponse(
				( response ) =>
					( response.url().includes( 'users%2Fme' ) ||
						response.url().includes( 'users/me' ) ) &&
					'GET' !== response.request().method() &&
					/"creative-skateboard-builder\/e2e":\{"view":\{[^}]*"perPage":50/.test(
						response.request().postData() ?? ''
					) &&
					response.ok()
			);
			await page.evaluate(
				( where ) =>
					( window as unknown as Preferences ).wp.data
						.dispatch( 'core/preferences' )
						.set( where, 'view', { type: 'table', perPage: 50 } ),
				scope
			);
			await saved;
			await page.reload();
			// With a kept record the store holds it by the page's load, from what the page preloads, as a table reads its
			// view once as it is drawn: so it is read once, not waited for (D-1059).
			expect( await read() ).toEqual( { type: 'table', perPage: 50 } );
		} finally {
			forgetView( 'e2e' );
		}
	} );

	test( "the table's own words are core's, in the site's language", async ( {
		page,
	}, info ) => {
		test.skip( 'fr-ca' !== info.project.name, 'The French site.' );
		await login( page );
		await page.goto( PAGE );
		await page.locator( '.cbuild-form__list' ).waitFor();
		// DataViews asks for its words in WordPress's domain, and core's French for them is in wp-media-utils' file
		// (D-582). "Hide column" is one nothing else on the page translates; the list turns hiding off, so it is read
		// from the page's own wp.i18n, where DataViews reads it.
		expect(
			await page.evaluate( () =>
				(
					window as unknown as {
						wp: { i18n: { __: ( text: string ) => string } };
					}
				 ).wp.i18n.__( 'Hide column' )
			)
		).toBe( 'Masquer la colonne' );
	} );

	test( "with no script the server's form is the page, and saves", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( javaScriptEnabled, 'The page as the server sent it.' );
		await login( page );
		await page.goto( PAGE );
		const server = page.locator( '.cbuild-form__server' );
		await expect( server.getByLabel( 'Assembly time' ) ).toBeVisible();
		await server.getByLabel( 'Assembly time' ).fill( '5' );
		await save( page );
		await expect( page.getByText( 'Saved.' ) ).toBeVisible();
		// axe runs in the page's script, which this project turns off; the drawn form's axe runs above.
		await expect( server.getByLabel( 'Assembly time' ) ).toHaveValue( '5' );

		// A refusal: the summary's link goes to the server's own control.
		await server.getByLabel( 'Offer assembly' ).check();
		await server.getByLabel( 'Assembly time' ).fill( '0' );
		await save( page );
		const refusal =
			'Assembly time: Offering assembly needs at least one day.';
		await page
			.locator( '.cbuild-form__summary' )
			.getByRole( 'link', { name: refusal } )
			.click();
		await expect( page ).toHaveURL(
			/#cbuild-form-cbuild-e2e-kit-lead_days$/
		);
		await expect( server.getByLabel( 'Assembly time' ) ).toBeFocused();
		await server.getByLabel( 'Assembly time' ).fill( '5' );
		await server.getByLabel( 'Offer assembly' ).uncheck();
		await save( page );

		// A list with no script: its rows as inputs, and a spare for one more.
		await server.getByLabel( 'Shoe size, row 2' ).fill( '10' );
		await server.getByLabel( 'From, row 2' ).fill( '8.25' );
		await save( page );
		await expect( server.getByLabel( 'Shoe size, row 2' ) ).toHaveValue(
			'10'
		);
		await expect( server.getByLabel( 'Shoe size, row 3' ) ).toHaveValue(
			''
		);
		await server.getByLabel( 'Shoe size, row 2' ).fill( '' );
		await server.getByLabel( 'From, row 2' ).fill( '' );
		await save( page );
		await expect( server.getByLabel( 'Shoe size, row 3' ) ).toHaveCount(
			0
		);
	} );
} );
