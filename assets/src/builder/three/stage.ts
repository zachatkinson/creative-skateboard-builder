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
import type { Group, PerspectiveCamera, Object3D, Texture } from 'three';
import type { Place, Renderer, Trick } from '../picture';
import { COLOURS, drawnFrom, part, type Textures } from './parts';
import { ends, mm } from './shapes';
import { SLOTS, type Slot } from './scene';
import { ratio } from './pixels';
import { dispose } from './dispose';
import { keyed, type Step } from './steps';
import { lighting } from './lighting';
import { fingers } from './touch';
import { world as made } from './world';
import { Director } from './director';
import { Player } from './player';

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
	private readonly drawn = new Map<
		Slot,
		{ from: string; group: Group | null }
	>();
	private readonly maple: string;
	private shown = false;
	private closed = false;
	// While AR's session has the renderer (D-906).
	private lent = false;
	private frame = 0;
	private visible = true;
	private waiting = false;
	// Frames wait for the first compile, where there is one.
	private ready: boolean;
	// Stryker disable next-line StringLiteral: no size reads as an empty string or as any other word, so the first is always measured.
	private measured = '';
	private readonly seen: IntersectionObserver | null;
	private readonly sized: ResizeObserver | null;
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
		this.view = canvas.ownerDocument.defaultView ?? window;
		( {
			world: this.world,
			camera: this.camera,
			board: this.board,
			controls: this.controls,
		} = made( canvas ) );
		this.ready = ! needs.compile;
		this.maple = needs.maple ?? COLOURS.maple;
		this.director = new Director(
			this.camera,
			this.controls,
			this.view,
			needs.reduced,
			this.invalidate
		);
		this.player = new Player( this.board, this.controls, this.view, {
			closed: () => this.closed,
			reduced: needs.reduced,
			visible: () => this.visible,
			invalidate: this.invalidate,
			bring: () => this.bring(),
			go: ( place ) => this.director.go( place ),
		} );
		this.lights = lighting( needs, this.renderer, this.world, this.camera, {
			closed: () => this.closed,
			invalidate: this.invalidate,
			fail: ( why ) => this.fail( why ),
		} );
		this.seen = this.watch();
		this.sized =
			'function' === typeof this.view.ResizeObserver
				? new this.view.ResizeObserver( () => this.size() )
				: null;
		this.sized?.observe( canvas );
		this.view.document.addEventListener( 'visibilitychange', this.shows );
		this.unkey = keyed( canvas, this.view, ( which ) =>
			this.nudge( which )
		);
		canvas.addEventListener( 'webglcontextlost', this.lost );
		this.controls.addEventListener( 'start', this.director.taken );
		this.controls.addEventListener( 'change', this.invalidate );
		this.untouch = fingers( canvas, this.controls, this.view );
		this.size();
	}

	/**
	 * Watch whether the canvas is on the screen, where the browser can say.
	 */
	private watch(): IntersectionObserver | null {
		const { view } = this;
		const seen =
			'function' === typeof view.IntersectionObserver
				? new view.IntersectionObserver( ( entries ) => {
						this.visible =
							entries.at( -1 )?.isIntersecting ?? this.visible;
						this.shows();
					} )
				: null;
		seen?.observe( this.canvas );
		return seen;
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
	 * Ask for a frame: drawn on the next one, unless the canvas is out of sight, where it waits.
	 */
	private readonly invalidate = (): void => {
		// Nothing is drawn before the first scene, nor once closed, nor while AR's session has the renderer.
		if ( this.closed || ! this.shown || this.lent ) {
			return;
		}
		if ( ! this.visible || this.view.document.hidden ) {
			this.waiting = true;
			this.player.hidden();
			return;
		}
		if ( 0 === this.frame ) {
			this.frame = this.view.requestAnimationFrame( this.draw );
		}
	};

	/**
	 * Draw one frame, and ask for the next while a move or a trick is still playing.
	 *
	 * @param now The frame's time.
	 */
	private readonly draw = ( now: number ): void => {
		this.frame = 0;
		if ( this.closed || ! this.ready ) {
			return;
		}
		try {
			// The camera first, then the board.
			const moving = this.director.step( now );
			const playing = this.player.step( now );
			this.renderer.render( this.world, this.camera );
			this.lights.light();
			if ( moving || playing ) {
				this.invalidate();
			}
		} catch ( error ) {
			this.fail( error );
		}
	};

	/**
	 * The canvas's size: the drawing's, at the capped pixel ratio, and the camera's aspect. Where the shopper has not
	 * moved the camera since it was last sent somewhere, it goes there again, fitted to the new shape.
	 *
	 * @param again Whether to size it even where its size has not changed: AR gives the renderer back sized for the
	 *              session's layer, and three's sizes, not the canvas's, are what changed (D-906).
	 */
	private size( again = false ): void {
		const { canvas, renderer, camera } = this;
		const width = Math.max( 1, canvas.clientWidth );
		const height = Math.max( 1, canvas.clientHeight );
		const pixels = ratio( this.view.devicePixelRatio, this.needs.memory );
		// The same size again draws nothing: a resize observer may report one that has not changed.
		const now = `${ width } ${ height } ${ pixels }`;
		if ( ! again && now === this.measured ) {
			return;
		}
		this.measured = now;
		renderer.setPixelRatio( pixels );
		renderer.setSize( width, height, false );
		camera.aspect = width / height;
		camera.updateProjectionMatrix();
		if ( this.shown ) {
			this.director.refit();
		}
		this.invalidate();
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

	/**
	 * A trick asked from a button the canvas is out of sight of, as on a phone where the buttons run below the
	 * screen's height: the canvas brought into view, since a trick is over once played. A turn or a zoom stays where
	 * it left the board, so it waits to be seen and the pressed button stays in view (D-602).
	 */
	private bring(): void {
		this.waiting = true;
		// Smoothly: no trick plays under reduced motion.
		this.canvas.scrollIntoView?.( {
			block: 'nearest',
			behavior: 'smooth',
		} );
	}

	private readonly lost = ( event: Event ): void => {
		event.preventDefault();
		this.fail( event );
	};

	private readonly shows = (): void => {
		if ( ! this.visible || this.view.document.hidden ) {
			// A trick landed out of sight is drawn at rest once the canvas shows again; one still waiting to be seen waits.
			if ( this.player.hidden() ) {
				this.waiting = true;
			}
			return;
		}
		if ( this.waiting ) {
			this.waiting = false;
			this.invalidate();
		}
	};

	/**
	 * Lend the renderer to AR's WebXR session (D-906).
	 *
	 * @return What gives it back, once.
	 */
	lend(): () => void {
		this.lent = true;
		this.view.cancelAnimationFrame( this.frame );
		this.frame = 0;
		return () => {
			if ( ! this.lent || this.closed ) {
				return;
			}
			this.lent = false;
			this.size( true );
		};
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
			const changed = this.place( scene );
			const { nose, tail } = ends( scene.deck );
			const { director } = this;
			director.length = Math.max( nose - tail, mm( scene.deck.width ) );
			const turned = director.top !== onTop;
			const first = ! this.shown;
			director.top = onTop;
			this.shown = true;
			if ( first ) {
				this.compiled();
			}
			if ( first || turned ) {
				director.go(
					first ? ( this.needs.opens ?? 'reset' ) : 'reset',
					first
				);
			} else if ( changed ) {
				this.invalidate();
			}
			if ( changed ) {
				this.needs.changed?.();
			}
		} catch ( error ) {
			this.fail( error );
		}
	}

	/**
	 * Put each slot's part on the board where the scene changed it, its old group given back.
	 *
	 * @param scene The scene.
	 * @return Whether any part changed.
	 */
	private place(
		scene: NonNullable< Parameters< Renderer[ 'show' ] >[ 0 ] >
	): boolean {
		let changed = false;
		for ( const slot of SLOTS ) {
			const from = drawnFrom( slot, scene );
			const was = this.drawn.get( slot );
			if ( was?.from === from ) {
				continue;
			}
			changed = true;
			if ( was?.group ) {
				this.board.remove( was.group );
				dispose( was.group );
			}
			// An empty slot is noted too, so the next view that leaves it empty changes nothing.
			const group = part( slot, scene, this.textures, this.maple );
			if ( group ) {
				this.board.add( group );
			}
			this.drawn.set( slot, { from, group } );
		}
		return changed;
	}

	/**
	 * The first frame waits for the board's shaders, compiled off the main thread; one that fails to compile there
	 * compiles when it is drawn, as without (F48).
	 */
	private compiled(): void {
		if ( ! this.needs.compile ) {
			return;
		}
		const onward = (): void => {
			this.ready = true;
			this.invalidate();
		};
		this.needs.compile( this.world, this.camera ).then( onward, onward );
	}

	// A texture is drawn once it has arrived; until then, and where it fails, the part's colour shows.
	private readonly textures: Textures = {
		load: ( url, use, under ) => {
			if ( ! url || this.closed ) {
				return null;
			}
			const texture = this.needs.texture(
				url,
				() => {
					// An image that arrives after the view has closed is put on nothing.
					if ( this.closed || ! texture ) {
						return;
					}
					use( texture );
					this.invalidate();
					this.needs.changed?.();
				},
				under
			);
			return texture;
		},
	};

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
		this.invalidate();
	}

	/**
	 * Give everything back: the parts, the lighting, the controls, the renderer and every listener.
	 */
	close(): void {
		if ( this.closed ) {
			return;
		}
		this.closed = true;
		const { view, canvas, controls } = this;
		view.cancelAnimationFrame( this.frame );
		this.frame = 0;
		this.player.close();
		this.seen?.disconnect();
		this.sized?.disconnect();
		view.document.removeEventListener( 'visibilitychange', this.shows );
		this.unkey();
		canvas.removeEventListener( 'webglcontextlost', this.lost );
		controls.removeEventListener( 'start', this.director.taken );
		controls.removeEventListener( 'change', this.invalidate );
		this.untouch();
		controls.dispose();
		for ( const { group } of this.drawn.values() ) {
			if ( group ) {
				dispose( group );
			}
		}
		this.drawn.clear();
		this.lights.close();
		this.renderer.dispose();
	}

	/**
	 * What a test reads: the frames drawn, the renderer's memory, each slot's group, the board and the camera.
	 */
	probe(): Probe {
		const groups: Partial< Record< Slot, string > > = {};
		for ( const [ slot, { group } ] of this.drawn ) {
			if ( group ) {
				groups[ slot ] = group.uuid;
			}
		}
		const { renderer, board, camera, controls } = this;
		return {
			frames: renderer.info.render.frame,
			geometries: renderer.info.memory.geometries,
			textures: renderer.info.memory.textures,
			groups,
			closed: this.closed,
			maple: this.maple,
			playing: this.player.playing,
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
