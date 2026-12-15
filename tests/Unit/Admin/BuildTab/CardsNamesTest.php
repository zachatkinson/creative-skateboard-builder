<?php
/**
 * The Build tab's named terms and products share one reader.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-7 (D-3566): `Cards::terms()` and `::products()` each kept the IDs that are whole and
 * above 0, primed their caches and named each, with one's number where it is gone. The rule over the IDs and the
 * naming are written once; each says only how it primes and names.
 */
final class CardsNamesTest extends TestCase {

	public function test_the_ids_are_filtered_once(): void {
		$code = SourceCode::code( 'src/Admin/BuildTab/Cards.php' );
		self::assertSame( 1, substr_count( $code, 'is_int( $id ) && $id > 0' ) );
		self::assertSame( 1, substr_count( $code, "'#' . \$id" ) );
	}
}
