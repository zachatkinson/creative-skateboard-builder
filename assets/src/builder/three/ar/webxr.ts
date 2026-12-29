/**
 * Runs WebXR's half of the AR chunk (M16, D-906, D-907, D-911, D-912): the board in the room on a phone whose browser
 * offers `immersive-ar`, Chrome on Android with ARCore.
 *
 * - **The session** is asked for inside the press, with nothing awaited before it, so the browser counts the
 *   shopper's own activation: `hit-test` and `dom-overlay` required, `anchors` offered, and never the camera's images
 *   or its light. The overlay is the server's (`templates/builder/three-ar.php`), so every control is the page's own
 *   and nothing here makes markup. A session granted without it is ended and said to fail: one without its controls
 *   would fail WCAG 2.5.7 and 4.1.3.
 * - **The renderer** is the 3D view's, lent by the stage, which draws nothing until it is given back. Frames come from
 *   the session through `setAnimationLoop()`; the scene is the room (`room.ts`), and the board in it is placed and
 *   turned by `held.ts`.
 * - **The end,** from Exit, the system's Back or a lost context, gives back the loop, the hit test, the anchor, the
 *   room's copies and the renderer, and then the focus, through the store.
 */
import type { Object3D, PerspectiveCamera } from 'three';
import type { Slot } from '../scene';
import { KEYS } from '../steps';
import { declined } from './declined';
import { missing } from './export';
import { Held } from './held';
import { room, type Room } from './room';

/** What the overlay's live region says: where to point, or that the board is placed (D-907). */
export type Said = 'floor' | 'placed';

/** What the module asks of the renderer lent: three's WebGLRenderer's XR parts. */
export interface Lent {
	domElement: HTMLCanvasElement;
	xr: {
		enabled: boolean;
		setReferenceSpaceType: ( type: XRReferenceSpaceType ) => void;
		setSession: ( session: XRSession ) => Promise< void >;
		getReferenceSpace: () => XRReferenceSpace | null;
	};
	setAnimationLoop: (
		run: ( ( time: number, frame?: XRFrame ) => void ) | null
	) => void;
	render: ( scene: Object3D, camera: PerspectiveCamera ) => void;
}

/** What the store gives WebXR's half. */
export interface WebXrNeeds {
	/** The browser's `navigator.xr`, which a browser without WebXR doesn't have. */
	xr: Pick< XRSystem, 'requestSession' > | undefined;
	/** The server's overlay, the DOM overlay's root. */
	overlay: HTMLElement;
	/** The 3D view's renderer. */
	renderer: Lent;
	/** The 3D view's board, or none where the view has none. */
	board: () => Object3D | null;
	/** Lend the renderer: the stage draws nothing until the function given back is called. */
	lend: () => () => void;
	/** Told as it opens and at each change, with the slots whose texture isn't drawn. */
	ready: ( missing: Slot[] ) => void;
	/** Told once a session has started. */
	opened: () => void;
	/** Told what the live region says, or nothing once the session ends. */
	said: ( said: Said | null ) => void;
	/** Told when the session is refused or fails. */
	failed: ( why: unknown ) => void;
	/** Told when the shopper declined the camera, so the session can be asked for again (the milestone 16 review, A5). */
	denied: () => void;
	/** The browser's Permissions API, which says whether the camera is denied; none where the browser has none. */
	permissions?: Pick< Permissions, 'query' >;
	/** Told once a session that started has ended, for the focus. */
	ended: () => void;
}

/** What the store calls. */
export interface WebXr {
	/** The view has changed: a part, or a texture that arrived. */
	changed: () => void;
	/** Ask for a session, inside the press; false where one is asked for or running already, or none can be. */
	press: () => boolean;
	/** Turn left (1) or right (-1) by one step. */
	turn: ( by: 1 | -1 ) => void;
	/** End the session, as Exit does. */
	exit: () => void;
	/** End any session, and answer nothing after. */
	close: () => void;
}

/**
 * End a session, where there is one, and let an end that fails go: a session already over has nothing to end (FRT-713).
 *
 * @param session The session.
 */
function ending( session: XRSession | undefined ): void {
	void session?.end().catch( () => undefined );
}

/**
 * WebXR's half for the open 3D view: the session asked for at a press, begun on the lent renderer, and ended.
 */
class Immersion implements WebXr {
	private closed = false;

	/** Whether a session is asked for and not yet granted or refused. */
	private asking = false;

	/** The board in the running session's room, if a session runs. */
	private running: Held | null = null;

	/** Every listener on the page, which goes with close(). */
	private readonly stop = new AbortController();

	/**
	 * Listen on the overlay and the canvas, and tell the store what the board lacks.
	 *
	 * @param needs What the store gives.
	 */
	constructor( private readonly needs: WebXrNeeds ) {
		this.listen();
		this.tell();
	}

	/**
	 * Listen for an event until close().
	 *
	 * @param target What to listen on.
	 * @param type   The event.
	 * @param run    What it runs.
	 */
	private on< E extends Event >(
		target: EventTarget,
		type: string,
		run: ( event: E ) => void
	): void {
		target.addEventListener( type, run as EventListener, {
			signal: this.stop.signal,
		} );
	}

	/** The overlay's taps and drags, and a lost context, which ends the session. */
	private listen(): void {
		const { overlay, renderer } = this.needs;
		// The overlay's own controls are the page's: a tap on one is no tap on the floor.
		this.on( overlay, 'beforexrselect', ( event ) => {
			if ( ( event.target as Element ).closest( 'button' ) ) {
				event.preventDefault();
			}
		} );
		this.on< PointerEvent >( overlay, 'pointerdown', ( event ) =>
			this.running?.press( event.clientX )
		);
		this.on< PointerEvent >( overlay, 'pointermove', ( event ) =>
			this.running?.move( event.clientX )
		);
		for ( const ended of [ 'pointerup', 'pointercancel' ] ) {
			this.on( overlay, ended, () => this.running?.lift() );
		}
		this.on( renderer.domElement, 'webglcontextlost', () => this.exit() );
	}

	/** Tell the store which slots the board's textures lack. */
	private tell(): void {
		const board = this.needs.board();
		this.needs.ready( board ? missing( board ) : [] );
	}

	readonly changed = (): void => {
		if ( ! this.closed ) {
			this.tell();
		}
	};

	readonly press = (): boolean => {
		const { needs } = this;
		if ( this.closed || this.asking || this.running ) {
			return false;
		}
		let request: Promise< XRSession >;
		try {
			// Asked at once, inside the press: the browser grants an immersive session only with the shopper's
			// activation (D-906).
			const { xr } = needs;
			if ( ! xr ) {
				throw new Error( 'cbuild-ar-xr' );
			}
			request = xr.requestSession( 'immersive-ar', {
				requiredFeatures: [ 'hit-test', 'dom-overlay' ],
				optionalFeatures: [ 'anchors' ],
				domOverlay: { root: needs.overlay },
			} );
		} catch ( why ) {
			needs.failed( why );
			return false;
		}
		this.asking = true;
		request.then( this.begin, this.refusedRequest );
		return true;
	};

	readonly turn = ( by: 1 | -1 ): void => {
		// The 3D view's own step, 15°, so the two can't drift (the options audit's X5, D-907).
		this.running?.turn( by * KEYS.turn );
	};

	readonly exit = (): void => {
		ending( this.running?.session );
	};

	readonly close = (): void => {
		this.closed = true;
		this.stop.abort();
		this.exit();
	};

	/**
	 * The request was refused: by the shopper, who can be asked again, or as a failure.
	 *
	 * @param why What it was refused with.
	 */
	private readonly refusedRequest = async (
		why: unknown
	): Promise< void > => {
		const shoppers =
			! this.closed && ( await declined( why, this.needs.permissions ) );
		this.asking = false;
		if ( this.closed ) {
			return;
		}
		if ( shoppers ) {
			this.needs.denied();
		} else {
			this.needs.failed( why );
		}
	};

	/**
	 * End a session that can't go on, and say it failed.
	 *
	 * @param session The session.
	 * @param why     Why.
	 */
	private refused( session: XRSession, why: unknown ): void {
		ending( session );
		this.needs.failed( why );
	}

	/**
	 * A session was granted: begin it on the lent renderer, with a room for the board, once it has its overlay and
	 * there is a board. A throw while it is set up ends the session and says why (S5-11): once lent, the session's
	 * end gives everything back.
	 *
	 * @param session The session.
	 */
	private readonly begin = async ( session: XRSession ): Promise< void > => {
		this.asking = false;
		if ( this.closed ) {
			ending( session );
			return;
		}
		const board = this.granted( session );
		if ( ! board ) {
			return;
		}
		try {
			const drawn = room( board );
			const now = new Held( session, drawn );
			const set = this.lent( now, drawn );
			const source = await this.hits( now, set );
			if ( source ) {
				this.draw( now, drawn, source );
				this.needs.opened();
			}
		} catch ( why ) {
			this.refused( session, why );
		}
	};

	/**
	 * The board for a granted session, or none where the session is refused: one without its overlay would lack its
	 * controls (WCAG 2.5.7 and 4.1.3), and one with no board has nothing to place.
	 *
	 * @param session The session.
	 */
	private granted( session: XRSession ): Object3D | null {
		if ( ! session.domOverlayState ) {
			this.refused( session, new Error( 'cbuild-ar-overlay' ) );
			return null;
		}
		const board = this.needs.board();
		if ( ! board ) {
			this.refused( session, new Error( 'cbuild-ar-board' ) );
		}
		return board;
	}

	/**
	 * Lend the renderer to the session, and take everything back at its end. Three listens for the end as it is given
	 * the session, so it restores the canvas before the stage sizes it again. The session is dropped on its end, and
	 * its listeners with it.
	 *
	 * @param now   The board in the session's room.
	 * @param drawn The room.
	 * @return The session being set on the renderer.
	 */
	private lent( now: Held, drawn: Room ): Promise< void > {
		const { needs } = this;
		const { renderer } = needs;
		const back = needs.lend();
		this.running = now;
		renderer.xr.enabled = true;
		renderer.xr.setReferenceSpaceType( 'local' );
		const set = renderer.xr.setSession( now.session );
		now.session.addEventListener( 'end', () => {
			this.running = null;
			renderer.setAnimationLoop( null );
			renderer.xr.enabled = false;
			now.end();
			drawn.dispose();
			back();
			needs.said( null );
			needs.ended();
		} );
		return set;
	}

	/**
	 * The session's hit test against the floor, from where the phone looks; none where it fails, which ends the
	 * session, or where the session has ended meanwhile.
	 *
	 * @param now The board in the session's room.
	 * @param set The session being set on the renderer.
	 */
	private async hits(
		now: Held,
		set: Promise< void >
	): Promise< XRHitTestSource | null > {
		const { session } = now;
		let source: XRHitTestSource | undefined;
		try {
			await set;
			const viewer = await session.requestReferenceSpace( 'viewer' );
			source = await session.requestHitTestSource?.( { space: viewer } );
			if ( ! source ) {
				throw new Error( 'cbuild-ar-hit-test' );
			}
		} catch ( why ) {
			if ( this.running === now ) {
				this.refused( session, why );
			}
			return null;
		}
		if ( this.running !== now ) {
			source.cancel();
			return null;
		}
		return source;
	}

	/**
	 * Draw the session's frames, each with the floor's hit and the anchor read, and place the board at a tap.
	 *
	 * @param now    The board in the session's room.
	 * @param drawn  The room.
	 * @param source The session's hit test.
	 */
	private draw( now: Held, drawn: Room, source: XRHitTestSource ): void {
		const { needs } = this;
		const { renderer } = needs;
		now.session.addEventListener( 'end', () => source.cancel() );
		// A placement's line is cleared at the tap and said at the next frame, so a second placement changes the live
		// region's words too (F1-14, D-3932). The session's own frames say it: WebXR may pause the page's.
		let placed = false;
		now.session.addEventListener( 'select', () => {
			if ( now.place() ) {
				needs.said( null );
				placed = true;
			}
		} );
		// The first line is said at the session's first frame, once the overlay shows: a live region's words are read
		// when they change while it is shown (S9-8).
		let told = false;
		renderer.setAnimationLoop( ( _time, frame ) => {
			if ( ! frame ) {
				return;
			}
			if ( ! told ) {
				told = true;
				needs.said( 'floor' );
			}
			if ( placed ) {
				placed = false;
				needs.said( 'placed' );
			}
			// A hit is read only while the session is seen: placement waits otherwise (D-906).
			now.read( frame, renderer.xr.getReferenceSpace(), source );
			renderer.render( drawn.scene, drawn.camera );
		} );
	}
}

/**
 * Open WebXR's half for the open 3D view.
 *
 * @param needs What the store gives.
 */
export function webXr( needs: WebXrNeeds ): WebXr {
	return new Immersion( needs );
}
