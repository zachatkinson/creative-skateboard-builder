import { afterEach, beforeEach, vi } from 'vitest';
import {
	BoxGeometry,
	Group,
	Matrix4,
	Mesh,
	MeshStandardMaterial,
	Vector3,
	type Object3D,
} from 'three';
import {
	webXr,
	type WebXrNeeds,
} from '../../../assets/src/builder/three/ar/webxr';

/**
 * A pose at a place on the floor, in metres, as a hit or an anchor gives it.
 * @param x
 * @param y
 * @param z
 */
export function pose( x: number, y: number, z: number ) {
	return {
		transform: {
			matrix: new Matrix4().makeTranslation( x, y, z ).toArray(),
		},
	};
}

/** The session the stub grants: an event target with the parts the module reads. */
export class Session extends EventTarget {
	visibilityState: 'visible' | 'visible-blurred' | 'hidden' = 'visible';
	domOverlayState: { type: string } | null = { type: 'screen' };
	ended = 0;
	source = { cancel: vi.fn() };
	hitTest = vi.fn( async () => this.source );
	space = vi.fn( async () => ( { viewer: true } ) );
	requestReferenceSpace = this.space;
	requestHitTestSource:
		( ( init: unknown ) => Promise< unknown > ) | undefined = this.hitTest;
	end = vi.fn( async () => {
		if ( 0 === this.ended++ ) {
			this.dispatchEvent( new Event( 'end' ) );
		}
	} );
	/**
	 * The page's visibility changes, as the system says.
	 * @param state
	 */
	show( state: Session[ 'visibilityState' ] ): void {
		this.visibilityState = state;
		this.dispatchEvent( new Event( 'visibilitychange' ) );
	}
	/** A tap on the floor, outside the overlay's controls. */
	tap(): void {
		this.dispatchEvent( new Event( 'select' ) );
	}
}

/** The renderer lent: three's WebGLRenderer's XR parts, recorded. */
export function lent() {
	const canvas = document.createElement( 'canvas' );
	const floor = { floor: true };
	const made = {
		domElement: canvas,
		loop: null as ( ( time: number, frame?: unknown ) => void ) | null,
		rendered: [] as Object3D[],
		ends: 0,
		xr: {
			enabled: false,
			setReferenceSpaceType: vi.fn(),
			setSession: vi.fn( async ( session: Session ) => {
				// Three listens for the end itself, before the module does.
				session.addEventListener( 'end', () => made.ends++ );
			} ),
			getReferenceSpace: vi.fn( () => floor ),
		},
		setAnimationLoop: vi.fn(
			( run: ( ( time: number, frame?: unknown ) => void ) | null ) => {
				made.loop = run;
			}
		),
		render: vi.fn( ( scene: Object3D ) => {
			made.rendered.push( scene );
		} ),
	};
	return { made, floor };
}

/**
 * A frame whose hit test finds the floor at a place, or nowhere, and whose anchors stand where the test says.
 * @param at
 * @param anchor
 * @param anchor.space
 * @param anchor.at
 */
export function frame(
	at: [ number, number, number ] | null,
	anchor?: { space: object; at: [ number, number, number ] | null }
) {
	const anchored = vi.fn( async () => ( {
		anchorSpace: anchor?.space,
		delete: vi.fn(),
	} ) );
	return {
		anchored,
		getHitTestResults: vi.fn( () =>
			at
				? [
						{
							getPose: () => pose( ...at ),
							...( anchor ? { createAnchor: anchored } : {} ),
						},
					]
				: []
		),
		getPose: vi.fn( () => ( anchor?.at ? pose( ...anchor.at ) : null ) ),
	};
}

/** The board the 3D view draws, in millimetres and z up, a deck whose graphic did not arrive. */
export function board(): Group {
	const made = new Group();
	made.name = 'board';
	const deck = new Group();
	deck.userData.slot = 'deck';
	const material = new MeshStandardMaterial();
	material.userData.texture = '/graphic.png';
	deck.add( new Mesh( new BoxGeometry( 800, 200, 10 ), material ) );
	made.add( deck );
	return made;
}

/** The server's overlay (templates/builder/three-ar.php): its controls and its live region. */
export function overlay(): HTMLElement {
	document.body.innerHTML = `<div class="cbuild-3d__ar-overlay" hidden>
		<p class="cbuild-3d__ar-live" role="status"></p>
		<button type="button" class="cbuild-3d__ar-turn">Turn left</button>
		<button type="button" class="cbuild-3d__ar-exit">Exit</button>
	</div>`;
	return document.querySelector( '.cbuild-3d__ar-overlay' ) as HTMLElement;
}

/** Let the promises run. */
export async function flush(): Promise< void > {
	for ( let i = 0; i < 10; i++ ) {
		await Promise.resolve();
	}
}

/**
 * A pointer event on the overlay, at a place across the page.
 * @param type
 * @param x
 * @param on
 */
export function pointer( type: string, x: number, on: Element ): void {
	const event = new MouseEvent( type, { bubbles: true, clientX: x } );
	on.dispatchEvent( event );
}

export let opened: ReturnType< typeof open > | undefined;

/**
 * Open WebXR's half with a stub system that grants, refuses or waits.
 * @param more
 */
export function open( more: Partial< WebXrNeeds > = {} ) {
	const root = overlay();
	const { made, floor } = lent();
	const session = new Session();
	let grant: ( given: Session ) => void = () => undefined;
	let refuse: ( why: unknown ) => void = () => undefined;
	const requestSession = vi.fn(
		() =>
			new Promise< Session >( ( resolve, reject ) => {
				grant = resolve;
				refuse = reject;
			} )
	);
	const back = vi.fn();
	const lend = vi.fn( () => back );
	const needs = {
		xr: { requestSession },
		overlay: root,
		renderer: made,
		board: vi.fn( (): Object3D | null => board() ),
		lend,
		ready: vi.fn(),
		opened: vi.fn(),
		said: vi.fn(),
		failed: vi.fn(),
		denied: vi.fn(),
		ended: vi.fn(),
		...more,
	};
	const xr = webXr( needs as unknown as WebXrNeeds );
	const made2 = {
		xr,
		needs,
		root,
		made,
		floor,
		session,
		requestSession,
		lend,
		back,
		grant: async ( given: Session = session ) => {
			grant( given );
			await flush();
		},
		refuse: async ( why: unknown ) => {
			refuse( why );
			await flush();
		},
		/**
		 * Draw a frame the session gives.
		 * @param given
		 */
		draw: async ( given: ReturnType< typeof frame > ) => {
			made.loop?.( 0, given );
			await flush();
		},
		/** The placed board's holder: the root's parent in the scene drawn last. */
		placed: () =>
			made.rendered.at( -1 )?.getObjectByName( 'cbuild-ar' )?.parent ??
			null,
	};
	opened = made2;
	return made2;
}

/**
 * Open, press and grant: a session running, its first frame not drawn.
 * @param more
 */
export async function running( more: Partial< WebXrNeeds > = {} ) {
	const made = open( more );
	made.xr.press();
	await made.grant();
	return made;
}

/**
 * Where the holder stands, in metres.
 * @param holder
 */
export function stands( holder: Object3D | null ): number[] {
	holder?.updateMatrixWorld( true );
	return new Vector3()
		.setFromMatrixPosition( holder!.matrixWorld )
		.toArray()
		.map( ( n ) => Math.round( n * 1000 ) / 1000 );
}

export function closeSession(): void {
	beforeEach( () => {
		document.body.innerHTML = '';
	} );

	afterEach( () => {
		opened?.xr.close();
		opened = undefined;
	} );
}
