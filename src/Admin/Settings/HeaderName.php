<?php
/**
 * The longest proxy header's name the settings take.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The longest proxy header's name the settings take, which the field holds and its refusal says (the 1.13.0 release
 * audit's ADM-3, D-3895): one home for both, where `Terms` kept it private and `ProblemWords` wrote "64". The domain's
 * pattern reads the same length, which `CountsInWordsTest` holds. A class of its own, as `Terms` is 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class HeaderName {

	/**
	 * The most characters a header's name has.
	 *
	 * @since 1.13.0
	 */
	public const int LONGEST = 64;
}
