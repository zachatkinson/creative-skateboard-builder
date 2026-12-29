<?php
/**
 * What Order again says of a build it could not put back.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\AgainWords;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-62: Order again's hook wrote its sentences itself.
 */
final class AgainWordsTest extends TestCase {

	public function test_the_lead_names_the_kit_where_it_is_known(): void {
		self::assertSame( 'Street complete from that order cannot be bought as it was, so none of it was added. Build it again to order it.', AgainWords::lead( 'Street complete' ) );
		self::assertSame( 'A build from that order cannot be bought as it was, so none of it was added. Build it again to order it.', AgainWords::lead( '' ) );
	}

	public function test_the_hook_writes_no_words(): void {
		self::assertStringNotContainsString( '__(', SourceCode::code( 'src/Cart/AgainHooks.php' ) );
	}
}
