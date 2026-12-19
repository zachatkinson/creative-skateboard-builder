// @vitest-environment node
/**
 * The CSS lint names its own files. `wp-scripts lint-style` reads its arguments with minimist, which takes the word
 * after an unknown flag as that flag's value: `--allow-empty-input 'assets/**…'` gave the glob to the flag, wp-scripts
 * saw no file and fell back to `**\/*.{css,pcss,scss}`, so every CSS lint read every lane's worktree under work/ too,
 * and failed once one of them held a Stylelint plugin of its own (M22's landing of m22-i18n, 19 Dec).
 */
import { readFileSync } from 'node:fs';
// eslint-disable-next-line import/no-extraneous-dependencies -- minimist comes with @wordpress/scripts, which reads lint-style's arguments with it.
import minimist from 'minimist';
import { describe, expect, it } from 'vitest';

const scripts = (
	JSON.parse( readFileSync( 'package.json', 'utf8' ) ) as {
		scripts: Record< string, string >;
	}
 ).scripts;

/**
 * The words after `lint-style` in a script, their quotes taken off, as the shell hands them on.
 *
 * @param script The script's command.
 */
function lintStyleArgs( script: string ): string[] {
	const words = script
		.split( /\s+/ )
		.map( ( word ) => word.replace( /^'|'$/g, '' ) );
	return words.slice( words.indexOf( 'lint-style' ) + 1 );
}

describe( 'the CSS lint', () => {
	it( 'hands wp-scripts its files as files, not as a flag’s value', () => {
		const script = scripts[ 'lint:css' ] ?? '';
		expect( script ).toContain( 'lint-style' );
		expect( minimist( lintStyleArgs( script ) )._ ).toEqual( [
			'assets/**/*.{css,scss}',
		] );
	} );
} );
