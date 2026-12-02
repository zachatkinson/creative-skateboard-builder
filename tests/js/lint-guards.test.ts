// @vitest-environment node
/**
 * The milestone 16 review, S13: three.js stays out of the builder's own script. The AR chunk is loaded from inside the
 * 3D chunk, so three's modules are the 3D view's alone (D-908); a static import of three in the builder's script
 * would put it in every page's first load. ESLint's `@typescript-eslint/no-restricted-imports` holds it on every module of the builder's
 * own script, the files directly under `assets/src/builder/`; the 3D chunk under `three/` imports it freely.
 */
// eslint-disable-next-line import/no-extraneous-dependencies -- ESLint comes with @wordpress/scripts, which runs it on this tree.
import { ESLint } from 'eslint';
import { describe, expect, it } from 'vitest';

const eslint = new ESLint( { cwd: process.cwd() } );

/**
 * The rules a snippet breaks, linted as if it were the given file.
 *
 * @param code     The code.
 * @param filePath The file it stands for.
 */
async function broken( code: string, filePath: string ): Promise< string[] > {
	const [ result ] = await eslint.lintText( code, { filePath } );
	return ( result?.messages ?? [] ).map(
		( message ) => message.ruleId ?? ''
	);
}

describe( 'three out of the builder’s own script', () => {
	for ( const file of [ 'view.ts', 'ar-offered.ts', 'index.ts' ] ) {
		it( `refuses a static import of three, or of its addons, in ${ file }`, async () => {
			const path = `assets/src/builder/${ file }`;
			expect(
				await broken(
					"import { Scene } from 'three';\nexport const made = new Scene();\n",
					path
				)
			).toContain( '@typescript-eslint/no-restricted-imports' );
			expect(
				await broken(
					"import { OrbitControls } from 'three/addons/controls/OrbitControls.js';\nexport const made = OrbitControls;\n",
					path
				)
			).toContain( '@typescript-eslint/no-restricted-imports' );
		} );
	}

	it( 'lets the builder’s script import a type of three’s, which the build erases', async () => {
		expect(
			await broken(
				"import type { Object3D } from 'three';\nexport type Made = Object3D;\n",
				'assets/src/builder/picture.ts'
			)
		).toEqual( [] );
	} );

	it( 'lets the 3D chunk import three', async () => {
		expect(
			await broken(
				"import { Scene } from 'three';\nexport const made = new Scene();\n",
				'assets/src/builder/three/scene.ts'
			)
		).not.toContain( '@typescript-eslint/no-restricted-imports' );
	} );
} );
