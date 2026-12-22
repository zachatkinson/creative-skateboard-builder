<?php
/**
 * What waits on a refused deck: its build, where the build is assembled, and the rest of the order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from the order's lines as the plugin keeps them, never stored again (Cowork's 1.11.0 review, #365, D-3713):
 * whether the refused deck's build is assembled, by its kit line's `_cbuild_snapshot` `assembly`, as the workshop reads
 * it, so the board waits for its deck; and whether the order holds a line outside that build, which goes ahead. A deck
 * ordered outside a build is not assembled, and every other line of the order is its rest, as before. It takes the
 * lines as plain values, which `Email\GraphicRefusedEmail` reads from the order, so the rule is mutated with the unit
 * suite (D-2141).
 *
 * @since 1.12.0
 */
final class RefusedDeckBuild {

	/**
	 * Whether the deck's build is assembled, and whether the order holds more than it.
	 *
	 * @since 1.12.0
	 *
	 * @param int                                                                             $deck  The refused deck's line ID.
	 * @param list<array{id: int, build: string, kit: bool, assembled: bool, refused?: bool}> $lines Each line of the order: its
	 *                                                                                               ID, its build's
	 *                                                                                               `_cbuild_id` (empty
	 *                                                                                               outside a build), whether
	 *                                                                                               it is a build's kit line,
	 *                                                                                               for a kit line whether
	 *                                                                                               its snapshot says the
	 *                                                                                               build is assembled, and
	 *                                                                                               whether its graphic is
	 *                                                                                               refused (from 1.13.0).
	 * @return array{assembled: bool, rest: bool}
	 */
	public static function of( int $deck, array $lines ): array {
		$build = '';
		foreach ( $lines as $line ) {
			$build = $line['id'] === $deck ? $line['build'] : $build;
		}
		$assembled = false;
		foreach ( $lines as $line ) {
			$assembled = $assembled || ( '' !== $build && $line['build'] === $build && $line['kit'] && $line['assembled'] );
		}
		return array(
			'assembled' => $assembled,
			// An assembled build's own lines wait with it, and from 1.13.0 a deck refused before goes ahead no more than
			// this one does (the M23 walkthrough, W5, D-4040).
			'rest'      => RefusedDeckRest::of( $deck, $lines ),
		);
	}
}
