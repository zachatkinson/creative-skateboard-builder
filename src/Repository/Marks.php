<?php
/**
 * A list of placeholders for a prepared query.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The placeholders an `IN (…)` list takes, one a value, for `$wpdb->prepare()`: written once for the repositories
 * (C-112, D-1353).
 *
 * @since 1.7.0
 */
final class Marks {

	/**
	 * The placeholder, as many times as asked, joined by commas.
	 *
	 * @since 1.7.0
	 *
	 * @param string $mark  The placeholder, such as `%d` or `%s`.
	 * @param int    $count How many.
	 */
	public static function of( string $mark, int $count ): string {
		return implode( ', ', array_fill( 0, $count, $mark ) );
	}
}
