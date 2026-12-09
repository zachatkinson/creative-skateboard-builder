<?php
/**
 * Which version of each photo reader made a kept reading.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PhotoReaders;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #259 (D-2191): 1.8.0 named no reader, so its readings are each kind's first; #255's colour reader is the second, and
 * #266's wheel face reader too, with the pack split that reads each cell with it (D-2195).
 */
#[CoversClass( PhotoReaders::class )]
final class PhotoReadersTest extends TestCase {

	public function test_each_kinds_reader_is_named_by_its_version_and_each_is_the_second_from_1_9_0(): void {
		self::assertSame( array( 2, 2, 2 ), array_map( PhotoReaders::version( ... ), PhotoReadings::all() ) );
		self::assertSame( 1, PhotoReaders::version( 'another_' ), 'a kind not listed is the first' );
	}
}
