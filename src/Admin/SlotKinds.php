<?php
/**
 * The kinds of part a kit's slots hold, as the admin names them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kinds of part by slot key, "Deck" to "Spacers": the Build tab's slots and rules and the Part specs panel's
 * groups name them alike, where `BuildTab\Cards::kinds()` and `PartSpecs\Groups` each wrote them (the 1.13.0 release
 * audit's ADM-7 and ADM-16, D-3899). A class of its own, as both are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class SlotKinds {

	/**
	 * Each kind's label, by slot key.
	 *
	 * @since 1.13.0
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return array(
			SlotKey::DECK     => __( 'Deck', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => __( 'Trucks', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => __( 'Wheels', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => __( 'Risers', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => __( 'Bearings', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => __( 'Hardware', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => __( 'Grip tape', 'creative-skateboard-builder' ),
			SlotKey::SPACERS  => __( 'Spacers', 'creative-skateboard-builder' ),
		);
	}
}
