/**
 * Vitest's global setup: the builder's stylesheet compiled once a run, before any test file, and handed to the files
 * that read it through Vitest's provide and inject (#307, #312, D-2795). Its tests ran `npx sass` in a child process
 * inside each case, npx's start and a whole compile, about 0.9 s alone, against Vitest's 5 s clock, and a busy machine
 * ran past it. Here, Sass's own API compiles the same file in the main process, on no test's or hook's clock, as
 * tests/js/stylelint-rules.test.ts runs Stylelint through its own API (D-1576).
 */
// eslint-disable-next-line import/no-extraneous-dependencies -- Sass comes with @wordpress/scripts, which builds the stylesheet with it.
import { compile } from 'sass';
import type { TestProject } from 'vitest/node';
import type { BuilderCss } from './builder-css';

/**
 * Compiles the stylesheet and provides it, with every warning Sass gave, which the command line printed on standard
 * error.
 *
 * @param project The project the run is for.
 */
export default function setup( project: TestProject ): void {
	const warnings: string[] = [];
	const result = compile( 'assets/src/builder/style.scss', {
		sourceMap: false,
		logger: {
			warn: ( message ) => warnings.push( message ),
			debug: ( message ) => warnings.push( message ),
		},
	} );
	const compiled: BuilderCss = { css: result.css, warnings };
	project.provide( 'builderCss', compiled );
}
