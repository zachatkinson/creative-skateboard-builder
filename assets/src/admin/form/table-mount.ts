/**
 * Mounts a described table: DataViews in a box of its own before the server's table, which stays hidden until the
 * mount gives the page back (D-630).
 */
import type { View } from '@wordpress/dataviews';
import { describeTable } from './printed';
import { viewOf, type TableDescription } from './table';
import { orBack, standIn } from './stand-in';
import { remembering } from './known';
import { savedView } from './views';

/** What draws a table into a box, and takes it away. */
export type TableDraw = (
	where: HTMLElement,
	description: TableDescription,
	kept: { load: () => View; save: ( view: View ) => void } | null
) => () => void;

/**
 * Mounts a described table: DataViews in a box of its own before the server's table, which is hidden until the kit
 * gives the page back.
 *
 * @param kit  The mount: `.cbuild-table`.
 * @param draw What draws DataViews.
 * @param keep What keeps a view for the user: core's preferences, or a stand-in in the tests.
 * @return What gives the page back as it was.
 */
export function mountTable(
	kit: HTMLElement,
	draw: TableDraw,
	keep: typeof savedView< View > = savedView
): () => void {
	const table = describeTable( kit );
	const server = kit.querySelector< HTMLElement >(
		':scope > .cbuild-table__server'
	);
	if ( null === server ) {
		throw new Error( `The table ${ table.id } has no server table.` );
	}
	const { app, giveBack } = standIn(
		kit,
		server,
		'cbuild-table__app cbuild-views'
	);
	// A draw that throws gives the server table back, as the form's does (the 1.14.0 audit's ADM-601, D-4155).
	const undraw = orBack( giveBack, () => {
		// A kept view shows each value it didn't know of a column it filters (#258, D-2172).
		const kept =
			undefined === table.kept
				? null
				: remembering( table, keep( table.kept, viewOf( table ) ) );
		return draw( app, table, kept );
	} );
	return () => {
		undraw();
		giveBack();
	};
}
