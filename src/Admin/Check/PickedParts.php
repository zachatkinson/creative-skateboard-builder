<?php
/**
 * The parts the Catalogue check's form picked to offer again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the form sent, read as parts (D-633, D-803): each a post's ID by PostId's rule, each once, at most a press's
 * worth, and how many more are left for the next press. Offer asks which of them the user may edit through WordPress,
 * so this is unit tested apart from it (TEST-1, D-2141). The Part specs' wheel pack reads the wheels it lists the same
 * way.
 *
 * @since 1.9.0 Until 1.8.0, `Offer::ids()`, part of `Offer::picked()` and `PackSave::asked()`.
 */
final class PickedParts {

	/**
	 * The parts picked, the first $most of them, and how many more were picked.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $sent What the form sent.
	 * @param int   $most The most one press offers.
	 * @return array{ids: list<int>, left: int}
	 */
	public static function of( mixed $sent, int $most ): array {
		$ids = array();
		foreach ( is_array( $sent ) ? $sent : array() as $one ) {
			$id = PostId::of( $one );
			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}
		return array(
			'ids'  => array_slice( $ids, 0, $most ),
			'left' => max( 0, count( $ids ) - $most ),
		);
	}
}
