// @vitest-environment node
import { describe, expect, it } from 'vitest';
import { HEAD, servedNote } from '../e2e/support/served';

/**
 * What a failed browser test attaches about the last page it was served (#292, D-2790): a check that finds nothing the
 * server always writes says whether the page was the builder's or something else, as an error page under load.
 */
describe( 'the page served, as a failed test attaches it', () => {
	it( 'gives the status, the address, the title and the start of the body', () => {
		const note = servedNote(
			{
				status: 500,
				url: 'https://example.com/builder/',
				body: '<h1>Error establishing a database connection</h1>',
			},
			'Database Error'
		);
		expect( note ).toContain( 'Status: 500' );
		expect( note ).toContain( 'Address: https://example.com/builder/' );
		expect( note ).toContain( 'Title: Database Error' );
		expect( note ).toContain(
			'<h1>Error establishing a database connection</h1>'
		);
	} );

	it( 'keeps the body’s first 2 KB alone', () => {
		const body = 'a'.repeat( HEAD ) + 'b'.repeat( 10 );
		const note = servedNote(
			{ status: 200, url: 'https://example.com/', body },
			'Builder'
		);
		expect( HEAD ).toBe( 2048 );
		expect( note ).toContain( 'a'.repeat( HEAD ) );
		expect( note ).not.toContain( 'b' );
	} );

	it( 'says so where no page was served', () => {
		expect( servedNote( null, '' ) ).toBe(
			'No page was served to the test.'
		);
	} );
} );
