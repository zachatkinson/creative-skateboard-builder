<?php
/**
 * IDs as the locale writes a list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Front\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IDs the check joined with commas, as the locale writes a list. A class of its own, as 1.6.0's `Sentences::ids()` was
 * private, and a request that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class IdList {

	/**
	 * IDs the check joined with commas, as the locale writes a list: "11, 12 and 13".
	 *
	 * @since 1.7.0
	 *
	 * @param string $ids IDs joined with `, `.
	 */
	public static function of( string $ids ): string {
		return '' === $ids ? '' : ListWords::joined( explode( ', ', $ids ) );
	}
}
