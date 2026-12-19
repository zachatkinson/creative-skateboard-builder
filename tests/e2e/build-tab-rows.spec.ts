/**
 * The kit's Build tab (milestone 4), on the admin kit from 1.5.0 (#156, D-609): a slot's row, a layer and each list moved by their buttons, the cards and the width guide.
 */
import { test, expect, inLocale, Page } from './support/test';
import { axe } from './support/axe';
import { firstCells, moveRow } from './support/admin-kit/rows';
import { login } from './support/login';
import {
	PANEL,
	card,
	edit,
	kit,
	openBoxes,
	scriptOnly,
	slots,
	tab,
	type,
	update,
} from './support/build-tab';

openBoxes();

// Each row's first cell, in order, for a list by its label.
function cells( page: Page, list: string ) {
	return firstCells( page, kit( page ), list );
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

// A fixed set's row moved by its own arrow button (support/admin-kit/rows.ts).
async function move( page: Page, list: string, first: string, action: string ) {
	await moveRow( page, kit( page ), list, first, action );
}

test.describe( 'The Build tab', () => {
	scriptOnly();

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
} );
