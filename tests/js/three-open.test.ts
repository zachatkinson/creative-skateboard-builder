/**
 * The 3D view's chunk opening on a renderer (1.4.0, #139), with three's WebGL renderer, lighting and loader as doubles,
 * since jsdom has no WebGL: the renderer on the server's canvas, the room's lighting through PMREM, the shop's own
 * textures alone, and the probe only where a browser test turns it on.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { NeutralToneMapping, SRGBColorSpace, Texture } from 'three';
import { scene } from './support/scene';
import { COLOURS } from '../../assets/src/builder/three/materials';
import { putBack } from './support/put-back';

const made = vi.hoisted( () => ( {
	renderers: [] as Record< string, unknown >[],
	generators: [] as {
		target: { dispose: ReturnType< typeof vi.fn > };
		fromScene: ReturnType< typeof vi.fn >;
		dispose: ReturnType< typeof vi.fn >;
	}[],
	loads: [] as [ string, ( image?: HTMLImageElement ) => void ][],
	refusals: [] as ( () => void )[],
	crossOrigins: [] as string[],
	parallel: false,
	textures: [] as Texture[],
	ratios: [] as number[],
	rooms: 0,
} ) );

vi.mock( 'three', async ( original ) => {
	const three = await original< typeof import( 'three' ) >();
	class WebGLRenderer {
		domElement: HTMLCanvasElement;
		outputColorSpace = '';
		toneMapping = 0;
		// F48 (D-593): whether this browser compiles shaders in parallel, as a test sets it.
		extensions = {
			has: ( name: string ) =>
				'KHR_parallel_shader_compile' === name && made.parallel,
		};
		compileAsync = vi.fn( () => Promise.resolve() );
		info = {
			render: { frame: 0 },
			memory: { geometries: 0, textures: 0 },
		};
		options: unknown;
		constructor( options: { canvas: HTMLCanvasElement } ) {
			this.domElement = options.canvas;
			this.options = options;
			made.renderers.push( this as unknown as Record< string, unknown > );
		}
		render() {
			this.info.render.frame++;
		}
		setPixelRatio( ratio: number ) {
			made.ratios.push( ratio );
		}
		setSize() {}
		cleared: [ unknown, number ] | undefined;
		setClearColor( color: unknown, alpha: number ) {
			this.cleared = [ color, alpha ];
		}
		dispose = vi.fn();
	}
	class PMREMGenerator {
		target = { texture: new three.Texture(), dispose: vi.fn() };
		fromScene = vi.fn( () => this.target );
		dispose = vi.fn();
		constructor() {
			made.generators.push( this );
		}
	}
	// The view loads each image itself and draws it over its part's colour (F46, D-588); a load is kept with the
	// call that hands it an image, and each texture the view makes is kept.
	class ImageLoader {
		crossOrigin = 'anonymous';
		setCrossOrigin( value: string ) {
			this.crossOrigin = value;
			return this;
		}
		load(
			url: string,
			done: ( image: HTMLImageElement ) => void,
			_progress?: unknown,
			refused?: ( why: unknown ) => void
		) {
			made.crossOrigins.push( this.crossOrigin );
			made.loads.push( [
				url,
				( image = document.createElement( 'img' ) ) => done( image ),
			] );
			made.refusals.push( () => refused?.( new Event( 'error' ) ) );
		}
	}
	class Kept extends three.Texture {
		constructor() {
			super();
			made.textures.push( this as unknown as Texture );
		}
	}
	return {
		...three,
		WebGLRenderer,
		PMREMGenerator,
		ImageLoader,
		Texture: Kept,
	};
} );

vi.mock( 'three/addons/environments/RoomEnvironment.js', async () => {
	const three = await import( 'three' );
	return {
		RoomEnvironment: class extends three.Scene {
			constructor() {
				super();
				made.rooms++;
			}
			override dispose() {
				made.rooms--;
			}
		},
	};
} );

const three = await import( '../../assets/src/builder/three/index' );
const { tricks: TRICKS } = three;

/** Each view a test opens, closed after it, passed or not (TJS-29); closing one twice does nothing. */
const views: ReturnType< typeof three.open >[] = [];

/**
 * The view opened, as the module opens it, and kept to be closed after the test.
 *
 * @param opening What it opens on.
 */
const open: typeof three.open = ( opening ) => {
	const view = three.open( opening );
	views.push( view );
	return view;
};
const { images } = await import( '../../assets/src/builder/three/images' );
const { UNSTAGED } = await import( '../../assets/src/builder/picture' );

beforeEach( () => {
	// jsdom draws no WebGL: the context a canvas gives the renderer stands in for the browser's (D-2260).
	vi.spyOn( HTMLCanvasElement.prototype, 'getContext' ).mockImplementation(
		( kind: string ) =>
			'webgl2' === kind ? ( GL as unknown as RenderingContext ) : null
	);
	made.renderers.length = 0;
	made.generators.length = 0;
	made.loads.length = 0;
	made.refusals.length = 0;
	made.crossOrigins.length = 0;
	made.parallel = false;
	made.textures.length = 0;
	made.ratios.length = 0;
	made.rooms = 0;
	vi.useFakeTimers( {
		toFake: [
			'requestAnimationFrame',
			'cancelAnimationFrame',
			'setTimeout',
			'clearTimeout',
			'performance',
		],
	} );
} );

afterEach( () => {
	views.splice( 0 ).forEach( ( view ) => view?.close() );
	vi.useRealTimers();
	document.documentElement.removeAttribute( 'data-cbuild-probe' );
	delete ( window as Window & { cbuildProbe?: unknown } ).cbuildProbe;
	Reflect.deleteProperty( window.navigator, 'deviceMemory' );
	// The canvases a test put on the page go with it (ALL-L5-6).
	document.body.innerHTML = '';
} );

/** The WebGL 2 context the canvas gives, a stand-in. */
const GL = { kind: 'webgl2' };

/**
 * The view opened on a canvas of its own.
 */
function opened() {
	const canvas = document.createElement( 'canvas' );
	document.body.append( canvas );
	const failed = vi.fn();
	const view = open( { canvas, reduced: () => false, failed } );
	return { canvas, failed, view };
}

/**
 * The view opened on a canvas of its own, telling this of each change (ALL-L-1).
 *
 * @param changed What the view tells of a change.
 */
function watched( changed: () => void ): ReturnType< typeof open > {
	const canvas = document.createElement( 'canvas' );
	document.body.append( canvas );
	return open( {
		canvas,
		reduced: () => false,
		failed: vi.fn(),
		changed,
	} );
}

/**
 * Show a build whose deck carries the shopper's graphic underneath (ALL-L-1).
 *
 * @param view The open view.
 */
function withGraphic( view: ReturnType< typeof open > ): void {
	const textured = scene();
	textured.deck.texture = { top: null, bottom: '/graphic.png' };
	view.show( textured, false );
}

/**
 * The first frames drawn, then the room's lighting and the frame it asks for: the stage at rest, and its frames so far.
 */
function atRest(): {
	renderer: { info: { render: { frame: number } } };
	frames: number;
} {
	const [ renderer ] = made.renderers as unknown as {
		info: { render: { frame: number } };
	}[];
	for ( let one = 0; one < 5; one++ ) {
		vi.advanceTimersToNextFrame();
		vi.advanceTimersByTime( 50 );
	}
	return { renderer: renderer!, frames: renderer!.info.render.frame };
}

describe( 'open', () => {
	// The 1.9.0 audit's TEST-2 (D-2260): no WebGL 2 context, no renderer, so three logs no error of its own.
	it( 'asks the canvas for WebGL 2 first, and makes no renderer where it gives none', () => {
		const canvas = document.createElement( 'canvas' );
		const asked = vi
			.spyOn( canvas, 'getContext' )
			.mockImplementation( () => null );
		expect( () =>
			open( { canvas, reduced: () => false, failed: vi.fn() } )
		).toThrow( 'This browser cannot draw WebGL 2.' );
		expect( asked ).toHaveBeenCalledWith( 'webgl2', {
			antialias: true,
			alpha: true,
			powerPreference: 'low-power',
		} );
		expect( made.renderers ).toHaveLength( 0 );
	} );

	// The 1.14.0 rotation's ROT-F-603: a stage that threw kept its renderer, and was reported as no WebGL 2.
	it( 'gives the renderer back where the stage cannot be set up, and names it an error that may pass', () => {
		const canvas = document.createElement( 'canvas' );
		const broken = new Error( 'a listener' );
		vi.spyOn( canvas, 'addEventListener' ).mockImplementation( () => {
			throw broken;
		} );
		let thrown: unknown;
		try {
			open( { canvas, reduced: () => false, failed: vi.fn() } );
		} catch ( error ) {
			thrown = error;
		}
		expect( thrown ).toMatchObject( {
			name: UNSTAGED,
			message: 'The 3D view could not be set up.',
			cause: broken,
		} );
		const [ renderer ] = made.renderers as unknown as {
			dispose: () => void;
		}[];
		expect( renderer!.dispose ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'draws on the server’s canvas with a WebGL 2 renderer in sRGB', () => {
		const { canvas, view } = opened();
		const [ renderer ] = made.renderers;
		// AR's WebXR session draws with the same renderer, which the view lends it (D-906).
		expect( ( view as typeof view & { gl?: unknown } ).gl ).toBe(
			renderer
		);
		expect( renderer!.options ).toEqual( {
			canvas,
			context: GL,
			antialias: true,
			alpha: true,
			powerPreference: 'low-power',
		} );
		expect( renderer!.outputColorSpace ).toBe( SRGBColorSpace );
		expect( renderer!.toneMapping ).toBe( NeutralToneMapping );
	} );

	it( 'clears to nothing, so the frame’s ground shows through the canvas', () => {
		opened();
		const [ renderer ] = made.renderers;
		expect( renderer!.cleared ).toEqual( [ 0x000000, 0 ] );
	} );

	it( 'lights the room through PMREM after the first frame, gives the generator back at once and the map on close', () => {
		const { view } = opened();
		view.show( scene(), false );
		vi.advanceTimersToNextFrame();
		expect( made.generators ).toHaveLength( 0 );
		vi.advanceTimersByTime( 1 );
		const [ generator ] = made.generators;
		expect( generator!.fromScene ).toHaveBeenCalledWith(
			expect.any( Object ),
			0.04
		);
		expect( made.rooms ).toBe( 0 );
		// The generator's own cube target goes once the map is made, not at close (ROT-F-601).
		expect( generator!.dispose ).toHaveBeenCalled();
		expect( generator!.target.dispose ).not.toHaveBeenCalled();
		view.close();
		// The lit room's render target, which holds its own GPU memory, at close (#176).
		expect( generator!.target.dispose ).toHaveBeenCalled();
	} );

	it( 'loads the shop’s textures, another host’s anonymously, and draws once each arrives', () => {
		const { view } = opened();
		const textured = scene();
		textured.deck.texture = {
			top: 'https://cdn.example/top.png',
			bottom: window.location.origin + '/graphic.png',
		};
		view.show( textured, false );
		expect( made.loads.map( ( [ url ] ) => url ) ).toEqual( [
			'https://cdn.example/top.png',
			window.location.origin + '/graphic.png',
		] );
		// F54 (D-592): each as a CORS request with no credentials, which the shop's own passes; three's loader and HTML
		// took the empty value the shop's own was given as the same (ALL-H-10, D-3347).
		expect( made.crossOrigins ).toEqual( [ 'anonymous', 'anonymous' ] );
		vi.advanceTimersToNextFrame();
		const [ renderer ] = made.renderers as unknown as {
			info: { render: { frame: number } };
		}[];
		expect( renderer!.info.render.frame ).toBe( 1 );
		made.loads[ 0 ]![ 1 ]();
		vi.advanceTimersToNextFrame();
		expect( renderer!.info.render.frame ).toBe( 2 );
	} );

	// F2 (D-1852): an image that fails is marked refused, so AR's export waits for it no longer, and the view is told
	// of a change, so Quick Look makes the model it waited to make.
	it( 'marks an image that fails as refused and tells the view of a change, and draws nothing', () => {
		const changed = vi.fn();
		const view = watched( changed );
		withGraphic( view );
		changed.mockClear();
		const [ texture ] = made.textures;
		expect( texture!.userData.refused ).toBeUndefined();
		made.refusals[ 0 ]!();
		expect( texture!.userData.refused ).toBe( true );
		expect( changed ).toHaveBeenCalledOnce();
		view.close();
	} );

	// The 1.14.0 rotation's ROT-F-602: an image that arrives after its part was replaced, by a second pick within one
	// load, was put on the group already given back, and told the view of a change, so AR's Quick Look made its model
	// again (D-1852's "one export a pick"). It is put on nothing, and nothing is drawn or told.
	it( 'puts an image that arrives after its part was replaced on nothing, and tells no change', () => {
		const changed = vi.fn();
		const view = watched( changed );
		withGraphic( view );
		view.show( scene(), false );
		const { renderer, frames } = atRest();
		changed.mockClear();
		made.loads[ 0 ]![ 1 ]();
		vi.advanceTimersToNextFrame();
		expect( changed ).not.toHaveBeenCalled();
		expect( renderer.info.render.frame ).toBe( frames );
		view.close();
	} );

	// And one refused after its part was replaced is waited for by no export: it tells no change either.
	it( 'tells no change when an image fails after its part was replaced', () => {
		const changed = vi.fn();
		const view = watched( changed );
		withGraphic( view );
		view.show( scene(), false );
		changed.mockClear();
		made.refusals[ 0 ]!();
		expect( changed ).not.toHaveBeenCalled();
		view.close();
	} );

	// CI's StrykerJS at 351b76ea left `assembly.ts:94`'s closed check alive: the test above refuses the image a second
	// time after the close, and the loader has already let go of its waiting textures, so the view is never asked.
	// Here the view closes before the image's first refusal.
	it( 'tells a closed view of no change when an image it asked for fails', () => {
		const changed = vi.fn();
		const view = watched( changed );
		withGraphic( view );
		view.close();
		changed.mockClear();
		made.refusals[ 0 ]!();
		expect( made.textures[ 0 ]!.userData.refused ).toBe( true );
		expect( changed ).not.toHaveBeenCalled();
	} );

	// TEST-2 (the 1.8.0 release audit): a view opened with no change to tell of, as the builder's own is before AR, is
	// told of none when an image fails, and nothing throws.
	it( 'marks an image that fails as refused where the view has no change to tell of', () => {
		const canvas = document.createElement( 'canvas' );
		document.body.append( canvas );
		const view = open( { canvas, reduced: () => false, failed: vi.fn() } );
		withGraphic( view );
		expect( () => made.refusals[ 0 ]!() ).not.toThrow();
		expect( made.textures[ 0 ]!.userData.refused ).toBe( true );
		view.close();
	} );

	// TEST-2: an image asked for with nothing to tell of its refusal is still marked, and nothing throws.
	it( 'marks a refused image where no one asked to be told', () => {
		const arrived = vi.fn();
		const texture = images( window, () => null )(
			'/graphic.png',
			arrived,
			'#fff'
		);
		expect( () => made.refusals.at( -1 )!() ).not.toThrow();
		expect( texture!.userData.refused ).toBe( true );
		expect( arrived ).not.toHaveBeenCalled();
	} );

	it( 'gives a texture its colour space and a sharper angle', () => {
		const { view } = opened();
		withGraphic( view );
		const [ texture ] = made.textures;
		expect( texture!.colorSpace ).toBe( SRGBColorSpace );
		expect( texture!.anisotropy ).toBe( 4 );
	} );

	// F48 (D-593): the first frame waits for three's compileAsync only where shaders compile in parallel.
	it( 'compiles the shaders off the main thread only where the browser can', async () => {
		const textured = scene();
		opened().view.show( textured, false );
		const [ serial ] = made.renderers as unknown as {
			compileAsync: ReturnType< typeof vi.fn >;
			info: { render: { frame: number } };
		}[];
		vi.advanceTimersToNextFrame();
		expect( serial!.compileAsync ).not.toHaveBeenCalled();
		expect( serial!.info.render.frame ).toBe( 1 );
		made.parallel = true;
		opened().view.show( textured, false );
		const parallel = made.renderers.at( -1 ) as unknown as {
			compileAsync: ReturnType< typeof vi.fn >;
			info: { render: { frame: number } };
		};
		expect( parallel.compileAsync ).toHaveBeenCalledTimes( 1 );
		await Promise.resolve();
		vi.advanceTimersToNextFrame();
		expect( parallel.info.render.frame ).toBe( 1 );
	} );

	it( 'caps the pixel ratio on a device with little memory', () => {
		putBack( window, 'devicePixelRatio' );
		Object.defineProperty( window, 'devicePixelRatio', {
			configurable: true,
			value: 3,
		} );
		opened();
		expect( made.ratios.at( -1 ) ).toBe( 2 );
		Object.defineProperty( window.navigator, 'deviceMemory', {
			configurable: true,
			value: 2,
		} );
		opened();
		expect( made.ratios.at( -1 ) ).toBe( 1.5 );
	} );

	// The options audit's T2 (D-660): the place the store names is the stage's first.
	it( 'opens the stage on the place the store names, and on the build’s where it names none', () => {
		document.documentElement.setAttribute( 'data-cbuild-probe', '' );
		const camera = ( opens?: 'top' ) => {
			const canvas = document.createElement( 'canvas' );
			document.body.append( canvas );
			const view = open( {
				canvas,
				reduced: () => false,
				failed: vi.fn(),
				...( opens ? { opens } : {} ),
			} ) as ReturnType< typeof open > & {
				probe: () => { camera: number[] };
			};
			view.show( scene(), false );
			return view.probe().camera;
		};
		const [ x, y, z, tx, ty, tz ] = camera( 'top' );
		expect( Math.abs( x! - tx! ) ).toBeLessThan( 1 );
		expect( Math.abs( z! - tz! ) ).toBeLessThan( 1 );
		expect( y! ).toBeGreaterThan( ty! );
		expect( camera()[ 1 ]! ).toBeLessThan( 0 );
	} );

	it( 'sets the probe only where a browser test turns it on', () => {
		const { view } = opened();
		expect(
			( window as Window & { cbuildProbe?: unknown } ).cbuildProbe
		).toBeUndefined();
		document.documentElement.setAttribute( 'data-cbuild-probe', '' );
		const probed = opened();
		expect(
			( window as Window & { cbuildProbe?: unknown } ).cbuildProbe
		).toBe( probed.view );
		expect( probed.view ).not.toBe( view );
		// With the tricks, so a test can hold one at a moment.
		expect(
			(
				( window as Window & { cbuildProbe?: unknown } )
					.cbuildProbe as {
					tricks: Record< string, unknown >;
				}
			 ).tricks
		).toBe( TRICKS );
	} );
} );

describe( 'open, to the letter', () => {
	afterEach( () => {
		vi.restoreAllMocks();
	} );

	afterEach( () => {
		vi.unstubAllGlobals();
	} );

	/**
	 * A canvas off the page with a 2D pen, as jsdom has neither: what it was asked to draw, and the colours it says
	 * back. The sheets are OffscreenCanvas (S5-5).
	 */
	function pens() {
		const drawn: unknown[][] = [];
		const pen = ( kind: string ) => {
			if ( '2d' !== kind ) {
				return null;
			}
			let held = '#000000';
			return {
				get fillStyle() {
					return held;
				},
				set fillStyle( said: string ) {
					held = /^#[0-9a-f]{6}$/.test( said ) ? said : held;
					drawn.push( [ 'fillStyle', said ] );
				},
				fillRect: ( ...args: unknown[] ) =>
					drawn.push( [ 'fillRect', ...args ] ),
				drawImage: ( ...args: unknown[] ) =>
					drawn.push( [ 'drawImage', ...args ] ),
			};
		};
		vi.stubGlobal(
			'OffscreenCanvas',
			class {
				constructor(
					public width: number,
					public height: number
				) {}

				getContext( kind: string ) {
					return pen( kind );
				}
			}
		);
		return drawn;
	}

	// S5-5: the chunk makes no element; gate 14 reads it as it reads the rest of the builder.
	it( 'makes its sheets off the page with no element, for the maple and for each image', () => {
		pens();
		const canvas = document.createElement( 'canvas' );
		document.body.append( canvas );
		const make = vi.spyOn( document, 'createElement' );
		const view = open( { canvas, reduced: () => false, failed: vi.fn() } );
		withGraphic( view );
		const image = new Image( 4, 2 );
		made.loads[ 0 ]![ 1 ]( image );
		expect( make ).not.toHaveBeenCalled();
		expect( made.textures[ 0 ]!.image ).toBeInstanceOf( OffscreenCanvas );
	} );

	it( 'puts the image itself on its part, in the usual maple, where the browser has no OffscreenCanvas', () => {
		vi.stubGlobal( 'OffscreenCanvas', undefined );
		document.documentElement.setAttribute( 'data-cbuild-probe', '' );
		const { view } = opened();
		withGraphic( view );
		const image = new Image( 4, 2 );
		made.loads[ 0 ]![ 1 ]( image );
		expect( made.textures[ 0 ]!.image ).toBe( image );
		expect(
			( view as typeof view & { probe: () => { maple: string } } ).probe()
				.maple
		).toBe( COLOURS.maple );
	} );

	it( "draws each image that arrives over its part's colour, on a sheet of the image's own size", () => {
		const drawn = pens();
		const { view } = opened();
		withGraphic( view );
		const [ texture ] = made.textures;
		const before = texture!.version;
		const image = document.createElement( 'img' );
		Object.defineProperty( image, 'naturalWidth', { value: 128 } );
		Object.defineProperty( image, 'naturalHeight', { value: 64 } );
		image.width = 12;
		image.height = 6;
		drawn.length = 0;
		made.loads[ 0 ]![ 1 ]( image );
		const sheet = texture!.image as OffscreenCanvas;
		expect( sheet ).toBeInstanceOf( OffscreenCanvas );
		expect( [ sheet.width, sheet.height ] ).toEqual( [ 128, 64 ] );
		expect( drawn.slice( 1 ) ).toEqual( [
			[ 'fillRect', 0, 0, 128, 64 ],
			[ 'drawImage', image, 0, 0, 128, 64 ],
		] );
		expect( drawn[ 0 ]![ 0 ] ).toBe( 'fillStyle' );
		expect( texture!.version ).toBeGreaterThan( before );
	} );

	it( "sizes the sheet by an image's own width and height where it has no natural size", () => {
		pens();
		const { view } = opened();
		withGraphic( view );
		const image = document.createElement( 'img' );
		image.width = 12;
		image.height = 6;
		made.loads[ 0 ]![ 1 ]( image );
		const sheet = made.textures[ 0 ]!.image as OffscreenCanvas;
		expect( [ sheet.width, sheet.height ] ).toEqual( [ 12, 6 ] );
	} );

	it( 'puts the image itself on its part where no sheet can be drawn', () => {
		const { view } = opened();
		withGraphic( view );
		const image = document.createElement( 'img' );
		made.loads[ 0 ]![ 1 ]( image );
		expect( made.textures[ 0 ]!.image ).toBe( image );
	} );

	// A sheet the browser makes but gives no 2D pen for, as where its canvases have run out, is left unused.
	it( 'puts the image itself on its part where a sheet is made but has no pen to draw with', () => {
		vi.stubGlobal(
			'OffscreenCanvas',
			class {
				constructor(
					public width: number,
					public height: number
				) {}

				getContext() {
					return null;
				}
			}
		);
		const { view } = opened();
		withGraphic( view );
		const image = document.createElement( 'img' );
		made.loads[ 0 ]![ 1 ]( image );
		expect( made.textures[ 0 ]!.image ).toBe( image );
	} );

	it( 'draws again once an image arrives', () => {
		const { view } = opened();
		withGraphic( view );
		const { renderer, frames } = atRest();
		vi.advanceTimersToNextFrame();
		expect( renderer.info.render.frame ).toBe( frames );
		made.loads[ 0 ]![ 1 ]();
		vi.advanceTimersToNextFrame();
		expect( renderer.info.render.frame ).toBe( frames + 1 );
	} );

	it( 'loads nothing for an address that is not http or https', () => {
		const { view, failed } = opened();
		const textured = scene();
		textured.deck.texture = {
			top: 'data:image/png;base64,AA==',
			bottom: null,
		};
		expect( () => view.show( textured, false ) ).not.toThrow();
		expect( made.loads ).toEqual( [] );
		expect( failed ).not.toHaveBeenCalled();
	} );

	it( "reads the shop's maple from the canvas's --cbuild-maple, and the usual where it sets none", () => {
		pens();
		document.documentElement.setAttribute( 'data-cbuild-probe', '' );
		const probed = () => {
			const canvas = document.createElement( 'canvas' );
			document.body.append( canvas );
			return { canvas };
		};
		const one = probed();
		one.canvas.style.setProperty( '--cbuild-maple', '#102030' );
		const view = open( {
			canvas: one.canvas,
			reduced: () => false,
			failed: vi.fn(),
		} ) as ReturnType< typeof open > & { probe: () => { maple: string } };
		view.show( scene(), false );
		expect( view.probe().maple ).toBe( '#102030' );
		const plain = open( {
			canvas: probed().canvas,
			reduced: () => false,
			failed: vi.fn(),
		} ) as ReturnType< typeof open > & { probe: () => { maple: string } };
		plain.show( scene(), false );
		expect( plain.probe().maple ).toBe( COLOURS.maple );
	} );

	it( "opens on a canvas of a page with no window of its own, in the page's window", () => {
		const page = document.implementation.createHTMLDocument( '' );
		const canvas = page.createElement( 'canvas' );
		page.body.append( canvas );
		// The probe is set on the window the view draws in, so where it lands says which window that was.
		page.documentElement.setAttribute( 'data-cbuild-probe', '' );
		const probed = window as Window & { cbuildProbe?: unknown };
		delete probed.cbuildProbe;
		try {
			expect( () =>
				open( { canvas, reduced: () => false, failed: vi.fn() } )
			).not.toThrow();
			expect(
				probed.cbuildProbe,
				'the probe is on the script’s window, the page having none'
			).toBeDefined();
		} finally {
			delete probed.cbuildProbe;
		}
	} );
} );
