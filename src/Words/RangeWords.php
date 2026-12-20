<?php
/**
 * A range of two sizes or numbers, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A range of two sizes or numbers, the one pattern for every range the builder writes (S3-19, D-1295). In
 * `Front\` until 1.8.0 (D-2001).
 *
 * @since 1.8.0 Replaces `Front\RangeWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class RangeWords {

	/**
	 * A range of two sizes or numbers, as "7″ to 7.75″": the one pattern for every range the builder writes (S3-19,
	 * D-1295).
	 *
	 * @since 1.7.0
	 *
	 * @param string $from The smaller, as a person reads it.
	 * @param string $to   The larger.
	 */
	public static function of( string $from, string $to ): string {
		/* translators: 1: the smaller of a range, such as a deck width of 7″ or a US shoe size of 7. 2: the larger, such as 7.75″ or 8.5. */
		return sprintf( __( '%1$s to %2$s', 'creative-skateboard-builder' ), $from, $to );
	}
}
