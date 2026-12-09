<?php
/**
 * The bushings' colour as the Part specs panel names it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use CreativeBranding\SkateboardBuilder\Words\BushingWords;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): no unit test read the colours' names, so with --with-uncovered each was a mutant no test killed.
 */
final class BushingWordsTest extends TestCase {

	public function test_the_spec_is_named_and_each_colour_by_its_value_in_the_colours_order(): void {
		self::assertSame( 'Bushing colour', BushingWords::name() );
		self::assertSame(
			array(
				'black'  => 'Black',
				'white'  => 'White',
				'grey'   => 'Grey',
				'red'    => 'Red',
				'orange' => 'Orange',
				'yellow' => 'Yellow',
				'green'  => 'Green',
				'blue'   => 'Blue',
				'purple' => 'Purple',
				'pink'   => 'Pink',
			),
			BushingWords::colours()
		);
		self::assertSame( array_map( static fn( BushingColour $colour ): string => $colour->value, BushingColour::cases() ), array_keys( BushingWords::colours() ), 'every colour, none more' );
	}
}
