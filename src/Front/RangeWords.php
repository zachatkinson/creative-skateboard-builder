<?php
/**
 * A range of two sizes or numbers, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A range of two sizes or numbers, the one pattern for every range the builder writes (S3-19, D-1295). Not on
 * `Words`, which a request that began on 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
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
