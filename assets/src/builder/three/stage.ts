/**
 * The 3D view's stage (M14, #139): the scene's parts, a camera, its controls, and a frame drawn only when something
 * has changed. It is the picture's second renderer, behind the same interface as the 2D board (SPEC: Ready for 3D).
 *
 * - **On demand.** A frame is drawn when a part, the camera or the canvas's size changes, and while a camera move or a
 *   trick plays; at rest nothing is drawn.
 * - **Paused** while the canvas is off the screen or the tab is hidden: a change waits, and is drawn once it shows.
 * - **The pixel ratio** is the screen's, at most 2, or 1.5 on a device with 4 GB of memory or less.
 * - **A part change swaps that part's group,** and every other part stays as it was.
 * - **Lighting:** two plain lights for the first frame, then the room's environment once it has been drawn.
 * - **The camera** opens on the kit's place, then turns to each step's side; drag, the arrow keys, + and −, and the buttons move it.
 * - **Reduced motion:** the camera goes straight to where it is sent, and no trick plays.
 * - **During a trick** the camera holds still: a drag or a key turns nothing, and a camera button waits until the
 *   board lands. A trick lands at rest at once when the canvas leaves the screen, the tab hides or the view closes.
 * - **Closed,** every geometry, material and texture is given back, and the renderer with them.
 * - **A failure** (a lost context, or anything thrown while drawing) closes the stage and says so, so the 2D board
 *   comes back.
 */
import {
	Group,
	PerspectiveCamera,
	Vector3,
	type Object3D,
	type Texture,
} from 'three';
import type { Place, Renderer, Trick } from '../picture';
import { COLOURS, drawnFrom, part, type Textures } from './parts';
import { ends, mm } from './shapes';
import { SLOTS, type Slot } from './scene';
import { MOVE, aim, distance, ease } from './aim';
import { ratio } from './pixels';
import { release } from './release';
import { keyed, steps, type Step } from './keys';
import { lighting } from './lighting';
import { fingers } from './touch';
import { world as made } from './world';

/** What the stage needs of a renderer: three's WebGLRenderer, or a test's double. */
export interface Drawing {
	domElement: HTMLCanvasElement;
	info: {
		render: { frame: number };
		memory: { geometries: number; textures: number };
	};
	render: ( scene: Object3D, camera: PerspectiveCamera ) => void;
	setPixelRatio: ( ratio: number ) => void;
	setSize: ( width: number, height: number, style?: boolean ) => void;
	dispose: () => void;
}

export interface Needs {
	renderer: Drawing;
	/** A texture at an address, or null where none is loaded; `arrived` is called once it has. */
	texture: (
		url: string,
		arrived: () => void,
		under: string
	) => Texture | null;
	/** Whether the shopper's device asks for reduced motion, read at each move. */
	reduced: () => boolean;
	/** The place the view opens on, the kit's choice (D-660); the reset's, the build's, where none. */
	opens?: Place | undefined;
	/** The deck's maple, `#rrggbb`, read from the page's `--cbuild-maple` as the view opens; the usual where none. */
	maple?: string | undefined;
	/** Told once, when the stage fails and has closed itself. */
	failed: ( why: unknown ) => void;
	/**
	 * Compile a scene's shaders off the main thread, given only where the browser compiles them in parallel
	 * (`KHR_parallel_shader_compile`): the first frame waits for it, and the lighting is compiled before it is on
	 * (F48, D-593). Without it, each shader compiles when it is first drawn, as before.
	 */
	compile?: (
		scene: Object3D,
		camera: PerspectiveCamera
	) => Promise< unknown >;
	/** The room's lighting, made once the first frame has been drawn; none in a test. */
	environment?: (
		renderer: Drawing
	) => { texture: Texture; dispose: () => void } | null;
	/** How much memory the device says it has, in GB, where it says. */
	memory?: number | undefined;
	/** Told when the board changes, a part's group swapped or a texture arrived, for AR's export (M16, D-1038). */
	changed?: ( () => void ) | undefined;
}

/** How long a trick asked out of sight waits for the canvas to come into view before it lands unplayed, in ms (D-602). */
export const SHOWN = 1500;

/**
 * Open the stage on a renderer's canvas.
 *
 * @param needs What it draws with, and whom it tells.
 */
export function stage( needs: Needs ): Renderer & {
	/** What a test reads: the frames drawn, the renderer's memory and each slot's group. */
	probe: () => {
		frames: number;
		geometries: number;
		textures: number;
		groups: Partial< Record< Slot, string > >;
		closed: boolean;
		/** Whether a trick plays. */
		playing: boolean;
		/** The board's position, in millimetres, and its turns about x, y and z, in radians, in the scene's axes. */
		board: number[];
		/** The camera's position and the point it turns about, in millimetres, in three's axes (#171). */
		camera: number[];
		/** The deck's maple, as drawn (D-601). */
		maple: string;
	};
	/** For a test's picture: the board held at a moment of a trick, or at rest. */
	hold: ( trick: Trick | null, progress: number ) => void;
	/** The board's group, which AR's export copies at rest (M16, D-904). */
	board: () => Group;
	/**
	 * Lend the renderer to AR's WebXR session, which draws its own frames (D-906): the stage draws nothing until the
	 * function it gives back is called, once, and then sizes the canvas again, as the session sized it for its layer.
	 */
	lend: () => () => void;
} {
	const { renderer, reduced } = needs;
	const canvas = renderer.domElement;
	const view = canvas.ownerDocument.defaultView ?? window;
	const { world, camera, board, controls } = made( canvas );

	const drawn = new Map< Slot, { from: string; group: Group | null } >();
	// A texture is drawn once it has arrived; until then, and where it fails, the part's colour shows.
	const textures: Textures = {
		load: ( url, use, under ) => {
			if ( ! url || closed ) {
				return null;
			}
			const texture = needs.texture(
				url,
				() => {
					// An image that arrives after the view has closed is put on nothing.
					if ( closed || ! texture ) {
						return;
					}
					use( texture );
					invalidate();
					needs.changed?.();
				},
				under
			);
			return texture;
		},
	};
	let length = 800;
	// Stryker disable next-line BooleanLiteral: the first view sets it before anything is placed.
	let top = false;
	let shown = false;
	let closed = false;
	// While AR's session has the renderer (D-906).
	let lent = false;
	let frame = 0;
	let visible = true;
	let waiting = false;
	// Frames wait for the first compile, where there is one.
	let ready = ! needs.compile;
	const maple = needs.maple ?? COLOURS.maple;
	let move:
		| {
				start: number;
				from: Vector3;
				to: Vector3;
				at: Vector3;
				target: Vector3;
		  }
		| undefined;
	// A trick asked while the canvas is out of sight starts on the first frame drawn once it shows: `start` is null till
	// then, and `given` lands it where the canvas never shows (D-602).
	let trick:
		| {
				start: number | null;
				trick: Trick;
				done: ( played: boolean ) => void;
		  }
		| undefined;
	let given = 0;
	let queue: Promise< unknown > = Promise.resolve();
	// Where the camera was last sent, and whether the shopper has moved it since.
	// Stryker disable next-line StringLiteral: the first view's move sets it before anything reads it.
	let sentTo: Place = 'reset';
	// Stryker disable next-line BooleanLiteral: the first view's move sets it before anything reads it.
	let touched = false;
	// A camera button pressed while a trick plays, which goes once the board lands.
	let held: Place | undefined;

	/**
	 * Close everything, and say so where it failed.
	 *
	 * @param why What failed.
	 */
	const fail = ( why: unknown ): void => {
		// Nothing fails once closed: close() takes the listeners off and every other caller checks first.
		close();
		needs.failed( why );
	};

	/**
	 * Ask for a frame: drawn on the next one, unless the canvas is out of sight, where it waits.
	 */
	const invalidate = (): void => {
		// Nothing is drawn before the first scene, nor once closed, nor while AR's session has the renderer.
		if ( closed || ! shown || lent ) {
			return;
		}
		if ( ! visible || view.document.hidden ) {
			waiting = true;
			if ( trick && null !== trick.start ) {
				land();
			}
			return;
		}
		if ( 0 === frame ) {
			frame = view.requestAnimationFrame( draw );
		}
	};

	const { light, close: unlight } = lighting(
		needs,
		renderer,
		world,
		camera,
		{
			closed: () => closed,
			invalidate: () => invalidate(),
			fail: ( why ) => fail( why ),
		}
	);

	/**
	 * Draw one frame, and ask for the next while a move or a trick is still playing.
	 *
	 * @param now The frame's time.
	 */
	const draw = ( now: number ): void => {
		frame = 0;
		if ( closed || ! ready ) {
			return;
		}
		try {
			const more = step( now );
			renderer.render( world, camera );
			light();
			if ( more ) {
				invalidate();
			}
		} catch ( error ) {
			fail( error );
		}
	};

	/**
	 * Move the camera and the board on to this frame.
	 *
	 * @param now The frame's time.
	 * @return Whether something is still moving.
	 */
	const step = ( now: number ): boolean => {
		let more = false;
		if ( move ) {
			const t = Math.min( ( now - move.start ) / MOVE, 1 );
			const k = ease( Math.max( t, 0 ) );
			camera.position.lerpVectors( move.from, move.to, k );
			controls.target.lerpVectors( move.at, move.target, k );
			controls.update();
			if ( t >= 1 ) {
				move = undefined;
			} else {
				more = true;
			}
		}
		if ( trick ) {
			if ( null === trick.start ) {
				trick.start = now;
				view.clearTimeout( given );
			}
			const t = Math.min(
				( now - trick.start ) / trick.trick.duration,
				1
			);
			trick.trick.pose( board, Math.max( t, 0 ) );
			if ( t >= 1 ) {
				land();
			} else {
				more = true;
			}
		}
		return more;
	};

	/**
	 * Put the board back at rest.
	 */
	const rest = (): void => {
		board.position.set( 0, 0, 0 );
		board.rotation.set( 0, 0, 0 );
	};

	/**
	 * End the trick that is playing, if one is: the board at rest, the camera free again, and sent where a button
	 * pressed meanwhile asked.
	 */
	const land = (): void => {
		// Stryker disable next-line ConditionalExpression,BlockStatement: each caller lands a trick it has, and its timer, the one other way, is taken away as it starts or closes.
		if ( ! trick ) {
			return;
		}
		rest();
		// Its timer is spent: a trick lands with it set only by that timer, since every other way starts it first.
		const { done } = trick;
		trick = undefined;
		controls.enabled = true;
		done( true );
		const place = held;
		held = undefined;
		if ( place ) {
			go( place );
		}
	};

	/**
	 * Where the camera goes for a place.
	 *
	 * @param place The place.
	 */
	const placed = ( place: Place ): { position: Vector3; target: Vector3 } => {
		const { from, at, near } = aim( place, top );
		const along = ( length / 2 ) * at;
		const target = new Vector3( along, -20, 0 );
		const far = distance( length * near, camera.aspect );
		return {
			position: new Vector3( ...from )
				.normalize()
				.multiplyScalar( far )
				.add( target ),
			target,
		};
	};

	/**
	 * Send the camera to a place: eased where motion is allowed, at once where it is reduced or nothing is shown yet.
	 *
	 * @param place The place.
	 * @param now   Whether to go at once.
	 */
	const go = ( place: Place, now = false ): void => {
		sentTo = place;
		touched = false;
		const { position, target } = placed( place );
		if ( now || reduced() ) {
			move = undefined;
			camera.position.copy( position );
			controls.target.copy( target );
			// The controls say a camera that moved has changed, which asks for the frame.
			controls.update();
			return;
		}
		move = {
			start: view.performance.now(),
			from: camera.position.clone(),
			to: position,
			at: controls.target.clone(),
			target,
		};
		invalidate();
	};

	// Stryker disable next-line StringLiteral: no size reads as an empty string or as any other word, so the first is always measured.
	let measured = '';
	/**
	 * The canvas's size: the drawing's, at the capped pixel ratio, and the camera's aspect. Where the shopper has not
	 * moved the camera since it was last sent somewhere, it goes there again, fitted to the new shape.
	 *
	 * @param again Whether to size it even where its size has not changed: AR gives the renderer back sized for the
	 *              session's layer, and three's sizes, not the canvas's, are what changed (D-906).
	 */
	const size = ( again = false ): void => {
		const width = Math.max( 1, canvas.clientWidth );
		const height = Math.max( 1, canvas.clientHeight );
		const pixels = ratio( view.devicePixelRatio, needs.memory );
		// The same size again draws nothing: a resize observer may report one that has not changed.
		const now = `${ width } ${ height } ${ pixels }`;
		if ( ! again && now === measured ) {
			return;
		}
		measured = now;
		renderer.setPixelRatio( pixels );
		renderer.setSize( width, height, false );
		camera.aspect = width / height;
		camera.updateProjectionMatrix();
		if ( shown && ! touched && ! move ) {
			go( sentTo, true );
		}
		invalidate();
	};

	const step3 = steps( controls );
	const nudged = ( which: Step ): void => {
		// The camera holds still while a trick plays.
		if ( closed || trick ) {
			return;
		}
		move = undefined;
		touched = true;
		// The controls' own steps update them, and say a camera that moved has changed, which asks for the frame.
		step3[ which ]();
	};
	/**
	 * A trick asked from a button the canvas is out of sight of, as on a phone where the buttons run below the
	 * screen's height: the canvas brought into view, since a trick is over once played. A turn or a zoom stays where
	 * it left the board, so it waits to be seen and the pressed button stays in view (D-602).
	 */
	const bring = (): void => {
		// Smoothly: no trick plays under reduced motion.
		canvas.scrollIntoView?.( { block: 'nearest', behavior: 'smooth' } );
	};

	const lost = ( event: Event ): void => {
		event.preventDefault();
		fail( event );
	};

	const shows = (): void => {
		if ( ! visible || view.document.hidden ) {
			// A trick landed out of sight is drawn at rest once the canvas shows again; one still waiting to be seen waits.
			if ( trick && null !== trick.start ) {
				land();
				waiting = true;
			}
			return;
		}
		if ( waiting ) {
			waiting = false;
			invalidate();
		}
	};

	const seen =
		'function' === typeof view.IntersectionObserver
			? new view.IntersectionObserver( ( entries ) => {
					visible = entries.at( -1 )?.isIntersecting ?? visible;
					shows();
				} )
			: null;
	seen?.observe( canvas );
	const sized =
		'function' === typeof view.ResizeObserver
			? new view.ResizeObserver( () => size() )
			: null;
	sized?.observe( canvas );
	view.document.addEventListener( 'visibilitychange', shows );
	const unkey = keyed( canvas, view, nudged );
	canvas.addEventListener( 'webglcontextlost', lost );
	// The shopper's own move ends the camera's.
	const taken = (): void => {
		move = undefined;
		touched = true;
	};
	controls.addEventListener( 'start', taken );
	controls.addEventListener( 'change', invalidate );
	const untouch = fingers( canvas, controls, view );
	size();

	/**
	 * Give everything back: the parts, the lighting, the controls, the renderer and every listener.
	 */
	const close = (): void => {
		if ( closed ) {
			return;
		}
		closed = true;
		view.cancelAnimationFrame( frame );
		unlight();
		frame = 0;
		view.clearTimeout( given );
		trick?.done( false );
		trick = undefined;
		seen?.disconnect();
		sized?.disconnect();
		view.document.removeEventListener( 'visibilitychange', shows );
		unkey();
		canvas.removeEventListener( 'webglcontextlost', lost );
		controls.removeEventListener( 'start', taken );
		controls.removeEventListener( 'change', invalidate );
		untouch();
		controls.dispose();
		for ( const { group } of drawn.values() ) {
			if ( group ) {
				release( group );
			}
		}
		drawn.clear();
		renderer.dispose();
	};

	return {
		board: () => board,
		lend() {
			lent = true;
			view.cancelAnimationFrame( frame );
			frame = 0;
			return () => {
				if ( ! lent || closed ) {
					return;
				}
				lent = false;
				size( true );
			};
		},
		show( scene, onTop ) {
			if ( closed || ! scene ) {
				return;
			}
			try {
				let changed = false;
				for ( const slot of SLOTS ) {
					const from = drawnFrom( slot, scene );
					const was = drawn.get( slot );
					if ( was?.from === from ) {
						continue;
					}
					changed = true;
					if ( was?.group ) {
						board.remove( was.group );
						release( was.group );
					}
					// An empty slot is noted too, so the next view that leaves it empty changes nothing.
					const group = part( slot, scene, textures, maple );
					if ( group ) {
						board.add( group );
					}
					drawn.set( slot, { from, group } );
				}
				const { nose, tail } = ends( scene.deck );
				length = Math.max( nose - tail, mm( scene.deck.width ) );
				const turned = top !== onTop;
				const first = ! shown;
				top = onTop;
				shown = true;
				if ( first && needs.compile ) {
					// The first frame waits for the board's shaders, compiled off the main thread; one that fails to
					// compile there compiles when it is drawn, as without (F48).
					const onward = (): void => {
						ready = true;
						invalidate();
					};
					needs.compile( world, camera ).then( onward, onward );
				}
				if ( first || turned ) {
					go( first ? ( needs.opens ?? 'reset' ) : 'reset', first );
				} else if ( changed ) {
					invalidate();
				}
				if ( changed ) {
					needs.changed?.();
				}
			} catch ( error ) {
				fail( error );
			}
		},
		nudge( which ) {
			nudged( which );
		},
		look( place ) {
			if ( closed ) {
				return;
			}
			if ( trick ) {
				held = place;
				return;
			}
			go( place );
		},
		play( played ) {
			if ( closed || reduced() ) {
				return Promise.resolve( false );
			}
			const next = queue.then(
				() =>
					new Promise< boolean >( ( done ) => {
						if ( closed || reduced() ) {
							done( false );
							return;
						}
						// The shopper's drag waits for the board to land, as a camera button does.
						controls.enabled = false;
						if ( ! visible ) {
							// Out of sight, as a phone's buttons can leave it: brought into view, and played once it shows.
							trick = { start: null, trick: played, done };
							given = view.setTimeout( land, SHOWN );
							waiting = true;
							bring();
							return;
						}
						trick = {
							start: view.performance.now(),
							trick: played,
							done,
						};
						invalidate();
					} )
			);
			queue = next;
			return next;
		},
		close,
		hold( pinned, progress ) {
			if ( closed || trick ) {
				return;
			}
			if ( pinned ) {
				pinned.pose( board, progress );
			} else {
				rest();
			}
			invalidate();
		},
		probe() {
			const groups: Partial< Record< Slot, string > > = {};
			for ( const [ slot, { group } ] of drawn ) {
				if ( group ) {
					groups[ slot ] = group.uuid;
				}
			}
			return {
				frames: renderer.info.render.frame,
				geometries: renderer.info.memory.geometries,
				textures: renderer.info.memory.textures,
				groups,
				closed,
				maple,
				playing: undefined !== trick,
				board: [
					...board.position.toArray(),
					board.rotation.x,
					board.rotation.y,
					board.rotation.z,
				],
				camera: [
					...camera.position.toArray(),
					...controls.target.toArray(),
				],
			};
		},
	};
}
