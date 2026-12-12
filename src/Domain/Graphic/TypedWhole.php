<?php
/**
 * A whole number as a field of the settings sends it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * What the graphics' and the printing's number fields take as a whole number: one to five digits and nothing else,
 * so no sign, no space, no decimal and nothing a cast would round. The pattern was written in five places, two that
 * read a field and three that say a summary of what it shows (the 1.10.0 audit's COH-P's P-6, D-2985).
 *
 * @since 1.10.0
 */
final class TypedWhole {

	/**
	 * Whether a text is one to five digits.
	 *
	 * @since 1.10.0
	 *
	 * @param string $typed What was typed, or what a field shows.
	 */
	public static function is( string $typed ): bool {
		// `\preg_match()` is named in full: PHP 8.4 and later look a frameless function's unqualified name up in the
		// namespace first, a branch no input takes.
		return 1 === \preg_match( '/\A\d{1,5}\z/', $typed );
	}

	/**
	 * The number typed, where it is a whole number within a range, or null.
	 *
	 * @since 1.10.0
	 *
	 * @param string $typed What was typed.
	 * @param int    $least The least it may be.
	 * @param int    $most  The most it may be.
	 */
	public static function within( string $typed, int $least, int $most ): ?int {
		return self::is( $typed ) ? UploadLimits::whole( (int) $typed, $least, $most ) : null;
	}
}
