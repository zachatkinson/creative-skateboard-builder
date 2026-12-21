<?php
/**
 * The rewrite rules made again once the endpoints change.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\EndpointsFlush;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F6-10 (D-217, D-2192): a soft flush once, the first time the endpoints differ, and none after.
 */
final class EndpointsFlushTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'], $GLOBALS['cbuild_test_flushed'] );
		parent::tearDown();
	}

	public function test_a_changed_endpoint_flushes_once_softly_and_keeps_the_new_one(): void {
		$GLOBALS['cbuild_test_options'][ Options::ENDPOINTS ] = 'old-builds';
		EndpointsFlush::once();
		self::assertSame( array( false ), $GLOBALS['cbuild_test_flushed'] ?? null, 'one soft flush' );
		self::assertSame( 'my-builds', $GLOBALS['cbuild_test_options'][ Options::ENDPOINTS ] );
		EndpointsFlush::once();
		self::assertSame( array( false ), $GLOBALS['cbuild_test_flushed'], 'none again' );
	}
}
