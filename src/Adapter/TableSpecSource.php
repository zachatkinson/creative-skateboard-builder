<?php
/**
 * A part's specs from the maker's chart it names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Unread;
use CreativeBranding\SkateboardBuilder\Port\SpecSource;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part names a spec table and a size in `_cbuild_spec_table`, and takes that row's values (spec: Data model, Part
 * specs). A variation left blank for the table or the size takes its parent's, so a variable truck names the chart
 * once and each variation its size. A table or a size that is not there is reported as unread, for the Catalogue
 * check. A reading's reference is the table's ID, a colon and the size.
 *
 * @since 0.3.0
 */
final class TableSpecSource implements SpecSource {

	/**
	 * Why a part's name could not be read: the table is gone, in the bin or a draft.
	 *
	 * @since 0.3.0
	 */
	public const TABLE_MISSING = StoredSpecs::TABLE_MISSING;

	/**
	 * Why a part's name could not be read: the table has no row for the size, or the part names none.
	 *
	 * @since 0.3.0
	 */
	public const SIZE_MISSING = StoredSpecs::SIZE_MISSING;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Products   $products Loads the batch.
	 * @param SpecTables $tables   The shop's tables.
	 */
	public function __construct( private Products $products, private SpecTables $tables ) {}

	/**
	 * What each part's chart says.
	 *
	 * @since 0.3.0
	 *
	 * @param int ...$partIds Products' and variations' IDs.
	 * @return array<int, list<Reading|Unread>>
	 */
	public function read( int ...$partIds ): array {
		$named  = $this->names( ...$partIds );
		$tables = $this->tables->find( ...array_column( $named, 0 ) );
		$found  = array_fill_keys( $partIds, array() );
		foreach ( $named as $id => [ $table, $size ] ) {
			$found[ $id ] = self::readings( $tables[ $table ] ?? null, $table, $size );
		}
		return $found;
	}

	/**
	 * The table and size each part names, its own or else its product's, one at a time: those that name neither are
	 * left out.
	 *
	 * @param int ...$partIds Products' and variations' IDs.
	 * @return array<int, array{0: int, 1: string}>
	 */
	private function names( int ...$partIds ): array {
		$products = $this->products->load( ...$partIds );
		$parents  = $this->products->parentsOf( $products );
		$named    = array();
		foreach ( $products as $id => $product ) {
			$own    = self::named( $product );
			$parent = $parents[ $product->get_parent_id() ] ?? null;
			$theirs = null === $parent ? array( 0, '' ) : self::named( $parent );
			$name   = array( 0 === $own[0] ? $theirs[0] : $own[0], '' === $own[1] ? $theirs[1] : $own[1] );
			if ( array( 0, '' ) !== $name ) {
				$named[ $id ] = $name;
			}
		}
		return $named;
	}

	/**
	 * What a part's chart says of it: each value its size's row holds, or why none is read.
	 *
	 * @param SpecTable|null $chart The chart, or null where the shop has none by that ID.
	 * @param int            $table The chart's ID.
	 * @param string         $size  The size.
	 * @return list<Reading|Unread>
	 */
	private static function readings( ?SpecTable $chart, int $table, string $size ): array {
		$ref = $table . ':' . $size;
		if ( null === $chart ) {
			return array( new Unread( '', (string) $table, Origin::Table, $ref, self::TABLE_MISSING ) );
		}
		$row = $chart->row( $size );
		if ( null === $row ) {
			return array( new Unread( '', $size, Origin::Table, $ref, self::SIZE_MISSING ) );
		}
		$found = array();
		foreach ( SpecKey::cases() as $key ) {
			if ( isset( $row->values[ $key->value ] ) ) {
				$found[] = Reading::from( $key, $row->values[ $key->value ], Origin::Table, $ref );
			}
		}
		return $found;
	}

	/**
	 * The table and size a product names itself: 0 and '' where it names none.
	 *
	 * @param WC_Product $product The product.
	 * @return array{0: int, 1: string}
	 */
	private static function named( WC_Product $product ): array {
		$named = StoredSpecs::named( $product->get_meta( Options::META_SPEC_TABLE, true ) );
		return array( $named['table'], $named['size'] );
	}
}
