<?php
/**
 * OrderSnapshot.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\OrderSnapshot;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's DRY finding 9 (D-3730): whether a kit's order line was sold assembled was read from its
 * snapshot in four places, each with the same strict comparison.
 */
#[CoversClass( OrderSnapshot::class )]
final class OrderSnapshotTest extends TestCase {

	/**
	 * A snapshot, and whether it says the build was assembled.
	 *
	 * @return array<string, array{mixed, bool}>
	 */
	public static function snapshots(): array {
		return array(
			'assembled'                  => array( array( 'assembly' => true ), true ),
			'not assembled'              => array( array( 'assembly' => false ), false ),
			'a yes that is not a boolean' => array( array( 'assembly' => '1' ), false ),
			'a one'                      => array( array( 'assembly' => 1 ), false ),
			'none said'                  => array( array( 'picks' => array() ), false ),
			'no snapshot'                => array( '', false ),
			'null'                       => array( null, false ),
		);
	}

	#[DataProvider( 'snapshots' )]
	public function test_a_snapshot_says_assembled_only_with_a_true_boolean( mixed $stored, bool $expected ): void {
		self::assertSame( $expected, OrderSnapshot::assembled( $stored ) );
	}

	public function test_a_snapshots_assembly_is_read_in_the_one_class_alone(): void {
		self::assertSame( array( 'Domain/Kit/OrderSnapshot.php' ), SourceCode::matching( '/true === \( .*\[\x27assembly\x27\] \?\? null \)/' ) );
	}
}
