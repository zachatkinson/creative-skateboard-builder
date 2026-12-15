<?php
/**
 * The keys of the kit's item's two lines for people.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kit's item's two lines for people, from 1.7.0 under keys that are codes and worded as they are shown: whether
 * the build is assembled (`yes` or `no`), and the build as placed. The order screen lists them, so they are not among
 * `Options::orderItemKeys()`, which it hides; 1.6.0 and before wrote them under the words "Assembly" and "Build" in the
 * shop's language (S10-5, D-1177). A class of its own, as 1.6.0's `Options` has neither (D-1351).
 *
 * @since 1.7.0
 */
final class LineKeys {

	/**
	 * Whether the build is assembled, `yes` or `no`.
	 */
	public const string ASSEMBLY = '_cbuild_line_assembly';

	/**
	 * The build as placed.
	 */
	public const string TOLD = '_cbuild_line_build';
}
