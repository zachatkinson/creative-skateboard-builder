<?php
/**
 * What the review and the cart say of a warning on a part of the build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A warning's words on the slot it lands on, and its link to the risers step, said once for the review's row and the
 * cart's kit line, which say the same (#410, D-4095). The words are the step's card's for that slot: on the risers,
 * where R3's warning lands when risers too thin are picked after the wheels, the riser's own (D-4107); elsewhere the
 * card's short label, or the finding's sentence where it has none (the 1.14.0 audit's DOM-2, DOM-3, FRT-401 and
 * FRT-402, D-4117).
 *
 * @since 1.14.0
 */
final class WarningWords {

	/**
	 * What a slot's row says of its first warning.
	 *
	 * @since 1.14.0
	 *
	 * @param Finding $finding The warning.
	 * @param string  $slot    The slot it lands on.
	 */
	public static function said( Finding $finding, string $slot ): string {
		$short = SlotKey::RISERS === $slot ? RiserWords::short( $finding ) : FindingWords::short( $finding );
		return '' === $short ? FindingWords::finding( $finding ) : $short;
	}

	/**
	 * Whether the warning links to the risers step: R3's, on a kit with risers, whose step it keeps shown.
	 *
	 * @since 1.14.0
	 *
	 * @param Finding $finding The warning.
	 * @param Slots   $slots   The kit's slots.
	 */
	public static function asksRisers( Finding $finding, Slots $slots ): bool {
		return MessageCode::WheelNeedsRiser === $finding->code && null !== $slots->get( SlotKey::RISERS );
	}

	/**
	 * The link's words.
	 *
	 * @since 1.14.0
	 */
	public static function chooseRisers(): string {
		return __( 'Choose risers', 'creative-skateboard-builder' );
	}
}
