<?php
/**
 * A whole number's note on the Settings tab's page with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Twelve notes each ended their own msgid with the range, while `TermField` adds a help's range from one pattern (the
 * 1.14.0 audit's ADM-403). A note is its sentence, with the range after it from this one pattern.
 *
 * @since 1.14.0
 */
final class WholeNote {

	/**
	 * The note: what the setting does, then the least and the most it may be.
	 *
	 * @since 1.14.0
	 *
	 * @param string $sentence What the setting does, a sentence.
	 * @param string $least    The least it may be, as shown.
	 * @param string $most     The most it may be, as shown.
	 */
	public static function of( string $sentence, string $least, string $most ): string {
		/* translators: 1: a setting's note, a sentence. 2: the least the setting may be, such as 1. 3: the most, such as 50. */
		return sprintf( __( '%1$s A whole number from %2$s to %3$s.', 'creative-skateboard-builder' ), $sentence, $least, $most );
	}
}
