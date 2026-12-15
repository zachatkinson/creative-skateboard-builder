<?php
/**
 * A Site Health test's own tests read as Site Health reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PHPUnit\Framework\Assert;

/**
 * For the tests of a health class whose `tests()` answers `site_status_tests`: the direct tests it gives back when
 * handed the site's own, the site's first and its own after them.
 */
trait AddsDirectTests {

	/**
	 * The direct tests a health gives back, handed one of the site's, `theirs`: that one kept first, then each of the
	 * keys given, in order.
	 *
	 * @param object       $health The health, whose tests() takes Site Health's list.
	 * @param list<string> $keys   Its own tests' keys, in order.
	 * @return array<string, mixed> The direct tests, by key.
	 */
	private static function addedAfterTheirs( object $health, array $keys ): array {
		$tests = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		Assert::assertIsArray( $tests );
		Assert::assertSame( array( 'theirs', ...$keys ), array_keys( $tests['direct'] ) );
		return $tests['direct'];
	}
}
