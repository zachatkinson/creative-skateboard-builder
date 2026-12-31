/**
 * Fill to edges as a quick button (#421, D-4123): in the graphic editor it is in view without opening Adjust, and it
 * covers the deck. The bare deck's note names it without sending the shopper into Adjust. From 1.15.0 its name is its
 * visible words, not an icon a shopper reads as full screen, so the note's words are found on screen (#427, D-4246).
 */
import { expect, test } from './support/test';
import {
	adjust as openAdjust,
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
		// #427: the words are on the button, as the note says them, and no icon stands for them.
		await expect( fill ).toHaveText(
			/^(Fill to edges|Remplir jusqu’aux bords)$/
		);
		expect(
			await fill.evaluate( ( button ) => ( {
				chip: button.matches( '.cbuild-chip' ),
				icon: null !== button.querySelector( 'svg' ),
				named: button.hasAttribute( 'aria-label' ),
				inAdjust: null !== button.closest( '.cbuild-graphic__adjust' ),
			} ) ),
			'a worded chip, its name its words, not in Adjust'
		).toEqual( { chip: true, icon: false, named: false, inAdjust: false } );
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

// W3 of the 1.15.0 walkthrough (D-4251): Adjust's rows of chips touched, Smaller and Larger on Move graphic up, and the
// moves on Fit to deck, where the chips inside a row wrap apart by its gap.
test.describe( 'Adjust', () => {
	editorHooks();

	test( 'keeps its rows of chips as far apart as a row keeps its own', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			"The editor's controls are drawn with the script (D-3821)."
		);
		await upload( page );
		await openAdjust( page );
		const rows = page.locator(
			'#cbuild-graphic .cbuild-graphic__adjust > .cbuild-graphic__row'
		);
		await expect( rows ).toHaveCount( 3 );
		const spaces = await rows.evaluateAll( ( found ) =>
			found.slice( 1 ).map( ( row, at ) => ( {
				row: row.textContent?.replace( /\s+/g, ' ' ).trim(),
				space:
					row.getBoundingClientRect().top -
					( found[ at ]?.getBoundingClientRect().bottom ?? 0 ),
				gap: parseFloat( getComputedStyle( row ).rowGap ),
			} ) )
		);
		expect(
			spaces.filter( ( { space, gap } ) => space < gap - 0.5 )
		).toEqual( [] );
	} );
} );
