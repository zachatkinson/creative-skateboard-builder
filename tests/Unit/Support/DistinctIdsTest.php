<?php
/**
 * IDs, each once, none below 1.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\DistinctIds;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-47: seven readers wrote the rule out, six of them where `Support` may be reached.
 */
final class DistinctIdsTest extends TestCase {

	public function test_each_id_once_in_its_first_order_and_none_below_one(): void {
		self::assertSame( array( 4, 2, 9 ), DistinctIds::of( array( 4, 0, 2, 4, -3, 9, 2 ) ) );
		self::assertSame( array(), DistinctIds::of( array( 0, -1 ) ) );
	}

	// `Service\GraphicPurge` keeps its own: deptrac lets no service reach `Support`, which reads WordPress.
	public function test_no_reader_writes_it_out(): void {
		self::assertSame( array( 'Service/GraphicPurge.php', 'Support/DistinctIds.php' ), SourceCode::matching( '/array_values\(\s*array_unique\(\s*array_filter\([^;]*> 0 \) \) \)/' ) );
	}
}
