<?php
/**
 * The shop's most common adult deck width.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The width "I don't know their size" names under the deck step's width question (#381, D-3887): the kit's own,
 * `common_width`, a setting, never written in the code; a kit with none has the default, 8.25″, the width Skate
 * Warehouse's deck buying guide names its most popular.
 *
 * @since 1.13.0
 */
final class CommonWidth {

	/**
	 * The width a kit with none has, in ten-thousandths of an inch.
	 *
	 * @since 1.13.0
	 */
	public const int DEFAULT = 82500;

	/**
	 * The setting's key in the settings document.
	 *
	 * @since 1.13.0
	 */
	public const string KEY = 'common_width';

	/**
	 * The width the settings name, from 5 to 12 in as a width guide's row may, or the default where they name none.
	 *
	 * @since 1.13.0
	 *
	 * @param Fields $root The settings document.
	 *
	 * @throws InvalidDocument When it is not such an amount, or is out of range.
	 */
	public static function read( Fields $root ): int {
		$common = $root->amountOrNull( self::KEY );
		if ( null === $common ) {
			return self::DEFAULT;
		}
		if ( $common < SizeGuide::NARROWEST || $common > SizeGuide::WIDEST ) {
			$refused = InvalidDocument::because( DocumentError::OutOfRange, $root->path( self::KEY ) );
			throw $refused;
		}
		return $common;
	}
}
