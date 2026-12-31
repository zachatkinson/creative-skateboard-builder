<?php
/**
 * SetupRows: the Overview's "Set up the builder" list.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\Overview\SetupRows;
use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupFacts;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4071): each step in its order, ticked from the shop's state, with the screen that owns it.
 */
final class SetupRowsTest extends TestCase {

	public function test_each_step_is_ticked_from_the_shops_state_and_links_to_the_screen_that_owns_it(): void {
		// A kit, the check not run, a deck that takes a graphic, no lead time, and a kit shoppers can see.
		$facts = new SetupFacts( true, false, false, true, true, true, false, true );
		self::assertSame(
			array(
				array(
					'step'   => 'kit',
					'label'  => 'Make a kit',
					'done'   => true,
					'link'   => 'https://shop.test/wp-admin/post-new.php?post_type=product',
					'action' => 'Add a product',
					'note'   => '',
				),
				array(
					'step'   => 'parts',
					'label'  => 'Give each slot its parts',
					'done'   => false,
					'link'   => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=check',
					'action' => 'See what the check found',
					'note'   => '',
				),
				array(
					'step'   => 'decks',
					'label'  => 'Choose the decks that take a shopper\'s graphic',
					'done'   => true,
					'link'   => 'https://shop.test/wp-admin/edit.php?post_type=product',
					'action' => 'Open the products',
					'note'   => '',
				),
				array(
					'step'   => 'lead',
					'label'  => 'Set the print lead time',
					'done'   => false,
					'link'   => 'https://shop.test/wp-admin/admin.php?page=wc-settings&tab=cbuild',
					'action' => 'Open the setting',
					'note'   => '',
				),
				array(
					'step'   => 'page',
					'label'  => 'Put the builder on a page',
					'done'   => true,
					'link'   => 'https://shop.test/wp-admin/edit.php?post_type=product&product_type=cbuild_kit',
					'action' => 'Open the kits',
					'note'   => '',
				),
				array(
					'step'   => 'check',
					'label'  => 'Run the Catalogue check',
					'done'   => false,
					'link'   => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=check',
					'action' => 'Open the check',
					'note'   => '',
				),
			),
			SetupRows::of( $facts )
		);
		self::assertSame( '3 of 6 steps done', SetupRows::count( $facts ) );
	}

	// #433: a run older than the shop's last change leaves the step to do, and the row says it ran, as the tile does,
	// where "Run the Catalogue check" read as a check never run.
	public function test_a_check_run_before_the_shop_changed_asks_for_it_again_and_says_why(): void {
		$rows = SetupRows::of( new SetupFacts( true, true, false, false, true, true, true, true ) );
		self::assertSame(
			array(
				'step'   => 'check',
				'label'  => 'Run the Catalogue check again',
				'done'   => false,
				'link'   => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=check',
				'action' => 'Open the check',
				'note'   => 'The shop has changed since its last run.',
			),
			$rows[5]
		);
		$fresh = SetupRows::of( new SetupFacts( true, true, false, true, true, true, true, true ) );
		self::assertSame( array( 'Run the Catalogue check', true, '' ), array( $fresh[5]['label'], $fresh[5]['done'], $fresh[5]['note'] ) );
	}

	public function test_the_count_says_one_step_and_none_as_the_language_counts_them(): void {
		self::assertSame( '1 of 6 steps done', SetupRows::count( new SetupFacts( true, false, false, false, true, false, false, false ) ) );
		self::assertSame( '0 of 6 steps done', SetupRows::count( new SetupFacts( false, true, false, true, false, true, true, true ) ) );
	}
}
