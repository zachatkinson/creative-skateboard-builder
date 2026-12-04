/**
 * The server's words with their marks filled (the 1.6.0 audit's S6-7): each word put in as it is, in the order the
 * marks give.
 */
import { describe, expect, it } from 'vitest';
import { filled } from '../../assets/src/admin/form/filled';

describe( "the server's words, filled", () => {
	it( 'puts the words in for each mark, in turn or by its number', () => {
		expect( filled( 'Fix %s', 'Indy' ) ).toBe( 'Fix Indy' );
		expect( filled( '%s and %s', 'Deck', 'Trucks' ) ).toBe(
			'Deck and Trucks'
		);
		expect( filled( '%2$s, then %1$s, then %2$s', 'a', 'b' ) ).toBe(
			'b, then a, then b'
		);
		expect(
			filled( '%9$s', '1', '2', '3', '4', '5', '6', '7', '8', '9' )
		).toBe( '9' );
	} );

	it( 'puts each word in as it is, with no mark of its own read', () => {
		expect( filled( 'Fix %s', "$& $' $` $$ $1" ) ).toBe(
			"Fix $& $' $` $$ $1"
		);
		expect( filled( '%1$s to %2$s', '%2$s', 'x' ) ).toBe( '%2$s to x' );
		expect( filled( '%s to %s', '%s', 'x' ) ).toBe( '%s to x' );
	} );

	it( 'leaves a mark with no words for it, and anything else, as it is', () => {
		expect( filled( '%s and %s', 'Deck' ) ).toBe( 'Deck and %s' );
		expect( filled( '%3$s %0$s %d %1$d 100%', 'a' ) ).toBe(
			'%3$s %0$s %d %1$d 100%'
		);
		expect( filled( 'No marks', 'a' ) ).toBe( 'No marks' );
		expect( filled( 'a%sb' ) ).toBe( 'a%sb' );
	} );
} );
