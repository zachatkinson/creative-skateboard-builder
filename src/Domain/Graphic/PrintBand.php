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
 * (A2); D-2079): 300 DPI or more passes, 150 to 299 may print soft, and under 150 can't be ordered.
 *
 * @since 1.9.0
 */
enum PrintBand: string {

	/**
	 * The fewest dots an inch that pass.
	 *
	 * @since 1.9.0
	 */
	public const int SHARP = 300;

	/**
	 * The fewest that may be ordered.
	 *
	 * @since 1.9.0
	 */
	public const int SOFT = 150;

	/**
	 * 300 DPI or more.
	 */
	case Sharp = 'sharp';

	/**
	 * 150 to 299: it may print soft.
	 */
	case Soft = 'soft';

	/**
	 * Under 150: it can't be ordered.
	 */
	case Low = 'low';

	/**
	 * The band of a resolution.
	 *
	 * @since 1.9.0
	 *
	 * @param int $dpi Dots an inch at print size.
	 */
	public static function of( int $dpi ): self {
		if ( $dpi >= self::SHARP ) {
			return self::Sharp;
		}
		return $dpi >= self::SOFT ? self::Soft : self::Low;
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
