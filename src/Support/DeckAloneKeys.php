<?php
/**
 * The key a deck bought alone names its kit under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #374 (D-3810): the deck's add names the kit whose graphic it carries under `cbuild[alone]`. Deck-alone mode's choice
 * (`Front\BuilderView\AloneChoice`) writes it and `Cart\DeckAloneAnswer` reads it, so it has one home both layers read,
 * as `BoardForKeys` is for `for` (the 1.13.0 release audit's SRV-14, D-3872).
 *
 * @since 1.13.0
 */
final class DeckAloneKeys {

	/**
	 * The add's field, under `cbuild`.
	 *
	 * @since 1.13.0
	 */
	public const string REQUEST = 'alone';
}
