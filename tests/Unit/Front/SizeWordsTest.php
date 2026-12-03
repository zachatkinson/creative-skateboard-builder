<?php
/**
 * A slot's sizes, as the answer writes them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SizeWords;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-69 (D-1136): a size's address name and words have one writer, the shelf's chips and
 * widths and a part's own size alike.
 */
final class SizeWordsTest extends TestCase {

	public function test_a_size_is_named_for_the_address_and_worded_bolts_and_risers_in_fractions(): void {
		self::assertSame(
			array(
				'value' => '8.25in',
				'text'  => '8.25″',
			),
			SizeWords::measured( SlotKey::DECK, Measure::inches( 82500 ) )
		);
		self::assertSame( '⅞″', SizeWords::measured( SlotKey::HARDWARE, Measure::inches( 8750 ) )['text'], 'bolts' );
		self::assertSame( '⅛″', SizeWords::measured( SlotKey::RISERS, Measure::inches( 1250 ) )['text'], 'risers' );
		self::assertSame( '0.875″', SizeWords::measured( SlotKey::DECK, Measure::inches( 8750 ) )['text'], 'not a deck' );
	}
}
