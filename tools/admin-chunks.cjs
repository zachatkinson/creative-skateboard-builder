/**
 * How the admin kit's code is split for the build (webpack.config.js): the code every screen shares, one script of its
 * own, build/admin/kit.js, registered once, so a browser keeps it across the screens (D-681); and DataViews' parts that
 * no screen draws as it loads, each a chunk loaded the first time it is drawn (D-680). Kept apart from
 * webpack.config.js so tests/js and tools/budget.mjs read the same lists the build uses.
 */
const path = require( 'node:path' );

/**
 * The screens on the admin kit, by their entries, as src/Admin/Form/KitAssets.php names them. Never the builder's, the
 * carts' or Part specs' own script, which have the 15 kB budget.
 */
const SCREENS = [
	'admin/settings',
	'admin/import',
	'admin/check',
	'admin/spec-tables',
	'admin/build-tab',
	'admin/part-specs-form',
];

/** The chunk of the code every screen shares. Its styles, build/admin/kit.css, are the same chunk's. */
const KIT = 'admin/kit';

/**
 * The cache group that puts the script every screen shares in KIT: each module all of SCREENS hold, and nothing of any
 * other entry. A module only some screens hold stays in each of theirs, so no screen loads code it never runs.
 *
 * @return {Object} The cache group, for optimization.splitChunks.cacheGroups.
 */
function kitScripts() {
	return {
		test: ( module ) => ! String( module.type ).startsWith( 'css' ),
		chunks: ( chunk ) => SCREENS.includes( chunk.name ),
		minChunks: SCREENS.length,
		enforce: true,
		priority: 5,
		name: KIT,
	};
}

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
 * A value written into the stand-in's source as a JavaScript string: JSON's quoting, with `<`, `>`, `/` and the two
 * line separators escaped as well, so no value can close the comment it sits in or the source around it (CodeQL,
 * js/bad-code-sanitization). Webpack reads a magic comment's value as JavaScript, so the escapes are undone there too.
 *
 * @param {string} value The value.
 * @return {string} The quoted value.
 */
function literal( value ) {
	return JSON.stringify( value ).replace(
		/[<>/\u2028\u2029]/g,
		( c ) => '\\u' + c.charCodeAt( 0 ).toString( 16 ).padStart( 4, '0' )
	);
}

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
		`const Drawn = lazy( () => import( /* webpackChunkName: ${ literal( chunk ) } */ ${ literal( file ) } ) );`,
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

module.exports = {
	SCREENS,
	KIT,
	kitScripts,
	LATER,
	DATAVIEWS,
	Later,
	standIn,
	literal,
};
