<?php
/**
 * The fewest dots an inch the shop takes for a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The floor (#323, D-3171, D-3182): a graphic under it at its placed size can't be ordered, and one from it to the sharp
 * line is ordered once the shopper confirms it may print a little soft. Stored with the print settings, a whole number
 * from `LEAST` to `PrintBand::SHARP`, `PrintBand::SOFT` unless the shop sets another (`PrintSettings::WHOLE`).
 *
 * @since 1.11.0
 */
final class PrintFloor {

	/**
	 * The setting's key in `cbuild_settings`.
	 *
	 * @since 1.11.0
	 */
	public const string KEY = 'graphic_least_dpi';

	/**
	 * The lowest floor a shop may set: half the default (D-3182).
	 *
	 * @since 1.11.0
	 */
	public const int LEAST = 50;

	/**
	 * The shop's floor.
	 *
	 * @since 1.11.0
	 *
	 * @param PrintSettings $settings The print settings, each read in its range.
	 */
	public static function of( PrintSettings $settings ): int {
		// 1.10.0's settings, loaded in the update's request, hold no floor: the band's own (the 1.11.0 audit's ALL-B-2).
		return (int) ( $settings->values[ self::KEY ] ?? PrintBand::SOFT );
	}
}
