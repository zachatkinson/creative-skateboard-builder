/**
 * Each part of the scene as a three.js group of its own (M14, #139), in the scene's axes and in millimetres, so a part
 * change swaps one group and nothing else. The geometry is generated from the sizes in shapes.ts; no model file is
 * loaded. The surfaces are materials.ts's.
 */
import {
	BoxGeometry,
	BufferGeometry,
	CylinderGeometry,
	Float32BufferAttribute,
	Group,
	LatheGeometry,
	type Material,
	Mesh,
	type MeshStandardMaterial,
	Vector2,
} from 'three';
import {
	edge,
	face,
	bearingRaces,
	bearingRing,
	halves,
	mm,
	photoUv,
	profile,
	spot,
	surface,
	type Face,
} from './shapes';
import type { Scene, Slot, Spot, Wheels } from './scene';
import { sized, TRUCK, truckMeshes } from './truck';
import { barrel, nut, turned } from './turned';
import {
	COLOURS,
	finished,
	material,
	stripes,
	textured,
	type Textures,
	urethane,
} from './materials';

export { TRUCK } from './truck';

/**
 * A bolt's head and shank, and its nylock nut's, in millimetres: a 10-32's, 3/8" across the flats, the hex's corners,
 * its thickness and its collar's, and the collar's radius (D-2136).
 */
export const BOLT = {
	head: 4.5,
	rise: 1.2,
	shank: 2.4,
	nut: 5.5,
	hex: 3.2,
	collar: 1.6,
	ring: 4.6,
} as const;

/**
 * A face as a geometry.
 *
 * @param shape The face's points, texture places and triangles.
 */
export function geometry( shape: Face ): BufferGeometry {
	const made = new BufferGeometry();
	made.setAttribute(
		'position',
		new Float32BufferAttribute( shape.points, 3 )
	);
	made.setAttribute( 'uv', new Float32BufferAttribute( shape.uvs, 2 ) );
	made.setIndex( shape.triangles );
	made.computeVertexNormals();
	return made;
}

/**
 * A group named for its slot and its part, so a test can tell which was swapped.
 *
 * @param slot The slot.
 * @param id   The part's ID.
 */
function group( slot: Slot, id: number ): Group {
	const made = new Group();
	made.name = slot;
	made.userData = { slot, part: id };
	return made;
}

/**
 * The deck: its top in the grip's texture or the maple's, its bottom in its graphic, its edge in its plies.
 *
 * @param scene    The scene.
 * @param textures Where its textures come from.
 * @param maple    The maple's colour, the shop's `--cbuild-maple` as the flat board's (options audit L3, D-601).
 */
export function deck(
	scene: Scene,
	textures: Textures,
	maple: string = COLOURS.maple
): Group {
	const board = scene.deck;
	const made = group( 'deck', board.part );
	const gripped = null !== ( scene.grip ?? null );
	made.add(
		new Mesh(
			geometry( face( board, 'top' ) ),
			textured(
				textures,
				board.texture.top ?? scene.grip?.texture,
				gripped ? COLOURS.grip : maple,
				0.85
			)
		),
		new Mesh(
			// Stryker disable next-line StringLiteral: any side but the top is the bottom.
			geometry( face( board, 'bottom' ) ),
			textured(
				textures,
				board.texture.bottom,
				maple,
				0.6,
				board.art
					? { ...board.art, across: board.width, along: board.length }
					: undefined
			)
		),
		new Mesh(
			geometry( edge( board ) ),
			material( stripes( board.plies ), COLOURS.maple, 0.7 )
		)
	);
	return made;
}

/**
 * The trucks, each at its axle's centre as the scene gives it (F9), built in detail from the scene's sizes (L1-5,
 * D-1854): the baseplate, the kingpin with its bushings, washers and nut, the hanger's triangle and the axle with its
 * nuts, all in `truck.ts`. The axle's width and its centre are the scene's, so nothing here measures the truck again.
 *
 * @param scene The scene.
 */
export function trucks( scene: Scene ): Group | null {
	const given = scene.trucks;
	if ( ! given ) {
		return null;
	}
	const made = group( 'trucks', given.part );
	const looks = {
		// The hanger and the baseplate in the colours the trucks' photo gave, and the hanger's finish (D-1953, D-1860).
		hanger: finished( given.color, given.finish, COLOURS.truck ),
		// The baseplate is always raw metal (D-1953), the finish a part with none is drawn in.
		baseplate: finished( given.baseplate.color, null, COLOURS.baseplate ),
		// The bushings in the colour the trucks' spec names, the usual urethane where none (D-2011).
		bushings: material(
			null,
			given.bushings?.color ?? COLOURS.bushing,
			0.7
		),
		steel: material( null, COLOURS.steel, 0.3, 0.9 ),
	};
	for ( const centre of given.centres ) {
		made.add( ...truckMeshes( sized( scene, given, centre ), looks ) );
	}
	return made;
}

/** A wheel's face in a photo: the photo's address and the box, in ten-thousandths of its width and height. */
interface Faced {
	url: string;
	x: number;
	y: number;
	w: number;
	h: number;
	/** The tread's colour, for the wheel's sides and inner face. */
	tread: string;
}

/**
 * Each wheel's face, in the places' order: a pack's own four (D-1954), or else the wheels' one face for every wheel
 * (M15), or none.
 *
 * @param wheel The wheels.
 */
function facesOf( wheel: Wheels ): ( Faced | null )[] {
	const colour = wheel.color ?? COLOURS.wheel;
	const pack = wheel.faces ?? [];
	const one = wheel.face ?? null;
	return wheel.places.map(
		( _place, at ) =>
			pack[ at ] ??
			( null === one
				? null
				: {
						url: one.url,
						x: one.x,
						y: one.y,
						w: one.size,
						h: one.size,
						tread: colour,
					} )
	);
}

/**
 * The wheels at their places: a lathe of the wheel's own profile, turned about the axle. Where a wheel has a face
 * (M15), it is two lathes of the profile's halves: the outer half mapped from the face's photo, projected along the
 * axle, and the rest in the tread's colour. A pack of four gives each wheel its own face and tread, in the places'
 * order (D-1954, D-1860); otherwise the wheels' one face is every wheel's. The profile's outer half is toward -y, so a
 * wheel on the +y side is turned half round about the vertical: its outer half faces out, and its photo reads the right
 * way round from that side. The bearings the build counts sit in each wheel's two seats (D-1953, D-1860).
 *
 * @param scene    The scene.
 * @param textures Where its texture comes from.
 */
export function wheels( scene: Scene, textures: Textures ): Group | null {
	const wheel = scene.wheels;
	if ( ! wheel ) {
		return null;
	}
	const made = group( 'wheels', wheel.part );
	const one = wheelMaker( wheel, textures );
	const faces = facesOf( wheel );
	wheel.places.forEach( ( place, at ) =>
		made.add( one( place, faces[ at ] ?? null ) )
	);
	if ( scene.bearings ) {
		made.add( ...bearings( wheel, scene.bearings ) );
	}
	return made;
}

/**
 * A wheel's lathe of a profile's points, turned about its y in 48 steps.
 *
 * @param points The profile's points, radius and y.
 */
function lathe( points: [ number, number ][] ): LatheGeometry {
	return new LatheGeometry(
		points.map( ( [ r, y ] ) => new Vector2( r, y ) ),
		48
	);
}

/**
 * What a map keeps for a key, made and kept the first time it is asked for.
 *
 * @param map  The map.
 * @param key  The key.
 * @param make What makes it.
 */
function kept< T >( map: Map< string, T >, key: string, make: () => T ): T {
	return map.get( key ) ?? map.set( key, make() ).get( key )!;
}

/**
 * What makes each wheel at its place, plain or from its face. Wheels that share a face share its shapes and materials,
 * as the four of one face always have: the plain shape and its urethane, the rest of the profile, each box's outer
 * half, each photo with its tread, and each tread.
 *
 * @param wheel    The wheels.
 * @param textures Where their textures come from.
 */
function wheelMaker(
	wheel: Wheels,
	textures: Textures
): ( place: Spot, shown: Faced | null ) => Mesh | Group {
	const whole = profile( wheel );
	const { outer, rest } = halves( whole );
	const radius = mm( wheel.diameter ) / 2;
	let plain: Mesh | undefined;
	let inside: LatheGeometry | undefined;
	const outsides = new Map< string, LatheGeometry >();
	const photos = new Map< string, MeshStandardMaterial >();
	const treads = new Map< string, MeshStandardMaterial >();
	return ( place, shown ) => {
		if ( null === shown ) {
			// A lathe turns about its y, as the axle runs along the scene's.
			plain ??= new Mesh(
				lathe( whole ),
				urethane(
					textures,
					wheel.texture,
					wheel.color ?? COLOURS.wheel
				)
			);
			const one = new Mesh( plain.geometry, plain.material );
			one.position.set( ...spot( place ) );
			return one;
		}
		const outside = kept(
			outsides,
			`${ shown.x },${ shown.y },${ shown.w },${ shown.h }`,
			() => mapped( lathe( outer ), radius, shown )
		);
		inside ??= lathe( rest );
		const one = new Group();
		one.add(
			new Mesh(
				outside,
				kept( photos, `${ shown.url } ${ shown.tread }`, () =>
					urethane( textures, shown.url, shown.tread )
				)
			),
			new Mesh(
				inside,
				kept( treads, shown.tread, () =>
					urethane( null, null, shown.tread )
				)
			)
		);
		one.position.set( ...spot( place ) );
		if ( ( place[ 1 ] ?? 0 ) > 0 ) {
			one.rotation.z = Math.PI;
		}
		return one;
	};
}

/**
 * A wheel's outer half mapped from its face's photo, projected along the axle.
 *
 * @param outside The outer half's lathe.
 * @param radius  The wheel's radius, in millimetres.
 * @param box     The face's box in its photo.
 */
function mapped(
	outside: LatheGeometry,
	radius: number,
	box: Faced
): LatheGeometry {
	const position = outside.getAttribute( 'position' );
	const uv = outside.getAttribute( 'uv' );
	// Stryker disable next-line EqualityOperator: a point past the last is written nowhere, as a typed array keeps its length.
	for ( let at = 0; at < position.count; at++ ) {
		uv.setXY(
			at,
			...photoUv( position.getX( at ), position.getZ( at ), radius, box )
		);
	}
	uv.needsUpdate = true;
	return outside;
}

/**
 * The bearings, two to a wheel, one in each seat: each its shield in the colour and finish their photo gave, or steel
 * (D-1953), between its steel races (D-2121). Each is a direct child of the wheels' group, so the outward check reads
 * its faces.
 *
 * @param wheel The wheels.
 * @param given The bearings.
 */
function bearings(
	wheel: Wheels,
	given: NonNullable< Scene[ 'bearings' ] >
): Mesh[] {
	const lathed = ( points: [ number, number ][] ) =>
		new LatheGeometry(
			points.map( ( [ r, y ] ) => new Vector2( r, y ) ),
			24
		);
	const shield = lathed( bearingRing( wheel ) );
	const race = lathed( bearingRaces( wheel ) );
	const look = finished( given.color, given.finish, COLOURS.steel );
	const steel = material( null, COLOURS.steel, 0.25, 0.9 );
	return wheel.places.flatMap( ( place ) =>
		[ 0, Math.PI ].flatMap( ( turn ) =>
			(
				[
					[ 'bearing', shield, look ],
					[ 'bearing-race', race, steel ],
				] as const
			 ).map( ( [ name, shape, drawn ] ) => {
				const one = new Mesh( shape, drawn );
				one.name = name;
				one.position.set( ...spot( place ) );
				// The second seat is the first turned half round about the vertical, as a far wheel is.
				one.rotation.z = turn;
				return one;
			} )
		)
	);
}

/**
 * The risers, each the truck's baseplate's size and the riser's thickness, between the deck and the truck.
 *
 * @param scene The scene.
 */
export function risers( scene: Scene ): Group | null {
	const riser = scene.risers;
	const truck = scene.trucks;
	if ( ! riser || ! truck || riser.thickness <= 0 ) {
		return null;
	}
	const made = group( 'risers', riser.part );
	const pad = material( null, COLOURS.riser, 0.8 );
	const thick = mm( riser.thickness );
	for ( const centre of truck.centres ) {
		const [ x, y ] = spot( centre );
		const one = new Mesh(
			new BoxGeometry(
				mm( truck.baseplate.length ),
				mm( truck.baseplate.width ),
				thick
			),
			pad
		);
		one.position.set( x, y, -mm( scene.deck.thickness ) - thick / 2 );
		made.add( one );
	}
	return made;
}

/**
 * A turned piece of a bolt, stood on the scene's z: a lathe stands on its y.
 *
 * @param name  Its name.
 * @param shape Its lathe.
 * @param look  Its material.
 * @param at    Where its middle is.
 */
function hung(
	name: string,
	shape: BufferGeometry,
	look: Material,
	at: [ number, number, number ]
): Mesh {
	const made = new Mesh( shape, look );
	made.name = name;
	made.rotation.x = Math.PI / 2;
	made.position.set( ...at );
	return made;
}

/**
 * The bolts, a head on the deck's top at each hole and a shank its length down through it.
 *
 * @param scene The scene.
 */
export function bolts( scene: Scene ): Group | null {
	const bolt = scene.bolts;
	if ( ! bolt ) {
		return null;
	}
	const made = group( 'bolts', bolt.part );
	// The heads in the colour and finish the hardware's photo gave; without them, as before (D-1953, D-1860).
	const steel = finished( bolt.color, bolt.finish, COLOURS.bolt, {
		roughness: 0.4,
		metalness: 0.7,
	} );
	const length = mm( bolt.length );
	const head = new CylinderGeometry( BOLT.head, BOLT.head, BOLT.rise, 16 );
	const shank = new CylinderGeometry( BOLT.shank, BOLT.shank, length, 8 );
	const nutShape = turned( nut( BOLT.nut, BOLT.hex ), 6, true );
	const collar = turned( barrel( BOLT.ring, BOLT.collar, 0.6 ), 16 );
	const thick = BOLT.hex + BOLT.collar;
	// The nuts are under the baseplate where there are trucks, or else under the riser or the deck (D-2121).
	const held =
		mm( scene.deck.thickness ) +
		mm( scene.risers?.thickness ) +
		( scene.trucks ? TRUCK.plate : 0 );
	for ( const point of bolt.points ) {
		const [ x, y ] = spot( point );
		const z = surface( scene.deck, x, y );
		// A cylinder stands on its y; the bolt stands on the scene's z.
		const top = new Mesh( head, steel );
		top.rotation.x = Math.PI / 2;
		top.position.set( x, y, z + BOLT.rise / 2 );
		const down = new Mesh( shank, steel );
		down.rotation.x = Math.PI / 2;
		down.position.set( x, y, z - length / 2 );
		made.add( top, down );
		// A nut only where the bolt reaches through to hold one.
		// Stryker disable next-line EqualityOperator: a bolt exactly as long as what it holds and its nut, to the micrometre, is chance.
		if ( length >= held + thick ) {
			made.add(
				hung( 'bolt-nut', nutShape, steel, [
					x,
					y,
					z - held - BOLT.hex / 2,
				] ),
				hung( 'bolt-collar', collar, steel, [
					x,
					y,
					z - held - BOLT.hex - BOLT.collar / 2,
				] )
			);
		}
	}
	return made;
}

/**
 * A slot's group from the scene, or null where the slot is empty.
 *
 * @param slot     The slot.
 * @param scene    The scene.
 * @param textures Where textures come from.
 * @param maple    The deck's maple colour.
 */
export function part(
	slot: Slot,
	scene: Scene,
	textures: Textures,
	maple: string = COLOURS.maple
): Group | null {
	switch ( slot ) {
		case 'deck':
			return deck( scene, textures, maple );
		case 'trucks':
			return trucks( scene );
		case 'wheels':
			return wheels( scene, textures );
		case 'risers':
			return risers( scene );
		case 'bolts':
			return bolts( scene );
	}
}

/**
 * What a slot's group is drawn from, so a view whose answer leaves a part as it was keeps its group. Each part reads
 * its own sizes, and those of the parts it stands on.
 *
 * @param slot  The slot.
 * @param scene The scene.
 */
export function drawnFrom( slot: Slot, scene: Scene ): string {
	const { deck: board } = scene;
	const of: Record< Slot, unknown[] > = {
		deck: [ board, scene.grip ?? null ],
		trucks: [ scene.trucks ?? null, board.thickness, scene.risers ?? null ],
		// The bearings sit in the wheels' seats, so they are drawn with them (D-1860).
		wheels: [ scene.wheels ?? null, scene.bearings ?? null ],
		risers: [ scene.risers ?? null, board.thickness, scene.trucks ?? null ],
		// The deck's sizes alone: its textures change with a grip or a graphic, and the bolts stand on neither (F13).
		// Their nuts hang under the riser and the baseplate, so those count too (D-2121).
		bolts: [
			scene.bolts ?? null,
			{ ...board, texture: null, art: null },
			scene.risers?.thickness ?? 0,
			null !== ( scene.trucks ?? null ),
		],
	};
	return JSON.stringify( of[ slot ] );
}
