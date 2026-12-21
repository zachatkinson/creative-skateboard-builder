<?php
/**
 * The shopper's own graphic each build in their cart carries.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphic a build in the shopper's cart carries on its deck, and where it is placed, by the build's identifier:
 * what Edit build puts back on the deck as the build opens, as a saved build's reopen does (#384, D-3842).
 *
 * @since 1.13.0
 */
interface CartArts {

	/** The link key the cart's Edit build sets to `1`, so the build's graphic goes back on the deck. @since 1.13.0 */
	public const string MARK = '_cart';

	/**
	 * Whether the shopper's cart holds the kit's build, and its graphic: `art` is null for a build in the cart with
	 * none. Null where the cart holds no such build of the kit.
	 *
	 * @since 1.13.0
	 *
	 * @param int    $kit   The kit product's ID.
	 * @param string $build The build's identifier in the cart.
	 * @return array{art: SavedArt|null}|null
	 */
	public function of( int $kit, string $build ): ?array;
}
