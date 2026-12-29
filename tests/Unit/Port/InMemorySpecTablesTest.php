<?php
/**
 * The fake spec charts give each chart an ID of its own, as posts do.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's TINT-34: a chart's post ID is never given again, so a chart made after another is deleted
 * neither takes the deleted one's ID nor a live one's.
 */
#[CoversNothing]
final class InMemorySpecTablesTest extends TestCase {

	public function test_a_chart_made_after_a_delete_takes_a_new_id(): void {
		$tables = new InMemorySpecTables();
		$chart  = SpecTable::read( array( array( 'size' => '139', 'specs' => array( 'axle_width' => '8.0000' ) ) ) );
		$first  = $tables->create( 'First', $chart );
		$second = $tables->create( 'Second', $chart );
		$tables->delete( $first );
		$third = $tables->create( 'Third', $chart );
		self::assertNotContains( $third, array( $first, $second ) );
		self::assertSame( array( $second, $third ), array_keys( $tables->find( $first, $second, $third ) ), 'the second kept' );
	}
}
