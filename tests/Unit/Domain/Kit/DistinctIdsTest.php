<?php
/**
 * IDs, each once, none below 1.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\DistinctIds;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-47: seven readers wrote the rule out. In the domain, so `Service\GraphicPurge`, which
 * may not reach `Support`, asks it too (D-4195).
 */
final class DistinctIdsTest extends TestCase {

	public function test_each_id_once_in_its_first_order_and_none_below_one(): void {
		self::assertSame( array( 4, 2, 9, 1 ), DistinctIds::of( array( 4, 0, 2, 4, -3, 9, 2, 1 ) ) );
		self::assertSame( array(), DistinctIds::of( array( 0, -1 ) ) );
	}

	public function test_no_reader_writes_it_out(): void {
		self::assertSame( array( 'Domain/Kit/DistinctIds.php' ), SourceCode::matching( '/array_values\(\s*array_unique\(\s*array_filter\([^;]*> 0 \) \) \)/' ) );
	}
}
