/**
 * The kit's Build tab (milestone 4), on the admin kit from 1.5.0 (#156, D-609): the trick buttons, See it at real size and where the 3D view opens.
 */
import { test, expect, Page } from './support/test';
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
	update,
} from './support/build-tab';

openBoxes();

// The 3D view card of the kit's Build tab, open, signed in: its Board view radios, the 2D picture's and the 3D view's.
async function boardView( page: Page ) {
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
	return { board, flat, solid };
}

test.describe( 'The Build tab', () => {
	scriptOnly();

	// F53 (#192): the trick buttons shown the moment the 3D view is chosen, not after a save. From 1.5.0 Board view, a
	// radio group of three, in place of the 3D view's switch (#156, D-690), kept as saved.
	test( 'the trick buttons show as Board view takes in 3D, and go with the 2D picture; the choice is kept as saved', async ( {
		page,
	} ) => {
		const { board, flat, solid } = await boardView( page );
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
		const { flat, solid } = await boardView( page );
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
		const { flat, solid } = await boardView( page );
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
} );
