<?php
/**
 * A step's filters.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Front\BrandLabel;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts the brands and the sizes among the parts a step offers, for its filters (spec: A step; S3-8).
 *
 * @since 1.7.0
 */
final class StepFilters {
	/**
	 * The step's filters: the brands and the sizes among the parts it offers, each with how many parts have it. A
	 * list of one says nothing a shopper could choose by, so it is empty.
	 *
	 * @since 1.7.0
	 *
	 * @param string                $slot    The step's slot.
	 * @param list<Option>          $offered Every part the step offers.
	 * @param array<string, string> $names   Brands' names, by slug.
	 * @param BuildLink             $link    The address, for the filters set.
	 * @return array{brands: list<array{value: string, label: string, count: int, selected: bool}>, sizes: list<array{value: string, label: string, count: int, selected: bool}>}
	 */
	public static function of( string $slot, array $offered, array $names, BuildLink $link ): array {
		$brands   = array();
		$sizes    = array();
		$measures = array();
		foreach ( $offered as $option ) {
			$brand = $option->part->brand;
			// A brand the shop has no name for is left out, not shown by its slug (ROT-F-204, BrandLabel).
			$label = BrandLabel::of( $names, $brand );
			if ( null !== $label ) {
				$brands[ $brand ] ??= array(
					'value'    => $brand,
					'label'    => $label,
					'count'    => 0,
					'selected' => $brand === $link->brand,
				);
				++$brands[ $brand ]['count'];
			}
			$sized = SizeWords::sized( $slot, $option->part );
			if ( null !== $sized ) {
				$sizes[ $sized['value'] ] ??= array(
					'value'    => $sized['value'],
					'label'    => $sized['text'],
					'count'    => 0,
					'selected' => $sized['value'] === $link->size,
				);
				++$sizes[ $sized['value'] ]['count'];
				$measures[ $sized['value'] ] = $sized['measure'];
			}
		}
		// A sort numbers a list again from nothing.
		usort( $brands, static fn( array $one, array $other ): int => strnatcasecmp( $one['label'], $other['label'] ) );
		usort( $sizes, static fn( array $one, array $other ): int => $measures[ $one['value'] ]->compare( $measures[ $other['value'] ] ) );
		return array(
			'brands' => count( $brands ) > 1 ? $brands : array(),
			'sizes'  => count( $sizes ) > 1 ? $sizes : array(),
		);
	}
}
