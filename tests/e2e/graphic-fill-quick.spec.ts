/**
 * Fill to edges as a quick button (#421, D-4123): in the graphic editor it is an icon button in the turns' row, in view
 * without opening Adjust, named and with its tooltip, and it covers the deck. The bare deck's note names it without
 * sending the shopper into Adjust.
 */
import { expect, test } from './support/test';
import {
	axeInView,
	clearUploads,
	editorHooks,
	upload,
} from './support/graphic-editor';

clearUploads();

test.describe( 'Fill to edges, a quick button (#421)', () => {
	editorHooks();

	test( 'is in view beside the turns, named, and fills the deck', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			"The editor's controls are drawn with the script (D-3821)."
		);
		await upload( page );
		const editor = page.locator( '.cbuild-graphic' );
		const adjust = editor.locator( '.cbuild-graphic__adjust' );
		await expect( adjust ).not.toHaveAttribute( 'open', '' );
		const fill = editor.getByRole( 'button', {
			name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
		} );
		await expect( fill, 'one Fill to edges' ).toHaveCount( 1 );
		await expect( fill, 'in view, Adjust closed' ).toBeVisible();
		await expect( fill ).toHaveAttribute(
			'title',
			/^(Fill to edges|Remplir jusqu’aux bords)$/
		);
		expect(
			await fill.evaluate( ( button ) => ( {
				quick: button.matches( '.cbuild-chip.cbuild-graphic__turn' ),
				row: button.parentElement?.contains(
					button.ownerDocument.querySelector(
						'.cbuild-graphic [data-move="right90"]'
					)
				),
				inAdjust: null !== button.closest( '.cbuild-graphic__adjust' ),
			} ) ),
			"the turns' look, in their row, not in Adjust"
		).toEqual( { quick: true, row: true, inAdjust: false } );
		// The bare deck's note, as uploaded at Fit to deck, no longer sends the shopper into Adjust.
		const bare = editor.locator( '.cbuild-graphic__bare' );
		await expect( bare ).toBeVisible();
		await expect( bare ).not.toHaveText( /Adjust|Réglages/ );
		await axeInView(
			page,
			'the editor with Fill to edges in view',
			'#cbuild-graphic'
		);

		await fill.click();
		// Filled, it covers the bleed: wider than the deck, and no part of it is bare.
		await expect(
			editor.locator( '.cbuild-graphic__art' )
		).toHaveAttribute(
			'style',
			/--cbuild-layer-width: ?[1-9]\d{2,}(\.\d+)?%/
		);
		await expect( bare ).toBeHidden();
		await expect( adjust ).not.toHaveAttribute( 'open', '' );
	} );
} );
