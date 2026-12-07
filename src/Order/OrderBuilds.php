<?php
/**
 * An order's builds, read plainly.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which of an order's builds a kit's item holds, and the parts its picture is drawn from. KitLineBuild and
 * EmailPicture read the order through WooCommerce, so this is unit tested apart from them (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `KitLineBuild::of()` and `EmailPicture::url()`.
 */
final class OrderBuilds {

	/**
	 * The build a kit's order item holds, where its snapshot reads and names its kit; else null.
	 *
	 * @since 1.9.0
	 *
	 * @param list<OrderedBuild> $builds The order's builds.
	 * @param int                $item   The kit's order item.
	 */
	public static function held( array $builds, int $item ): ?OrderedBuild {
		foreach ( $builds as $build ) {
			if ( $build->item === $item ) {
				return $build->read && $build->kit > 0 ? $build : null;
			}
		}
		return null;
	}

	/**
	 * The build's parts, by slot.
	 *
	 * @since 1.9.0
	 *
	 * @param OrderedBuild $build The build.
	 * @return array<string, int>
	 */
	public static function parts( OrderedBuild $build ): array {
		return array_map( static fn( $pick ): int => $pick->part, $build->picks );
	}
}
