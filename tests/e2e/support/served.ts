import type { Page } from '@playwright/test';

/**
 * How much of the served body a failed test attaches: enough for an error page's words, short enough to read (D-2790).
 */
export const HEAD = 2048;

/** The last page the test's tab was served: its status, its address and its body. */
export interface Served {
	status: number;
	url: string;
	body: string;
}

/**
 * Keeps the last page the tab's main frame was served, for a failed test to say what it got (#292, D-2790). A body
 * the browser cannot give, as a redirect's, is kept empty.
 *
 * @param page The test's page.
 * @return What reads the last page served, or null before the first.
 */
export function watchServed( page: Page ): () => Promise< Served | null > {
	let last: Promise< Served > | null = null;
	page.on( 'response', ( response ) => {
		const request = response.request();
		if (
			! request.isNavigationRequest() ||
			response.frame() !== page.mainFrame()
		) {
			return;
		}
		last = response.text().then(
			( body ) => ( {
				status: response.status(),
				url: response.url(),
				body,
			} ),
			() => ( {
				status: response.status(),
				url: response.url(),
				body: '',
			} )
		);
	} );
	return () => last ?? Promise.resolve( null );
}

/**
 * The note a failed test attaches about the last page served: its status, address, title and the body's first 2 KB.
 *
 * @param served The last page served, or null.
 * @param title  The page's title as the tab shows it.
 */
export function servedNote( served: Served | null, title: string ): string {
	if ( null === served ) {
		return 'No page was served to the test.';
	}
	return [
		`Status: ${ served.status }`,
		`Address: ${ served.url }`,
		`Title: ${ title }`,
		'',
		served.body.slice( 0, HEAD ),
	].join( '\n' );
}
