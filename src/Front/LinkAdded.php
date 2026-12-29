<?php
/**
 * What 1.13.0 added to the build's link, read from a link of either release.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A request begun on the previous release holds its `BuildLink`, loaded before the files were replaced, with no
 * `boardFor`, `choose`, `cart`, `alone` or `fit`, while this release's files read it (the update's straddle, D-3807). Each is read
 * here, as none on that link: the question asked as for a link that says nothing, no Choose a different deck, and no
 * graphic put back from the cart, no deck-alone mode, and no width help asked.
 *
 * @since 1.13.0
 */
final class LinkAdded {

	/**
	 * Who the board is for, as the link says it (#380, D-3803), or empty. From 1.14.0 no link says it and nothing of
	 * this release's asks (#420, D-4124); 1.13.0's code asks it in the request that replaces the files (D-208). It goes
	 * in 1.15.0 if 1.14.0's code no longer reaches it.
	 *
	 * @since 1.13.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function boardFor( object $link ): string {
		return Cast::str( get_object_vars( $link )['boardFor'] ?? null );
	}

	/**
	 * The deck the link asks the cards in place of (#375, D-3804), or 0.
	 *
	 * @since 1.13.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function choose( object $link ): int {
		return Cast::int( get_object_vars( $link )['choose'] ?? null );
	}

	/**
	 * Whether the cart's Edit build sent the link (#384, D-3842), so the graphic of the build it replaces goes back on
	 * the deck: never on the previous release's link.
	 *
	 * @since 1.13.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function cart( object $link ): bool {
		return true === ( get_object_vars( $link )['cart'] ?? null );
	}

	/**
	 * Whether the link is in deck-alone mode, opened from a deck's page to buy the deck with artwork on its own (#374,
	 * D-3812): never on the previous release's link.
	 *
	 * @since 1.13.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function alone( object $link ): bool {
		return true === ( get_object_vars( $link )['alone'] ?? null );
	}

	/**
	 * What "Help me pick a width" was asked (#381, D-3885), or empty.
	 *
	 * @since 1.13.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function fit( object $link ): string {
		return Cast::str( get_object_vars( $link )['fit'] ?? null );
	}

	/**
	 * Whether the link is this release's, which a link to the cards is made from with what it adds.
	 *
	 * @since 1.13.0
	 *
	 * @param object $link The build's link, of this release or the previous one.
	 */
	public static function has( object $link ): bool {
		return array_key_exists( 'choose', get_object_vars( $link ) );
	}
}
