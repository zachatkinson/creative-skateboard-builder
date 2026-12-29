<?php
/**
 * How long a name the spec charts and the attribute map keep.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

/**
 * A chart's name and an attribute's are kept to 190 characters, as the forms' `maxLength` and the screens' words count
 * them. `SpecTableEditor`, `SettingsEditor` and `AttributeMap` counted bytes, so a 100-letter Cyrillic name passed the
 * form and was refused as too long (the 1.14.0 whole read's SRV-9). It counts through `TextLength`, so the domain needs
 * no mbstring and a name that is not UTF-8 is over as any text is (D-3327, RR-D-2). A class of its own, as those are
 * earlier releases' (D-1351).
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
	 * Whether a name is longer than that, in characters; a name that is not UTF-8 is over.
	 *
	 * @since 1.14.0
	 *
	 * @param string $name The name.
	 */
	public static function over( string $name ): bool {
		return TextLength::over( $name, self::MOST );
	}
}
