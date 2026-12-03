<?php
/**
 * How many chips a link and the state route carry.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

/**
 * The most chip groups, and values a group, that a link and the state route's request carry, written once (the M17
 * second pass's FRONT-6, D-1636). A class of its own: `Chips` shipped in 1.6.0 and takes no new constant (D-1351).
 *
 * @since 1.7.0
 */
final class ChipLimits {

	/**
	 * The most groups: as many as a step offers.
	 *
	 * @since 1.7.0
	 */
	public const int GROUPS = Chips::MOST;

	/**
	 * The most values a group carries.
	 *
	 * @since 1.7.0
	 */
	public const int VALUES = 20;
}
