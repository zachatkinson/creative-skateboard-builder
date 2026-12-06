<?php
/**
 * Where a kit's 3D view opens.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * Where a kit's 3D view opens, by the names its buttons have (the options audit's T2, D-660), the build the default.
 * `KitSettings::OPENS` kept their values for 1.6.0's callers until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
 *
 * @since 1.7.0
 */
enum ViewOpens: string {

	/**
	 * The build, as Reset view shows it: the default.
	 *
	 * @since 1.7.0
	 */
	case Build = 'build';

	/**
	 * The graphic, as Graphic close-up shows it.
	 *
	 * @since 1.7.0
	 */
	case Graphic = 'graphic';

	/**
	 * The top, as Top shows it.
	 *
	 * @since 1.7.0
	 */
	case Top = 'top';

	/**
	 * Each case's value, in order, the default first: a settings document's field and the route's schema list them.
	 *
	 * @since 1.7.0
	 *
	 * @return non-empty-list<string>
	 */
	public static function values(): array {
		return array( self::Build->value, self::Graphic->value, self::Top->value );
	}
}
