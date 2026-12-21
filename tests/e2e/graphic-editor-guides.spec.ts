/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: the copy and guides' contrast, and the controls' targets.
 */
import { withLook } from './support/look';
import { expectGuidesShow, guideTones } from './support/guides';
import { groundOf, luminance, over, ratio } from './support/contrast';
import { expect, test } from './support/test';
import { smallTargets } from './support/targets';
import {
	BLACK,
	adjust,
	clearUploads,
	deckStep,
	editorHooks,
	upload,
} from './support/graphic-editor';

clearUploads();

test.describe( 'the graphic editor', () => {
	editorHooks();

	// #324 (D-3183): the copy of the graphic past the bleed is drawn faint, so the shopper sees what the cut takes off.
	// At 30 % white art faded to about 2.5:1 on the near-black theme the demo's Kadence runs (WCAG 1.4.11 asks 3:1 of
	// what the shopper must see). On each fixture theme, light and dark, the art that stands out on the page, white on
	// a dark one and black on a light one, stands out faded by 3:1 or better, and is still told from the full art beside
	// it by 3:1 or better, so the copy reads as faint. Worked out from the stylesheet's opacity and the page's own
	// background, so no art is needed.
	test( 'draws the copy past the bleed faint, yet seen by 3:1 or better on each theme, light and dark', async ( {
		page,
		context,
	}, info ) => {
		// One run of them on a desktop and one on a phone, as the faint-copy rule's other measures run (ALL-J2-15,
		// D-3436): nine page loads in each of the scripted projects bought nothing more.
		test.skip(
			! [ 'chromium-desktop', 'webkit-phone' ].includes(
				info.project.name
			),
			"The colours are the stylesheet's; one run of them on a desktop and one on a phone is enough."
		);
		const seen: string[] = [];
		for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
			for ( const scheme of [ 'light', 'dark', 'demo-dark' ] ) {
				await withLook( context, { theme, scheme } );
				await page.goto( deckStep() );
				// The faded copy's opacity, as each element up from it fades it, and the grounds behind it, laid one
				// over another by their alpha (support/contrast.ts, D-3434).
				const read = await page
					.locator( '.cbuild-graphic__outside' )
					.evaluate( ( outside ) => {
						let opacity = 1;
						const grounds: string[] = [];
						for (
							let at: Element | null = outside;
							at;
							at = at.parentElement
						) {
							const own = getComputedStyle( at );
							opacity *= Number( own.opacity );
							grounds.push( own.backgroundColor );
						}
						return { opacity, grounds };
					} );
				const ground = groundOf( read.grounds );
				const under = luminance( ground );
				// The art that stands out on this page: white on a dark one, black on a light one.
				const tone = under < 0.18 ? 1 : 0;
				const art = { r: tone, g: tone, b: tone, a: 1 };
				const faded = luminance(
					over( { ...art, a: read.opacity }, ground )
				);
				const tones = {
					opacity: read.opacity,
					page: ratio( faded, under ),
					full: ratio( faded, luminance( art ) ),
				};
				const where = `${ theme }, ${ scheme }: ${ JSON.stringify(
					tones
				) }`;
				seen.push( where );
				expect
					.soft( tones.page, `${ where }, on the page` )
					.toBeGreaterThanOrEqual( 3 );
				expect
					.soft( tones.full, `${ where }, from the full art` )
					.toBeGreaterThanOrEqual( 3 );
			}
		}
		await test.info().attach( 'tones', { body: seen.join( '\n' ) } );
	} );

	// ALL-G-4 (D-2413): the guides were one 2 px line in the text's colour, over the shopper's own art, so a dark
	// graphic on a dark theme hid them. Each is a dark line and a light one beside it, in its own style, as the focus
	// ring is (D-229): on any art one of the two stands out by 3:1 or better.
	test( 'draws each guide in two tones, in its own line style, so it shows on black art', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The editor is drawn by the script.'
		);
		await upload( page, true, BLACK );
		await adjust( page );
		await page
			.getByRole( 'button', {
				name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
			} )
			.click();
		const guides = await page
			.locator( '.cbuild-graphic__guide' )
			.evaluateAll( guideTones );
		expectGuidesShow( guides );
	} );

	// Spec (configurator): "Targets: 44 px on a phone"; A11Y.md says each state is opened in a test, and the sweep in
	// builder.spec.ts never opened the editor, whose kit's switch is off there (the 1.9.0 audit's ALL-H5-3).
	test( 'gives every control of the editor a target of at least 44 CSS pixels on a phone', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			( page.viewportSize()?.width ?? 1280 ) >= 640,
			"A phone's targets; a desktop's are 24 px."
		);
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		const small = () =>
			smallTargets(
				page.locator( '#cbuild-graphic' ),
				'button, input:not([type="hidden"]), select, summary, a'
			);
		expect( await small(), 'the editor before an upload' ).toEqual( [] );
		await upload( page );
		expect( await small(), 'the editor with a graphic placed' ).toEqual(
			[]
		);
	} );
} );
