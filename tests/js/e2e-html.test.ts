// @vitest-environment node
import { describe, expect, it } from 'vitest';
import { editedId, without, words } from '../e2e/support/html';

describe( 'The browser tests read a page as text (D-3765, D-3786)', () => {
	it( 'takes every script out, whatever the case of its tags', () => {
		expect(
			without(
				'<p>a</p><script>x()</script><b>b</b><SCRIPT type="module">y()</SCRIPT>c',
				'script'
			)
		).toBe( '<p>a</p><b>b</b>c' );
	} );

	it( 'takes out a script whose start tag has attributes or closes itself', () => {
		expect(
			without(
				'1<script\nsrc="a.js"></script>2<script/></script>3',
				'script'
			)
		).toBe( '123' );
	} );

	it( 'keeps an element whose name only starts with the one taken out', () => {
		expect(
			without( '<scripts>kept</scripts><script>gone</script>', 'script' )
		).toBe( '<scripts>kept</scripts>' );
	} );

	it( 'leaves nothing after a script with no end tag', () => {
		expect( without( 'before<script>never closed', 'script' ) ).toBe(
			'before'
		);
	} );

	it( 'takes out a script that taking one out has joined', () => {
		expect(
			without( '<scr<script>x</script>ipt>alert(1)', 'script' )
		).toBe( '' );
		expect( without( 'a', 'script' ) ).toBe( 'a' );
	} );

	it( "reads a link's words with every tag left out", () => {
		expect( words( '<span class="a">Kit</span> <b>one</b>' ) ).toBe(
			'Kit one'
		);
		expect( words( 'no tags' ) ).toBe( 'no tags' );
		expect( words( 'cut <b' ) ).toBe( 'cut ' );
	} );

	it( "finds a product's ID by its row's link words, as before", () => {
		const list =
			'<a href="post.php?post=12&amp;action=edit"><strong>Other</strong></a>' +
			'<a class="row-title" href="post.php?post=34&amp;action=edit"><span>Deck &amp; wheels</span></a>';
		expect( editedId( list, 'Deck & wheels' ) ).toBe( 34 );
		expect( editedId( list, 'Missing' ) ).toBe( 0 );
	} );
} );
