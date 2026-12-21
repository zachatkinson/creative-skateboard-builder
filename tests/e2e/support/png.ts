/**
 * Images made in the test, for what the fixtures can't be.
 */
import { crc32, deflateSync } from 'node:zlib';

/**
 * A plain RGB PNG of the size given, made here: the fixtures are too small to print on a deck, which the cart refuses.
 *
 * @param width  Its width in pixels.
 * @param height Its height in pixels.
 */
export const png = ( width: number, height: number ): Buffer => {
	const chunk = ( type: string, data: Buffer ): Buffer => {
		const length = Buffer.alloc( 4 );
		length.writeUInt32BE( data.length );
		const sum = Buffer.alloc( 4 );
		sum.writeUInt32BE(
			crc32( Buffer.concat( [ Buffer.from( type ), data ] ) )
		);
		return Buffer.concat( [ length, Buffer.from( type ), data, sum ] );
	};
	const header = Buffer.alloc( 13 );
	header.writeUInt32BE( width, 0 );
	header.writeUInt32BE( height, 4 );
	header[ 8 ] = 8;
	header[ 9 ] = 2;
	const row = Buffer.alloc( 1 + width * 3 );
	for ( let x = 0; x < width; x++ ) {
		row.set( [ 30, 90, 200 ], 1 + x * 3 );
	}
	return Buffer.concat( [
		Buffer.from( [ 137, 80, 78, 71, 13, 10, 26, 10 ] ),
		chunk( 'IHDR', header ),
		chunk(
			'IDAT',
			deflateSync( Buffer.concat( Array( height ).fill( row ) ) )
		),
		chunk( 'IEND', Buffer.alloc( 0 ) ),
	] );
};
