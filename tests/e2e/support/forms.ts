/**
 * A form of a page the shop draws, sent as a browser without a script sends it: the page asked for with the test's
 * cookies and read as text, not drawn, its form's fields sent with those the test fills. A test whose subject comes
 * after a journey sets the journey's end up this way, where another test drives the journey itself (D-3765).
 */
import { expect, type Page } from '@playwright/test';
import { formOf } from './html';

/** A file a form's file field sends. */
export interface Sent {
	name: string;
	mimeType: string;
	buffer: Buffer;
}

/**
 * Send a page's form as a browser without a script would, and give the address the answer lands on.
 *
 * @param page    The page: its context's cookies go with each request and keep what each answer sets.
 * @param address The page that draws the form.
 * @param classed A class the form has.
 * @param filled  What the shopper fills or ticks: a box ticked is its value, a file field its file.
 * @return The address the answer lands on, past its redirects.
 */
export async function sentForm(
	page: Page,
	address: string,
	classed: string,
	filled: Record< string, string | Sent > = {}
): Promise< string > {
	const drawn = await page.request.get( address );
	expect( drawn.status(), `${ address }, drawn` ).toBe( 200 );
	const form = formOf( await drawn.text(), drawn.url(), classed );
	expect( form, `the form .${ classed } on ${ address }` ).not.toBeNull();
	// The shop takes a form only from its own pages (SameOrigin), which the browser says by the Origin it sends.
	const sent = await page.request.post( form!.action, {
		multipart: { ...form!.fields, ...filled },
		headers: { Origin: new URL( drawn.url() ).origin },
	} );
	expect( sent.status(), `the form .${ classed }, sent` ).toBeLessThan( 400 );
	return sent.url();
}
