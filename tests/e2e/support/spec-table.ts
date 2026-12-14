/**
 * A part tied to a size chart the site doesn't have: the check's "chart gone" finding, made the one way four tests made
 * it (the 1.11.0 audit's ALL-J-4, D-3437).
 */
import { wp } from './cli';

/** A chart ID no site reaches. */
export const MISSING_CHART = 999999;

/**
 * Tie a product to a chart that isn't there, at its size `1`.
 *
 * @param product The product's ID.
 */
export function tieToMissingChart( product: number | string ): void {
	wp(
		`post meta update ${ product } _cbuild_spec_table '${ JSON.stringify( {
			table: MISSING_CHART,
			size: '1',
		} ) }' --format=json`
	);
}
