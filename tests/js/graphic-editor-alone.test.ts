/**
 * The editor's chunk in deck-alone mode (#374, D-3813): the view is asked again after each placement, so the panel and
 * its proof are the server's, and after an upload focus goes to the panel's heading once the view shows it.
 */
import { describe, expect, it, vi } from 'vitest';
import { navigator } from './support/nav-mock';
import {
	answer,
	art,
	frame,
	resetEditor,
	sent,
	state,
	upload,
} from './support/graphic-editor';
import type { State } from '../../assets/src/builder/shape';

resetEditor();

/**
 * The store's state, in deck-alone mode or out of it.
 *
 * @param on Whether the mode is on.
 */
function shop( on: boolean ): State {
	const made = state( false );
	made.view.alone = {
		on,
		shown: false,
		upload: on,
		action: '',
		fields: [],
		name: '',
		price: '',
		add: '',
		complete: { url: '', text: '', from: '' },
	};
	return made;
}

/**
 * The page: the upload's form, and the panel, hidden, with its heading or none.
 *
 * @param titled Whether the panel has its heading.
 */
function page( titled = true ): HTMLFormElement {
	document.body.innerHTML =
		'<form><input type="file" name="cbuild_graphic_file"></form>' +
		'<button id="elsewhere">Elsewhere</button>' +
		`<section class="cbuild-alone" hidden>${
			titled ? '<h3 tabindex="-1">Your deck</h3>' : ''
		}</section>`;
	const form = document.querySelector( 'form' ) as HTMLFormElement;
	Object.defineProperty( form.querySelector( 'input' ), 'files', {
		value: [ new File( [ 'png' ], 'deck.png', { type: 'image/png' } ) ],
	} );
	// jsdom lays nothing out, and has no scroll to bring an element into view by.
	const titledHeading = heading();
	if ( titledHeading ) {
		titledHeading.scrollIntoView = vi.fn();
		vi.spyOn( titledHeading, 'focus' );
	}
	return form;
}

/** The panel. */
function panel(): HTMLElement {
	return document.querySelector( '.cbuild-alone' ) as HTMLElement;
}

/** The panel's heading. */
function heading(): HTMLElement | null {
	return document.querySelector( '.cbuild-alone h3' );
}

/**
 * The upload sent, the server taking it and placing it.
 *
 * @param of   The store's state.
 * @param form The upload's form.
 */
async function sentAndPlaced( of: State, form: HTMLFormElement ) {
	sent.mockResolvedValueOnce(
		answer( 201, { token: 'b'.repeat( 32 ) } )
	).mockResolvedValueOnce( answer( 200, art() ) );
	await upload( of, form );
}

/** What has focus. */
function focused(): Element | null {
	return document.body.ownerDocument.activeElement;
}

/** The observers' callbacks run. */
async function observed() {
	await Promise.resolve();
	await Promise.resolve();
}

describe( 'deck-alone mode in the editor', () => {
	it( 'asks for the view again once the graphic is placed, at the address it has', async () => {
		const of = shop( true );
		await sentAndPlaced( of, page() );
		expect( navigator.forget ).toHaveBeenCalled();
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		const asked = navigator.go.mock.calls[ 0 ]?.[ 0 ] as {
			fields: URLSearchParams;
			history: string;
		};
		expect( asked.fields.toString() ).toBe(
			new URL( of.view.url ).searchParams.toString()
		);
		expect( asked.history ).toBe( 'replace' );
	} );

	// #405: out of the mode, in a complete's flow, an upload placed asks for the view once, so the bar's arrival and
	// the status are the server's with the graphic; a move asks nothing, so it is not undone (D-2162).
	it( 'out of the mode, or with no mode in the view, asks again once an upload is placed, and not for a move', async () => {
		const out = shop( false );
		await sentAndPlaced( out, page() );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		expect(
			( navigator.go.mock.calls[ 0 ]?.[ 0 ] as { history: string } )
				.history
		).toBe( 'replace' );
		await sentAndPlaced( state( false ), page() );
		expect( navigator.go ).toHaveBeenCalledTimes( 2 );
		sent.mockResolvedValueOnce( answer( 200, art( '0,-3175,215900,0' ) ) );
		await frame( out, 'fit' );
		expect( navigator.go ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'asks nothing again where the upload is not placed', async () => {
		sent.mockResolvedValueOnce(
			answer( 201, { token: 'b'.repeat( 32 ) } )
		).mockResolvedValueOnce(
			answer( 404, { code: 'cbuild_no_graphic', message: 'Gone.' } )
		);
		await upload( shop( false ), page() );
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( 'moves focus to the heading once the view shows the panel, once', async () => {
		await sentAndPlaced( shop( true ), page() );
		panel().setAttribute( 'class', 'cbuild-alone is-new' );
		// The view drawn again with the panel still hidden: its attribute written, unchanged.
		panel().setAttribute( 'hidden', '' );
		await observed();
		expect( focused(), 'not while hidden' ).not.toBe( heading() );
		panel().hidden = false;
		await observed();
		expect( focused() ).toBe( heading() );
		// Brought to the middle first, and focused without a scroll of the browser's own (D-4056).
		const shown = heading() as HTMLElement;
		expect( shown.scrollIntoView ).toHaveBeenCalledExactlyOnceWith( {
			block: 'center',
		} );
		expect( shown.focus ).toHaveBeenCalledExactlyOnceWith( {
			preventScroll: true,
		} );
		expect(
			vi.mocked( shown.scrollIntoView ).mock.invocationCallOrder[ 0 ]
		).toBeLessThan(
			vi.mocked( shown.focus ).mock.invocationCallOrder[ 0 ] ?? 0
		);
		( document.getElementById( 'elsewhere' ) as HTMLElement ).focus();
		panel().hidden = true;
		await observed();
		panel().hidden = false;
		await observed();
		expect(
			( focused() as HTMLElement ).id,
			'the watch ends with the focus given'
		).toBe( 'elsewhere' );
	} );

	it( 'watches only whether the panel is hidden', async () => {
		const form = page();
		panel().hidden = false;
		await sentAndPlaced( shop( true ), form );
		panel().setAttribute( 'class', 'cbuild-alone is-new' );
		await observed();
		expect( focused() ).not.toBe( heading() );
	} );

	it( 'gives up the watch ten seconds after the upload', async () => {
		await sentAndPlaced( shop( true ), page() );
		vi.advanceTimersByTime( 9999 );
		panel().hidden = false;
		await observed();
		expect( focused(), 'within the ten seconds' ).toBe( heading() );

		( document.getElementById( 'elsewhere' ) as HTMLElement ).focus();
		await sentAndPlaced( shop( true ), page() );
		vi.advanceTimersByTime( 10000 );
		panel().hidden = false;
		await observed();
		expect( focused(), 'past them' ).not.toBe( heading() );
	} );

	it( 'leaves focus where it is out of the mode, and with no panel or heading on the page', async () => {
		await sentAndPlaced( shop( false ), page() );
		panel().hidden = false;
		await observed();
		expect( focused() ).not.toBe( heading() );

		const bare = page();
		panel().remove();
		await expect( sentAndPlaced( shop( true ), bare ) ).resolves.toBe(
			undefined
		);

		await sentAndPlaced( shop( true ), page( false ) );
		panel().hidden = false;
		await observed();
		expect( focused() ).toBe( document.body );
	} );
} );
