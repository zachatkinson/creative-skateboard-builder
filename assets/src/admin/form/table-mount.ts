/**
 * Mounts a described table: DataViews in a box of its own before the server's table, which stays hidden until the
 * mount gives the page back (D-630).
 */
import type { View } from '@wordpress/dataviews';
import { describeTable } from './printed';
import { viewOf, type TableDescription } from './table';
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
	const app = document.createElement( 'div' );
	app.className = 'cbuild-table__app cbuild-views';
	kit.insertBefore( app, server );
	server.hidden = true;
	const kept =
		undefined === table.kept ? null : keep( table.kept, viewOf( table ) );
	const undraw = draw( app, table, kept );
	return () => {
		undraw();
		app.remove();
		server.hidden = false;
	};
}
