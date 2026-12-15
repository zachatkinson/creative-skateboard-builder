/**
 * A profile's signed area, for the 3D tests that hold a lathe's outline faces out (ALL-L5-8).
 */
import type { Profile } from '../../../assets/src/builder/three/turned';

/**
 * A profile's signed area, closed back to its first point along the axis: positive where it runs counter-clockwise,
 * the radius across and the height up.
 *
 * @param points The profile.
 */
export function area( points: Profile ): number {
	return points.reduce( ( sum, [ r, y ], at ) => {
		const [ r2, y2 ] = points[ ( at + 1 ) % points.length ]!;
		return sum + r * y2 - r2 * y;
	}, 0 );
}
