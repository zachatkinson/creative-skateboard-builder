<?php
/**
 * Links: WooCommerce Home's task where WooCommerce has no task lists.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskLists;
use CreativeBranding\SkateboardBuilder\Admin\Overview\Links;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\MarkedOrders;
use PHPUnit\Framework\TestCase;

/**
 * D-4066: where the task list is absent, nothing is added and nothing fails.
 */
final class LinksTest extends TestCase {

	public function test_with_no_task_lists_the_task_adds_nothing_and_reads_nothing(): void {
		self::assertFalse( class_exists( TaskLists::class ), 'WooCommerce is not loaded in the unit suite' );
		$kits = $this->createMock( Kits::class );
		$kits->expects( self::never() )->method( 'ids' );
		$approve = new MarkedOrders();
		( new Links( $approve, new SetupState( $kits, self::createStub( GraphicDecks::class ), self::createStub( CheckRuns::class ), self::createStub( ShopStanding::class ) ), self::createStub( ShopStanding::class ) ) )->task();
		self::assertSame( array(), $approve->marked );
	}
}
