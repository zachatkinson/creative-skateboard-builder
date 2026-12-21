<?php
/**
 * The size the builder's picture draws a part at.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The size the builder's picture draws a part at, from the first slot it fills that the picture draws and the specs in
 * use: one home, which the import's page (`LayerNeeds`), the Part specs panel (`Admin\PartSpecs\DrawnNeeds`) and the
 * cut-out's rule (`LayerCheck::cutOutIn()`) ask (the whole service read's W2-2, D-3927). A class of its own, as those
 * are earlier releases' (D-1351).
 *
 * @since 1.13.0
 */
final class DrawnSize {

	/**
	 * The first of a part's slots that the picture draws, in the picture's order.
	 *
	 * @since 1.13.0
	 *
	 * @param list<string> $slots The keys of the slots that take the part, in any kit.
	 * @return string|null Null where the picture draws none of them.
	 */
	public static function slot( array $slots ): ?string {
		return array_values( array_intersect( Layout::DRAWN, $slots ) )[0] ?? null;
	}

	/**
	 * The size the picture draws a part at in a drawn slot, from the part's specs in use.
	 *
	 * @since 1.13.0
	 *
	 * @param string  $slot    The drawn slot's key.
	 * @param Sourced $sourced The part's specs, resolved.
	 * @return array{int, int}|null Null where the part lacks the spec the size comes from.
	 */
	public static function of( string $slot, Sourced $sourced ): ?array {
		$texts = array();
		foreach ( $sourced->resolution->rows() as $row ) {
			$texts[ $row->key->value ] = $row->text;
		}
		return Layout::drawn( $slot, Specs::fromIndex( $texts ) );
	}
}
