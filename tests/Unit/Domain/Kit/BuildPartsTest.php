<?php
/**
 * A build's parts, as picks and as IDs.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildParts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-A11 (D-2336): the composed pictures and the smart swaps each turned a build's parts
 * into picks, or into their IDs, by hand.
 */
final class BuildPartsTest extends TestCase {

	public function test_the_parts_are_the_picks_and_their_ids_in_order(): void {
		$parts = array(
			'deck'   => Builds::deck( '8.0', 110 ),
			'wheels' => Builds::wheel( '54', 301 ),
		);
		$picks = BuildParts::picks( $parts );
		// Picks::with() puts each new pick first, so the slots read last given first; the IDs keep the parts' order
		// (the 1.14.0 audit's TDOM-D5).
		self::assertSame( array( 'wheels', 'deck' ), $picks->slots() );
		self::assertSame( $parts['deck'], $picks->part( 'deck' ) );
		self::assertSame( $parts['wheels'], $picks->part( 'wheels' ) );
		self::assertSame(
			array(
				'deck'   => 110,
				'wheels' => 301,
			),
			BuildParts::ids( $parts )
		);
		self::assertSame( array(), BuildParts::picks( array() )->slots() );
		self::assertSame( array(), BuildParts::ids( array() ) );
	}
}
