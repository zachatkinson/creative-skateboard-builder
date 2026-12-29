<?php
/**
 * The Part specs panel's maker's chart field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Spec\ChartSize;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The field that names a maker's chart and a size in it: one list, a group of sizes per chart, and what it sends
 * read back (D-1176, D-1180).
 *
 * @since 1.7.0
 */
final class Chart {

	/**
	 * The field's value for "leave what is stored": what is stored is not something the list can show.
	 *
	 * @since 1.7.0 From 0.3.0 to 1.6.0, `PartSpecsPanel::KEEP`.
	 */
	public const string KEEP = 'keep';

	/**
	 * The maker's chart field's id in the kit's form.
	 *
	 * @since 1.7.0
	 */
	public const string KEY = 'chart';

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part What the panel looks up for the parts it draws.
	 */
	public function __construct( private PanelLookups $part ) {}

	/**
	 * The table and the size the chart field names, or null to leave what is stored.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $chart The field: '', `keep`, or a table's ID and a size with a colon between.
	 * @return array{table: int, size: string}|null
	 */
	public static function named( mixed $chart ): ?array {
		if ( ! is_string( $chart ) || self::KEEP === $chart ) {
			return null;
		}
		return ChartSize::read( sanitize_text_field( $chart ) );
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
		$value  = 0 === $named['table'] && '' === $named['size'] ? '' : ChartSize::of( $named['table'], $named['size'] );
		$charts = array();
		$listed = '' === $value;
		foreach ( $this->part->tables() as $table => $chart ) {
			foreach ( $chart['table']->rows as $row ) {
				$charts[ $chart['name'] ][ ChartSize::of( $table, $row->size ) ] = $row->size;
				$listed = $listed || ChartSize::of( $table, $row->size ) === $value;
			}
		}
		// The empty choice named as every other spec's is, on the panel and in the kit (the rotation read's ROT-A-302).
		$options = array( '' => __( 'Not set', 'creative-skateboard-builder' ) );
		if ( ! $listed ) {
			// A table alone, a size alone, or a name that leads nowhere: an import can store each, and the list cannot show it.
			$options[ self::KEEP ] = __( 'Leave as it is', 'creative-skateboard-builder' );
			$value                 = self::KEEP;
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
}
