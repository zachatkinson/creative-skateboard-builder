<?php
/**
 * The Part specs panel's maker's chart, and where each value in use comes from.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\SpecSource;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The field that names a maker's chart and a size in it, and the sentence under a field whose value in use comes
 * from elsewhere: a mapped attribute, a maker's chart or the parent product (D-1176).
 *
 * @since 1.7.0
 */
final class Chart {

	/**
	 * The maker's chart field's id in the kit's form.
	 *
	 * @since 1.7.0
	 */
	public const KEY = 'chart';

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Part $part What the panel knows of the parts it draws.
	 */
	public function __construct( private Part $part ) {}

	/**
	 * The table and the size the chart field names, or null to leave what is stored.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $chart The field: '', `keep`, or a table's ID and a size with a colon between.
	 * @return array{table: int, size: string}|null
	 */
	public static function named( mixed $chart ): ?array {
		if ( ! is_string( $chart ) || PartSpecsPanel::KEEP === $chart ) {
			return null;
		}
		$parts = explode( ':', sanitize_text_field( $chart ), 2 );
		return array(
			'table' => absint( $parts[0] ),
			'size'  => $parts[1] ?? '',
		);
	}

	/**
	 * The field that names a maker's chart and a size in it: one list, a group of sizes per chart.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param string     $id      The control's ID.
	 * @param string     $name    The name it is sent under.
	 * @return array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>, charts: array<string, array<string, string>>}
	 */
	public function chartField( WC_Product $product, string $id, string $name ): array {
		$named  = StoredSpecs::named( $product->get_meta( Options::META_SPEC_TABLE, true ) );
		$value  = 0 === $named['table'] && '' === $named['size'] ? '' : $named['table'] . ':' . $named['size'];
		$charts = array();
		$listed = '' === $value;
		foreach ( $this->part->tables() as $table => $chart ) {
			foreach ( $chart['table']->rows as $row ) {
				$charts[ $chart['name'] ][ $table . ':' . $row->size ] = $row->size;
				$listed = $listed || $table . ':' . $row->size === $value;
			}
		}
		$options = array( '' => __( 'None', 'creative-skateboard-builder' ) );
		if ( ! $listed ) {
			// A table alone, a size alone, or a name that leads nowhere: an import can store each, and the list cannot show it.
			$options[ PartSpecsPanel::KEEP ] = __( 'Leave as it is', 'creative-skateboard-builder' );
			$value                           = PartSpecsPanel::KEEP;
		}
		return array(
			'key'     => self::KEY,
			'id'      => $id,
			'name'    => $name,
			'label'   => __( 'Maker\'s chart and size', 'creative-skateboard-builder' ),
			'value'   => $value,
			'note'    => __( 'A truck that names its size in a chart takes that row\'s figures.', 'creative-skateboard-builder' ),
			'options' => $options,
			'charts'  => $charts,
		);
	}

	/**
	 * For each spec whose value in use is not the part's own field: the value and where it comes from, as a
	 * sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation; one not saved yet has nothing in use.
	 * @return array<string, string>
	 */
	public function inUse( WC_Product $product ): array {
		return array_map( fn( Reading $reading ): string => $this->source( $reading ), $this->part->elsewhere( $product ) );
	}

	/**
	 * Where a value in use comes from.
	 *
	 * @since 1.7.0
	 *
	 * @param Reading $reading The value kept.
	 */
	private function source( Reading $reading ): string {
		$value = Labels::value( $reading->key, $reading->text );
		if ( Origin::Attribute === $reading->origin ) {
			if ( str_starts_with( $reading->ref, SpecSource::PARENT_ATTRIBUTE ) ) {
				/* translators: 1: a spec's value with its unit, such as 32 in. 2: a product attribute's name, such as Length. */
				return sprintf( __( 'In use: %1$s, from the parent product\'s %2$s attribute.', 'creative-skateboard-builder' ), $value, wc_attribute_label( substr( $reading->ref, strlen( SpecSource::PARENT_ATTRIBUTE ) ) ) );
			}
			/* translators: 1: a spec's value with its unit, such as 8.25 in. 2: a product attribute's name, such as Width. */
			return sprintf( __( 'In use: %1$s, from the %2$s attribute.', 'creative-skateboard-builder' ), $value, wc_attribute_label( $reading->ref ) );
		}
		if ( Origin::Table === $reading->origin ) {
			$parts = explode( ':', $reading->ref, 2 );
			$chart = $this->part->tables()[ (int) $parts[0] ]['name'] ?? $parts[0];
			/* translators: 1: a spec's value with its unit, such as 8.5 in. 2: a truck maker's name, such as Independent. 3: a size in the maker's chart, such as 149. */
			return sprintf( __( 'In use: %1$s, from %2$s\'s chart, size %3$s.', 'creative-skateboard-builder' ), $value, $chart, $parts[1] ?? '' );
		}
		/* translators: %s: a spec's value with its unit, such as 8.25 in. */
		return sprintf( __( 'In use: %s, from the parent product.', 'creative-skateboard-builder' ), $value );
	}
}
