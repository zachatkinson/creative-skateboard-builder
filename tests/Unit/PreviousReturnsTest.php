<?php
/**
 * This release's methods return what the previous release's narrowed calls relied on.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * `tools/upgrade/calls.php` keeps a method on the services' list only where the previous release's code can call it,
 * reading each receiver's class from that release's types (D-4281). Where a receiver is another call's result,
 * `$this->request->screen()->styles()` or `foreach ( $this->registry->all() as $m )`, it read the class from what that
 * method declared it returns. In the request that replaces the files, the method may be this release's, loaded once
 * the files were swapped: the list holds what that call reaches only while this release's method returns the same
 * classes or narrower. `receivers.json` lists each one relied on; this holds `src/` to it.
 */
final class PreviousReturnsTest extends TestCase {

	public function test_each_return_type_the_previous_releases_calls_were_narrowed_by_still_holds(): void {
		require_once dirname( __DIR__, 2 ) . '/tools/upgrade/calls.php';
		$read = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/Fixtures/previous-release/receivers.json' ), true );
		self::assertIsArray( $read );
		$relied = (array) ( $read['relied'] ?? array() );
		self::assertNotSame( array(), $relied, 'receivers.json lists what the narrowing relied on' );
		$unheld = cbuild_receivers_unheld( $relied, cbuild_receivers_index( cbuild_calls_files( dirname( __DIR__, 2 ) ) ) );
		self::assertSame(
			array(),
			$unheld,
			"The previous release's calls on what these methods return were kept on the classes it declared (D-4281). Keep the return type, or narrower, until the previous release no longer calls through it."
		);
	}
}
