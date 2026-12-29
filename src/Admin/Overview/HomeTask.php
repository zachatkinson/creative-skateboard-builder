<?php
/**
 * WooCommerce Home's task, "Set up the skateboard builder", which leads to the Overview.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use Automattic\WooCommerce\Admin\Features\OnboardingTasks\Task;
use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskList;
use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskLists;
use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4066, D-4111): WooCommerce Home's "Things to do next" gains "Set up the skateboard builder", done as the
 * Overview's list is, from `SetupState`. Added only where it is read (the 1.14.0 audit's A-6 and A-2, D-4142): in
 * wp-admin for a user who may manage the shop, once WooCommerce has made its lists; and on a REST request only as
 * WooCommerce's tasks route is answered, which Home reads, not on every REST request.
 *
 * @since 1.14.0
 */
final class HomeTask implements Hookable {

	/**
	 * The tasks route WooCommerce Home reads, and its own routes below it (src/Admin/API/OnboardingTasks.php in
	 * WooCommerce 11.4.0).
	 */
	private const string ROUTE = '/wc-admin/onboarding/tasks';

	/**
	 * The `extended` list's ID, WooCommerce's "Things to do next" (TaskLists.php:140 in 11.4.0).
	 */
	private const string LIST = 'extended';

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(): SetupState $setup How far the shop has set the builder up, built only where the task is added.
	 */
	public function __construct( private Closure $setup ) {}

	/**
	 * Attach. In wp-admin these hooks are built before `init`, so the task is added there, after WooCommerce makes its
	 * lists at `init` 4 (Features.php:179, then TaskLists.php:70 in 11.4.0). On a REST request they are built at
	 * `rest_api_init`, after `init`, and the task is added as the tasks route is dispatched, before it reads the lists
	 * (wp-includes/rest-api/class-wp-rest-server.php, `rest_pre_dispatch`, in WordPress 7.2).
	 *
	 * @since 1.14.0
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'admin' ), 20, 0 );
		add_filter( 'rest_pre_dispatch', array( $this, 'dispatching' ), 10, 3 );
	}

	/**
	 * In wp-admin: the task, for a user who may manage the shop.
	 *
	 * @since 1.14.0
	 */
	public function admin(): void {
		if ( StaffCapability::held() ) {
			$this->task();
		}
	}

	/**
	 * On a REST request: the task, where the route is WooCommerce's tasks route; the answer is passed on untouched.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $result  The answer so far, null where none.
	 * @param mixed $server  The server.
	 * @param mixed $request The request.
	 * @return mixed
	 */
	public function dispatching( mixed $result, mixed $server, mixed $request ): mixed {
		unset( $server );
		if ( $request instanceof WP_REST_Request && str_starts_with( $request->get_route(), self::ROUTE ) ) {
			$this->task();
		}
		return $result;
	}

	/**
	 * Add "Set up the skateboard builder" to WooCommerce Home's "Things to do next", once. Where WooCommerce has no task
	 * lists, its admin or its onboarding feature turned off, or the shop hid the list, nothing is added and nothing
	 * fails (D-4066). The list's own switch and the shop's hiding are read (TaskList.php:93 and :161 in WooCommerce
	 * 11.4.0), not `is_visible()` (:171), which is false while the list has no task to show, as a new shop's may not.
	 *
	 * @since 1.14.0
	 */
	public function task(): void {
		if ( ! class_exists( TaskLists::class ) || ! class_exists( Task::class ) ) {
			return;
		}
		$list = TaskLists::get_list( self::LIST );
		if ( $list instanceof TaskList && true === $list->visible && ! $list->is_hidden() && null === TaskLists::get_task( SetupTask::ID ) ) {
			TaskLists::add_task( self::LIST, new SetupTask( $list, ( $this->setup )() ) );
		}
	}
}
