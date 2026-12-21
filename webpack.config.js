/**
 * @wordpress/scripts' own configuration, with the admin's scripts added to its classic-script build (D-086).
 * wp-scripts finds a block's scripts from its block.json; a script for a wp-admin screen belongs to no block, so it
 * is named here. With `--experimental-modules` the default export is two configurations: scripts, then script
 * modules. The builder's store is a script module and arrives through its block.json in milestone 6; from 1.4.0 it
 * imports the 3D view's chunk when the shopper asks for it (#139).
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const [
	scripts,
	modules,
] = require( '@wordpress/scripts/config/webpack.config' );
// The admin kit's script every screen shares (D-681), and DataViews' parts no screen draws as it loads, each loaded
// once it is drawn (D-680).
const { KIT, kitScripts, Later } = require( './tools/admin-chunks.cjs' );
// The npm packages each build bundles, recorded in tmp/bundled/ for the npm SBOM (#206).
const { Bundled } = require( './tools/bundled-packages.cjs' );
// What the plugin prints inline, built from assets/src/inline/ to build/inline/<file>.php (L1-15, S3-10).
const { Inline } = require( './tools/inline-assets.cjs' );

/** The QR dialog's entry: a stylesheet alone, so the empty script webpack writes beside it is not shipped (D-3979). */
const STYLES_ALONE = 'builder/qr-dialog';

const ADMIN = {
	// The Cart and Checkout blocks' line filters and the carts' styles (milestone 5): a classic script too, since
	// WooCommerce's `wc.blocksCheckout` is one.
	'cart/lines': path.resolve( __dirname, 'assets/src/cart/lines.ts' ),
	'admin/part-specs': path.resolve(
		__dirname,
		'assets/src/admin/part-specs.ts'
	),
	// Part specs on the admin kit (M15, D-621): loaded by admin/part-specs once the panel is opened.
	'admin/part-specs-form': path.resolve(
		__dirname,
		'assets/src/admin/part-specs-form.ts'
	),
	'admin/build-tab': path.resolve(
		__dirname,
		'assets/src/admin/build-tab.ts'
	),
	// M15's screens, one entry each, so no screen's lane edits this file.
	'admin/settings': path.resolve( __dirname, 'assets/src/admin/settings.ts' ),
	'admin/import': path.resolve( __dirname, 'assets/src/admin/import.ts' ),
	'admin/check': path.resolve( __dirname, 'assets/src/admin/check.ts' ),
	'admin/spec-tables': path.resolve(
		__dirname,
		'assets/src/admin/spec-tables.ts'
	),
	// The QR dialog's styles (F2-4, D-3979): a stylesheet alone, build/builder/qr-dialog.css, which the 3D view's chunk
	// links once a desktop is offered the dialog, so the builder's blocking stylesheet holds none of it.
	[ STYLES_ALONE ]: path.resolve(
		__dirname,
		'assets/src/builder/qr-dialog.scss'
	),
};

// Asked for the blocks' scripts only once there is a block: with none, wp-scripts warns that it found no entry.
/**
 * Drops the empty script, and its asset file, that webpack writes for an entry that is a stylesheet alone, and the
 * stylesheet's right-to-left copy, which the page never asks for.
 */
class StylesAlone {
	apply( compiler ) {
		compiler.hooks.thisCompilation.tap( 'StylesAlone', ( compilation ) => {
			compilation.hooks.processAssets.tap(
				{
					name: 'StylesAlone',
					stage: compiler.webpack.Compilation
						.PROCESS_ASSETS_STAGE_REPORT,
				},
				() => {
					// Its right-to-left copy too: the rules are all logical, so the two are the same file.
					for ( const file of [ '.js', '.asset.php', '-rtl.css' ] ) {
						compilation.deleteAsset( STYLES_ALONE + file );
					}
				}
			);
		} );
	}
}

const blocks =
	fs.globSync( 'assets/src/**/block.json', { cwd: __dirname } ).length > 0;

module.exports = [
	{
		...scripts,
		optimization: {
			...scripts.optimization,
			splitChunks: {
				...scripts.optimization.splitChunks,
				// A module is one module wherever it is used: each screen is a runtime of its own, and a module whose
				// screens use different exports of it would otherwise be split as one per screen, and stay in each
				// screen's own script, not in the script they share (D-681).
				usedExports: false,
				cacheGroups: {
					...scripts.optimization.splitChunks.cacheGroups,
					// The admin kit's styles (M15): one stylesheet every screen shares, build/admin/kit.css, with its
					// right-to-left copy, rather than one named after whichever screen came first.
					kit: {
						type: 'css/mini-extract',
						test: /[\\/]admin[\\/]form[\\/]style\.css$/,
						chunks: 'all',
						enforce: true,
						priority: 10,
						name: KIT,
					},
					// The script the screens share, build/admin/kit.js, beside its styles (D-681).
					kitScripts: kitScripts(),
				},
			},
		},
		plugins: [
			...scripts.plugins,
			new Later(),
			new Bundled( 'scripts' ),
			new Inline(),
			new StylesAlone(),
		],
		entry: async () => ( {
			...( blocks ? await scripts.entry() : {} ),
			...ADMIN,
		} ),
	},
	{
		...modules,
		plugins: [ ...modules.plugins, new Bundled( 'modules' ) ],
		optimization: {
			...modules.optimization,
			splitChunks: {
				...modules.optimization.splitChunks,
				cacheGroups: {
					...modules.optimization.splitChunks.cacheGroups,
					// The 3D view's chunk, build/builder/three.js, holds three.js too (1.4.0, #139): one file loaded on
					// the press of View in 3D, with a budget of its own, and nothing split out of it to load besides.
					defaultVendors: false,
				},
			},
		},
	},
];
