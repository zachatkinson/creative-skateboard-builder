<?php
/**
 * HomeTask: WooCommerce Home's task, added only where it is read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskLists;
use CreativeBranding\SkateboardBuilder\Admin\Overview\HomeTask;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use PHPUnit\Framework\TestCase;

/**
 * D-4066, D-4111 and the 1.14.0 audit's A-6 and A-2 (D-4142).
 */
final class HomeTaskTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_added_filters'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_added_filters'] );
	}

	/**
	 * The task, with a setup state that fails the test if it is built.
	 */
	private static function task(): HomeTask {
		return new HomeTask(
			static function (): SetupState {
				throw new \LogicException( 'The setup state is built only where the task is added.' );
			}
		);
	}

	public function test_it_adds_the_task_after_woocommerce_makes_its_lists_and_as_a_rest_request_is_dispatched(): void {
		$task = self::task();
		$task->register();
		self::assertSame( array( array( $task, 'admin' ), 20, 0 ), array_slice( $GLOBALS['cbuild_test_actions']['init'][0] ?? array(), 0, 3 ) );
		self::assertSame( array( array( $task, 'dispatching' ), 10, 3 ), array_slice( $GLOBALS['cbuild_test_added_filters']['rest_pre_dispatch'][0] ?? array(), 0, 3 ) );
	}

	public function test_with_no_task_lists_the_task_adds_nothing_and_reads_nothing(): void {
		self::assertFalse( class_exists( TaskLists::class ), 'WooCommerce is not loaded in the unit suite' );
		self::task()->task();
		self::assertSame( 'answer', self::task()->dispatching( 'answer', null, null ), 'the answer passed on' );
	}
}
