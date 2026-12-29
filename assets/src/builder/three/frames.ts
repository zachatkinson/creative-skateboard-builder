/**
 * The 3D view's frames (C-14, D-1381): schedules the stage's drawing for the canvas as the page shows and shapes it. A
 * frame is drawn on the next of the screen's when something asks for one, and only while the canvas shows; one asked
 * for out of sight waits, and is drawn once the canvas shows again. A new size of the canvas is one more thing that
 * asks for a frame.
 *
 * - **Nothing before the first scene,** nor once closed, nor while AR's WebXR session has the renderer (D-906).
 * - **The first frame waits** for the board's shaders, where they are compiled off the main thread (F48).
 * - **The canvas's size** is the drawing's, at the screen's pixel ratio capped (at most 2, or 1.5 on a device with
 *   4 GB of memory or less); the same size again draws nothing.
 */
import type { Drawing } from './needs';
import { SHOWN } from './player';

/** The highest pixel ratio drawn, and the highest on a device with little memory. */
export const RATIO = { most: 2, low: 1.5, lowMemory: 4 } as const;

/**
 * The pixel ratio to draw at: the screen's, capped.
 *
 * @param screen The screen's own ratio.
 * @param memory The device's memory in GB, where it says.
 */
export function ratio( screen: number, memory: number | undefined ): number {
	// A device that says nothing of its memory is taken to have plenty.
	const cap =
		( memory ?? Infinity ) <= RATIO.lowMemory ? RATIO.low : RATIO.most;
	return Math.min( screen > 0 ? screen : 1, cap );
}

/** What the frames ask of the stage. */
export interface Framed {
	/** The renderer, sized here. */
	renderer: Drawing;
	/** The device's memory in GB, where it says. */
	memory?: number | undefined;
	/**
	 * Draw one frame.
	 *
	 * @return Whether a move or a trick still plays, which asks for the next.
	 */
	draw: ( now: number ) => boolean;
	/**
	 * The canvas went out of sight: a trick playing lands at rest at once.
	 *
	 * @return Whether one landed, so its board at rest waits to be drawn once the canvas shows.
	 */
	lostSight: () => boolean;
	/**
	 * The canvas changed its shape.
	 *
	 * @param aspect Its width over its height.
	 * @param shown  Whether a scene is drawn yet.
	 */
	resized: ( aspect: number, shown: boolean ) => void;
}

/**
 * Schedules the stage's drawing for the canvas.
 */
export class Frames {
	// Whether the first scene has been placed.
	private shown = false;
	private closed = false;
	// While AR's session has the renderer (D-906).
	private lent = false;
	private frame = 0;
	// The frame that looks at the canvas's box while a trick waits to be seen (#238).
	private looking = 0;
	private seeing = true;
	private waiting = false;
	// Frames wait for the first compile, where there is one.
	private ready = true;
	// Stryker disable next-line StringLiteral: no size reads as an empty string or as any other word, so the first is always measured.
	private measured = '';
	private readonly canvas: HTMLCanvasElement;
	private readonly seen: IntersectionObserver | null;
	private readonly sized: ResizeObserver | null;

	/**
	 * Watch the canvas.
	 *
	 * @param view   The canvas's window.
	 * @param framed What the frames ask of the stage.
	 */
	constructor(
		private readonly view: Window & typeof globalThis,
		private readonly framed: Framed
	) {
		this.canvas = framed.renderer.domElement;
		this.seen = this.watch();
		this.sized =
			'function' === typeof view.ResizeObserver
				? new view.ResizeObserver( () => this.size() )
				: null;
		this.sized?.observe( this.canvas );
		view.document.addEventListener( 'visibilitychange', this.shows );
	}

	/**
	 * Whether the canvas is on the screen: as the browser last said, and not off it now by its box. The observer says
	 * the canvas left only at the browser's next frame, so a trick pressed as a scroll takes it away would otherwise
	 * start out of sight and land unplayed (#238, D-2009). A box with no size, which a page not laid out gives, says
	 * nothing, and the observer's word stands.
	 */
	get visible(): boolean {
		return this.seeing && ! this.away();
	}

	/**
	 * Whether no frame is owed: none asked for, and no look at the canvas's box for a trick waiting to be seen. A test
	 * reads it, with the first frame, the lighting and the textures, as the view's still (TEST-2, D-3200).
	 */
	get idle(): boolean {
		return 0 === this.frame && 0 === this.looking;
	}

	/**
	 * Whether the canvas is on the screen as the browser last said, which is what a frame asked for waits on: a test
	 * reads it, where it once waited 300 ms for the browser to say (TEST-3, D-3201).
	 */
	get heard(): boolean {
		return this.seeing;
	}

	/** Whether the canvas's box lies wholly off the screen now. */
	private away(): boolean {
		const { canvas, view } = this;
		const box = canvas.getBoundingClientRect();
		if ( 0 === box.width || 0 === box.height ) {
			return false;
		}
		return (
			box.bottom <= 0 ||
			box.right <= 0 ||
			box.top >= view.innerHeight ||
			box.left >= view.innerWidth
		);
	}

	/**
	 * Watch whether the canvas is on the screen, where the browser can say.
	 */
	private watch(): IntersectionObserver | null {
		const { view } = this;
		const seen =
			'function' === typeof view.IntersectionObserver
				? new view.IntersectionObserver( ( entries ) => {
						this.seeing =
							entries.at( -1 )?.isIntersecting ?? this.seeing;
						this.shows();
					} )
				: null;
		seen?.observe( this.canvas );
		return seen;
	}

	/**
	 * The stage has placed a scene: frames may be drawn from now.
	 *
	 * @return Whether it was the first.
	 */
	opened(): boolean {
		const first = ! this.shown;
		this.shown = true;
		return first;
	}

	/**
	 * Hold the first frame until the board's shaders are compiled; one that fails to compile there compiles when it is
	 * drawn, as without (F48).
	 *
	 * @param compiling The compile.
	 */
	wait( compiling: Promise< unknown > ): void {
		this.ready = false;
		const onward = (): void => {
			this.ready = true;
			this.invalidate();
		};
		compiling.then( onward, onward );
	}

	/**
	 * Whether the canvas is out of sight: off the screen, or on a page hidden (FRT-711).
	 */
	private get unseen(): boolean {
		return ! this.seeing || this.view.document.hidden;
	}

	/**
	 * Ask for a frame: drawn on the next one, unless the canvas is out of sight, where it waits.
	 */
	readonly invalidate = (): void => {
		// Nothing is drawn before the first scene, nor once closed, nor while AR's session has the renderer.
		if ( this.closed || ! this.shown || this.lent ) {
			return;
		}
		if ( this.unseen ) {
			this.waiting = true;
			this.framed.lostSight();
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
		if ( this.framed.draw( now ) ) {
			this.invalidate();
		}
	};

	/**
	 * The canvas's size: the drawing's, at the capped pixel ratio, and its shape told to the stage. The stage asks once
	 * it is put together, and the canvas's resize observer each time it changes.
	 *
	 * @param again Whether to size it even where its size has not changed: AR gives the renderer back sized for the
	 *              session's layer, and three's sizes, not the canvas's, are what changed (D-906).
	 */
	size( again = false ): void {
		// While AR's session has the renderer, its size is the session's layer's, and three refuses another while WebXR
		// presents; the renderer given back is sized again (D-3525).
		if ( this.lent ) {
			return;
		}
		const { canvas } = this;
		const { renderer } = this.framed;
		const width = Math.max( 1, canvas.clientWidth );
		const height = Math.max( 1, canvas.clientHeight );
		const pixels = ratio( this.view.devicePixelRatio, this.framed.memory );
		// The same size again draws nothing: a resize observer may report one that has not changed.
		// Not words: the size's key, compared with the last one measured.
		const now = `${ width } ${ height } ${ pixels }`;
		if ( ! again && now === this.measured ) {
			return;
		}
		this.measured = now;
		renderer.setPixelRatio( pixels );
		renderer.setSize( width, height, false );
		this.framed.resized( width / height, this.shown );
		this.invalidate();
	}

	/**
	 * A trick asked from a button the canvas is out of sight of, as on a phone where the buttons run below the
	 * screen's height: the canvas brought into view, since a trick is over once played. A turn or a zoom stays where
	 * it left the board, so it waits to be seen and the pressed button stays in view (D-602).
	 */
	bring(): void {
		this.waiting = true;
		// Smoothly: no trick plays under reduced motion.
		this.canvas.scrollIntoView?.( {
			block: 'nearest',
			behavior: 'smooth',
		} );
		if ( this.seeing ) {
			this.look( this.view.performance.now() + SHOWN );
		}
	}

	/**
	 * While a trick waits to be seen, look at the canvas's box each frame, for as long as the trick waits, and start it
	 * once the box shows, as the observer's word does. The observer alone may never say: where the scroll brings the
	 * canvas back before the browser next looks, as WebKit's smooth scroll on Linux does, it saw the canvas neither
	 * leave nor come back (#238, D-2039). Once it has said the canvas left, `shows()` waits for its word again.
	 *
	 * @param until When the trick stops waiting, and lands unplayed.
	 */
	private look( until: number ): void {
		this.looking = this.view.requestAnimationFrame( ( now ) => {
			this.looking = 0;
			if ( this.away() ) {
				// Stryker disable next-line EqualityOperator: a frame falls on the trick's last moment only by chance, and one look more or less there changes nothing seen.
				if ( now < until ) {
					this.look( until );
				}
				return;
			}
			this.shows();
		} );
	}

	private readonly shows = (): void => {
		if ( this.unseen ) {
			// A trick landed out of sight is drawn at rest once the canvas shows again; one still waiting to be seen waits.
			if ( this.framed.lostSight() ) {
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
	 * Draw nothing more, and stop watching the canvas.
	 */
	close(): void {
		this.closed = true;
		this.view.cancelAnimationFrame( this.frame );
		this.frame = 0;
		this.view.cancelAnimationFrame( this.looking );
		this.looking = 0;
		this.seen?.disconnect();
		this.sized?.disconnect();
		this.view.document.removeEventListener(
			'visibilitychange',
			this.shows
		);
	}
}
