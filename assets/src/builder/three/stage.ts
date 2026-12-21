/**
 * The 3D view's stage (M14, #139): the world drawn on its canvas a frame at a time, only when something has changed
 * and the canvas shows. It is the picture's second renderer, behind the same interface as the 2D board (SPEC: Ready
 * for 3D); its frames, its camera, its tricks, its lighting and its parts are each a module of their own.
 *
 * - **On demand.** A frame is drawn when a part, the camera or the canvas's size changes, and while a camera move or a
 *   trick plays; at rest nothing is drawn.
 * - **Paused** while the canvas is off the screen or the tab is hidden: a change waits, and is drawn once it shows.
 * - **The pixel ratio** is the screen's, at most 2, or 1.5 on a device with 4 GB of memory or less.
 * - **A part change swaps that part's group,** and every other part stays as it was (`assembly`).
 * - **The floor's shadow** lies under the board's wheels, the world's and not the board's (`floor`, D-2121).
 * - **Lighting:** two plain lights for the first frame, then the room's environment once it has been drawn.
 * - **The camera** opens on the kit's place, then turns to each step's side; drag, the arrow keys, + and −, and the buttons move it,
 *   as far as the kit's zoom and pan allow (D-1951).
 * - **Reduced motion:** the camera goes straight to where it is sent, and no trick plays.
 * - **During a trick** the camera holds still: a drag or a key turns nothing, and a camera button waits until the
 *   board lands. A trick lands at rest at once when the canvas leaves the screen, the tab hides or the view closes.
 * - **Closed,** every geometry, material and texture is given back, and the renderer with them.
 * - **A failure** (a lost context, or anything thrown while drawing) closes the stage and says so, so the 2D board
 *   comes back.
 */
import type { Group, PerspectiveCamera } from 'three';
import type { Place, Renderer, Trick } from '../picture';
import { Assembly } from './assembly';
import { COLOURS, waiting } from './materials';
import type { Slot } from './scene';
import { floor, type Floor } from './floor';
import { Frames } from './frames';
import type { Step } from './steps';
import { lighting } from './lighting';
import { fingers, keyed } from './input';
import { world as made } from './world';
import { Director } from './director';
import { windowOf } from './dom';
import { MOVES, type Drawing, type Needs } from './needs';
import { Player } from './player';

/** What a test reads of a stage: the frames drawn, the renderer's memory and each slot's group. */
export interface Probe {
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
	/**
	 * Whether the view draws nothing more as it is: its first frame drawn, the room lit, every texture asked for
	 * arrived or refused, and no frame owed, so no move or trick plays (TEST-2, D-3200). Closed, it is still.
	 */
	still: boolean;
	/** Whether the canvas is on the screen, as the browser last said: off it, a change waits to be seen (D-3201). */
	seen: boolean;
}

/** The stage as the 3D view's chunk, AR and the tests hold it: a renderer, with what each of them asks of it. */
export type Staged = Renderer & {
	/** What a test reads. */
	probe: () => Probe;
	/** For a test's picture: the board held at a moment of a trick, or at rest. */
	hold: ( trick: Trick | null, progress: number ) => void;
	/** The board's group, which AR's export copies at rest (M16, D-904). */
	board: () => Group;
	/**
	 * Lend the renderer to AR's WebXR session, which draws its own frames (D-906): the stage draws nothing until the
	 * function it gives back is called, once, and then sizes the canvas again, as the session sized it for its layer.
	 */
	lend: () => () => void;
};

/**
 * The stage: the world drawn on the canvas a frame at a time, only when something has changed and the canvas shows,
 * with the parts each view's scene asks for.
 */
class Stage {
	private readonly renderer: Drawing;
	private readonly canvas: HTMLCanvasElement;
	private readonly view: Window & typeof globalThis;
	private readonly world: ReturnType< typeof made >[ 'world' ];
	private readonly camera: PerspectiveCamera;
	readonly board: Group;
	private readonly controls: ReturnType< typeof made >[ 'controls' ];
	private readonly director: Director;
	private readonly player: Player;
	private readonly lights: ReturnType< typeof lighting >;
	private readonly parts: Assembly;
	private readonly floor: Floor;
	private readonly maple: string;
	private closed = false;
	private readonly frames: Frames;
	private readonly unkey: () => void;
	private readonly untouch: () => void;

	/**
	 * Open the stage on a renderer's canvas.
	 *
	 * @param needs What it draws with, and whom it tells.
	 */
	constructor( private readonly needs: Needs ) {
		this.renderer = needs.renderer;
		this.canvas = this.renderer.domElement;
		const { canvas } = this;
		this.view = windowOf( canvas );
		// The kit's switches and the shop's maple, each resolved once here for every module that reads them (F1-6).
		const moves = needs.moves ?? MOVES;
		( {
			world: this.world,
			camera: this.camera,
			board: this.board,
			controls: this.controls,
		} = made( canvas, moves ) );
		this.maple = needs.maple ?? COLOURS.maple;
		this.floor = floor( this.world );
		this.frames = new Frames( this.view, {
			renderer: this.renderer,
			memory: needs.memory,
			draw: ( now ) => this.draw( now ),
			lostSight: () => this.player.lostSight(),
			resized: ( aspect, shown ) => this.director.shape( aspect, shown ),
		} );
		const { invalidate } = this.frames;
		this.director = new Director(
			this.camera,
			this.controls,
			this.view,
			needs.reduced,
			invalidate
		);
		this.player = new Player( this.board, this.controls, this.view, {
			closed: () => this.closed,
			reduced: needs.reduced,
			visible: () => this.frames.visible,
			invalidate,
			bring: () => this.frames.bring(),
			go: ( place ) => this.director.go( place ),
		} );
		this.parts = new Assembly( this.board, this.maple, needs, {
			closed: () => this.closed,
			invalidate,
		} );
		this.lights = lighting( needs, this.renderer, this.world, this.camera, {
			closed: () => this.closed,
			invalidate,
			fail: ( why ) => this.fail( why ),
		} );
		this.unkey = keyed(
			canvas,
			this.view,
			( which ) => this.nudge( which ),
			moves
		);
		canvas.addEventListener( 'webglcontextlost', this.lost );
		this.controls.addEventListener( 'start', this.director.yields );
		this.controls.addEventListener( 'change', invalidate );
		this.untouch = fingers( canvas, this.controls, this.view );
		this.frames.size();
	}

	/**
	 * Close everything, and say so where it failed.
	 *
	 * @param why What failed.
	 */
	private fail( why: unknown ): void {
		// Nothing fails once closed: close() takes the listeners off and every other caller checks first.
		this.close();
		this.needs.failed( why );
	}

	/**
	 * Draw one frame: the camera first, then the board. A failure closes the stage.
	 *
	 * @param now The frame's time.
	 * @return Whether a move or a trick still plays.
	 */
	private draw( now: number ): boolean {
		try {
			const moving = this.director.step( now );
			const playing = this.player.step( now );
			this.renderer.render( this.world, this.camera );
			this.lights.light();
			return moving || playing;
		} catch ( error ) {
			this.fail( error );
			// Stryker disable next-line BooleanLiteral: the failure has closed the frames, which ask for nothing more.
			return false;
		}
	}

	/**
	 * Move the camera a step, as a key does. The camera holds still while a trick plays.
	 *
	 * @param which The step.
	 */
	nudge( which: Step ): void {
		if ( this.closed || this.player.playing ) {
			return;
		}
		this.director.nudge( which );
	}

	private readonly lost = ( event: Event ): void => {
		event.preventDefault();
		this.fail( event );
	};

	/**
	 * Lend the renderer to AR's WebXR session (D-906).
	 *
	 * @return What gives it back, once.
	 */
	lend(): () => void {
		return this.frames.lend();
	}

	/**
	 * Draw a view's scene, on its step's side: a part changed swaps that part's group alone.
	 *
	 * @param scene The scene.
	 * @param onTop Whether the step shows the top.
	 */
	show( scene: Parameters< Renderer[ 'show' ] >[ 0 ], onTop: boolean ): void {
		if ( this.closed || ! scene ) {
			return;
		}
		try {
			const changed = this.parts.place( scene );
			this.floor.place( scene );
			const { director, frames } = this;
			director.fit( scene.deck );
			const turned = director.top !== onTop;
			director.top = onTop;
			const first = frames.opened();
			if ( first && this.needs.compile ) {
				frames.wait( this.needs.compile( this.world, this.camera ) );
			}
			if ( first || turned ) {
				director.go(
					first ? ( this.needs.opens ?? 'reset' ) : 'reset',
					first
				);
			} else if ( changed ) {
				frames.invalidate();
			}
			if ( changed ) {
				this.needs.changed?.();
			}
		} catch ( error ) {
			this.fail( error );
		}
	}

	/**
	 * Send the camera somewhere: once the trick that plays has landed, where one does.
	 *
	 * @param place The place.
	 */
	look( place: Place ): void {
		if ( this.closed || this.player.wait( place ) ) {
			return;
		}
		this.director.go( place );
	}

	/**
	 * Play a trick once any before it has landed.
	 *
	 * @param played The trick.
	 */
	play( played: Trick ): Promise< boolean > {
		return this.player.play( played );
	}

	/**
	 * For a test's picture: the board held at a moment of a trick, or at rest.
	 *
	 * @param pinned   The trick, or null for rest.
	 * @param progress How far into it, from 0 to 1.
	 */
	hold( pinned: Trick | null, progress: number ): void {
		if ( this.closed || this.player.playing ) {
			return;
		}
		if ( pinned ) {
			pinned.pose( this.board, progress );
		} else {
			this.player.rest();
		}
		this.frames.invalidate();
	}

	/**
	 * Give everything back: the parts, the lighting, the controls, the renderer and every listener.
	 */
	close(): void {
		if ( this.closed ) {
			return;
		}
		this.closed = true;
		const { canvas, controls } = this;
		this.frames.close();
		this.player.close();
		this.unkey();
		canvas.removeEventListener( 'webglcontextlost', this.lost );
		controls.removeEventListener( 'start', this.director.yields );
		controls.removeEventListener( 'change', this.frames.invalidate );
		this.untouch();
		controls.dispose();
		this.parts.close();
		this.floor.close();
		this.lights.close();
		this.renderer.dispose();
	}

	/**
	 * What a test reads: the frames drawn, the renderer's memory, each slot's group, the board and the camera.
	 */
	probe(): Probe {
		const { renderer, board, camera, controls } = this;
		return {
			frames: renderer.info.render.frame,
			geometries: renderer.info.memory.geometries,
			textures: renderer.info.memory.textures,
			groups: this.parts.groups(),
			closed: this.closed,
			maple: this.maple,
			playing: this.player.playing,
			still:
				this.closed ||
				( renderer.info.render.frame > 0 &&
					this.frames.idle &&
					this.lights.lit() &&
					! waiting( board ) ),
			seen: this.frames.heard,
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
	}
}

/**
 * Open the stage on a renderer's canvas.
 *
 * @param needs What it draws with, and whom it tells.
 */
export function stage( needs: Needs ): Staged {
	const opened = new Stage( needs );
	return {
		board: () => opened.board,
		lend: () => opened.lend(),
		show: ( scene, onTop ) => opened.show( scene, onTop ),
		nudge: ( which ) => opened.nudge( which ),
		look: ( place ) => opened.look( place ),
		play: ( played ) => opened.play( played ),
		close: () => opened.close(),
		hold: ( pinned, progress ) => opened.hold( pinned, progress ),
		probe: () => opened.probe(),
	};
}
