/**
 * The truck's sizes and its kingpin's turned hardware (D-2121, D-2136): the baseplate's, the housing's, the axle's
 * and the kingpin's own sizes, where each piece of the kingpin's stack sits down the drop, the nuts' and washers'
 * sizes, and the stack's pieces as lathes, from the baseplate's boss down to the nylock nut under the bottom bushing.
 */
import type { BufferGeometry, Material } from 'three';
import { barrel, cone, cup, nut, threaded, turned } from './turned';

/**
 * A baseplate's thickness, the axle housing's, the axle's and the kingpin's radii, and a bolt hole's, in millimetres:
 * the shapes' own, not measured. A 3/8" kingpin and an 8 mm axle; a housing about 20 mm across, as a cast hanger's.
 */
export const TRUCK = {
	plate: 6,
	hanger: 10,
	axle: 4,
	kingpin: 4.6,
	hole: 3.2,
} as const;

/**
 * Where each piece of the kingpin's stack sits, as fractions of the drop from the baseplate's underside to the
 * axle's centre, top and bottom: so a short truck and a tall one keep the same order, all above the axle. The
 * kingpin's boss and the pivot's cup hang from the baseplate, and the pivot's pin runs from the casting's top up into
 * the cup. Each cup washer overlaps the bushing it holds, so the bushing sits in it. The two bushings meet round the
 * hanger's seat, which is not drawn as a ring of its own (D-2136): the hanger's casting and its web rise to the seat's
 * foot inside the bottom bushing, so no thin band of the hanger's colour shows between them.
 */
export const STACK = {
	boss: [ 0, 0.12 ],
	washerTop: [ 0.1, 0.16 ],
	bushingTop: [ 0.12, 0.46 ],
	seat: [ 0.42, 0.5 ],
	bushingBottom: [ 0.46, 0.72 ],
	washerBottom: [ 0.68, 0.74 ],
	nut: [ 0.74, 0.84 ],
	collar: [ 0.84, 0.9 ],
	kingpin: [ 0, 0.96 ],
	cup: [ 0, 0.24 ],
	pivot: [ 0.08, 0.52 ],
} as const;

/**
 * The hardware's sizes, in millimetres: a 3/8" kingpin's nylock nut, 9/16" across its flats, its corners' radius and
 * its nylon collar's; the thread's pitch, 16 to the inch, and the share of the kingpin's length it runs up from the
 * end; and a speed washer's radius and
 * thickness. The axle's nylock nut is an M8's, 13 mm across its flats.
 */
export const HARDWARE = {
	kingpinNut: 8.25,
	kingpinCollar: 6.8,
	pitch: 1.6,
	thread: 0.3,
	axleNut: 7.5,
	axleCollar: 6.2,
	washer: 6.5,
	washerThick: 1.2,
} as const;

/** The materials a truck is drawn in: its metal, the baseplate's, the bushings' urethane and the steel of its nuts. */
export interface TruckLooks {
	hanger: Material;
	baseplate: Material;
	bushings: Material;
	steel: Material;
}

/** A turned piece of the kingpin's stack: its name, its material, its span of the drop, and its lathe from its height. */
export type Turn = [
	string,
	Material,
	readonly [ number, number ],
	( height: number ) => BufferGeometry,
];

/**
 * The kingpin as a lathe, as long as its span, threaded up from its end by its share of its length.
 *
 * @param length Its length.
 */
function rod( length: number ): BufferGeometry {
	return turned(
		threaded(
			TRUCK.kingpin,
			length,
			HARDWARE.pitch,
			length * HARDWARE.thread
		),
		16
	);
}

/**
 * The kingpin's stack from the baseplate down: the kingpin, threaded where it shows below its nut; a cup washer
 * opening down round the top bushing, a barrel; the bottom bushing, meeting it, a cone narrowing down into a cup washer
 * opening up; and the nylock nut, its hex and its collar.
 *
 * @param looks   The truck's materials.
 * @param bushing The bushings' radius.
 */
export function kingpinTurns( looks: TruckLooks, bushing: number ): Turn[] {
	const soft = ( h: number ): number => Math.min( h * 0.3, 4 );
	return [
		[ 'kingpin', looks.steel, STACK.kingpin, rod ],
		[
			'washer',
			looks.steel,
			STACK.washerTop,
			( h ) => turned( cup( bushing * 1.1, h, false ), 32 ),
		],
		[
			'bushing',
			looks.bushings,
			STACK.bushingTop,
			( h ) => turned( barrel( bushing, h, soft( h ), 0.08 ), 32 ),
		],
		[
			'bushing',
			looks.bushings,
			STACK.bushingBottom,
			( h ) => turned( cone( bushing, bushing * 0.8, h, soft( h ) ), 32 ),
		],
		[
			'washer',
			looks.steel,
			STACK.washerBottom,
			( h ) => turned( cup( bushing * 0.9, h, true ), 32 ),
		],
		[
			'nut',
			looks.steel,
			STACK.nut,
			( h ) => turned( nut( HARDWARE.kingpinNut, h ), 6, true ),
		],
		[
			'nut-collar',
			looks.steel,
			STACK.collar,
			( h ) => turned( barrel( HARDWARE.kingpinCollar, h, 1 ), 24 ),
		],
	];
}
