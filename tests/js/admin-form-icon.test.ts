/**
 * The admin kit's one frame for its icons (assets/src/admin/form/icon.ts, the 1.12.0 release audit's DRY finding 17,
 * D-3730): the pencil and the two arrows are each their own paths in it. That the frame is written in no other
 * module is held in tests/Unit/OneTestHelperTest.php.
 */
import { describe, expect, it } from 'vitest';
import { icon } from '../../assets/src/admin/form/icon';

describe( 'the admin kit icon frame', () => {
	it( 'draws its paths in a 24 pixel outline hidden from a screen reader', () => {
		// Any drawn element will do as a path: an icon is one.
		const path = icon( [], { 'data-icon': 'inner' } );
		expect( icon( [ path ] ) ).toEqual( {
			type: 'svg',
			props: {
				xmlns: 'http://www.w3.org/2000/svg',
				viewBox: '0 0 24 24',
				width: 24,
				height: 24,
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: '1.5',
				'aria-hidden': true,
				focusable: false,
			},
			children: [ path ],
		} );
	} );

	it( 'carries what else the icon is named by', () => {
		const drawn = icon( [], { 'data-icon': 'arrow-up' } ) as {
			props: Record< string, unknown >;
		};
		expect( drawn.props[ 'data-icon' ] ).toBe( 'arrow-up' );
		expect( drawn.props.viewBox ).toBe( '0 0 24 24' );
	} );
} );
