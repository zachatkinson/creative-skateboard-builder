<?php
/**
 * A term edit ages each row past the most any row is believed for.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-56: `PartsUpkeep::AGED` holds only while it is past `KeptPartFacts`' longest belief, an
 * hour and up to 59 minutes more by the row's ID (D-116), and nothing tied the two.
 */
final class PartsUpkeepAgedTest extends TestCase {

	public function test_aged_is_past_the_longest_a_row_is_believed(): void {
		$code = SourceCode::code( 'src/Adapter/KeptPartFacts.php' );
		self::assertSame( 1, preg_match( '/\$now - \$fact->readAt >= HOUR_IN_SECONDS \+ \( \$fact->id % (\d+) \) \* MINUTE_IN_SECONDS/', $code, $found ), 'the belief is read as D-116 sets it' );
		self::assertGreaterThan( 3600 + ( (int) $found[1] - 1 ) * 60, PartsUpkeep::AGED );
	}
}
