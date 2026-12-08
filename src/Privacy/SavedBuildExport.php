<?php
/**
 * A saved build, as WordPress's personal data export writes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Support\PlainText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes one saved build as an item of WordPress's personal data export: its name, kit, parts, assembly, the prices
 * it was saved at, and both times as the site writes them, in its zone (S7-6, D-1130; D-2231: until 1.9.0, in UTC).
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
		return BuildExport::item(
			$build,
			self::title( ... ),
			static fn( float $amount, string $currency, int $decimals ): string => PlainText::of(
				wc_price(
					$amount,
					array(
						'currency' => $currency,
						'decimals' => $decimals,
					)
				)
			),
			max( 0, wc_get_price_decimals() )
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
