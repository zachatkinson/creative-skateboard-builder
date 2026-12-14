<?php
/**
 * The review form's third confirmation of the shopper's own graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a graphic is in the soft band at its placed size, the shopper confirms that it may print a little soft and
 * that they want it printed as it is (#323, D-3171, D-3182). Its own class, beside `GraphicLineKeys::PROOF` and
 * `RIGHTS`, as a class 1.10.0 shipped takes no new constant (D-1103).
 *
 * @since 1.11.0
 */
final class GraphicSoftKey {

	/**
	 * Its key under the build's own `cbuild`.
	 *
	 * @since 1.11.0
	 */
	public const string SOFT = 'soft';
}
