<?php
/**
 * The build's warnings, by slot.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildWarnings;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Validation;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #410 (D-4095): a warning is said once, on the last slot it names in step order; a slot with no finding, or only
 * notes and blocks, says none, and an empty build has none.
 */
#[CoversClass( BuildWarnings::class )]
final class BuildWarningsTest extends TestCase {

	private static function finding( Severity $severity, MessageCode $code ): Finding {
		return new Finding( RuleId::R3, $severity, $code, Source::Kit, array( SlotKey::TRUCKS, SlotKey::WHEELS ), array() );
	}

	public function test_each_warning_is_said_once_on_its_last_slot_and_a_slot_with_none_says_nothing(): void {
		self::assertSame( array(), BuildWarnings::of( new Validation( array(), array() ) ), 'an empty build' );

		$warn  = self::finding( Severity::Warn, MessageCode::WheelNeedsRiser );
		$build = array(
			SlotKey::DECK   => new Option( Builds::deck( '8.5' ), array(), 1 ),
			SlotKey::TRUCKS => new Option( Builds::truck( '139' ), array( $warn ), 1 ),
			SlotKey::WHEELS => new Option( Builds::wheel( '58' ), array( self::finding( Severity::Fits, MessageCode::LimitFromClass ), $warn ), 1 ),
			SlotKey::GRIP   => new Option( Builds::grip( '9' ), array( self::finding( Severity::Block, MessageCode::WheelNoRiser ) ), 1 ),
		);
		self::assertSame( array( SlotKey::WHEELS => array( $warn ) ), BuildWarnings::of( new Validation( array(), $build ) ) );
	}
}
