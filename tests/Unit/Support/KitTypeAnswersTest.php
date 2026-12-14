<?php
/**
 * One answer to "is this a kit?".
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * S4-12 (D-1733) made `KitType::is()` and `Options::productTypes()` the one answer, so a second kit type is a kit
 * everywhere at once. The 1.9.0 release audit's COH-B5-9, COH-B-9 and COH-B4-16 (D-2337) found kits still told by the
 * one type's name or by the kit's class: the sitemaps, the kits' query, a kit's public check, the Build tab's tab and
 * the kit's page. The type's name is read where the type is made alone; the class where its documents are read alone.
 */
final class KitTypeAnswersTest extends TestCase {

	/**
	 * The files whose code holds a text, by name, read by `SourceCode` (the 1.11.0 release audit's ALL-K5-3).
	 *
	 * @param string $text The text.
	 * @return list<string>
	 */
	private static function holding( string $text ): array {
		$found = array_map( 'basename', SourceCode::holding( $text ) );
		sort( $found );
		return $found;
	}

	public function test_the_kit_types_name_is_read_where_the_type_is_made_alone(): void {
		// Options names it and lists it; KitProduct is of it; KitHooks adds it to the type selector and builds its class.
		self::assertSame( array( 'KitHooks.php', 'KitProduct.php', 'Options.php' ), self::holding( 'PRODUCT_TYPE_KIT' ) );
	}

	public function test_a_kit_is_told_by_its_class_where_its_documents_are_read_alone(): void {
		self::assertSame( array( 'WooKitReading.php' ), self::holding( 'instanceof KitProduct' ) );
	}

	/**
	 * What it checks is where the filters are hooked; the refusal itself is the integration suite's (the 1.11.0
	 * release audit's ALL-K5-13).
	 */
	public function test_the_express_button_filters_are_hooked_in_one_class(): void {
		self::assertSame( array( 'ExpressHooks.php' ), self::holding( 'payment_request_button' ) );
	}
}
