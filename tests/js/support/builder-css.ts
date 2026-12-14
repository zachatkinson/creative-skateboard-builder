/**
 * The builder's stylesheet as tests/js/support/builder-css-setup.ts compiled it, once for the whole run (#307, #312,
 * D-2795): no test file compiles it, so none waits on a compile under its clock.
 */
import { inject } from 'vitest';

/** The compiled stylesheet, and the warnings Sass gave while compiling it. */
export interface BuilderCss {
	css: string;
	warnings: string[];
}

declare module 'vitest' {
	export interface ProvidedContext {
		builderCss: BuilderCss;
	}
}

/**
 * The compiled stylesheet and its warnings.
 */
export function builderCss(): BuilderCss {
	return inject( 'builderCss' );
}
