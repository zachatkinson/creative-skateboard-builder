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
 * `TextShimsTest` holds to WordPress's own functions.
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
}
