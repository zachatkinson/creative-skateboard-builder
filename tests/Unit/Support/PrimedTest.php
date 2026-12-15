<?php
/**
 * WordPress's underscored cache primers are called from one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's after-fixes AP-2 (D-3627): `_prime_post_caches()` and `_prime_term_caches()`, whose names
 * still carry a private function's underscore, were called in 24 places. `Support\Primed` calls them, and fills the same
 * caches through the public functions where either is gone; every other class asks it.
 */
final class PrimedTest extends TestCase {

	public function test_the_underscored_primers_are_named_in_primed_alone(): void {
		self::assertSame( array( 'Support/Primed.php' ), SourceCode::matching( '/\b_prime_(?:post|term)_caches\b/' ) );
	}
}
