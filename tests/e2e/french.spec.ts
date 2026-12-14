import { readFileSync } from 'node:fs';
import path from 'node:path';
import { test, expect, settled } from './support/test';
import { axe } from './support/axe';
import { immersive } from './support/xr';
import { uploadsCleared } from './support/uploads';
import { drawsWebGL } from './support/webgl';

/*
 * Milestone 9 (D-233, D-234): the builder in the French it ships, in the fr-ca project alone. The other specs run there
 * too, with the plugin's own strings kept in English so they can find it by its words; this one asks for the plugin's
 * French and walks a step with it, with axe.
 */

const fixture = () =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
			'utf8'
		)
	) as {
		page: string;
		widths: { page: string };
		three: { page: string };
		graphic: { page: string };
		parts: Record< string, number >;
	};

test.describe( 'The builder in French', () => {
	// Its graphic test uploads: the hour's counts start empty, as the editor's file starts them (D-2260).
	test.beforeAll( () => uploadsCleared() );

	test.beforeEach( async ( { page }, info ) => {
		test.skip( 'fr-ca' !== info.project.name, 'The fr-ca project alone' );
		await page.setExtraHTTPHeaders( {
			'x-cbuild-e2e-locale': 'fr_CA',
			'x-cbuild-e2e-translated': '1',
		} );
	} );

	test( "places your own graphic in French: the editor's words, its live resolution and its warnings (A2)", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'The no-js project has the form alone.'
		);
		const { graphic, parts } = fixture();
		const url = new URL( graphic.page );
		url.searchParams.set(
			'cbuild[deck]',
			String( parts[ 'builder-test-deck-8-0' ] )
		);
		url.searchParams.set( 'cbuild[step]', 'deck' );
		await page.goto( url.toString() );
		const editor = page.locator( '#cbuild-graphic' );
		await expect( editor.getByRole( 'heading' ) ).toHaveText(
			'Votre propre image'
		);
		// With a script the chosen file is sent at once and Upload is hidden, as graphic-editor.spec.ts's upload()
		// has it (D-3010): the press on Téléverser landed only where it beat the upload, and on a loaded lane it
		// waited the whole minute for a button that had gone. The answer is listened for before the file is chosen.
		const fitted = page.waitForResponse( ( answer ) =>
			( answer.request().postData() ?? '' ).includes( '"frame":"fit"' )
		);
		await editor
			.locator( 'input[type=file]' )
			.setInputFiles(
				path.join(
					process.cwd(),
					'tests',
					'Fixtures',
					'graphics',
					'plain.png'
				)
			);
		await fitted;
		await expect(
			editor.locator( '.cbuild-graphic__resolution' )
		).toHaveText(
			// As uploaded it is at Fit to deck, which makes it no sharper: Plus petit alone (D-3297).
			/^C’est trop peu pour l’imprimer\s:\s\d+\sPPP à la taille d’impression\. Réduisez-la avec Plus petit\.$/
		);
		await expect(
			editor.getByText( /^Ligne pleine\s:\sla ligne de coupe/ )
		).toBeVisible();
		// Fill to edges crosses the safe area: the warning names it in French, and the live region says it politely.
		await editor
			.getByRole( 'button', { name: 'Remplir jusqu’aux bords' } )
			.click();
		await expect( editor.locator( '.cbuild-graphic__safe' ) ).toHaveText(
			/^Une partie de votre image dépasse la zone sûre .+\. Elle pourrait y être coupée\.$/
		);
		await expect( editor.locator( '[aria-live="polite"]' ) ).toHaveText(
			/\sPPP à la taille d’impression.*dépasse la zone sûre/
		);
		await editor
			.getByRole( 'button', { name: 'Déplacer l’image vers le haut' } )
			.click();
		await axe( page, 'the editor in French', '#cbuild-graphic' );
		await editor.getByRole( 'button', { name: 'Retirer l’image' } ).click();
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeHidden();
	} );

	test( 'says in French that the answer did not come in time (D-364)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, "The limit is the store's." );
		test.slow();
		await page.goto(
			fixture().page + '?cbuild%5B_on%5D=deck&cbuild%5B_width%5D=8.25in'
		);
		await page.locator( '.cbuild[data-ready]' ).waitFor( {
			state: 'attached',
		} );
		// Held past the store's 10 s, then let go.
		await page.route( /cbuild\/v1\/kits\/\d+\/state/, async ( route ) => {
			await new Promise( ( done ) => setTimeout( done, 12000 ) );
			await route.continue().catch( () => undefined );
		} );
		await page
			.getByRole( 'radio', { name: /^Choisir Builder test deck 8\.25/ } )
			.check();
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText(
			'La boutique n’a pas répondu à temps. Réessayez dans un instant.',
			{ timeout: 20000 }
		);
		await expect( page.locator( '.cbuild__status' ) ).toHaveText(
			'La boutique n’a pas répondu à temps. Réessayez dans un instant.'
		);
	} );

	// Milestone 13's walkthrough (D-460): a swap of two parts says them as French joins two, in the plugin's own
	// words, the slots by the kit's own labels. Core's French for Canada joined them as "wheels et .hardware".
	test( 'says what a swap changed as French joins a list', async ( {
		page,
	} ) => {
		const parts = fixture().parts;
		const url = new URL( fixture().page );
		for ( const [ slot, sku ] of Object.entries( {
			deck: 'builder-test-deck-8-0',
			trucks: 'builder-test-trucks-139',
			wheels: 'builder-test-wheels-54',
			bearings: 'builder-test-bearings',
			hardware: 'builder-test-bolts-1-25',
			grip: 'builder-test-grip',
		} ) ) {
			url.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
		}
		url.searchParams.set( 'cbuild[step]', 'review' );
		await page.goto( url.toString() );
		await page.locator( '#cbuild-swap-board' ).click();
		const said = page.locator( '.cbuild-swapped__text' );
		await expect( said ).toHaveText(
			'Remplacement\u00A0: wheels et hardware.'
		);
		await expect( said ).not.toContainText( ' et .' );
	} );

	// The 1.8.0 release audit's UX-9 (D-2058): a chip is named by its brand and the parts it leaves, with French's
	// plural, where it said a bare number.
	test( 'names a brand chip with the parts it leaves, in French', async ( {
		page,
	} ) => {
		const parts = fixture().parts;
		const url = new URL( fixture().page );
		url.searchParams.set(
			'cbuild[deck]',
			String( parts[ 'builder-test-deck-8-0' ] )
		);
		url.searchParams.set(
			'cbuild[trucks]',
			String( parts[ 'builder-test-trucks-139' ] )
		);
		url.searchParams.set( 'cbuild[step]', 'wheels' );
		await page.goto( url.toString() );
		const chips = page.locator( '.cbuild-chips__chip input' );
		await expect( chips.first() ).toBeAttached();
		const names = await chips.evaluateAll( ( inputs ) =>
			inputs.map( ( input ) => input.getAttribute( 'aria-label' ) ?? '' )
		);
		expect( names.length ).toBeGreaterThan( 1 );
		for ( const name of names ) {
			// French counts none and one in the singular, and two or more in the plural (ALL-M-5): "1 pièces" is
			// what a count written outside `_n()` would say.
			expect( name ).toMatch(
				/^\S.*, (?:[01] pièce|(?:[2-9]|[0-9]{2,}) pièces)$/
			);
		}
		// The name a screen reader is given, the chips behind the filters' button among them.
		await expect(
			page.getByRole( 'checkbox', {
				name: names[ 0 ]!,
				exact: true,
				includeHidden: true,
			} )
		).toHaveCount( 1 );
	} );

	// F31 (#148, D-399): a deck's six other widths, counted in French, with its plural.
	test( "counts a deck's other widths in French", async ( { page } ) => {
		await page.goto(
			fixture().widths.page +
				'?cbuild%5Bstep%5D=deck&cbuild%5B_width%5D=8.5in'
		);
		await expect(
			page
				.locator( '.cbuild-cards:not(.cbuild-cards--sold-out) > li' )
				.first()
				.locator( '.cbuild-card__also' )
		).toHaveText( 'Aussi en 6 autres largeurs' );
	} );

	test( 'says each step, pick and total in French, and the next step is drawn in French', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.setViewportSize( { width: 390, height: 700 } );
		await page.goto( fixture().page );
		const heading = page.getByRole( 'heading', {
			level: 2,
			name: /^Étape \d+ sur \d+\s:/,
		} );
		await expect( heading ).toHaveText( /^Étape 1 sur 7\s:\s/ );
		await expect(
			page.getByText( 'Votre montage' ).first()
		).toBeAttached();
		// The width first (D-241), in the shop's French.
		await expect(
			page.getByRole( 'group', {
				name: /^Quelle largeur roulez-vous\s\?$/,
			} )
		).toBeVisible();
		const width = page.locator( '.cbuild-width__option', {
			hasText: /^8[,.]25\s?(″|po)/,
		} );
		await width.click();
		await expect( width ).toHaveAttribute( 'aria-pressed', 'true' );
		await page
			.getByRole( 'radio', { name: /^Choisir Builder test deck 8\.25/ } )
			.check();
		if ( javaScriptEnabled ) {
			await settled( page );
		}
		const bar = page.locator( '.cbuild-bar' );
		await expect( bar.locator( '.cbuild-bar__estimate' ) ).toHaveText(
			/^Planche complète dès environ /
		);
		await axe( page, 'the builder in French, a deck picked', '.cbuild' );
		await bar
			.getByRole( 'button', { name: /^Suivant\s:\sTrucks$/ } )
			.click();
		await expect( heading ).toHaveText(
			/^Étape 2 sur 7\s:\sChoisissez vos trucks$/
		);
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'lang',
			'fr-CA'
		);
	} );

	// Milestone 14: the 3D view's words in French, and its message where the browser has no WebGL.
	test( 'offers the 3D view in French, and says in French when it can’t be shown', async ( {
		page,
		context,
		javaScriptEnabled,
		baseURL,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The 3D view is the store’s.' );
		await context.addCookies( [
			{
				name: 'cbuild_e2e_scene',
				value: 'fixture',
				url: baseURL ?? fixture().three.page,
			},
		] );
		await page.addInitScript( () => {
			const made = HTMLCanvasElement.prototype.getContext;
			HTMLCanvasElement.prototype.getContext = function (
				this: HTMLCanvasElement,
				kind: string,
				...rest: unknown[]
			) {
				return kind.startsWith( 'webgl' )
					? null
					: ( made as ( ...a: unknown[] ) => unknown ).call(
							this,
							kind,
							...rest
						);
			} as typeof made;
		} );
		const url = new URL( fixture().three.page );
		url.searchParams.set(
			'cbuild[deck]',
			String( fixture().parts[ 'builder-test-deck-8-0' ] )
		);
		await page.goto( url.toString() );
		const button = page.getByRole( 'button', { name: 'Voir en 3D' } );
		await expect( button ).toBeVisible();
		await expect(
			page.getByRole( 'group', {
				name: 'Vues de la planche',
				includeHidden: true,
			} )
		).toHaveCount( 1 );
		await button.click();
		await expect( page.locator( '.cbuild-3d__failed' ) ).toHaveText(
			'La vue 3D ne peut pas s’afficher ici, la planche est donc montrée à plat.'
		);
		await axe( page, 'the 3D view’s message, in French', '.cbuild' );
	} );

	// Milestone 16's internationalisation risk (M16.md:209-215): See it at real size and its overlay in French, with
	// axe on each, where the device offers a WebXR session (the stub, support/xr.ts).
	test( 'offers See it at real size in French, and its overlay’s controls are French', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'See it at real size is the store’s.' );
		await immersive( page );
		const url = new URL( fixture().three.page );
		for ( const [ slot, sku ] of [
			[ 'deck', 'builder-test-deck-8-0' ],
			[ 'trucks', 'builder-test-trucks-139' ],
			[ 'wheels', 'builder-test-wheels-52' ],
		] as const ) {
			url.searchParams.set(
				`cbuild[${ slot }]`,
				String( fixture().parts[ sku ] )
			);
		}
		url.searchParams.set( 'cbuild[step]', 'wheels' );
		await page.goto( url.toString() );
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here.'
		);
		await page.getByRole( 'button', { name: 'Voir en 3D' } ).click();
		const ar = page.getByRole( 'button', {
			name: 'La voir en vraie grandeur',
		} );
		await expect( ar ).toBeVisible();
		await axe( page, 'See it at real size, in French', '.cbuild-3d__ar' );
		await ar.click();
		const overlay = page.locator( '.cbuild-3d__ar-overlay' );
		await expect( overlay ).toBeVisible();
		for ( const name of [
			'Tourner à gauche',
			'Tourner à droite',
			'Quitter',
		] ) {
			await expect(
				overlay.getByRole( 'button', { name } )
			).toBeVisible();
		}
		await axe(
			page,
			'WebXR’s overlay, in French',
			'.cbuild-3d__ar-overlay'
		);
		await overlay.getByRole( 'button', { name: 'Quitter' } ).click();
		await expect( ar ).toBeFocused();
	} );
} );
