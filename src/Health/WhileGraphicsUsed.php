<?php
/**
 * Whether Site Health runs the graphics' tests.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\GraphicsUsed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Health leaves out the free space's and the graphics' tests while no deck takes a shopper's graphic and none is
 * stored (D-2770). `SiteHealth` asked that for the three tests it adds and `GraphicMemoryHealth` for its own, each in
 * its own words (the cohesion review's P-16, D-3025). Here once.
 *
 * @since 1.10.0
 */
final class WhileGraphicsUsed {

	/**
	 * Whether the tests run: where nothing was given to ask, as in a copy the previous release's container built, they
	 * do.
	 *
	 * @since 1.10.0
	 *
	 * @param (Closure(): GraphicsUsed)|null $used Whether the shop offers a shopper's graphic, built when asked.
	 */
	public static function holds( ?Closure $used ): bool {
		return null === $used || $used()->inUse();
	}
}
