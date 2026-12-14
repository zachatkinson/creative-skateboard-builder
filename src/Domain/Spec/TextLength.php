<?php
/**
 * Whether text is longer than a number of characters.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use function preg_match;

/**
 * Text held to a number of characters, as the copy says ("40 characters or fewer") and the form's `maxLength` counts
 * them, not bytes: a chart's size and its source were counted with `strlen()`, so a size in Cyrillic or Japanese the
 * form took was refused or dropped (the 1.11.0 audit's ALL-B-5, D-3327). Counted as `Kit\Fields` counts a document's
 * text, by a pattern, so the domain needs no mbstring. A class of its own, as `TableRow` is 0.3.0's (D-1351).
 *
 * @since 1.11.0
 */
final class TextLength {

	/**
	 * Whether the text has more characters than the most; text that is not UTF-8 is never short enough.
	 *
	 * @since 1.11.0
	 *
	 * @param string $text The text.
	 * @param int    $most The most characters it may have.
	 */
	public static function over( string $text, int $most ): bool {
		return 1 !== preg_match( '/\A.{0,' . $most . '}\z/su', $text );
	}
}
