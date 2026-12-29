<?php
/**
 * Whether a name may key a slot.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function is_string;

/**
 * A name a slot may be keyed with: a key in `KeyPattern`'s shape that is none of the words a build link keeps for
 * itself (`Slots::KEPT`, D-142). A kit's slots refuse any other, and a build link reads no pick under one, where each
 * wrote the two checks itself (the 1.14.0 whole read's DOM-29 and FRT-105). A class of its own, as `Slots` and
 * `KeyPattern` shipped before 1.14.0 take no new static method (D-1612).
 *
 * @since 1.14.0
 */
final class SlotKeyName {

	/**
	 * Whether a name, as sent or stored, may key a slot.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $name The name.
	 *
	 * @phpstan-assert-if-true =string $name
	 */
	public static function is( mixed $name ): bool {
		return is_string( $name ) && KeyPattern::is( $name ) && ! isset( Slots::KEPT[ $name ] );
	}
}
