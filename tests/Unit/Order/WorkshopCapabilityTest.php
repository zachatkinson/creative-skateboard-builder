<?php
/**
 * The workshop's screens ask one capability one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 audit's W4-6 (D-3916): the orders list's Assembly column, its bulk print and the ticket page it opens
 * each named `edit_shop_orders`, five times, though the list offers what the page checks again. The code is read:
 * `WorkshopCapability` holds only WordPress's call, and `WorkshopTest` proves who may print (D-2141, D-2346).
 */
final class WorkshopCapabilityTest extends TestCase {

	public function test_the_workshops_capability_is_written_once_and_asked_through_its_class(): void {
		$naming = array();
		$asking = array();
		foreach ( SourceCode::files( 'src' ) as $file ) {
			$code = SourceCode::code( $file );
			if ( str_contains( $code, "current_user_can( 'edit_shop_orders' )" ) ) {
				$naming[] = $file;
			}
			if ( str_contains( $code, 'WorkshopCapability::held()' ) ) {
				$asking[] = $file;
			}
		}
		sort( $asking );
		self::assertSame( array( 'src/Order/WorkshopCapability.php' ), $naming );
		self::assertSame( array( 'src/Order/OrdersList.php', 'src/Order/TicketPage.php' ), $asking );
	}
}
