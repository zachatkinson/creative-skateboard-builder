<?php
/**
 * The ticket page's template lists the orders it skips as the builder lists anything.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S8-4: `tickets.php:46` called `wp_sprintf()`, which the gates ban (D-460) but did not read in
 * `templates/`. The orders it skips are a list through `ListWords::joined()`, as every list the plugin writes.
 */
final class TicketsTemplateTest extends TestCase {

	public function test_the_skipped_orders_are_joined_as_every_list_is(): void {
		$template = (string) file_get_contents( __DIR__ . '/../../../templates/admin/tickets.php' );
		self::assertStringNotContainsString( 'wp_sprintf(', $template );
		self::assertStringContainsString( 'Words\\ListWords::joined( $skipped )', $template );
	}
}
