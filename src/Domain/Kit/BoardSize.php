<?php
/**
 * How much of the width a kit's board takes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function array_column;

/**
 * How much of the builder's width the board takes on a desktop, large the default. `KitLayout::SIZES` kept
 * their values for 1.6.0's callers until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
 *
 * @since 1.7.0
 */
enum BoardSize: string {

	/**
	 * 60 % of the width, the default.
	 *
	 * @since 1.7.0
	 */
	case Large = 'large';

	/**
	 * 50 % of the width.
	 *
	 * @since 1.7.0
	 */
	case Balanced = 'balanced';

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
