<?php
/**
 * A brand's name, where the shop has one.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one home of ROT-F-204's rule: a brand the shop has no name for is left out, never shown by its slug. The step's
 * filters, the shelf's chips and a build's name ask it (the 1.14.0 re-read's RR-F-1, D-4217).
 *
 * @since 1.14.0
 */
final class BrandLabel {

	/**
	 * The brand's name, or null where the shop has none: no name, or an empty one.
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, string> $names Brands' names, by slug.
	 * @param string                $slug  The brand's slug.
	 */
	public static function of( array $names, string $slug ): ?string {
		$name = $names[ $slug ] ?? '';
		return '' === $name ? null : $name;
	}

	/**
	 * The link a step's list is filtered by: its brand kept only where the shop names it. A brand with no name has no
	 * chip, so its filter would leave a list narrowed with no Clear to undo it (the 1.14.0 re-read's RR-F-3, D-4217).
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, string> $names Brands' names, by slug.
	 * @param BuildLink             $link  The address.
	 */
	public static function kept( array $names, BuildLink $link ): BuildLink {
		return '' === $link->brand || null !== self::of( $names, $link->brand ) ? $link : $link->filtered( '', $link->size );
	}
}
