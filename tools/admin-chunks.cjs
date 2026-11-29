/**
 * How the admin kit's code is split for the build (webpack.config.js, D-680): DataViews' parts that no screen draws
 * as it loads, each a chunk loaded the first time it is drawn. Kept apart from webpack.config.js so tests/js reads the
 * same list the build uses.
 */
const path = require( 'node:path' );

/**
 * DataViews' parts that no screen draws as it loads, by their path in `@wordpress/dataviews`' build-module, each with the
 * chunk it is loaded from. DataViews names every control and layout it has in a table of its own
 * (components/dataform-controls/index.mjs, components/dataviews-layouts/index.mjs), so the build keeps them all
 * whatever a screen uses:
 *
 * - the date controls hold the calendar, with react-day-picker, which only a list's date column draws (Spec tables'
 *   Read on, in a row's modal);
 * - the layouts but the table are drawn by no screen;
 * - a filter's search holds a copy of Ariakit, drawn once a filter with choices is opened.
 */
const LATER = {
	'components/dataform-controls/date.mjs': 'admin/kit-dates',
	'components/dataform-controls/datetime.mjs': 'admin/kit-dates',
	'components/dataviews-layouts/grid/index.mjs': 'admin/kit-layouts',
	'components/dataviews-layouts/list/index.mjs': 'admin/kit-layouts',
	'components/dataviews-layouts/activity/index.mjs': 'admin/kit-layouts',
	'components/dataviews-layouts/picker-grid/index.mjs': 'admin/kit-layouts',
	'components/dataviews-layouts/picker-table/index.mjs': 'admin/kit-layouts',
	'components/dataviews-layouts/picker-activity/index.mjs':
		'admin/kit-layouts',
	'components/dataviews-filters/search-widget.mjs': 'admin/kit-search',
};

/** DataViews' build-module, where LATER's paths are. */
const DATAVIEWS = path.join(
	path.dirname( require.resolve( '@wordpress/dataviews/package.json' ) ),
	'build-module'
);

/**
 * What stands in for one of LATER's modules where DataViews imports it: a component that loads the module's chunk
 * the first time it is drawn, and draws nothing until it has. It is a module of its own written out here, as a data:
 * address webpack reads as JavaScript, so it needs no file per module. Its import names the module's file in full,
 * which is no request DataViews makes, so it is not stood in for again.
 *
 * @param {string} file  The module's file.
 * @param {string} chunk The chunk it is loaded from.
 * @return {string} The stand-in's address.
 */
function later( file, chunk ) {
	const source = [
		"import { createElement, lazy, Suspense } from '@wordpress/element';",
		`const Drawn = lazy( () => import( /* webpackChunkName: ${ JSON.stringify(
			chunk
		) } */ ${ JSON.stringify( file ) } ) );`,
		'export default function Later( props ) {',
		'\treturn createElement( Suspense, { fallback: null }, createElement( Drawn, props ) );',
		'}',
	].join( '\n' );
	return 'data:text/javascript,' + encodeURIComponent( source );
}

/**
 * The stand-in for a request, or null where it is not one of LATER's: a relative request from DataViews' own code.
 *
 * @param {string} request The request, as written.
 * @param {string} context The folder of the module that makes it.
 * @return {string|null} The stand-in's address.
 */
function standIn( request, context ) {
	if ( ! request.startsWith( '.' ) || ! context.startsWith( DATAVIEWS ) ) {
		return null;
	}
	const file = path.resolve( context, request );
	const chunk =
		LATER[ path.relative( DATAVIEWS, file ).split( path.sep ).join( '/' ) ];
	return undefined === chunk ? null : later( file, chunk );
}

/**
 * The webpack plugin that stands each of LATER's modules in where DataViews imports it, before the request is
 * resolved.
 */
class Later {
	/**
	 * @param {import('webpack').Compiler} compiler The compiler.
	 */
	apply( compiler ) {
		compiler.hooks.normalModuleFactory.tap( 'cbuild-later', ( factory ) => {
			factory.hooks.beforeResolve.tap( 'cbuild-later', ( data ) => {
				const address = standIn( data.request, data.context );
				if ( null !== address ) {
					data.request = address;
				}
			} );
		} );
	}
}

module.exports = { LATER, DATAVIEWS, Later, standIn };
