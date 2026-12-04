<?php
/**
 * The unit suite's text shims, against WordPress's own functions.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Order\WorkshopWords;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\WordPressText;

/**
 * The 1.6.0 audit's S13-13: `tests/Support/wp-shims.php` answers `esc_html()`, `esc_attr()`, `wp_strip_all_tags()` and
 * `sanitize_text_field()` through `WordPressText`, and here each answer is WordPress's for the same text. The deck
 * width guide and the ticket's steps, which strip a filter's answer, are run once each on WordPress itself.
 */
final class TextShimsTest extends IntegrationTestCase {

	/**
	 * Text each function is given.
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function texts(): iterable {
		yield 'plain' => array( 'Deck: 8.25 in' );
		yield 'quotes and an ampersand' => array( 'Tom\'s "pro" & co' );
		yield 'an entity already written' => array( 'Grip &amp; bolts &lt;3' );
		yield 'markup' => array( '<b>Wax</b> the <a href="#">rails</a>' );
		yield 'a script and its body' => array( "<script>alert('x')</script>8.25″" );
		yield 'a style and its body' => array( '<style type="text/css">p { color: red }</style>Grip' );
		yield 'a lone less-than' => array( 'Under < 8 in' );
		yield 'a less-than at the end' => array( 'Under <' );
		yield 'white space' => array( "  Check\tevery\n\nbolt  " );
		yield 'percent-encoded octets' => array( 'Grip %20 tape %3c' );
		yield 'not UTF-8' => array( "Deck \xC3\x28" );
		yield 'empty' => array( '' );
	}

	/**
	 * @dataProvider texts
	 */
	public function test_esc_html_and_esc_attr_answer_as_wordpress( string $text ): void {
		self::assertSame( esc_html( $text ), WordPressText::escaped( $text ), 'esc_html' );
		self::assertSame( esc_attr( $text ), WordPressText::escaped( $text ), 'esc_attr' );
	}

	/**
	 * @dataProvider texts
	 */
	public function test_wp_strip_all_tags_answers_as_wordpress( string $text ): void {
		self::assertSame( wp_strip_all_tags( $text ), WordPressText::stripped( $text ) );
		self::assertSame( wp_strip_all_tags( $text, true ), WordPressText::stripped( $text, true ), 'with the breaks taken out' );
	}

	/**
	 * @dataProvider texts
	 */
	public function test_sanitize_text_field_answers_as_wordpress( string $text ): void {
		self::assertSame( sanitize_text_field( $text ), WordPressText::sanitized( $text ) );
	}

	public function test_the_width_guide_takes_a_scripts_body_out_of_a_filters_row(): void {
		$rows = static fn(): array => array(
			array(
				'shoe'  => '<script>alert(1)</script>EU 42',
				'width' => '<b>8.25″</b>',
			),
			array(
				'shoe'  => '<style>b { color: red }</style>',
				'width' => '8.5″',
			),
		);
		add_filter( 'cbuild_width_guide', $rows );
		self::assertSame(
			array(
				array(
					'shoe'  => 'EU 42',
					'width' => '8.25″',
				),
			),
			WidthGuide::rows( 77 ),
			'the script\'s body goes with it, and a row of a style alone is empty'
		);
	}

	public function test_the_tickets_steps_take_a_scripts_body_out_of_a_filters_step(): void {
		add_filter( 'cbuild_ticket_steps', static fn(): array => array( '<script>alert(1)</script>Wax the rails.', '<style>p {}</style>', 'Spin each wheel.' ) );
		self::assertSame( array( 'Wax the rails.', 'Spin each wheel.' ), WorkshopWords::steps( array( 'deck' => 103 ), true, 77, 1001 ) );
	}
}
