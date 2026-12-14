<?php
/**
 * How a graphic would print at its placed size.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The resolution at print size, in the bands `docs/UX-RESEARCH.md` sets from the printers' specs (spec: The editor
 * (A2); D-2079): from 1.11.0, 200 DPI or more passes, from the shop's floor to 199 may print a little soft and is ordered
 * once the shopper confirms it, and under the floor can't be ordered (#323, D-3171, D-3182). Until 1.11.0 the lines
 * were 300 and 150.
 *
 * @since 1.9.0
 */
enum PrintBand: string {

	/**
	 * The fewest dots an inch that pass: 200 from 1.11.0, 300 before (D-3171).
	 *
	 * @since 1.9.0
	 */
	public const int SHARP = 200;

	/**
	 * The fewest that may be ordered unless the shop sets another floor: 100 from 1.11.0, 150 before (D-3171).
	 *
	 * @since 1.9.0
	 */
	public const int SOFT = 100;

	/**
	 * 200 DPI or more.
	 */
	case Sharp = 'sharp';

	/**
	 * From the floor to 199: it may print a little soft, and is ordered once the shopper confirms it.
	 */
	case Soft = 'soft';

	/**
	 * Under the floor: it can't be ordered.
	 */
	case Low = 'low';

	/**
	 * The band of a resolution.
	 *
	 * @since 1.9.0
	 *
	 * @param int $dpi   Dots an inch at print size.
	 * @param int $floor From 1.11.0, the fewest the shop takes, its `graphic_least_dpi`; one past the sharp line is
	 *                   read as it. `SOFT` unless given.
	 */
	public static function of( int $dpi, int $floor = self::SOFT ): self {
		if ( $dpi >= self::SHARP ) {
			return self::Sharp;
		}
		return $dpi >= $floor ? self::Soft : self::Low;
	}

	/**
	 * Whether a graphic in the band may be ordered.
	 *
	 * @since 1.9.0
	 */
	public function orderable(): bool {
		return self::Low !== $this;
	}
}
