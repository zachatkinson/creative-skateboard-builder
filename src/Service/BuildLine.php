<?php
/**
 * The cart line of a build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\CartLine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the line of the build with an ID among a cart's lines. `HeldBuild`, the delivery and the edited build each
 * looped over the lines to do it (the 1.12.0 release audit's DRY finding 2, D-3730), as `HeldBuild` is older than
 * 1.12.0 and may gain no member (D-1351).
 *
 * @since 1.12.0
 */
final class BuildLine {

	/**
	 * The cart key of the first line whose build has this ID, or null where none has or the ID is empty.
	 *
	 * @since 1.12.0
	 *
	 * @param array<string, CartLine> $lines The cart's lines, by cart key.
	 * @param string                  $id    A build's ID, or empty.
	 */
	public static function key( array $lines, string $id ): ?string {
		if ( '' !== $id ) {
			foreach ( $lines as $key => $line ) {
				if ( Build::read( $line->build )?->id === $id ) {
					return (string) $key;
				}
			}
		}
		return null;
	}
}
