<?php
/**
 * The Build tab's named terms and products share one reader, a class of its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-7 (D-3566): `terms()` and `products()` each kept the IDs that are whole and above 0,
 * primed their caches and named each, with one's number where it is gone. The rule over the IDs and the naming are
 * written once; each says only how it primes and names.
 *
 * The 1.11.0 audit's NF-2 (D-3641): `Cards` named the tab's controls and showed a document's values, and also read the
 * names of terms and products from WordPress and WooCommerce, so a cache change and a field's ID met in one file. The
 * reading is `ChosenNames`'; `Cards` keeps only the two delegates the previous release's code calls (D-1610), and the
 * tab's own classes ask `ChosenNames`.
 */
final class CardsNamesTest extends TestCase {

	private const string READER = 'src/Admin/BuildTab/ChosenNames.php';

	public function test_the_ids_are_filtered_once(): void {
		// The rule is IdNames', mutated apart from the reads (D-3647); both of ChosenNames' reads go through it. From
		// 1.13.0 which values are IDs is PositiveIds', which IdNames and the two prefetches ask (ADM-24, D-3899).
		$rule = SourceCode::code( 'src/Admin/BuildTab/IdNames.php' );
		self::assertSame( 1, substr_count( $rule, 'PositiveIds::of(' ) );
		self::assertSame( array( 'Admin/BuildTab/PositiveIds.php' ), array_values( array_filter( SourceCode::holding( '$value > 0' ), static fn( string $file ): bool => str_starts_with( $file, 'Admin/' ) ) ) );
		self::assertSame( array(), array_values( array_filter( SourceCode::holding( 'is_int( $id ) && $id > 0' ), static fn( string $file ): bool => str_starts_with( $file, 'Admin/' ) ) ) );
		foreach ( array( 'NamedProducts', 'NamedTerms' ) as $prefetch ) {
			self::assertStringContainsString( 'PositiveIds::of(', SourceCode::code( 'src/Admin/BuildTab/' . $prefetch . '.php' ) );
		}
		self::assertSame( 1, substr_count( $rule, "'#' . \$id" ) );
		$code = SourceCode::code( self::READER );
		self::assertSame( 2, substr_count( $code, 'IdNames::of(' ) );
		self::assertStringNotContainsString( '$id > 0', $code );
	}

	public function test_cards_reads_nothing_from_wordpress_or_woocommerce(): void {
		$code = SourceCode::code( 'src/Admin/BuildTab/Cards.php' );
		foreach ( array( 'get_term(', 'wc_get_product(', 'Primed::', 'WP_Term', 'WC_Product', 'wp_strip_all_tags(' ) as $read ) {
			self::assertStringNotContainsString( $read, $code, 'Cards names the tab\'s controls and shows a document\'s values; reading names from WordPress is ChosenNames\' (NF-2, D-3641).' );
		}
	}

	public function test_the_tabs_classes_ask_the_reader_and_not_cards(): void {
		$asked = array();
		foreach ( SourceCode::files() as $file ) {
			$code = SourceCode::code( $file );
			$name = str_starts_with( $file, 'src/Admin/BuildTab/' ) ? 'Cards' : null;
			if ( 1 === preg_match( '/^use CreativeBranding\\\\SkateboardBuilder\\\\Admin\\\\BuildTab\\\\Cards(?: as (\w+))?;/m', $code, $used ) ) {
				$name = $used[1] ?? 'Cards';
			}
			if ( null !== $name && 'src/Admin/BuildTab/Cards.php' !== $file && 1 === preg_match( '/\b' . $name . '::(?:terms|products)\(/', $code ) ) {
				$asked[] = $file;
			}
		}
		self::assertSame( array(), $asked, 'Each caller asks ChosenNames, which owns the reading; Cards\' two delegates are for the previous release alone (D-1610, D-3641).' );
		self::assertStringContainsString( 'ChosenNames::terms( $ids )', SourceCode::code( 'src/Admin/BuildTab/Cards.php' ) );
		self::assertStringContainsString( 'ChosenNames::products( $ids )', SourceCode::code( 'src/Admin/BuildTab/Cards.php' ) );
	}
}
