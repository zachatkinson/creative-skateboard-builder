<?php
/**
 * BushingColour.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use PHPUnit\Framework\TestCase;

/**
 * M18's plan, the public API: `bushing_colour`, a choice, on a class of its own, since 1.7.0 loads `SpecKey` before an
 * update swaps the files and a case new on it is a constant that request's copy lacks (D-1351, D-2011).
 */
final class BushingColourTest extends TestCase {

	public function test_the_key_is_one_no_spec_key_has_and_its_values_ten_colours(): void {
		self::assertSame( 'bushing_colour', BushingColour::KEY );
		self::assertNull( SpecKey::tryFrom( BushingColour::KEY ), 'not a SpecKey case: 1.7.0 has loaded that enum' );
		self::assertSame( array( 'black', 'white', 'grey', 'red', 'orange', 'yellow', 'green', 'blue', 'purple', 'pink' ), array_column( BushingColour::cases(), 'value' ) );
	}

	public function test_a_value_is_read_whatever_its_case_and_spaces_and_anything_else_is_none(): void {
		self::assertSame( BushingColour::Red, BushingColour::read( 'red' ) );
		self::assertSame( BushingColour::Red, BushingColour::read( '  Red ' ) );
		self::assertSame( BushingColour::Grey, BushingColour::read( 'GREY' ) );
		self::assertNull( BushingColour::read( 'gray-ish' ) );
		self::assertNull( BushingColour::read( '' ) );
	}

	public function test_a_parts_stored_fields_give_its_colour_and_a_variation_left_blank_takes_its_parents(): void {
		self::assertSame( BushingColour::Blue, BushingColour::of( array( 'bushing_colour' => 'Blue' ) ) );
		self::assertSame( BushingColour::Blue, BushingColour::of( array( 'axle_width' => '8' ), array( 'bushing_colour' => 'blue' ) ), 'the parent\'s' );
		self::assertSame( BushingColour::Pink, BushingColour::of( array( 'bushing_colour' => 'pink' ), array( 'bushing_colour' => 'blue' ) ), 'its own first' );
		self::assertSame( BushingColour::Blue, BushingColour::of( array( 'bushing_colour' => 'teal' ), array( 'bushing_colour' => 'blue' ) ), 'its own, unread, is passed over' );
		self::assertNull( BushingColour::of( array( 'axle_width' => '8' ) ) );
		self::assertNull( BushingColour::of( array() ) );
	}
}
