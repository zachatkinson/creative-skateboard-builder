<?php
/**
 * How long a name the spec charts and the attribute map keep.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use function mb_strlen;

/**
 * A chart's name and an attribute's are kept to 190 characters, as the forms' `maxLength` and the screens' words count
 * them. `SpecTableEditor`, `SettingsEditor` and `AttributeMap` counted bytes, so a 100-letter Cyrillic name passed the
 * form and was refused as too long (the 1.14.0 whole read's SRV-9). A class of its own, as those are earlier releases'
 * (D-1351).
 *
 * @since 1.14.0
 */
final class NameLength {

	/**
	 * The most characters a name keeps.
	 *
	 * @since 1.14.0
	 */
	public const int MOST = 190;

	/**
	 * Whether a name is longer than that, in characters.
	 *
	 * @since 1.14.0
	 *
	 * @param string $name The name.
	 */
	public static function over( string $name ): bool {
		return mb_strlen( $name, 'UTF-8' ) > self::MOST;
	}
}
