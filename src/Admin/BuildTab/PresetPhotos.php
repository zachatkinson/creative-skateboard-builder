<?php
/**
 * The presets' rider photos the Build tab names, read together.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\DistinctIds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each preset's rider photo, for the tab to read with the products it names before the Presets card draws: the card
 * asks each photo's thumbnail, which read the attachment and its meta alone, a query or two a preset (the 1.14.0
 * rotation read's ROT-A-101). A class of its own, `NamedProducts` being 1.10.0's (D-1351).
 *
 * @since 1.14.0
 */
final class PresetPhotos {

	/**
	 * The photos the presets name, each once, by their attachment IDs: a whole number above 0, as the card reads it.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $presets The presets document as the tab shows it.
	 * @return list<int>
	 */
	public static function ids( mixed $presets ): array {
		$ids = array();
		foreach ( Cards::rows( $presets, 'presets' ) as $preset ) {
			$ids[] = (int) Cards::text( $preset, 'image' );
		}
		return DistinctIds::of( $ids );
	}
}
