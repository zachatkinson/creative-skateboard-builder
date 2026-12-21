<?php
/**
 * CommonWidth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #381 part 2 (D-3887): "I don't know their size" names the shop's most common adult width, the kit's setting
 * `common_width`, never one written in the code: 8.25″ by default, the deck buying guide's most popular width.
 */
final class CommonWidthTest extends TestCase {

	public function test_a_kit_with_none_has_the_default_825_inches(): void {
		self::assertSame( 82500, CommonWidth::DEFAULT );
		self::assertSame( 'common_width', CommonWidth::KEY );
		self::assertSame( 82500, KitSettings::fromDocument( null )->commonWidth );
		self::assertSame( 82500, KitSettings::fromDocument( array( 'schema_version' => 1, 'common_width' => '' ) )->commonWidth, 'left empty' );
	}

	public function test_the_kits_own_width_from_5_to_12_inches(): void {
		$guide = static fn( string $common ): KitSettings => KitSettings::fromDocument( array( 'schema_version' => 1, 'common_width' => $common ) );
		self::assertSame( 80000, $guide( '8' )->commonWidth );
		self::assertSame( 50000, $guide( '5' )->commonWidth );
		self::assertSame( 120000, $guide( '12' )->commonWidth );
		self::assertSame( 81250, $guide( '8.125' )->commonWidth );
	}

	/**
	 * @return iterable<string, array{mixed, string}>
	 */
	public static function wrong(): iterable {
		yield 'under 5 inches' => array( '4.9999', 'document_out_of_range' );
		yield 'over 12 inches' => array( '12.0001', 'document_out_of_range' );
		yield 'no number' => array( 'eight', 'document_bad_measure' );
		yield 'a number, not text' => array( 8, 'document_wrong_type' );
	}

	#[DataProvider( 'wrong' )]
	public function test_a_width_out_of_shape_is_refused_at_its_field( mixed $common, string $code ): void {
		try {
			KitSettings::fromDocument( array( 'schema_version' => 1, 'common_width' => $common ) );
			self::fail( 'refused' );
		} catch ( InvalidDocument $refused ) {
			self::assertSame( array( $code, 'common_width' ), array( $refused->reason->value, $refused->path ) );
		}
	}
}
