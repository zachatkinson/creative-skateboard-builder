<?php
/**
 * The most a part's rank can be.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The most a part's rank can be, the nine digits `RankText::PATTERN` takes, which the Part specs panel's field and
 * the admin kit's rule hold it to (the 1.10.0 audit's ALL-I-4). A class of its own, as a release adds no constant to a
 * class the previous release shipped (D-1351).
 *
 * @since 1.11.0
 */
final class RankLimit {

	/**
	 * The most a rank can be.
	 *
	 * @since 1.11.0
	 */
	public const int MOST = 999_999_999;
}
