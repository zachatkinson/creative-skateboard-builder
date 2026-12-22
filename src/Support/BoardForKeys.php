<?php
/**
 * The keys who the board is for travels under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3891): the answer to "Who's this board for?" from the review's add to the kit's order line, `skate`, `first`
 * or `gift`: the add's field under `cbuild`, the kit's cart line's key and its order line's. A class of its own, as no
 * class the previous release shipped takes a new constant (D-1351). `Options::cartKeys()` names it, so `uninstall.php`
 * loads it below the PHP floor, and its constants carry no type (gate 39).
 *
 * @since 1.13.0
 */
final class BoardForKeys {

	/**
	 * The add's field, under `cbuild`.
	 *
	 * @since 1.13.0
	 */
	public const REQUEST = 'for';

	/**
	 * The kit's cart line's key.
	 *
	 * @since 1.13.0
	 */
	public const CART = 'cbuild_for';

	/**
	 * The kit's order line's key, a line for people the order screen words, as `LineKeys`' are.
	 *
	 * @since 1.13.0
	 */
	public const ORDER = '_cbuild_line_for';
}
