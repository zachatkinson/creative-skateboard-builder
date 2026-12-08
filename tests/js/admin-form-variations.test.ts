/**
 * The admin kit in a panel WooCommerce fills later (docs/ADMIN-KIT.md): the variations, which it loads by Ajax, empties
 * and fills again on each page and save, with no event before it empties them
 * (meta-boxes-product-variation.js:798 in WooCommerce 11.3.1). The watcher mounts each kit the panel gains and gives
 * back each one it loses, so no React root or window listener outlives its markup.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { watch } from '../../assets/src/admin/form/variations';
import { mountAll, watchVariations } from '../../assets/src/admin/form/draw';

let panel: HTMLElement;
let mounted: string[];
let given: string[];
const mountOne = ( kit: HTMLElement ) => {
	mounted.push( kit.id );
	return () => given.push( kit.id );
};
const kit = ( id: string ) =>
	`<div class="woocommerce_variation"><div class="cbuild-form" id="${ id }"></div></div>`;
const settled = () => new Promise( ( done ) => setTimeout( done, 0 ) );

beforeEach( () => {
	mounted = [];
	given = [];
	document.body.innerHTML = `<div class="woocommerce_variations">${ kit( 'a' ) }</div>`;
	panel = document.querySelector( '.woocommerce_variations' )!;
} );
afterEach( () => {
	document.body.innerHTML = '';
} );

describe( 'watching a panel', () => {
	it( 'mounts the kits it holds, and each it gains, once', async () => {
		const stop = watch( panel, mountOne );
		expect( mounted ).toEqual( [ 'a' ] );
		panel.insertAdjacentHTML( 'afterbegin', kit( 'b' ) );
		panel.insertAdjacentHTML( 'beforeend', '<p>A note.</p>' );
		await settled();
		expect( mounted ).toEqual( [ 'a', 'b' ] );
		stop();
	} );

	it( 'gives back each kit it loses, as WooCommerce empties it for the next page', async () => {
		const stop = watch( panel, mountOne );
		panel.replaceChildren();
		panel.insertAdjacentHTML( 'beforeend', kit( 'c' ) );
		await settled();
		expect( given ).toEqual( [ 'a' ] );
		expect( mounted ).toEqual( [ 'a', 'c' ] );
		stop();
	} );

	it( 'gives back every kit, and watches no more, once stopped', async () => {
		const stop = watch( panel, mountOne );
		stop();
		expect( given ).toEqual( [ 'a' ] );
		panel.insertAdjacentHTML( 'beforeend', kit( 'd' ) );
		await settled();
		expect( mounted ).toEqual( [ 'a' ] );
	} );

	it( 'leaves the others mounted where one kit cannot be, and reports why', async () => {
		// ALL-F2-5 (D-2425): the kit left as the server drew it, and the error reported, not dropped.
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		const broken = new Error( 'No description.' );
		const failing = ( one: HTMLElement ) => {
			if ( 'b' === one.id ) {
				throw broken;
			}
			return mountOne( one );
		};
		const stop = watch( panel, failing );
		panel.insertAdjacentHTML( 'beforeend', kit( 'b' ) + kit( 'e' ) );
		await settled();
		expect( mounted ).toEqual( [ 'a', 'e' ] );
		expect( reported ).toHaveBeenCalledWith( broken );
		stop();
		vi.unstubAllGlobals();
	} );
} );

describe( 'watching a panel for kits that are ready', () => {
	// A variation's kit mounts when its row is opened, not when WooCommerce loads it (D-620).
	const opened = ( one: HTMLElement ) =>
		! one
			.closest( '.woocommerce_variation' )
			?.classList.contains( 'closed' );

	it( 'mounts a kit only once it is ready, as its row opens, and keeps it mounted after', async () => {
		panel
			.querySelector( '.woocommerce_variation' )!
			.classList.add( 'closed' );
		const stop = watch( panel, mountOne, opened );
		expect( mounted ).toEqual( [] );
		panel
			.querySelector( '.woocommerce_variation' )!
			.classList.remove( 'closed' );
		await settled();
		expect( mounted ).toEqual( [ 'a' ] );
		panel
			.querySelector( '.woocommerce_variation' )!
			.classList.add( 'closed' );
		await settled();
		expect( given ).toEqual( [] );
		expect( mounted ).toEqual( [ 'a' ] );
		stop();
		expect( given ).toEqual( [ 'a' ] );
	} );

	// D-621: WooCommerce's Expand shows every row by its style, and leaves its class (meta-boxes.js:172).
	it( 'mounts a kit once a style shows it, as Expand does', async () => {
		const row = panel.querySelector< HTMLElement >(
			'.woocommerce_variation'
		)!;
		row.style.display = 'none';
		const stop = watch(
			panel,
			mountOne,
			( one ) =>
				'none' !==
				( one.closest< HTMLElement >( '.woocommerce_variation' )?.style
					.display ?? '' )
		);
		expect( mounted ).toEqual( [] );
		row.style.display = 'block';
		await settled();
		expect( mounted ).toEqual( [ 'a' ] );
		stop();
	} );

	it( 'gives back a kit it loses, mounted or not, and mounts none twice', async () => {
		panel.insertAdjacentHTML(
			'beforeend',
			kit( 'b' ).replace(
				'woocommerce_variation',
				'woocommerce_variation closed'
			)
		);
		const stop = watch( panel, mountOne, opened );
		expect( mounted ).toEqual( [ 'a' ] );
		panel.replaceChildren();
		await settled();
		expect( given ).toEqual( [ 'a' ] );
		stop();
		expect( given ).toEqual( [ 'a' ] );
	} );
} );

describe( "the drawing's start", () => {
	it( "leaves the variations' kits to the watcher, so none is mounted twice", () => {
		// A description the mount would refuse: mounting it would throw.
		document.body.innerHTML = `<div class="woocommerce_variations"><div class="cbuild-form"><script type="application/json" class="cbuild-form__description">{not json</script></div></div>`;
		expect( mountAll() ).toEqual( [] );
	} );

	it( 'watches nothing on a page with no variations', () => {
		document.body.innerHTML = '<p>No variations.</p>';
		expect( () => watchVariations()() ).not.toThrow();
	} );
} );

describe( 'stopping the watch', () => {
	it( 'gives each kit back once, though it is stopped twice', () => {
		const stop = watch( panel, mountOne );
		stop();
		stop();
		expect( given ).toEqual( [ 'a' ] );
	} );
} );
