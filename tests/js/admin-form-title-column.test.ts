/**
 * A table's title column, in the one shape the server says it for a screen's table and a list's (C-47, D-1230).
 */
import { describe, expect, it } from 'vitest';
import { titleFields } from '../../assets/src/admin/form/title-column';
import { shownView } from '../../assets/src/admin/form/phone-view';
import type { View } from '@wordpress/dataviews';

describe( 'titleFields', () => {
	it( 'makes the title the primary column, with no description unless one is said', () => {
		expect(
			titleFields( { title: 'part' }, [ 'part', 'sku', 'size' ] )
		).toStrictEqual( {
			fields: [ 'sku', 'size' ],
			titleField: 'part',
		} );
	} );

	it( 'puts the description under the title and takes both out of the columns', () => {
		expect(
			titleFields( { title: 'part', description: 'sku' }, [
				'part',
				'sku',
				'size',
			] )
		).toStrictEqual( {
			fields: [ 'size' ],
			titleField: 'part',
			descriptionField: 'sku',
		} );
	} );

	it( 'gives a phone its own columns from the same shape', () => {
		const view = { type: 'table', fields: [ 'a', 'b' ] } as View;
		expect(
			shownView(
				{ title: 'part', description: 'sku', columns: [ 'a' ] },
				view,
				true
			)
		).toStrictEqual( {
			type: 'table',
			fields: [ 'a' ],
			titleField: 'part',
			descriptionField: 'sku',
		} );
	} );
} );
