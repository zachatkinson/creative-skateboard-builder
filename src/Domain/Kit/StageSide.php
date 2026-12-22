<?php
/**
 * The side a kit's stage stands on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function array_column;

/**
 * The side of the builder the stage stands on, on a desktop, the left the default. `KitLayout::SIDES` kept
 * their values for 1.6.0's callers until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
 *
 * @since 1.7.0
 */
enum StageSide: string {

	/**
	 * The left, the default.
	 *
	 * @since 1.7.0
	 */
	case Left = 'left';

	/**
	 * The right.
	 *
	 * @since 1.7.0
	 */
	case Right = 'right';

	/**
	 * Each case's value, in order, the default first: a settings document's field and the route's schema list them.
	 *
	 * @since 1.7.0
	 *
	 * @return non-empty-list<string>
	 */
	public static function values(): array {
		return array_column( self::cases(), 'value' );
	}
}
