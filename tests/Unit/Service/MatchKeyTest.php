<?php
/**
 * MatchKey: the column a sheet's rows are matched by.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\MatchKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-109: `sku` where it was asked, `id` for anything else, written once.
 */
final class MatchKeyTest extends TestCase {

	public function test_sku_where_asked_and_id_for_anything_else(): void {
		self::assertSame( array( 'sku', 'id', 'id', 'id', 'id' ), array_map( MatchKey::of( ... ), array( 'sku', 'id', 'SKU', '', null ) ) );
	}

	public function test_no_other_file_turns_what_was_asked_into_the_key(): void {
		self::assertSame( array( 'Service/MatchKey.php' ), SourceCode::matching( '/\?\s*SpecSheet::SKU\s*:\s*SpecSheet::ID/' ) );
	}
}
