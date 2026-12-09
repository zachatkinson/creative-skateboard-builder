<?php
/**
 * One answer to "is this a kit?".
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * S4-12 (D-1733) made `KitType::is()` and `Options::productTypes()` the one answer, so a second kit type is a kit
 * everywhere at once. The 1.9.0 release audit's COH-B5-9, COH-B-9 and COH-B4-16 (D-2337) found kits still told by the
 * one type's name or by the kit's class: the sitemaps, the kits' query, a kit's public check, the Build tab's tab and
 * the kit's page. The type's name is read where the type is made alone; the class where its documents are read alone.
 */
final class KitTypeAnswersTest extends TestCase {

	/**
	 * The files that hold a text, by name.
	 *
	 * @param string $text The text.
	 * @return list<string>
	 */
	private static function holding( string $text ): array {
		$found = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src', RecursiveDirectoryIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && str_contains( (string) file_get_contents( $file->getPathname() ), $text ) ) {
				$found[] = $file->getFilename();
			}
		}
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

	public function test_paypals_express_buttons_are_refused_with_the_others(): void {
		self::assertSame( array( 'ExpressHooks.php' ), self::holding( 'payment_request_button' ) );
	}
}
