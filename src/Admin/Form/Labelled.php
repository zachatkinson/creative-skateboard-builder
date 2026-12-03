<?php
/**
 * A refusal's sentence, said with its field's label or without it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a sentence starts with its field's label, told one way for the form's summary (`Mount`), which says the
 * label before a sentence that lacks it, and the Build tab's refusals (`BuildTab\Refusals`), which take it off for the
 * admin kit's summary, which says it before (the 1.6.0 audit's S3-29). A sentence starts with its label where the
 * label is followed by a colon, after a no-break space in French, or by a space.
 *
 * @since 1.7.0
 */
final class Labelled {

	/**
	 * The sentence with its label first: as it is where it starts with it, else the label, a colon and the sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The field's label.
	 * @param string $text  The sentence.
	 */
	public static function with( string $label, string $text ): string {
		return null === self::after( $label, $text )
			? sprintf( /* translators: 1: a field's or a spec's label. 2: why what was typed in it was refused, a sentence. */ _x( '%1$s: %2$s', 'a label and why it was refused', 'creative-skateboard-builder' ), $label, $text )
			: $text;
	}

	/**
	 * The sentence without its label and the colon after it, or as it is where it does not start with it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The field's label.
	 * @param string $text  The sentence.
	 */
	public static function without( string $label, string $text ): string {
		return self::after( $label, $text ) ?? $text;
	}

	/**
	 * What follows the label and its colon, or null where the sentence does not start with the label.
	 *
	 * @param string $label The field's label.
	 * @param string $text  The sentence.
	 */
	private static function after( string $label, string $text ): ?string {
		if ( '' === $label || 1 !== preg_match( '/\A' . preg_quote( $label, '/' ) . '(?:[\s\x{00A0}]*:\s*|\s+)(.*)\z/su', $text, $match ) ) {
			return null;
		}
		return $match[1];
	}
}
