<?php
/**
 * The Support classes kept for 1.6.0 answer as the rules' new homes do.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\PartMeta;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Support\LayerMeta;
use CreativeBranding\SkateboardBuilder\Support\NotOffered;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PartRank;
use CreativeBranding\SkateboardBuilder\Support\StoredKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Simple;

/**
 * The 1.7.0 release audit's COH-9: `PartRank`, `NotOffered`, `LayerMeta` and `StoredKit` stay, unchanged, for a
 * request that began on 1.6.0 (D-208, D-1631), and each keeps a copy of a rule that moved. Here each copy reads the
 * same stored values, edges included, as its new home, so a change to one rule in 1.7.x cannot leave the copy behind
 * before 1.8.0 removes it.
 */
final class DeprecatedCopiesTest extends IntegrationTestCase {

	/**
	 * A saved product with one meta value stored.
	 *
	 * @param string $key   The meta key.
	 * @param mixed  $value Its value.
	 */
	private static function part( string $key, mixed $value ): WC_Product_Simple {
		$part = new WC_Product_Simple();
		$part->set_name( 'Part' );
		$part->update_meta_data( $key, $value );
		$part->save();
		return $part;
	}

	public function test_a_rank_is_read_alike(): void {
		self::assertSame( RankText::PATTERN, PartRank::PATTERN );
		foreach ( array( '0', '7', '999999999', '1000000000', '07', '-1', "7\n", ' 7', '', 'x', 7 ) as $stored ) {
			$part = self::part( Options::META_RANK, $stored );
			self::assertSame( PartMeta::rank( $part, null ), PartRank::own( $part ), var_export( $stored, true ) );
		}
	}

	public function test_not_offered_is_read_alike(): void {
		$owner = self::part( Options::META_NOT_OFFERED, 'yes' );
		foreach ( array( 'yes', 'no', '', '1', 'YES' ) as $stored ) {
			$part = self::part( Options::META_NOT_OFFERED, $stored );
			self::assertSame( PartMeta::notOffered( $part ), NotOffered::own( $part ), var_export( $stored, true ) );
			self::assertSame( PartMeta::keptOut( $part, $owner ), NotOffered::keptOut( $part, $owner ), var_export( $stored, true ) . ', its parent kept out' );
			self::assertSame( PartMeta::keptOut( $part, null ), NotOffered::keptOut( $part, null ), var_export( $stored, true ) . ', no parent' );
		}
	}

	public function test_a_layer_image_is_read_alike(): void {
		$owner = self::part( Options::META_LAYER, '41' );
		foreach ( array( '12', '0', '-5', '', 'x', '12x', 12 ) as $stored ) {
			$part = self::part( Options::META_LAYER, $stored );
			self::assertSame( PartMeta::layer( $part ), LayerMeta::own( $part ), var_export( $stored, true ) );
			self::assertSame( PartMeta::drawn( $part, $owner ), LayerMeta::inUse( $part, $owner ), var_export( $stored, true ) . ', its parent\'s' );
			self::assertSame( PartMeta::drawn( $part, null ), LayerMeta::inUse( $part, null ), var_export( $stored, true ) . ', no parent' );
		}
	}

	public function test_a_kits_document_is_read_alike(): void {
		$key = Options::kitDocuments()[0];
		foreach ( array( '{"a":1}', '{}', '[1,2]', '[]', 'null', '"text"', '7', 'not json', '' ) as $stored ) {
			$kit = KitFactory::kit();
			$kit->update_meta_data( $key, $stored );
			$kit->save();
			self::assertSame( KitDocuments::read( $kit, $key ), StoredKit::read( $kit, $key ), var_export( $stored, true ) );
		}
		self::assertSame( KitDocuments::read( $kit, 'not_a_kits_key' ), StoredKit::read( $kit, 'not_a_kits_key' ), 'a key that is no kit\'s' );
	}
}
