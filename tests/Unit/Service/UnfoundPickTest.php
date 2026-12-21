<?php
/**
 * Why a pick the server did not find is refused.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Service\UnfoundPick;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W1-9 (D-3928): the state and the cart's check each classified a pick the server did not
 * find, and agreed only because the state's parts held every slot.
 */
final class UnfoundPickTest extends TestCase {

	public function test_a_slot_the_kit_lacks_is_unknown_and_a_part_not_in_its_slot_is_said_so(): void {
		self::assertEquals( new BuildProblem( Problem::SlotUnknown, 'sail', 7 ), UnfoundPick::problem( false, 'sail', 7 ) );
		self::assertEquals( new BuildProblem( Problem::PartNotInSlot, 'deck', 7 ), UnfoundPick::problem( true, 'deck', 7 ) );
		self::assertEquals( new BuildProblem( Problem::PartNotInSlot, 'deck', null ), UnfoundPick::problem( true, 'deck', null ), 'what was sent is no ID' );
	}
}
