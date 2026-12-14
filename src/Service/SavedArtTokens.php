<?php
/**
 * The graphics a shopper's saved builds hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tokens of the graphics the builds a shopper saved hold: a signed-in shopper's alone, as only they save builds,
 * and none asked for anyone else. Remove graphic keeps them (D-2737), and an upload never replaces them (D-2745): one
 * rule for both (D-2747).
 *
 * @since 1.10.0
 */
final class SavedArtTokens {

	/**
	 * The tokens, in the order the builds are read.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedBuildStore   $saved The saved builds.
	 * @param GraphicOwner|null $owner Who is asking, or null where no one is.
	 * @return list<string>
	 */
	public static function of( SavedBuildStore $saved, ?GraphicOwner $owner ): array {
		// No one, or a visitor, who has no saved builds (D-2745).
		$user = $owner?->userId();
		if ( null === $user || $user <= 0 ) {
			return array();
		}
		$tokens = array();
		foreach ( $saved->of( $user ) as $build ) {
			if ( null !== $build->art ) {
				$tokens[] = $build->art->token;
			}
		}
		return $tokens;
	}
}
