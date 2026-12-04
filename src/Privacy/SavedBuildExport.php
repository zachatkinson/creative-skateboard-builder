<?php
/**
 * A saved build, as WordPress's personal data export writes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Support\PlainText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes one saved build as an item of WordPress's personal data export: its name, kit, parts, assembly, the prices
 * it was saved at, and both times in UTC (S7-6, D-1130).
 *
 * @since 1.7.0
 */
final class SavedBuildExport {

	/**
	 * The build as an export item.
	 *
	 * @since 1.7.0
	 *
	 * @param SavedBuild $build The build.
	 * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}
	 */
	public static function item( SavedBuild $build ): array {
		$parts = array();
		foreach ( $build->picks as $part ) {
			$parts[] = self::title( $part );
		}
		return array(
			'group_id'          => 'cbuild-saved-builds',
			'group_label'       => __( 'Saved builds', 'creative-skateboard-builder' ),
			'group_description' => __( 'Builds saved under My builds.', 'creative-skateboard-builder' ),
			'item_id'           => 'cbuild-build-' . $build->uuid,
			'data'              => array(
				array(
					'name'  => __( 'Name', 'creative-skateboard-builder' ),
					'value' => $build->name,
				),
				array(
					'name'  => __( 'Kit', 'creative-skateboard-builder' ),
					'value' => self::title( $build->kit ),
				),
				array(
					'name'  => __( 'Parts', 'creative-skateboard-builder' ),
					'value' => ListWords::joined( $parts ),
				),
				array(
					'name'  => __( 'Assembly', 'creative-skateboard-builder' ),
					'value' => $build->assembly ? __( 'Yes', 'creative-skateboard-builder' ) : __( 'No', 'creative-skateboard-builder' ),
				),
				...self::prices( $build ),
				array(
					'name'  => __( 'Saved first', 'creative-skateboard-builder' ),
					'value' => $build->created->format( 'Y-m-d H:i:s' ) . ' UTC',
				),
				array(
					'name'  => __( 'Saved last', 'creative-skateboard-builder' ),
					'value' => $build->updated->format( 'Y-m-d H:i:s' ) . ' UTC',
				),
			),
		);
	}

	/**
	 * What each part and the build cost when it was saved, in the currency it was saved in (D-278, S9-2). Nothing for
	 * a build saved before 1.0.0, which kept no prices.
	 *
	 * @param SavedBuild $build The build.
	 * @return list<array{name: string, value: string}>
	 */
	private static function prices( SavedBuild $build ): array {
		$prices = $build->prices;
		if ( null === $prices ) {
			return array();
		}
		// The decimals it was saved in, from 1.7.0; a build saved before kept none, and is read in the shop's now (D-1771).
		$decimals = $prices->decimals ?? max( 0, wc_get_price_decimals() );
		$money    = static fn( int $amount ): string => PlainText::of(
			wc_price(
				$amount / 10 ** $decimals,
				array(
					'currency' => $prices->currency,
					'decimals' => $decimals,
				)
			)
		);
		$lines    = array();
		foreach ( $prices->lines as $slot => $amount ) {
			$part = $build->picks[ $slot ] ?? null;
			/* translators: 1: a part's name, such as Indy 139. 2: what it cost when the build was saved, such as $54.00. */
			$lines[] = sprintf( _x( '%1$s: %2$s', 'a part and what it cost', 'creative-skateboard-builder' ), null === $part ? $slot : self::title( $part ), $money( $amount ) );
		}
		return array(
			array(
				'name'  => __( 'Prices when saved', 'creative-skateboard-builder' ),
				'value' => ListWords::joined( $lines ),
			),
			array(
				'name'  => __( 'Total when saved', 'creative-skateboard-builder' ),
				'value' => $money( $prices->total ),
			),
		);
	}

	/**
	 * A product's name, or its ID where the shop no longer has it.
	 *
	 * @param int $id The product's ID.
	 */
	private static function title( int $id ): string {
		$product = wc_get_product( $id );
		return $product instanceof \WC_Product ? $product->get_name() : '#' . $id;
	}
}
