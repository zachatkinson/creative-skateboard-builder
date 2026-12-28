<?php
/**
 * A saved build as an export item, from the build and its parts' names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What SavedBuildExport writes of a saved build (S7-6, D-1130): its name, kit, parts, assembly, the prices it was
 * saved at, and both times as the site writes them, in its zone (D-2231; UTC until 1.9.0). SavedBuildExport names the products through WooCommerce, so this is unit tested
 * apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `SavedBuildExport::item()` and `::prices()`.
 */
final class BuildExport {

	/**
	 * The build as an export item.
	 *
	 * @since 1.9.0
	 *
	 * @param SavedBuild                          $build    The build.
	 * @param Closure(int): string                $title    A product's name, by its ID.
	 * @param Closure(float, string, int): string $price    An amount as plain text, in its currency and decimals.
	 * @param int                                 $decimals The shop's decimals, for prices saved without theirs.
	 * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}
	 */
	public static function item( SavedBuild $build, Closure $title, Closure $price, int $decimals ): array {
		$parts = array();
		foreach ( $build->picks as $part ) {
			$parts[] = $title( $part );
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
					'value' => $title( $build->kit ),
				),
				array(
					'name'  => __( 'Parts', 'creative-skateboard-builder' ),
					'value' => ListWords::joined( $parts ),
				),
				array(
					'name'  => __( 'Assembly', 'creative-skateboard-builder' ),
					'value' => $build->assembly ? __( 'Yes', 'creative-skateboard-builder' ) : __( 'No', 'creative-skateboard-builder' ),
				),
				...self::prices( $build, $title, $price, $decimals ),
				array(
					'name'  => __( 'Saved first', 'creative-skateboard-builder' ),
					'value' => ExportTime::of( $build->created ),
				),
				array(
					'name'  => __( 'Saved last', 'creative-skateboard-builder' ),
					'value' => ExportTime::of( $build->updated ),
				),
			),
		);
	}

	/**
	 * What each part and the build cost when it was saved, in the currency it was saved in (D-278, S9-2). Nothing for
	 * a build saved before 1.0.0, which kept no prices.
	 *
	 * @param SavedBuild                          $build    The build.
	 * @param Closure(int): string                $title    A product's name, by its ID.
	 * @param Closure(float, string, int): string $price    An amount as plain text, in its currency and decimals.
	 * @param int                                 $decimals The shop's decimals.
	 * @return list<array{name: string, value: string}>
	 */
	private static function prices( SavedBuild $build, Closure $title, Closure $price, int $decimals ): array {
		$prices = $build->prices;
		if ( null === $prices ) {
			return array();
		}
		// The decimals it was saved in, from 1.7.0; a build saved before kept none, and is read in the shop's now (D-1771).
		// Through `MinorUnits::to()`, the one place the decimals are applied (D-1211), which reads any below nothing as none.
		$decimals = max( 0, $prices->decimals ?? $decimals );
		$money    = static fn( int $amount ): string => $price( (float) MinorUnits::to( $amount, $decimals ), $prices->currency, $decimals );
		$lines    = array();
		foreach ( $prices->lines as $slot => $amount ) {
			$part = $build->picks[ $slot ] ?? null;
			/* translators: 1: a part's name, such as Indy 139. 2: what it cost when the build was saved, such as $54.00. */
			$lines[] = sprintf( _x( '%1$s: %2$s', 'a part and what it cost', 'creative-skateboard-builder' ), null === $part ? $slot : $title( $part ), $money( $amount ) );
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
}
