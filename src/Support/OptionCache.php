<?php
/**
 * An option's cached copy.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drops an option's cached copy, and the note that it did not exist, so the next read is the table's: for an option
 * another request or process writes around the options API (S2-7, D-1130).
 *
 * @since 1.7.0
 */
final class OptionCache {

	/**
	 * Forget the option's cached copy and its "does not exist" note.
	 *
	 * @since 1.7.0
	 *
	 * @param string $option The option's name.
	 */
	public static function forget( string $option ): void {
		wp_cache_delete( $option, 'options' );
		$missing = wp_cache_get( 'notoptions', 'options' );
		if ( is_array( $missing ) && isset( $missing[ $option ] ) ) {
			unset( $missing[ $option ] );
			wp_cache_set( 'notoptions', $missing, 'options' );
		}
	}
}
