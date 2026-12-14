<?php
/**
 * The saved builds' and the cart's UUIDs read alike (S3-15).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Port\UuidPattern;
use PHPUnit\Framework\TestCase;

final class UuidsTest extends TestCase {

	// The 1.6.0 audit's S3-15: the pattern was written out three times; it is one constant now.
	public function test_a_uuid_is_read_by_one_pattern_and_a_trailing_newline_is_not_one(): void {
		self::assertSame( 1, preg_match( UuidPattern::PATTERN, '1b4e28ba-2fa1-4d2c-883f-0016d3cca427' ) );
		foreach ( array( "1b4e28ba-2fa1-4d2c-883f-0016d3cca427\n", '1B4E28BA-2FA1-4D2C-883F-0016D3CCA427', '1b4e28ba-2fa1-4d2c-883f-0016d3cca42', '', 'x' . str_repeat( 'a', 35 ) ) as $not ) {
			self::assertSame( 0, preg_match( UuidPattern::PATTERN, $not ), var_export( $not, true ) );
		}
	}
}
