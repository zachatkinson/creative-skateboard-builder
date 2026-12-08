<?php
/**
 * The unit suite's text shims answer as WordPress does.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-13: `esc_html()`, `esc_attr()`, `wp_strip_all_tags()` and `sanitize_text_field()` in
 * `tests/Support/wp-shims.php` answer through `Tests\Support\WordPressText`, which the integration suite's
 * `TextShimsTest` holds to WordPress's own functions. `sanitize_title()`, `esc_url()`, `add_query_arg()` and
 * `wp_validate_redirect()` answer through `WordPressAddress` (the 1.9.0 audit's ALL-H4-8, D-2440); the answers below
 * are WordPress 7.1.5's own, run from its source.
 */
final class TextShimsTest extends TestCase {

	public function test_an_entity_already_written_is_not_written_again(): void {
		self::assertSame( 'Grip &amp; bolts &lt;3 &amp; co', esc_html( 'Grip &amp; bolts &lt;3 & co' ) );
		self::assertSame( 'Tom&#039;s &quot;pro&quot;', esc_attr( 'Tom\'s "pro"' ) );
		self::assertSame( '', esc_html( "Deck \xC3\x28" ), 'text that is not UTF-8 is nothing' );
	}

	public function test_a_scripts_and_a_styles_body_go_with_their_tags(): void {
		self::assertSame( '8.25″', wp_strip_all_tags( "<script>alert('x')</script>8.25″" ) );
		self::assertSame( 'Grip', wp_strip_all_tags( '<style>p { color: red }</style>Grip' ) );
	}

	public function test_a_text_field_keeps_a_lone_less_than_and_loses_its_octets(): void {
		self::assertSame( 'Under &lt; 8 in', sanitize_text_field( 'Under < 8 in' ) );
		self::assertSame( 'Grip tape', sanitize_text_field( 'Grip %20 tape %3c' ) );
		self::assertSame( 'Wax', sanitize_text_field( '<script>x</script>Wax' ) );
	}

	public function test_a_slug_loses_its_accents_and_keeps_what_wordpress_encodes(): void {
		self::assertSame( 'mes-creations', sanitize_title( 'Mes créations' ) );
		self::assertSame( 'ete-2026-deck_8-5', sanitize_title( 'Été 2026: Deck_8.5' ) );
		self::assertSame( 'grip-tape-pro-8-25%e2%80%b3', sanitize_title( 'Grip & Tape <b>Pro</b> 8.25″' ) );
		self::assertSame( 'plain-words', sanitize_title( '  Plain words  ' ) );
	}

	public function test_an_address_for_html_refuses_a_script_and_encodes_a_space(): void {
		self::assertSame( '', esc_url( 'javascript:alert(1)' ) );
		self::assertSame( 'http://shop.test/a%20b', esc_url( 'http://shop.test/a b' ) );
		self::assertSame( 'http://shop.test/a?b=1&#038;c=2', esc_url( 'http://shop.test/a?b=1&c=2' ) );
		self::assertSame( '/builder/?x=&#039;y&#039;&#038;z=1', esc_url( "/builder/?x='y'&z=1" ) );
	}

	public function test_an_argument_is_set_in_its_place_and_the_fragment_kept(): void {
		self::assertSame( 'http://shop.test/?b=2&a=1', add_query_arg( array( 'a' => '1' ), 'http://shop.test/?b=2' ) );
		self::assertSame( 'http://shop.test/p/?cbuild%5Bdeck%5D=3', add_query_arg( array( 'cbuild' => array( 'deck' => '3' ) ), 'http://shop.test/p/' ) );
		self::assertSame( 'http://shop.test/?a=1&b=5#f', add_query_arg( 'b', '5', 'http://shop.test/?a=1&b=2#f' ) );
	}

	public function test_a_redirect_stays_in_the_shop(): void {
		self::assertSame( '', wp_validate_redirect( '//evil.test/x' ) );
		self::assertSame( 'http://shop.test/x', wp_validate_redirect( '//shop.test/x' ) );
		self::assertSame( '/my-account/', wp_validate_redirect( '/my-account/' ) );
		self::assertSame( '', wp_validate_redirect( 'http://evil.test/' ) );
		self::assertSame( '/f', wp_validate_redirect( 'javascript:alert(1)', '/f' ) );
		self::assertSame( 'http://shop.test/x?y=1', wp_validate_redirect( 'http://shop.test/x?y=1' ) );
		self::assertSame( 'https://shop.test/kit/?q=Toms%20caf%C3%A9', wp_validate_redirect( "https://shop.test/kit/?q=Tom's café" ), 'a quote dropped, a space and UTF-8 encoded' );
	}
}
