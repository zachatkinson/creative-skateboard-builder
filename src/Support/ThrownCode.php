<?php
/**
 * The log code of something thrown.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A failure that threw is logged by `threw_` and the short name of the class thrown, never its message, which may name
 * a file or a person (audit #6, D-2224; A4's routes audit, F3, D-2709). One home for the code, which the image editor's
 * save and the shopper's graphic's encoding both give (the lane audit of A4's fixes, should-fix 4, D-2717).
 *
 * @since 1.10.0
 */
final class ThrownCode {

	/**
	 * The code: `threw_RuntimeException` for a `\RuntimeException`, `threw_GraphicFailure` for one of the plugin's own.
	 *
	 * @since 1.10.0
	 *
	 * @param Throwable $thrown What was thrown.
	 */
	public static function of( Throwable $thrown ): string {
		return 'threw_' . basename( str_replace( '\\', '/', $thrown::class ) );
	}
}
