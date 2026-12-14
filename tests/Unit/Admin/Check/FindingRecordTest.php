<?php
/**
 * A finding as the command line lists it and the ability answers it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingRecord;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-F-12 (D-3421).
 */
final class FindingRecordTest extends TestCase {

	public function test_the_fields_are_the_finding_and_its_sentence_in_the_columns_order(): void {
		$record = FindingRecord::of( new CheckFinding( CatalogueCheck::REINDEX_FAILED, 12, 3, 'deck', 'width', array( 'a' => 1 ) ) );
		self::assertSame( FindingRecord::FIELDS, array_keys( $record ) );
		self::assertSame( array( CatalogueCheck::REINDEX_FAILED, 12, 3, 'deck', 'width' ), array_slice( array_values( $record ), 0, 5 ) );
		self::assertNotSame( '', $record['message'] );
	}
}
