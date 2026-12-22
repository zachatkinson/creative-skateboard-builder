<?php
/**
 * What `KeptByStamp` keeps of a part.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kinds kept of a part, each a cache key's prefix and a column of the parts table: its card and its look. Named
 * once, where `KeptByStamp` listed them and five callers wrote them as words (the whole read's W3-8, D-3908).
 * `StampedKeep`'s cache entries keep the plural, `cards` and `looks`, built from these, so what a cache kept across the
 * update is still found. A class of its own, as `KeptByStamp` is a shipped class and may gain no constant (D-1351).
 *
 * @since 1.13.0
 */
final class KeptKind {

	/**
	 * A part's card.
	 *
	 * @since 1.13.0
	 */
	public const string CARD = 'card';

	/**
	 * A part's look.
	 *
	 * @since 1.13.0
	 */
	public const string LOOK = 'look';
}
