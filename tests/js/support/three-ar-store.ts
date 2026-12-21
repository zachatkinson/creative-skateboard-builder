import { afterEach, beforeEach, onTestFinished, vi } from 'vitest';
import { setElement, stores } from './interactivity';
import { NAME } from '../../../assets/src/builder/name';
import { reset } from '../../../assets/src/builder/reset';
import '../../../assets/src/builder/view';
import { scene } from './scene';
import { putBack } from './put-back';
import {
	coder,
	device,
	drawn,
	loaded,
	opened,
	quick,
	route,
	session,
} from './three-ar-mocks';

/**
 * The store's side of See it at real size (M16): once the 3D view is open, where the kit offers it and the device's
 * own test says Quick Look, AR's chunk is loaded and its model made before the button shows (D-903, D-908, D-1038);
 * the press opens it; the view's close gives everything back; a chunk that fails says so (D-912).
 */

/**
 * Hear `cbuild:ar` on the document, as a shop's analytics would.
 */
export function hear(): unknown[] {
	const heard: unknown[] = [];
	// Taken off once the test has finished, so a later test hears only its own (ALL-L5-6).
	const listening = new AbortController();
	onTestFinished( () => listening.abort() );
	document.addEventListener(
		'cbuild:ar',
		( event ) => heard.push( ( event as CustomEvent ).detail ),
		{ signal: listening.signal }
	);
	return heard;
}

/**
 * The page, its review offering Quick Look's banner to add the build to the cart (ALL-L-1).
 */
export function bannered(): { action: string; title: string; price: string } {
	page();
	const banner = {
		action: 'Add to cart',
		title: 'Complete',
		price: '$184.00',
	};
	( state.view.review as Record< string, unknown > ).banner = banner;
	return banner;
}

export interface Needs {
	anchor: HTMLAnchorElement;
	board: () => unknown;
	offer: { link: string; banner: unknown };
	ready: ( missing: string[] ) => void;
	failed: ( why?: unknown ) => void;
	tapped: () => void;
	stale?: () => void;
}

export interface XrNeeds {
	xr: unknown;
	overlay: HTMLElement;
	renderer: unknown;
	board: () => unknown;
	lend: () => () => void;
	ready: ( missing: string[] ) => void;
	opened: () => void;
	said: ( said: 'floor' | 'placed' | null ) => void;
	failed: ( why?: unknown ) => void;
	denied: () => void;
	permissions?: unknown;
	ended: () => void;
}

export interface Defined {
	state: {
		view: Record< string, unknown >;
		status: string;
		three: {
			open: boolean;
			loading: boolean;
			failed: boolean;
			playing: boolean;
		};
		ar: {
			ready: boolean;
			plain: boolean;
			failed: boolean;
			busy: boolean;
			desk: boolean;
			denied: boolean;
			copied: string;
			qr: string;
			link: string;
			said: string;
		};
		readonly arShown: boolean;
		readonly arPointing: boolean;
		readonly arPlaced: boolean;
	};
	actions: {
		three: () => Promise< void >;
		ar: () => Promise< void >;
		arCopy: () => Promise< void >;
		arTurnLeft: () => void;
		arTurnRight: () => void;
		arExit: () => void;
		add: ( event: SubmitEvent ) => Promise< void >;
	};
	callbacks: { init: () => void; scene: () => void };
}

export const { state, actions, callbacks } = stores.get( NAME )!
	.definition as Defined;

/**
 * The builder with its 3D view and AR's block, as the server renders them, and the store started on it.
 *
 * @param anchor Whether the page has AR's anchor.
 */
export function page( anchor = true ): HTMLAnchorElement | null {
	document.body.innerHTML = `
		<div class="cbuild">
			<p class="cbuild__status"></p>
			<button type="button" class="cbuild-3d__open">View in 3D</button>
			<div class="cbuild-3d__stage">
				<canvas class="cbuild-3d__canvas" tabindex="0"></canvas>
				<div class="cbuild-3d__ar">
					<button type="button" class="cbuild-3d__ar-button">See it at real size</button>
					${ anchor ? '<a class="cbuild-3d__ar-anchor" rel="ar" hidden><img alt=""></a>' : '' }
					<div class="cbuild-3d__ar-overlay"><button type="button">Exit</button></div>
				</div>
				<p class="cbuild-3d__ar-note"><span class="cbuild-3d__ar-denied" hidden> Allow this site to use the camera to see the board at real size, then try again. </span><span class="cbuild-3d__ar-busy" hidden> Getting the board ready. </span></p>
				<p class="cbuild-3d__ar-failed" hidden> The board can't be shown at real size on this device. </p>
			</div>
			<p class="cbuild-3d__failed">The 3D view can't be shown here.</p>
			<form id="cbuild-review-form"></form>
			<template class="cbuild-3d__qr-styles"><link rel="stylesheet" href="https://shop.test/build/builder/qr-dialog.css?ver=1" data-cbuild-qr></template>
			<dialog class="cbuild-3d__qr"><input class="cbuild-3d__qr-link" readonly></dialog>
		</div>`;
	setElement( document.querySelector< HTMLElement >( '.cbuild__status' ) );
	callbacks.init();
	return document.querySelector( 'a' );
}

/**
 * Let every promise waiting settle, AR's opening loaded with the 3D view's chunk among them (D-3940).
 */
export const settle = async (): Promise< void > => {
	await vi.dynamicImportSettled();
	for ( let i = 0; i < 10; i++ ) {
		await Promise.resolve();
	}
};

/**
 * What the store gave Quick Look.
 */
export const needs = (): Needs =>
	loaded.quickLook.mock.calls[ 0 ]![ 0 ] as Needs;

/**
 * What the store gave WebXR.
 */
export const xrNeeds = (): XrNeeds =>
	loaded.webXr.mock.calls[ 0 ]![ 0 ] as XrNeeds;

/**
 * The frames a test asked the page for, each cancelled once it ends: a frame left waiting, as `sayAgain()`'s, would
 * otherwise write the store's shared state during a later test, now that `settle()` waits for a dynamic import, which
 * takes as long as a frame (D-3940).
 */
const asked: number[] = [];

export function resetStore(): void {
	beforeEach( () => {
		const ask = window.requestAnimationFrame.bind( window );
		vi.spyOn( window, 'requestAnimationFrame' ).mockImplementation(
			( run ) => {
				const id = ask( run );
				asked.push( id );
				return id;
			}
		);
		reset();
		vi.clearAllMocks();
		opened.open.mockImplementation( () => drawn );
		opened.ar.mockResolvedValue( loaded );
		opened.source.mockReturnValue( { url: '', foreign: false } );
		loaded.quickLook.mockReturnValue( quick );
		quick.press.mockReturnValue( true );
		loaded.webXr.mockReturnValue( session );
		route.offered.mockResolvedValue( 'quicklook' );
		state.three = {
			open: false,
			loading: false,
			failed: false,
			playing: false,
		};
		state.ar = {
			ready: false,
			plain: false,
			failed: false,
			busy: false,
			desk: false,
			denied: false,
			copied: '',
			qr: '',
			link: '',
			said: '',
		};
		coder.qr.mockReturnValue( 'data:image/svg+xml;base64,QR' );
		putBack( window, 'matchMedia' );
		putBack( HTMLDialogElement.prototype, 'showModal' );
		window.matchMedia = vi.fn( ( query: string ) => ( {
			matches: '(pointer: fine)' === query && device.fine,
		} ) ) as never;
		device.fine = false;
		HTMLDialogElement.prototype.showModal = vi.fn();
		state.status = '';
		( state as unknown as { added: boolean } ).added = false;
		state.view = {
			kit: 77,
			step: { slot: 'deck' },
			picture: { turnable: true, turned: false },
			scene: scene(),
			three: { ar: true },
			review: {
				link: 'https://shop.test/build/?cbuild[deck]=7#x',
				shares: true,
			},
		};
		Element.prototype.scrollIntoView = vi.fn();
	} );

	afterEach( () => {
		asked
			.splice( 0 )
			.forEach( ( id ) => window.cancelAnimationFrame( id ) );
		document.body.innerHTML = '';
		// The QR dialog's stylesheet, which the store links in the head (D-3979).
		document.head.innerHTML = '';
		vi.restoreAllMocks();
	} );
}
