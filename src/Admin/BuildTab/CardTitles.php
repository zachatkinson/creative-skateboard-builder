<?php
/**
 * Each Build tab card's title.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each Build tab card's title, said once for its section, its card and a save's notices (the cohesion review's C-88
 * and C-91, D-1226). A class of its own, as 1.6.0's cards have no such method (D-1351). The two guides' cards, new in
 * 1.7.0, keep theirs.
 *
 * @since 1.7.0
 */
final class CardTitles {

	/**
	 * A card's title, by the document it edits; the settings' document is the Layout card's.
	 *
	 * @since 1.7.0
	 *
	 * @param string $document The document's name, one of `Codes`'.
	 */
	public static function of( string $document ): string {
		return match ( $document ) {
			Codes::SLOTS                   => __( 'Slots', 'creative-skateboard-builder' ),
			Codes::RULES                   => __( 'Rules', 'creative-skateboard-builder' ),
			Codes::PRESETS                 => __( 'Presets', 'creative-skateboard-builder' ),
			Codes::PICTURE                 => __( 'Picture', 'creative-skateboard-builder' ),
			Codes::LAYOUT, Codes::SETTINGS => __( 'Layout', 'creative-skateboard-builder' ),
			default                        => __( 'Assembly', 'creative-skateboard-builder' ),
		};
	}
}
