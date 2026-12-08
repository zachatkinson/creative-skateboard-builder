<?php
/**
 * The page's title as the builder says it (the 1.9.0 audit's UX-15, D-2257).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page's title as the builder says it. A class of its own, as a release adds no static method to a class the one
 * before shipped (D-1351).
 *
 * @since 1.9.0
 */
final class TitleWords {

	/**
	 * A title with "Error:" first, once.
	 *
	 * @since 1.9.0
	 *
	 * @param string $title The page's title, such as "Step 2 of 7: Trucks", or one that says Error first already.
	 */
	public static function erred( string $title ): string {
		/* translators: %s: the page's heading, such as "Step 2 of 7: Trucks". */
		$erred = __( 'Error: %s', 'creative-skateboard-builder' );
		return str_starts_with( $title, sprintf( $erred, '' ) ) ? $title : sprintf( $erred, $title );
	}
}
