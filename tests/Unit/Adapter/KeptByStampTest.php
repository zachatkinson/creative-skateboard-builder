<?php
/**
 * How long the object cache keeps a part's card or look.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's DOM-13: the object cache's entries and the parts table's are believed for the same hour (D-289),
 * `KeepRules::FOR`, which the cache's write wrote again as `HOUR_IN_SECONDS`. Structural: the two are equal today, so
 * no run can tell them apart; it holds that the write reads the one figure.
 */
final class KeptByStampTest extends TestCase {

	public function test_the_cache_keeps_an_entry_as_long_as_the_keep_rules_say(): void {
		$code = SourceCode::code( 'src/Adapter/KeptByStamp.php' );
		self::assertStringContainsString( 'KeepRules::FOR', $code );
		self::assertStringNotContainsString( 'HOUR_IN_SECONDS', $code );
	}
}
