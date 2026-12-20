/**
 * PHP run in the browser site with the plugin loaded, through a file, as `wp eval` with its shell quoting can't carry
 * any PHP. Three specs each wrote their own (the 1.11.0 audit's ALL-J-4, D-3437), and none removed its file (ALL-J-5).
 */
import { unlinkSync, writeFileSync } from 'node:fs';
import { wp } from './cli';
import { siteOf, siteTmp, type Site } from './site';

/** Each call's own file: a file per worker and call, so two runs never read each other's code. */
let calls = 0;

/**
 * Run PHP in the browser site, and give what it echoes, trimmed. The file is removed after, however the run ends.
 *
 * @param code The PHP, without its opening tag.
 * @param site The site, this worker's by default: the file goes in its checkout's tmp/, which it mounts (D-3766).
 */
export function php( code: string, site: Site = siteOf() ): string {
	calls++;
	const name = `e2e-eval-${ process.pid }-${ calls }.php`;
	const file = siteTmp( name, site );
	writeFileSync( file, `<?php\n${ code }\n` );
	try {
		return wp(
			`eval-file wp-content/plugins/creative-skateboard-builder/tmp/${ name }`,
			site
		).trim();
	} finally {
		unlinkSync( file );
	}
}

/**
 * A value as a PHP expression: JSON decoded in the site, so any string, number, list or map reaches it whole.
 *
 * @param value The value.
 */
export function phpValue( value: unknown ): string {
	const json = JSON.stringify( value )
		.replace( /\\/g, '\\\\' )
		.replace( /'/g, "\\'" );
	return `json_decode( '${ json }', true )`;
}

/**
 * Run PHP as `php()` does, with `$cbuild_index`, which saves a part and indexes it again as the fixture does.
 *
 * @param code The PHP, without its opening tag.
 */
export function phpIndexed( code: string ): string {
	return php(
		`$cbuild_index = static function ( WC_Product $p ): void { $p->save(); CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( CreativeBranding\\SkateboardBuilder\\Service\\SpecIndexer::class )->index( $p->get_id() ); };\n${ code }`
	);
}
