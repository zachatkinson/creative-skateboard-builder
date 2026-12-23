<?php
/**
 * WooCommerce Home's task for setting the builder up.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use Automattic\WooCommerce\Admin\Features\OnboardingTasks\Task;
use Automattic\WooCommerce\Admin\Features\OnboardingTasks\TaskList;
use CreativeBranding\SkateboardBuilder\Admin\BuilderPage;
use CreativeBranding\SkateboardBuilder\Admin\BuilderTabs;
use CreativeBranding\SkateboardBuilder\Service\SetupState;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * D-4066: "Set up the skateboard builder" in WooCommerce Home's "Things to do next", through WooCommerce's own task
 * API (`TaskLists::add_task()`, src/Admin/Features/OnboardingTasks/TaskLists.php:256, and the abstract `Task`,
 * Task.php:88 to :109, in WooCommerce 11.4.0). Done as the Overview's "Set up the builder" is, from `SetupState`, so the
 * two never disagree; its button opens the Overview. WooCommerce draws it, so it costs the admin's budget nothing.
 * Loaded only where `Links::task()` found WooCommerce's `Task`.
 *
 * @since 1.14.0
 */
final class SetupTask extends Task {

	/**
	 * The task's ID in WooCommerce's lists.
	 *
	 * @since 1.14.0
	 */
	public const string ID = 'cbuild-setup';

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param TaskList   $task_list The list it is in.
	 * @param SetupState $setup     How far the shop has set the builder up.
	 */
	public function __construct( TaskList $task_list, private SetupState $setup ) {
		parent::__construct( $task_list );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function get_id() {
		return self::ID;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function get_title() {
		return __( 'Set up the skateboard builder', 'creative-skateboard-builder' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function get_content() {
		return __( 'Make a kit, give each slot its parts and put the builder on a page. The builder\'s Overview ticks off each step as the shop does it.', 'creative-skateboard-builder' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function get_time() {
		return __( '30 minutes', 'creative-skateboard-builder' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function get_action_label() {
		return __( 'Open the Overview', 'creative-skateboard-builder' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function get_action_url() {
		return BuilderPage::url( BuilderTabs::OVERVIEW );
	}

	/**
	 * {@inheritDoc} Every step of the Overview's list is done (D-4066).
	 *
	 * @since 1.14.0
	 */
	public function is_complete() {
		return $this->setup->done();
	}
}
