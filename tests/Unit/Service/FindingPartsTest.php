<?php
/**
 * How many parts the catalogue check's findings are about.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\FindingParts;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the check screen's count, which only the integration suite read until --with-uncovered.
 */
final class FindingPartsTest extends TestCase {

	public function test_findings_count_each_part_once_however_many_slots_they_are_found_in(): void {
		$found = array(
			new CheckFinding( 'spec_missing', 7, 900, 'deck', 'deck_width' ),
			new CheckFinding( 'spec_missing', 7, 901, 'deck', 'deck_width' ),
			new CheckFinding( 'spec_missing', 8, 900, 'wheels', 'wheel_diameter' ),
		);
		self::assertSame( 2, FindingParts::count( $found ) );
		self::assertSame( 0, FindingParts::count( array() ) );
	}
}
