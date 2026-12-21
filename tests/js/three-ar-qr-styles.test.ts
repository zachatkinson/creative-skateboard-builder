/**
 * The QR dialog's styles (F2-4, D-3979): out of the builder's blocking stylesheet, linked once by the 3D view's chunk
 * where a desktop is offered the dialog, never at the page's first paint.
 */
import { describe, expect, it } from 'vitest';
import { device, route } from './support/three-ar-mocks';
import { actions, page, resetStore, settle } from './support/three-ar-store';

resetStore();

/** The stylesheets linked in the head. */
const linked = (): string[] =>
	Array.from(
		document.head.querySelectorAll< HTMLLinkElement >(
			'link[rel="stylesheet"]'
		),
		( link ) => link.getAttribute( 'href' ) ?? ''
	);

describe( 'The QR dialog’s styles', () => {
	it( 'are not linked as the page starts', () => {
		device.fine = true;
		page();
		expect( linked() ).toEqual( [] );
	} );

	it( 'are linked once, from the address the server gives, once a desktop is offered the dialog and when it opens', async () => {
		device.fine = true;
		page();
		route.offered.mockResolvedValue( null );
		await actions.three();
		await settle();
		expect( linked() ).toEqual( [
			'https://shop.test/build/builder/qr-dialog.css?ver=1',
		] );
		await actions.ar();
		await actions.ar();
		expect( linked() ).toEqual( [
			'https://shop.test/build/builder/qr-dialog.css?ver=1',
		] );
	} );

	it( 'are linked on the dialog’s first opening where the offer did not link them', async () => {
		device.fine = true;
		page();
		route.offered.mockResolvedValue( null );
		await actions.three();
		await settle();
		document.head.innerHTML = '';
		await actions.ar();
		expect( linked() ).toEqual( [
			'https://shop.test/build/builder/qr-dialog.css?ver=1',
		] );
	} );

	it( 'are not linked on a phone, which is offered no dialog', async () => {
		page();
		route.offered.mockResolvedValue( null );
		await actions.three();
		await settle();
		expect( linked() ).toEqual( [] );
	} );

	it( 'are not linked where the page holds no link, as a theme’s copy of the template may not', async () => {
		device.fine = true;
		page();
		document.querySelector( 'template.cbuild-3d__qr-styles' )!.remove();
		route.offered.mockResolvedValue( null );
		await actions.three();
		await settle();
		await actions.ar();
		expect( linked() ).toEqual( [] );
	} );
} );
