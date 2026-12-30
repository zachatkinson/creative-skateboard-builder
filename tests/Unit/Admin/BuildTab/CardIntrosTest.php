<?php
/**
 * Each Build tab card's introduction.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\CardIntros;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureParser;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-A-9 (D-3317): each card's introduction is said beside its title, each its own.
 */
final class CardIntrosTest extends TestCase {

	public function test_each_card_has_its_own_introduction(): void {
		$cards  = array( Codes::SLOTS, Codes::RULES, Codes::PRESETS, Codes::ASSEMBLY, Codes::PICTURE, Codes::LAYOUT, Cards::GUIDE, Cards::WHEELS );
		$intros = array_map( CardIntros::of( ... ), $cards );
		self::assertSame( $intros, array_values( array_unique( $intros ) ) );
		self::assertStringStartsWith( 'The parts a build is made of,', $intros[0] );
		self::assertStringStartsWith( 'What the builder checks before it offers a part.', $intros[1] );
		self::assertStringStartsWith( 'Up to six builds', $intros[2] );
		self::assertStringStartsWith( 'What the shop charges', $intros[3] );
		self::assertStringStartsWith( 'How the picture of a build stacks its parts', $intros[4] );
		self::assertStringStartsWith( 'How the builder is laid out on a desktop', $intros[5] );
		self::assertStringStartsWith( 'Beside the widths of the deck step\'s question', $intros[6] );
		self::assertStringStartsWith( 'After the deck step\'s question, "Find a build for you"', $intros[7] );
	}

	/**
	 * I18N-1 (the 1.12.0 release audit, D-3742): the rules' example is a value the field takes. The parser reads only the
	 * shop's separator, so a shop that writes a comma is shown "0,25", whatever the translator wrote.
	 */
	public function test_the_rules_example_is_written_with_the_shops_decimal_separator(): void {
		foreach ( array( '.', ',' ) as $separator ) {
			$GLOBALS['cbuild_test_price_decimal'] = $separator;
			try {
				$intro = CardIntros::of( Codes::RULES );
				self::assertStringContainsString( 'A measurement takes a decimal or a fraction: 0' . $separator . '25 or 1/4.', $intro );
				self::assertSame( 2500, MeasureParser::parse( '0' . $separator . '25', Unit::Inch, $separator )->tenThousandths, 'the example is read' );
			} finally {
				unset( $GLOBALS['cbuild_test_price_decimal'] );
			}
		}
	}

	public function test_the_part_specs_example_is_the_shops_too(): void {
		$template = (string) file_get_contents( __DIR__ . '/../../../../templates/admin/part-specs.php' );
		self::assertStringNotContainsString( '8.25 or 8 1/4', $template, 'a point written into the words' );
		self::assertStringContainsString( "Labels::typed( '8.25' )", $template, 'the example the shop\'s field takes' );
	}
}
