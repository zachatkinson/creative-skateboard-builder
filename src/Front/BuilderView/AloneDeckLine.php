<?php
/**
 * The deck's line of the server's answer, as deck-alone mode reads it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #401 (D-4076): deck-alone mode says the deck at its own price, the line's `price` for one deck, which the add
 * charges (D-3814), where its `total` is the deck as a part of the complete, less the build discount. `AloneTotal` and
 * `AloneChoice` read the line here, once. A class of its own, as the classes that shipped before it gain no member
 * (D-1351).
 *
 * @since 1.14.0
 */
final class AloneDeckLine {

	/**
	 * The deck's line of the server's answer, or null: its name, and its `price` and `total`.
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @return array<string, mixed>|null
	 */
	public static function of( array $answer ): ?array {
		$deck = null;
		foreach ( Cast::items( Cast::map( $answer['total'] ?? null )['lines'] ?? null ) as $line ) {
			$line = Cast::map( $line );
			$deck = SlotKey::DECK === ( $line['slot'] ?? null ) ? $line : $deck;
		}
		return $deck;
	}
}
