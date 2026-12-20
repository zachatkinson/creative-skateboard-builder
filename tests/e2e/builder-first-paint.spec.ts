/**
 * The builder's first paint on a page the browser has only begun to read (#370). A browser paints a page before it has
 * parsed all of it when the parse runs long, as on a busy machine or a slow line, and what it paints then is laid out
 * from the markup it has. The builder's later markup moved what came before it: the turn and View in 3D, read after
 * the board, raised the board 27 px; the bar's Back and Next, read after its parts list, narrowed that list from 760
 * to 531 px. So nothing of the builder may be seen at a place it then leaves.
 */
import { build, fixture } from './support/three-d';
import { expect, test } from './support/test';

/**
 * In the page: the place of every element of the builder that is seen, by its place in the tree, as "x,y".
 */
function seenPlaces(): Record< string, string > {
	const places: Record< string, string > = {};
	const root = document.querySelector( '.cbuild' );
	if ( ! root ) {
		return places;
	}
	const walk = ( element: Element, path: string ) => {
		const box = element.getBoundingClientRect();
		if (
			box.width > 0 &&
			box.height > 0 &&
			'visible' === getComputedStyle( element ).visibility
		) {
			places[
				`${ path } ${ element.tagName.toLowerCase() }.${ [
					...element.classList,
				].join( '.' ) }`
			] = [ box.x, box.y ].map( Math.round ).join( ',' );
		}
		[ ...element.children ].forEach( ( child, at ) =>
			walk( child, `${ path }/${ at }` )
		);
	};
	walk( root, '' );
	return places;
}

test.describe( 'The builder on a page read in part (#370)', () => {
	for ( const [ name, size ] of [
		[ '320 px wide', { width: 320, height: 640 } ],
		[ 'a phone held sideways', { width: 844, height: 390 } ],
	] as const ) {
		for ( const kit of [ 'the builder', 'the 3D view' ] as const ) {
			test( `shows nothing of ${ kit } at ${ name } that the rest of its markup then moves`, async ( {
				page,
			} ) => {
				await page.setViewportSize( size );
				// French, the longer words, as the strip's own tests read it (D-483).
				const target = build(
					'the 3D view' === kit
						? fixture().three.page
						: fixture().page
				);
				const whole = await (
					await page.request.get( target, {
						headers: {
							'x-cbuild-e2e-locale': 'fr_CA',
							'x-cbuild-e2e-translated': '1',
						},
					} )
				).text();
				// The first paint comes before any script runs: the page is laid out as parsed, with no script.
				const unscripted = ( html: string ) =>
					html.replace( /<script\b[\s\S]*?<\/script>/g, '' );
				const placed = async ( html: string ) => {
					await page.setContent( unscripted( html ), {
						waitUntil: 'load',
					} );
					// Each read in the theme's own fonts, so a font's arrival is not read as the markup moving.
					await page.evaluate( () => document.fonts.ready );
					return page.evaluate( seenPlaces );
				};
				const end = await placed( whole );
				expect(
					Object.keys( end ).length,
					'the whole page shows the builder'
				).toBeGreaterThan( 10 );
				// A cut every 1,500 characters from the builder's start to its last element, each at the end of a tag.
				const start = whole.indexOf( 'class="cbuild ' );
				const last = whole.indexOf( 'cbuild__end', start );
				const moved: string[] = [];
				for ( let at = start; at < last; at += 1500 ) {
					const cut = whole.indexOf( '>', at ) + 1;
					const seen = await placed( whole.slice( 0, cut ) );
					for ( const [ which, place ] of Object.entries( seen ) ) {
						if ( which in end && end[ which ] !== place ) {
							moved.push(
								`${ which } at ${ place }, then ${ end[ which ] } (cut at ${ cut })`
							);
						}
					}
					if ( moved.length > 5 ) {
						break;
					}
				}
				expect( moved, 'seen, then moved' ).toEqual( [] );
			} );
		}
	}
} );
