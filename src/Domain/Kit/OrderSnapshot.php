<?php
/**
 * What a kit's order line keeps of the build as sold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The snapshot `Order\BuildWriter` stores on a kit's line, read where a line, an email or a workshop sheet needs one
 * thing from it. Whether the build was sold assembled was read in four places with the same strict comparison (the
 * 1.12.0 release audit's DRY finding 9, D-3730); `Service\OrderReading::snapshot()` still reads the whole of it for the
 * workshop.
 *
 * @since 1.12.0
 */
final class OrderSnapshot {

	/**
	 * Whether the snapshot says the build was sold assembled: a true boolean, as the writer stores it, and nothing else.
	 *
	 * @since 1.12.0
	 *
	 * @param mixed $stored The snapshot as stored.
	 */
	public static function assembled( mixed $stored ): bool {
		return is_array( $stored ) && true === ( $stored['assembly'] ?? null );
	}
}
