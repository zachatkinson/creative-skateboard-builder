/// <reference types="webxr" />
/**
 * WebXR's half of the AR chunk (M16, D-906, D-907, D-911, D-912): the board in the room on a phone whose browser offers
 * `immersive-ar`, Chrome on Android with ARCore.
 *
 * - **The session** is asked for inside the press, with nothing awaited before it, so the browser counts the
 *   shopper's own activation: `hit-test` and `dom-overlay` required, `anchors` offered, and never the camera's images
 *   or its light. The overlay is the server's (`templates/builder/three-ar.php`), so every control is the page's own
 *   and nothing here makes markup. A session granted without it is ended and said to fail: one without its controls
 *   would fail WCAG 2.5.7 and 4.1.3.
 * - **The renderer** is the 3D view's, lent by the stage, which draws nothing until it is given back. Frames come from
 *   the session through `setAnimationLoop()`; the scene is the export's root, in metres (D-904), with its own lights.
 * - **Placement:** a reticle shows where the floor is hit, and a tap puts the board there at once, held by an anchor
 *   where the device offers one. A tap elsewhere moves it. Turn left and Turn right turn it by the 3D view's own step,
 *   15°, and so does a drag across the overlay, which places nothing. There is no pinch to scale, and nothing moves by
 *   itself.
 * - **Visibility:** while the session is not `visible`, as under the system's own dialog, no hit is read and the
 *   controls do nothing.
 * - **The end,** from Exit, the system's Back or a lost context, gives back the loop, the hit test, the anchor, the
 *   export's copies and the renderer, and then the focus, through the store.
 */
import {
	DirectionalLight,
	Group,
	HemisphereLight,
	Matrix4,
	Mesh,
	MeshBasicMaterial,
	PerspectiveCamera,
	RingGeometry,
	Scene,
	type Object3D,
} from 'three';
import type { Slot } from '../scene';
import { KEYS } from '../steps';
import { exportRoot, missing } from './export';

/** How far a drag turns the board for each CSS pixel across: a swipe over a phone's width turns it about a half turn. */
export const DRAG = Math.PI / 360;

/** How far, in CSS pixels, a press moves before it is a drag and no longer a tap. */
export const SLOP = 10;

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
export interface Needs {
	/** The browser's `navigator.xr`. */
	xr: Pick< XRSystem, 'requestSession' >;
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

/** What one running session holds, given back on its end. */
interface Running {
	session: XRSession;
	reticle: Mesh< RingGeometry, MeshBasicMaterial >;
	holder: Group;
	/** The last hit on the floor, where a tap places the board; none while the floor isn't found or seen. */
	hit: XRHitTestResult | null;
	anchor: XRAnchor | null;
	/** The latest placement, so an anchor that arrives after a later one is given back. */
	placing: object;
	/** The press a drag is measured from, and whether it has passed the slop. */
	drag: { from: number; over: boolean } | null;
	/** Whether the last press turned the board, so its tap places nothing. */
	dragged: boolean;
}

/**
 * The reticle: a flat ring, facing up, placed by the hit's whole pose. Each frame says whether it shows, before it is
 * drawn.
 */
function ring(): Mesh< RingGeometry, MeshBasicMaterial > {
	const reticle = new Mesh(
		new RingGeometry( 0.1, 0.12, 32 ).rotateX( -Math.PI / 2 ),
		new MeshBasicMaterial()
	);
	reticle.name = 'cbuild-ar-reticle';
	reticle.matrixAutoUpdate = false;
	return reticle;
}

/**
 * Whether a refused session is the shopper's refusal of the camera (D-1072). A `NotAllowedError` says so, as a browser
 * may name a user's refusal. Chrome names every refusal `NotSupportedError`, the user's among them
 * (`xr_system.cc`, `RequestSessionError::USER_DENIED_CONSENT`), as the WebXR spec does for a required feature not
 * granted; there, the camera's own permission being denied says it was the shopper's. Anything else is a failure.
 *
 * @param why         What the request was refused with.
 * @param permissions The browser's Permissions API, if it has one.
 */
export async function declined(
	why: unknown,
	permissions?: Pick< Permissions, 'query' >
): Promise< boolean > {
	if ( ! ( why instanceof DOMException ) ) {
		return false;
	}
	if ( 'NotAllowedError' === why.name ) {
		return true;
	}
	if ( 'NotSupportedError' !== why.name || ! permissions ) {
		return false;
	}
	try {
		const camera = await permissions.query( {
			name: 'camera' as PermissionName,
		} );
		return 'denied' === camera.state;
	} catch {
		// A browser that can't say the camera's state: the refusal is a failure.
		return false;
	}
}

/**
 * Open WebXR's half for the open 3D view.
 *
 * @param needs What the store gives.
 */
export function webXr( needs: Needs ): WebXr {
	const { renderer, overlay } = needs;
	let closed = false;
	let asking = false;
	let running: Running | null = null;
	// Every listener on the page goes with close().
	const stop = new AbortController();
	const on = < E extends Event >(
		target: EventTarget,
		type: string,
		run: ( event: E ) => void
	): void =>
		target.addEventListener( type, run as EventListener, {
			signal: stop.signal,
		} );

	/** The running session, where it is visible: the controls do nothing otherwise (D-906). */
	const seen = (): Running | null =>
		running && 'visible' === running.session.visibilityState
			? running
			: null;

	/** Put the board where the last hit was, and hold it there by an anchor where the device offers one. */
	const place = (): void => {
		const now = seen();
		if ( ! now?.hit ) {
			return;
		}
		if ( now.dragged ) {
			now.dragged = false;
			return;
		}
		now.holder.position.setFromMatrixPosition( now.reticle.matrix );
		now.holder.visible = true;
		now.anchor?.delete();
		now.anchor = null;
		const placing = {};
		now.placing = placing;
		now.hit.createAnchor?.().then(
			( anchor ) => {
				if ( running !== now || placing !== now.placing ) {
					anchor.delete();
					return;
				}
				now.anchor = anchor;
			},
			() => {
				// Refused: the board stays where it was put.
			}
		);
		needs.said( 'placed' );
	};

	/**
	 * Turn the board about its upright.
	 *
	 * @param by How far, in radians.
	 */
	const turned = ( by: number ): void => {
		const now = seen();
		if ( now ) {
			now.holder.rotation.y += by;
		}
	};

	// The overlay's own controls are the page's: a tap on one is no tap on the floor.
	on( overlay, 'beforexrselect', ( event ) => {
		if ( ( event.target as Element ).closest( 'button' ) ) {
			event.preventDefault();
		}
	} );
	on< PointerEvent >( overlay, 'pointerdown', ( event ) => {
		const now = seen();
		if ( now ) {
			now.drag = { from: event.clientX, over: false };
			now.dragged = false;
		}
	} );
	on< PointerEvent >( overlay, 'pointermove', ( event ) => {
		const drag = seen()?.drag;
		if ( ! drag ) {
			return;
		}
		const by = event.clientX - drag.from;
		if ( ! drag.over && Math.abs( by ) < SLOP ) {
			return;
		}
		drag.over = true;
		drag.from = event.clientX;
		running!.dragged = true;
		turned( -by * DRAG );
	} );
	for ( const ended of [ 'pointerup', 'pointercancel' ] ) {
		on( overlay, ended, () => {
			if ( running ) {
				running.drag = null;
			}
		} );
	}
	on( renderer.domElement, 'webglcontextlost', () => {
		void running?.session.end().catch( () => undefined );
	} );

	/**
	 * End a session that can't go on, and say it failed.
	 *
	 * @param session The session.
	 * @param why     Why.
	 */
	const refused = ( session: XRSession, why: unknown ): void => {
		void session.end().catch( () => undefined );
		needs.failed( why );
	};

	/**
	 * A session was granted: set it up on the lent renderer.
	 *
	 * @param session The session.
	 */
	const begin = async ( session: XRSession ): Promise< void > => {
		asking = false;
		if ( closed ) {
			void session.end().catch( () => undefined );
			return;
		}
		if ( ! session.domOverlayState ) {
			refused( session, new Error( 'cbuild-ar-overlay' ) );
			return;
		}
		const board = needs.board();
		if ( ! board ) {
			refused( session, new Error( 'cbuild-ar-board' ) );
			return;
		}
		const made = exportRoot( board );
		const holder = new Group();
		holder.visible = false;
		holder.add( made.root );
		const reticle = ring();
		const sun = new DirectionalLight( 0xffffff, 1.5 );
		sun.position.set( 0.5, 2, 1 );
		const scene = new Scene();
		scene.add(
			new HemisphereLight( 0xffffff, 0x666666, 2 ),
			sun,
			reticle,
			holder
		);
		const camera = new PerspectiveCamera();
		const now: Running = {
			session,
			reticle,
			holder,
			hit: null,
			anchor: null,
			placing: {},
			drag: null,
			dragged: false,
		};
		const back = needs.lend();
		running = now;
		renderer.xr.enabled = true;
		renderer.xr.setReferenceSpaceType( 'local' );
		// Three listens for the end as it is given the session, so it restores the canvas before the stage sizes it
		// again. The session is dropped on its end, and its listeners with it.
		const set = renderer.xr.setSession( session );
		session.addEventListener( 'end', () => {
			running = null;
			renderer.setAnimationLoop( null );
			renderer.xr.enabled = false;
			now.anchor?.delete();
			made.dispose();
			reticle.geometry.dispose();
			reticle.material.dispose();
			back();
			needs.said( null );
			needs.ended();
		} );
		let source: XRHitTestSource | undefined;
		try {
			await set;
			const viewer = await session.requestReferenceSpace( 'viewer' );
			source = await session.requestHitTestSource?.( { space: viewer } );
			if ( ! source ) {
				throw new Error( 'cbuild-ar-hit-test' );
			}
		} catch ( why ) {
			if ( running === now ) {
				refused( session, why );
			}
			return;
		}
		const found = source;
		if ( running !== now ) {
			found.cancel();
			return;
		}
		session.addEventListener( 'end', () => found.cancel() );
		session.addEventListener( 'select', place );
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
			// A hit is read only while the session is seen: placement waits otherwise (D-906).
			const floor = renderer.xr.getReferenceSpace();
			const hit =
				floor && seen() ? frame.getHitTestResults( found )[ 0 ] : null;
			const pose = floor && hit?.getPose( floor );
			now.hit = pose ? ( hit as XRHitTestResult ) : null;
			reticle.visible = !! pose;
			if ( pose ) {
				reticle.matrix.fromArray( pose.transform.matrix );
			}
			const held =
				floor && now.anchor
					? frame.getPose( now.anchor.anchorSpace, floor )
					: null;
			if ( held ) {
				holder.position.setFromMatrixPosition(
					new Matrix4().fromArray( held.transform.matrix )
				);
			}
			renderer.render( scene, camera );
		} );
		needs.opened();
	};

	const tell = (): void => {
		const board = needs.board();
		needs.ready( board ? missing( board ) : [] );
	};
	tell();

	return {
		changed() {
			if ( ! closed ) {
				tell();
			}
		},
		press() {
			if ( closed || asking || running ) {
				return false;
			}
			let request: Promise< XRSession >;
			try {
				// Asked at once, inside the press: the browser grants an immersive session only with the shopper's
				// activation (D-906).
				request = needs.xr.requestSession( 'immersive-ar', {
					requiredFeatures: [ 'hit-test', 'dom-overlay' ],
					optionalFeatures: [ 'anchors' ],
					domOverlay: { root: overlay },
				} );
			} catch ( why ) {
				needs.failed( why );
				return false;
			}
			asking = true;
			request.then( begin, async ( why: unknown ) => {
				const shoppers =
					! closed && ( await declined( why, needs.permissions ) );
				asking = false;
				if ( closed ) {
					return;
				}
				if ( shoppers ) {
					needs.denied();
				} else {
					needs.failed( why );
				}
			} );
			return true;
		},
		turn( by ) {
			// The 3D view's own step, 15°, so the two can't drift (the options audit's X5, D-907).
			turned( by * KEYS.turn );
		},
		exit() {
			void running?.session.end().catch( () => undefined );
		},
		close() {
			closed = true;
			stop.abort();
			void running?.session.end().catch( () => undefined );
		},
	};
}
