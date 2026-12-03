<?php
/**
 * KeptOut.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeptOut;
use PHPUnit\Framework\TestCase;

/**
 * D-633, D-1631: a part is kept out of the builder by its own box or its product's, and only `yes` ticks a box.
 */
final class KeptOutTest extends TestCase {

	public function test_only_yes_as_stored_keeps_a_part_out(): void {
		self::assertTrue( KeptOut::marked( 'yes' ) );
		foreach ( array( '', 'no', 'YES', '1', true, 1, null ) as $stored ) {
			self::assertFalse( KeptOut::marked( $stored ), var_export( $stored, true ) );
		}
	}

	public function test_either_box_keeps_the_part_out(): void {
		self::assertTrue( KeptOut::of( true, false ), 'its own' );
		self::assertTrue( KeptOut::of( false, true ), 'its product\'s' );
		self::assertTrue( KeptOut::of( true, true ), 'both' );
		self::assertFalse( KeptOut::of( false, false ), 'neither' );
	}
}
