<?php
/**
 * The parts the picture draws.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts the kits offer in a slot the picture draws: those whose layer images the renditions are made for. Its own
 * class, as both `PartRenditions` and `RenditionBatch` read it (D-1352).
 *
 * @since 1.7.0
 */
final class DrawnParts {

	/**
	 * Every part a kit offers in a slot the picture draws, once each.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits $kits The kits.
	 * @return list<int>
	 */
	public static function of( Kits $kits ): array {
		$parts = array();
		foreach ( $kits->all() as $id => $entry ) {
			foreach ( $entry['kit']->slots->all() as $slot ) {
				if ( in_array( $slot->key, Layout::DRAWN, true ) ) {
					foreach ( $kits->candidates( $id, $slot->key ) as $part ) {
						$parts[ $part->id ] = $part->id;
					}
				}
			}
		}
		return array_keys( $parts );
	}
}
