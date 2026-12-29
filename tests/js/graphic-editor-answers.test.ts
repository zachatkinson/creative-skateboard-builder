/**
 * The editor's chunk (spec: The editor (A2)): properties of the graphics routes' answers, which the editor reads without a throw (M20 item 4, D-2120).
 */
import fc from 'fast-check';
import { describe, expect, it } from 'vitest';
import './support/nav-mock';
import type { State } from '../../assets/src/builder/shape';
import {
	UNSAVED,
	answer,
	art,
	editor,
	frame,
	remove,
	resetEditor,
	sent,
	state,
	upload,
} from './support/graphic-editor';

resetEditor();

/**
 * Properties of the routes' answers, as the editor reads them (M20 item 4, D-2120): whatever comes back, any status and
 * any body, the editor says words, keeps a graphic it can draw, and nothing escapes as a throw.
 */
describe( 'any answer from the graphics routes', () => {
	/** A body: JSON of any shape, the shapes the editor looks into with fields of any type, or any text. */
	const body = fc.oneof(
		fc.jsonValue().map( ( value ) => JSON.stringify( value ) ),
		fc
			.record(
				{
					token: fc.jsonValue(),
					// The plugin's codes, WordPress's and any value (#402, D-4078).
					code: fc.oneof(
						fc.constantFrom(
							'cbuild_graphic_type',
							'rest_no_route'
						),
						fc.jsonValue()
					),
					message: fc.jsonValue(),
					src: fc.jsonValue(),
					at: fc.jsonValue(),
					pixels: fc.jsonValue(),
					styles: fc.jsonValue(),
				},
				{ requiredKeys: [] }
			)
			.map( ( value ) => JSON.stringify( value ) ),
		// A graphic the editor can draw, whole or with fields of any type in place of its own: without it every
		// generated answer was one the editor refuses (ALL-R-6, D-2964).
		fc
			.record(
				{
					token: fc.jsonValue(),
					at: fc.jsonValue(),
					place: fc.jsonValue(),
					pixels: fc.jsonValue(),
					box: fc.jsonValue(),
					styles: fc.jsonValue(),
					guides: fc.jsonValue(),
					spoken: fc.jsonValue(),
				},
				{ requiredKeys: [] }
			)
			.map( ( over ) => JSON.stringify( { ...art(), ...over } ) ),
		fc.string()
	);
	// Any status a Response can carry with a body, the routes' own among them.
	const status = fc.oneof(
		fc.constantFrom( 200, 201, 400, 403, 404, 413, 429, 500 ),
		fc
			.integer( { min: 200, max: 599 } )
			.filter( ( code ) => ! [ 204, 205, 304 ].includes( code ) )
	);

	/**
	 * What the editor may say after an answer (D-4078, TJS-13): the view's own words, none, or the body's message
	 * where its code is the plugin's (`cbuild_`). Another's message, as WordPress's, never.
	 *
	 * @param said What the editor says.
	 * @param own  The view's own words, read before the answer.
	 * @param text The answer's body.
	 */
	function sayable( said: string, own: string[], text: string ): boolean {
		let read: unknown = null;
		try {
			read = JSON.parse( text );
		} catch {
			read = null;
		}
		const given = ( read ?? {} ) as { code?: unknown; message?: unknown };
		const plugins =
			'string' === typeof given.code &&
			given.code.startsWith( 'cbuild_' ) &&
			'string' === typeof given.message;
		return (
			'' === said ||
			own.includes( said ) ||
			( plugins && said === given.message )
		);
	}

	/**
	 * The view's own words, each string it holds.
	 *
	 * @param of The state.
	 */
	function ownWords( of: State ): string[] {
		return Object.values( editor( of ) ).filter(
			( value ): value is string => 'string' === typeof value
		);
	}

	/**
	 * Whether the editor's graphic is one it can draw: the fields a move and the picture read, of their types.
	 *
	 * @param of The state.
	 */
	function drawable( of: State ): boolean {
		const shown = editor( of ).art as unknown as ReturnType< typeof art >;
		return (
			'string' === typeof shown.src &&
			'string' === typeof shown.at &&
			'string' === typeof shown.box &&
			'number' === typeof shown.pixels?.width &&
			'number' === typeof shown.place?.x &&
			'string' === typeof shown.styles?.deck &&
			'string' === typeof shown.spoken &&
			'number' === typeof shown.guides?.bleed?.width &&
			'number' === typeof shown.guides?.cut?.width
		);
	}

	it( 'leaves a placement or a framing with words and a graphic to draw', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const shop = state();
				sent.mockResolvedValue(
					new Response( text, { status: code } )
				);
				const own = ownWords( shop );
				await frame( shop, 'fit' );
				expect( sayable( editor( shop ).said, own, text ) ).toBe(
					true
				);
				expect( drawable( shop ) ).toBe( true );
			} )
		);
	} );

	it( 'leaves an upload with words, and a token only where the server gave one', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const shop = state( false );
				const before = editor( shop ).art.token;
				sent.mockResolvedValueOnce(
					new Response( text, { status: code } )
				).mockResolvedValue( answer( 200, art() ) );
				document.body.innerHTML =
					'<form><input type="file" name="cbuild_graphic_file"></form>';
				const sentForm = document.querySelector(
					'form'
				) as HTMLFormElement;
				Object.defineProperty(
					sentForm.querySelector( 'input' ) as HTMLInputElement,
					'files',
					{ value: [ new File( [ 'x' ], 'a.png' ) ] }
				);
				const own = ownWords( shop );
				await upload( shop, sentForm );
				expect( sayable( editor( shop ).said, own, text ) ).toBe(
					true
				);
				expect( typeof editor( shop ).art.token ).toBe( 'string' );
				// A refusal leaves the token as it was.
				expect(
					code < 300 || editor( shop ).art.token === before
				).toBe( true );
				expect( shop.graphicSending ).toBe( false );
			} )
		);
	} );

	// Each field the editor draws from, of the wrong type or missing with what holds it, refuses the answer (D-2644).
	it( 'takes an answer as lost where any field it draws from is not of its type', async () => {
		const wrong: [ string, ( drawn: ReturnType< typeof art > ) => void ][] =
			[
				...( [ 'src', 'at', 'box', 'token', 'spoken' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						key,
						( drawn ) => {
							( drawn as Record< string, unknown > )[ key ] = 7;
						},
					]
				),
				...( [ 'deck', 'shape' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						`styles.${ key }`,
						( drawn ) => {
							( drawn.styles as Record< string, unknown > )[
								key
							] = 7;
						},
					]
				),
				...( [ 'x', 'y', 'width', 'height', 'turn' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						`place.${ key }`,
						( drawn ) => {
							( drawn.place as Record< string, unknown > )[
								key
							] = '7';
						},
					]
				),
				...( [ 'width', 'height' ] as const ).flatMap(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					][] => [
						[
							`pixels.${ key }`,
							( drawn ) => {
								( drawn.pixels as Record< string, unknown > )[
									key
								] = '7';
							},
						],
						[
							`guides.bleed.${ key }`,
							( drawn ) => {
								(
									drawn.guides.bleed as Record<
										string,
										unknown
									>
								 )[ key ] = '7';
							},
						],
					]
				),
				...( [ 'styles', 'place', 'pixels', 'guides' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						`${ key } missing`,
						( drawn ) => {
							delete (
								drawn as Partial< Record< string, unknown > >
							 )[ key ];
						},
					]
				),
				// The cut line's width, which a drag's and a pinch's floor reads (F2-2).
				[
					'guides.cut.width',
					( drawn ) => {
						(
							drawn.guides.cut as Record< string, unknown >
						 ).width = '7';
					},
				],
				[
					'guides.cut missing',
					( drawn ) => {
						delete (
							drawn.guides as Partial< Record< string, unknown > >
						 ).cut;
					},
				],
				[
					'guides.bleed missing',
					( drawn ) => {
						delete (
							drawn.guides as Partial< Record< string, unknown > >
						 ).bleed;
					},
				],
			];
		const refused: string[] = [];
		for ( const [ name, spoil ] of wrong ) {
			const shop = state();
			const before = editor( shop ).art;
			const drawn = art( '0,3175,215900,0' );
			spoil( drawn );
			sent.mockResolvedValue( answer( 200, drawn ) );
			await frame( shop, 'fit' );
			if (
				UNSAVED === editor( shop ).said &&
				before === editor( shop ).art
			) {
				refused.push( name );
			}
		}
		expect( refused ).toEqual( wrong.map( ( [ name ] ) => name ) );
		const said: string[] = [];
		for ( const text of [ 'null', '7', '"art"' ] ) {
			const shop = state();
			sent.mockResolvedValue( new Response( text, { status: 200 } ) );
			await frame( shop, 'fit' );
			said.push( editor( shop ).said );
		}
		expect( said ).toEqual( [ UNSAVED, UNSAVED, UNSAVED ] );
	} );

	it( 'leaves Remove graphic with words, the graphic kept where it was refused', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const shop = state();
				sent.mockResolvedValue(
					new Response( text, { status: code } )
				);
				const own = ownWords( shop );
				await remove( shop );
				expect( sayable( editor( shop ).said, own, text ) ).toBe(
					true
				);
				expect( editor( shop ).art.shown ).toBe( code >= 300 );
			} )
		);
	} );
} );
