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
				),
				array(
					'step'   => 'parts',
					'label'  => 'Give each slot its parts',
					'done'   => false,
					'link'   => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=check',
					'action' => 'See what the check found',
				),
				array(
					'step'   => 'decks',
					'label'  => 'Choose the decks that take a shopper\'s graphic',
					'done'   => true,
					'link'   => 'https://shop.test/wp-admin/edit.php?post_type=product',
					'action' => 'Open the products',
				),
				array(
					'step'   => 'lead',
					'label'  => 'Set the print lead time',
					'done'   => false,
					'link'   => 'https://shop.test/wp-admin/admin.php?page=wc-settings&tab=cbuild',
					'action' => 'Open the setting',
				),
				array(
					'step'   => 'page',
					'label'  => 'Put the builder on a page',
					'done'   => true,
					'link'   => 'https://shop.test/wp-admin/edit.php?post_type=product&product_type=cbuild_kit',
					'action' => 'Open the kits',
				),
				array(
					'step'   => 'check',
					'label'  => 'Run the Catalogue check',
					'done'   => false,
					'link'   => 'https://shop.test/wp-admin/admin.php?page=cbuild&tab=check',
					'action' => 'Open the check',
				),
			),
			SetupRows::of( $facts )
		);
		self::assertSame( '3 of 6 steps done', SetupRows::count( $facts ) );
	}

	public function test_the_count_says_one_step_and_none_as_the_language_counts_them(): void {
		self::assertSame( '1 of 6 steps done', SetupRows::count( new SetupFacts( true, false, false, false, true, false, false, false ) ) );
		self::assertSame( '0 of 6 steps done', SetupRows::count( new SetupFacts( false, true, false, true, false, true, true, true ) ) );
	}
}
