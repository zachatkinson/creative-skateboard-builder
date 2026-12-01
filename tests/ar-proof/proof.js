// Device pass 1's page (docs/reviews/M16.md, D-915): a board at its real size in metres, standing on its wheels at
// y = 0, exported to USDZ for Quick Look and placed by WebXR's hit test on Android. Plain JavaScript, no build step.
import * as THREE from 'three';
import { USDZExporter } from 'three/addons/exporters/USDZExporter.js';

const $ = ( id ) => document.getElementById( id );
const say = ( id, text ) => ( $( id ).textContent = text );

// The usual sizes (D-905): a 32 by 8 inch deck, 7 plies of 1.6 mm, 54 mm wheels 35 mm wide, a 14.25 inch wheelbase.
const DECK = { length: 0.8128, width: 0.2032, thick: 0.0112 };
const WHEEL = { radius: 0.027, width: 0.035 };
const WHEELBASE = 0.362;
const AXLE = 0.2;
const DECK_BOTTOM = 0.083; // the deck's underside above the floor, through 54 mm wheels and a 53 mm truck.
const TURN = THREE.MathUtils.degToRad( 15 ); // the 3D view's KEYS.turn (X5).

// A canvas with its words, so orientation shows: NOSE and an arrow on the graphic, L and R on the wheel faces.
const canvas = ( width, height, draw ) => {
	const element = document.createElement( 'canvas' );
	element.width = width;
	element.height = height;
	draw( element.getContext( '2d' ), width, height );
	const texture = new THREE.CanvasTexture( element );
	texture.colorSpace = THREE.SRGBColorSpace;
	return texture;
};
const graphic = () =>
	canvas( 256, 1024, ( g, w, h ) => {
		const fill = g.createLinearGradient( 0, 0, 0, h );
		fill.addColorStop( 0, '#1d4ed8' );
		fill.addColorStop( 1, '#f97316' );
		g.fillStyle = fill;
		g.fillRect( 0, 0, w, h );
		g.fillStyle = '#fff';
		g.font = 'bold 72px system-ui, sans-serif';
		g.textAlign = 'center';
		g.fillText( 'NOSE', w / 2, 120 );
		g.beginPath();
		g.moveTo( w / 2, 160 );
		g.lineTo( w / 2 - 60, 280 );
		g.lineTo( w / 2 + 60, 280 );
		g.fill();
		g.fillText( 'TAIL', w / 2, h - 60 );
	} );
const face = ( letter ) =>
	canvas( 128, 128, ( g, w, h ) => {
		g.fillStyle = '#f5f5f4';
		g.fillRect( 0, 0, w, h );
		g.fillStyle = '#b91c1c';
		g.font = 'bold 96px system-ui, sans-serif';
		g.textAlign = 'center';
		g.textBaseline = 'middle';
		g.fillText( letter, w / 2, h / 2 );
	} );

// The board, its nose toward -z, the side a shopper sees first. `plain` leaves the graphic off, as a deck whose
// picture can't be read is exported (D-905).
const board = ( plain ) => {
	const root = new THREE.Group();
	root.name = 'board';
	const maple = new THREE.MeshStandardMaterial( {
		color: 0xd6b98c,
		roughness: 0.8,
	} );
	const grip = new THREE.MeshStandardMaterial( {
		color: 0x1c1917,
		roughness: 1,
	} );
	const under = plain
		? new THREE.MeshStandardMaterial( { color: 0x60a5fa, roughness: 0.7 } )
		: new THREE.MeshStandardMaterial( { map: graphic(), roughness: 0.7 } );
	// BoxGeometry's faces: +x, -x, +y (grip), -y (graphic), +z, -z.
	const deck = new THREE.Mesh(
		new THREE.BoxGeometry( DECK.width, DECK.thick, DECK.length ),
		[ maple, maple, grip, under, maple, maple ]
	);
	deck.name = 'deck';
	deck.position.y = DECK_BOTTOM + DECK.thick / 2;
	root.add( deck );
	const metal = new THREE.MeshStandardMaterial( {
		color: 0x9ca3af,
		metalness: 0.9,
		roughness: 0.35,
	} );
	const urethane = new THREE.MeshStandardMaterial( {
		color: 0xfafaf9,
		roughness: 0.6,
	} );
	for ( const end of [ -1, 1 ] ) {
		const z = ( end * WHEELBASE ) / 2;
		const hanger = new THREE.Mesh(
			new THREE.BoxGeometry( AXLE - 0.04, 0.03, 0.03 ),
			metal
		);
		hanger.position.set( 0, WHEEL.radius + 0.012, z );
		const base = new THREE.Mesh(
			new THREE.BoxGeometry(
				0.06,
				DECK_BOTTOM - WHEEL.radius - 0.02,
				0.07
			),
			metal
		);
		base.position.set( 0, ( DECK_BOTTOM + WHEEL.radius + 0.02 ) / 2, z );
		root.add( hanger, base );
		for ( const side of [ -1, 1 ] ) {
			// CylinderGeometry's groups: the side, then the top cap (+y), then the bottom cap (-y).
			const outer = new THREE.MeshStandardMaterial( {
				map: face( side < 0 ? 'L' : 'R' ),
				roughness: 0.6,
			} );
			const wheel = new THREE.Mesh(
				new THREE.CylinderGeometry(
					WHEEL.radius,
					WHEEL.radius,
					WHEEL.width,
					32
				),
				[ urethane, outer, urethane ]
			);
			wheel.rotation.z = ( -side * Math.PI ) / 2; // the top cap turned to face out on each side.
			wheel.position.set(
				( side * ( AXLE + WHEEL.width ) ) / 2,
				WHEEL.radius,
				z
			);
			root.add( wheel );
		}
	}
	return root;
};

// Longest task during an export, where the browser reports long tasks (Chrome); Safari has no such entry type.
let longest = null;
const timed =
	PerformanceObserver.supportedEntryTypes?.includes( 'longtask' ) ?? false;
if ( timed ) {
	new PerformanceObserver( ( list ) => {
		for ( const entry of list.getEntries() ) {
			longest = Math.max( longest ?? 0, entry.duration );
		}
	} ).observe( { type: 'longtask', buffered: false } );
}
const exporter = new USDZExporter();
const usdz = async ( plain ) => {
	const scene = new THREE.Scene();
	scene.add( board( plain ) );
	longest = null;
	const start = performance.now();
	const bytes = await exporter.parseAsync( scene, {
		quickLookCompatible: true,
		ar: {
			anchoring: { type: 'plane' },
			planeAnchoring: { alignment: 'horizontal' },
		},
	} );
	const time = performance.now() - start;
	const url = URL.createObjectURL(
		new Blob( [ bytes ], { type: 'model/vnd.usdz+zip' } )
	);
	say(
		'export-size',
		`${ ( bytes.byteLength / 1024 ).toFixed( 1 ) } KB${ plain ? ' (plain deck)' : '' }`
	);
	say( 'export-time', `${ time.toFixed( 0 ) } ms` );
	let task = 'not reported by this browser';
	if ( timed ) {
		task =
			longest === null
				? 'none over 50 ms'
				: `${ longest.toFixed( 0 ) } ms`;
	}
	say( 'export-task', task );
	// No pinch off its real size; the page's own address for Share.
	return `${ url }#allowsContentScaling=0&canonicalWebPageURL=${ encodeURIComponent( window.location.href ) }`;
};
const open = ( anchor, name ) => {
	say( 'export-press', `${ name } at ${ new Date().toLocaleTimeString() }` );
	$( anchor ).click();
};

// What the browser says.
say(
	'said-ar',
	String( document.createElement( 'a' ).relList.supports( 'ar' ) )
);
say( 'said-model', String( 'HTMLModelElement' in window ) );
say( 'said-agent', navigator.userAgent );
if ( navigator.xr ) {
	navigator.xr
		.isSessionSupported( 'immersive-ar' )
		.then( ( yes ) => say( 'said-xr', String( yes ) ) )
		.catch( ( error ) => say( 'said-xr', `refused: ${ error.message }` ) );
} else {
	say( 'said-xr', 'no navigator.xr' );
}

// Quick Look: the file made before the press, and in it.
const ready = await usdz( false );
const plainReady = await usdz( true );
for ( const id of [
	'ready-anchor',
	'model-hidden-anchor',
	'model-offscreen-anchor',
] ) {
	$( id ).href = ready;
}
$( 'plain-anchor' ).href = plainReady;
for ( const id of [ 'ready', 'plain', 'model-hidden', 'model-offscreen' ] ) {
	$( id ).disabled = false;
}
$( 'ready' ).addEventListener( 'click', () =>
	open( 'ready-anchor', 'USDZ ready, img anchor' )
);
$( 'plain' ).addEventListener( 'click', () =>
	open( 'plain-anchor', 'Plain deck' )
);
$( 'model-hidden' ).addEventListener( 'click', () =>
	open( 'model-hidden-anchor', 'model anchor, hidden' )
);
$( 'model-offscreen' ).addEventListener( 'click', () =>
	open( 'model-offscreen-anchor', 'model anchor, offscreen' )
);
$( 'press' ).addEventListener( 'click', async () => {
	$( 'press-anchor' ).href = await usdz( false );
	open( 'press-anchor', 'Export in the press, img anchor' );
} );

// WebXR: a hit test on the floor, a tap places the board, Turn and drag turn it, Exit and Back end the session.
const start = $( 'start' );
const overlay = $( 'overlay' );
const instruction = $( 'instruction' );
start.addEventListener( 'click', async () => {
	if ( ! navigator.xr ) {
		say( 'xr-said', 'This browser has no WebXR.' );
		return;
	}
	let session;
	try {
		session = await navigator.xr.requestSession( 'immersive-ar', {
			requiredFeatures: [ 'hit-test' ],
			optionalFeatures: [ 'dom-overlay' ],
			domOverlay: { root: overlay },
		} );
	} catch ( error ) {
		say( 'xr-said', `The session was refused: ${ error.message }` );
		return;
	}
	const renderer = new THREE.WebGLRenderer( {
		antialias: true,
		alpha: true,
	} );
	renderer.setPixelRatio( window.devicePixelRatio );
	renderer.setSize( window.innerWidth, window.innerHeight );
	renderer.xr.enabled = true;
	renderer.xr.setReferenceSpaceType( 'local' );
	document.body.append( renderer.domElement );
	const scene = new THREE.Scene();
	scene.add( new THREE.HemisphereLight( 0xffffff, 0x444444, 2.5 ) );
	const sun = new THREE.DirectionalLight( 0xffffff, 2 );
	sun.position.set( 0.5, 1, 0.25 );
	scene.add( sun );
	const reticle = new THREE.Mesh(
		new THREE.RingGeometry( 0.08, 0.1, 32 ).rotateX( -Math.PI / 2 ),
		new THREE.MeshBasicMaterial( { color: 0xffffff } )
	);
	reticle.matrixAutoUpdate = false;
	reticle.visible = false;
	scene.add( reticle );
	const placed = board( false );
	placed.visible = false;
	scene.add( placed );
	overlay.classList.add( 'on' );
	instruction.textContent = 'Move your phone slowly to find the floor.';
	await renderer.xr.setSession( session );

	const viewer = await session.requestReferenceSpace( 'viewer' );
	const source = await session.requestHitTestSource( { space: viewer } );
	let hidden = false;
	session.addEventListener( 'visibilitychange', () => {
		hidden = session.visibilityState !== 'visible';
	} );
	// A press on the overlay's controls is no tap on the floor.
	overlay.addEventListener( 'beforexrselect', ( event ) => {
		if ( event.target.closest( 'button' ) ) {
			event.preventDefault();
		}
	} );
	session.addEventListener( 'select', () => {
		if ( hidden || ! reticle.visible ) {
			return;
		}
		placed.position.setFromMatrixPosition( reticle.matrix );
		placed.visible = true;
		instruction.textContent =
			'Placed. Drag to turn it, or use Turn left and Turn right.';
	} );
	const turn = ( by ) => {
		if ( ! hidden ) {
			placed.rotation.y += by;
		}
	};
	const left = () => turn( TURN );
	const right = () => turn( -TURN );
	$( 'turn-left' ).addEventListener( 'click', left );
	$( 'turn-right' ).addEventListener( 'click', right );
	let dragFrom = null;
	const down = ( event ) => {
		if ( ! event.target.closest( 'button' ) ) {
			dragFrom = event.clientX;
		}
	};
	const move = ( event ) => {
		if ( dragFrom !== null && placed.visible ) {
			turn(
				( ( event.clientX - dragFrom ) / window.innerWidth ) * Math.PI
			);
			dragFrom = event.clientX;
		}
	};
	const up = () => ( dragFrom = null );
	overlay.addEventListener( 'pointerdown', down );
	overlay.addEventListener( 'pointermove', move );
	overlay.addEventListener( 'pointerup', up );
	const exit = () => session.end();
	$( 'exit' ).addEventListener( 'click', exit );
	session.addEventListener( 'end', () => {
		renderer.setAnimationLoop( null );
		source.cancel();
		renderer.domElement.remove();
		renderer.dispose();
		overlay.classList.remove( 'on' );
		for ( const [ id, handler ] of [
			[ 'turn-left', left ],
			[ 'turn-right', right ],
			[ 'exit', exit ],
		] ) {
			$( id ).removeEventListener( 'click', handler );
		}
		overlay.removeEventListener( 'pointerdown', down );
		overlay.removeEventListener( 'pointermove', move );
		overlay.removeEventListener( 'pointerup', up );
		say( 'xr-said', 'The session ended.' );
		start.focus();
	} );

	renderer.setAnimationLoop( ( time, frame ) => {
		if ( frame ) {
			const hits = frame.getHitTestResults( source );
			const pose =
				hits.length > 0
					? hits[ 0 ].getPose( renderer.xr.getReferenceSpace() )
					: null;
			reticle.visible = pose !== null && ! placed.visible;
			if ( pose ) {
				reticle.matrix.fromArray( pose.transform.matrix );
			}
		}
		renderer.render( scene, renderer.xr.getCamera() );
	} );
} );
