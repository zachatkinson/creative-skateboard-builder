<?php
/**
 * Settings that are whole numbers in a range.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * What `GraphicSettings` and `PrintSettings` both do with the settings that are whole numbers in a range: read each as
 * stored, its default where it is none, and name the code of one sent wrong by one suffix (the 1.12.0 release audit's
 * DRY finding 8, D-3730). `UploadLimits`, which holds `whole()`, shipped in 1.9.0 and gains no member (D-1351).
 *
 * @since 1.12.0
 */
final class SettingRanges {

	/**
	 * The code of a setting sent wrong, after its key, as `graphic_megabytes_invalid`.
	 *
	 * @since 1.12.0
	 */
	public const string INVALID = '_invalid';

	/**
	 * Each setting of a list of ranges as stored: a whole number in its range, else its default.
	 *
	 * @since 1.12.0
	 *
	 * @param array<string, array{int, int, int}> $ranges Each setting's least, most and default, by key.
	 * @param array<array-key, mixed>             $stored The settings, by key.
	 * @return array<string, int>
	 */
	public static function read( array $ranges, array $stored ): array {
		$values = array();
		foreach ( $ranges as $key => [ $least, $most, $default ] ) {
			$values[ $key ] = UploadLimits::whole( $stored[ $key ] ?? null, $least, $most ) ?? $default;
		}
		return $values;
	}
}
